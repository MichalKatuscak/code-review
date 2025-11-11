<?php

namespace App\Services;

use App\Models\Job;
use App\Models\PullRequest;
use App\Models\Repository;
use App\Models\Review;
use App\Models\ReviewComment;

class QueueService
{
    public static function processNextJob(): bool
    {
        $job = Job::getNextPendingJob();

        if (!$job) {
            return false;
        }

        $job->markAsProcessing();

        try {
            switch ($job->type) {
                case 'review_pr':
                    self::processReviewPR($job);
                    break;

                case 'webhook_event':
                    self::processWebhookEvent($job);
                    break;

                default:
                    throw new \RuntimeException("Unknown job type: {$job->type}");
            }

            $job->markAsCompleted();
            return true;
        } catch (\Exception $e) {
            $job->markAsFailed($e->getMessage());
            error_log("Job {$job->id} failed: " . $e->getMessage());
            return false;
        }
    }

    private static function processReviewPR(Job $job): void
    {
        $payload = $job->getPayloadData();
        $prId = $payload['pull_request_id'];

        $pr = PullRequest::find($prId);
        if (!$pr) {
            throw new \RuntimeException("Pull request not found: $prId");
        }

        $repo = $pr->repository();
        if (!$repo) {
            throw new \RuntimeException("Repository not found for PR: $prId");
        }

        $user = $repo->user();
        if (!$user) {
            throw new \RuntimeException("User not found for repository: {$repo->id}");
        }

        // Create review record
        $review = new Review([
            'pull_request_id' => $pr->id,
            'status' => 'pending'
        ]);
        $review->save();
        $review->markAsStarted();

        // Get PR diff from GitHub
        $github = new GitHubService($user->getDecryptedAccessToken());
        [$owner, $repoName] = explode('/', $repo->full_name);

        $prData = $github->getPullRequest($owner, $repoName, $pr->pr_number);
        $diff = $github->getPullRequestDiff($owner, $repoName, $pr->pr_number);

        if (!$diff) {
            throw new \RuntimeException("Could not fetch PR diff");
        }

        // Run Claude review
        $claude = new ClaudeService();
        $comments = $claude->reviewPullRequest($repo, $prData, $diff, $review);

        // Post comments to GitHub
        $postedCount = 0;
        foreach ($comments as $commentData) {
            $reviewComment = ReviewComment::where('review_id', $review->id);

            foreach ($reviewComment as $comment) {
                if ($comment->comment === $commentData['comment']) {
                    try {
                        // Post as issue comment (simpler than review comment)
                        $body = "**{$comment->file_path}";
                        if ($comment->line_number) {
                            $body .= ":L{$comment->line_number}";
                        }
                        $body .= "** - {$comment->severity}\n\n{$comment->comment}";

                        $result = $github->createIssueComment($owner, $repoName, $pr->pr_number, $body);

                        if ($result) {
                            $comment->markAsPosted($result['id']);
                            $postedCount++;
                        }
                    } catch (\Exception $e) {
                        error_log("Failed to post comment: " . $e->getMessage());
                    }
                }
            }
        }

        $review->comments_count = $postedCount;
        $review->markAsCompleted();

        $pr->status = 'completed';
        $pr->save();
    }

    private static function processWebhookEvent(Job $job): void
    {
        $payload = $job->getPayloadData();
        $event = $payload['event'];
        $data = $payload['data'];

        if ($event === 'pull_request') {
            self::handlePullRequestEvent($data);
        }
    }

    private static function handlePullRequestEvent(array $data): void
    {
        $action = $data['action'];

        if (!in_array($action, ['opened', 'synchronize'])) {
            return;
        }

        $prData = $data['pull_request'];
        $repoData = $data['repository'];

        // Find repository in our database
        $repo = Repository::findBy('github_repo_id', $repoData['id']);

        if (!$repo || !$repo->is_active) {
            return;
        }

        // Check if we should review this branch
        if (!$repo->shouldReviewBranch($prData['base']['ref'])) {
            return;
        }

        // Create or update pull request record
        $pr = PullRequest::findByGithubPrId($repo->id, $prData['id']);

        if (!$pr) {
            $pr = new PullRequest([
                'repository_id' => $repo->id,
                'github_pr_id' => $prData['id'],
                'pr_number' => $prData['number'],
                'title' => $prData['title'],
                'author' => $prData['user']['login'],
                'base_branch' => $prData['base']['ref'],
                'head_branch' => $prData['head']['ref'],
                'status' => 'pending'
            ]);
            $pr->save();
        } else {
            $pr->status = 'pending';
            $pr->title = $prData['title'];
            $pr->save();
        }

        // Queue review job
        Job::createJob('review_pr', [
            'pull_request_id' => $pr->id
        ]);
    }
}
