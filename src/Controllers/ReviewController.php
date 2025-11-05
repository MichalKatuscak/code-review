<?php

namespace App\Controllers;

use App\Models\Repository;
use App\Models\PullRequest;
use App\Models\Review;
use App\Models\Job;

class ReviewController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();

        $repositories = Repository::where('user_id', $this->currentUser->id);
        $allReviews = [];

        foreach ($repositories as $repo) {
            foreach ($repo->pullRequests() as $pr) {
                foreach ($pr->reviews() as $review) {
                    $allReviews[] = [
                        'review' => $review,
                        'pr' => $pr,
                        'repo' => $repo
                    ];
                }
            }
        }

        // Sort by creation date
        usort($allReviews, function($a, $b) {
            return strtotime($b['review']->created_at) - strtotime($a['review']->created_at);
        });

        $this->render('reviews/index', ['reviews' => $allReviews]);
    }

    public function show(): void
    {
        $this->requireAuth();

        $id = $_GET['id'] ?? null;
        $review = Review::find($id);

        if (!$review) {
            http_response_code(404);
            echo "Review not found";
            return;
        }

        $pr = $review->pullRequest();
        $repo = $pr->repository();

        if ($repo->user_id !== $this->currentUser->id) {
            http_response_code(403);
            echo "Access denied";
            return;
        }

        $comments = $review->comments();

        $this->render('reviews/show', [
            'review' => $review,
            'pr' => $pr,
            'repo' => $repo,
            'comments' => $comments
        ]);
    }

    public function trigger(): void
    {
        $this->requireAuth();

        $prId = $_POST['pull_request_id'] ?? null;

        if (!$prId) {
            $this->json(['error' => 'Pull request ID required'], 400);
            return;
        }

        $pr = PullRequest::find($prId);

        if (!$pr) {
            $this->json(['error' => 'Pull request not found'], 404);
            return;
        }

        $repo = $pr->repository();

        if ($repo->user_id !== $this->currentUser->id) {
            $this->json(['error' => 'Access denied'], 403);
            return;
        }

        // Queue review job
        $job = Job::createJob('review_pr', [
            'pull_request_id' => $pr->id
        ]);

        $this->json([
            'success' => true,
            'job_id' => $job->id,
            'message' => 'Review queued successfully'
        ]);
    }
}
