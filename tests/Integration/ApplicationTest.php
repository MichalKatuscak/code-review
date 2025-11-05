<?php

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Config\Database;
use App\Models\User;
use App\Models\Repository;
use App\Models\PullRequest;
use App\Models\Review;
use App\Models\Job;

class ApplicationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = Database::getInstance();

        // Clean all tables before each test
        $db->exec('DELETE FROM review_comments');
        $db->exec('DELETE FROM reviews');
        $db->exec('DELETE FROM pull_requests');
        $db->exec('DELETE FROM repositories');
        $db->exec('DELETE FROM users');
        $db->exec('DELETE FROM jobs');
        $db->exec('DELETE FROM sessions');
        $db->exec('DELETE FROM webhook_logs');
    }

    public function testCompleteWorkflow(): void
    {
        // 1. Create user
        $user = new User([
            'github_id' => 100001,
            'username' => 'testuser',
            'email' => 'test@example.com'
        ]);
        $user->setAccessToken('test_access_token');
        $this->assertTrue($user->save());

        // 2. Create repository
        $repo = new Repository([
            'user_id' => $user->id,
            'github_repo_id' => 200001,
            'name' => 'test-repo',
            'full_name' => 'testuser/test-repo',
            'is_private' => false,
            'is_active' => true,
            'target_branches' => 'main,develop',
            'review_detail_level' => 'medium'
        ]);
        $this->assertTrue($repo->save());

        // 3. Create pull request
        $pr = new PullRequest([
            'repository_id' => $repo->id,
            'github_pr_id' => 300001,
            'pr_number' => 1,
            'title' => 'Add new feature',
            'author' => 'contributor',
            'base_branch' => 'main',
            'head_branch' => 'feature/new-feature',
            'status' => 'pending'
        ]);
        $this->assertTrue($pr->save());

        // 4. Create review
        $review = new Review([
            'pull_request_id' => $pr->id,
            'status' => 'pending'
        ]);
        $this->assertTrue($review->save());

        // 5. Create job
        $job = Job::createJob('review_pr', [
            'pull_request_id' => $pr->id
        ]);
        $this->assertNotNull($job->id);
        $this->assertEquals('pending', $job->status);

        // 6. Test relationships
        $userRepos = $user->repositories();
        $this->assertCount(1, $userRepos);

        $repoPrs = $repo->pullRequests();
        $this->assertCount(1, $repoPrs);

        $prReviews = $pr->reviews();
        $this->assertCount(1, $prReviews);

        // 7. Test branch filtering
        $this->assertTrue($repo->shouldReviewBranch('main'));
        $this->assertTrue($repo->shouldReviewBranch('develop'));
        $this->assertFalse($repo->shouldReviewBranch('feature'));
    }

    public function testJobQueueFunctionality(): void
    {
        // Create multiple jobs
        $job1 = Job::createJob('test_job_1', ['data' => 'test1']);
        $job2 = Job::createJob('test_job_2', ['data' => 'test2']);

        $this->assertNotNull($job1->id);
        $this->assertNotNull($job2->id);

        // Get next pending job
        $nextJob = Job::getNextPendingJob();
        $this->assertNotNull($nextJob, 'Should find a pending job');
        $this->assertEquals('pending', $nextJob->status);

        // Mark as processing
        $nextJob->markAsProcessing();
        $this->assertEquals('processing', $nextJob->status);
        $this->assertEquals(1, $nextJob->attempts);

        // Mark as completed
        $nextJob->markAsCompleted();
        $this->assertEquals('completed', $nextJob->status);

        // Should still have one pending job
        $anotherJob = Job::getNextPendingJob();
        $this->assertNotNull($anotherJob, 'Should find another pending job');
        $this->assertEquals('pending', $anotherJob->status);
    }

    public function testJobRetryLogic(): void
    {
        $job = Job::createJob('retry_test', ['test' => 'data'], 3);

        // First failure
        $job->markAsProcessing();
        $job->markAsFailed('First error');
        $this->assertEquals('pending', $job->status); // Should retry
        $this->assertEquals(1, $job->attempts);

        // Second failure
        $job->markAsProcessing();
        $job->markAsFailed('Second error');
        $this->assertEquals('pending', $job->status); // Should retry
        $this->assertEquals(2, $job->attempts);

        // Third failure (max attempts reached)
        $job->markAsProcessing();
        $job->markAsFailed('Third error');
        $this->assertEquals('failed', $job->status); // Should be failed
        $this->assertEquals(3, $job->attempts);
    }
}
