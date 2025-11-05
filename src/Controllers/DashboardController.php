<?php

namespace App\Controllers;

use App\Models\Repository;
use App\Models\PullRequest;
use App\Models\Review;

class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();

        $repositories = Repository::where('user_id', $this->currentUser->id);

        // Get statistics
        $stats = [
            'total_repos' => count($repositories),
            'active_repos' => count(array_filter($repositories, fn($r) => $r->is_active)),
            'total_reviews' => 0,
            'pending_reviews' => 0
        ];

        foreach ($repositories as $repo) {
            foreach ($repo->pullRequests() as $pr) {
                foreach ($pr->reviews() as $review) {
                    $stats['total_reviews']++;
                    if ($review->status === 'pending' || $review->status === 'in_progress') {
                        $stats['pending_reviews']++;
                    }
                }
            }
        }

        // Get recent activity
        $recentReviews = [];
        foreach ($repositories as $repo) {
            foreach ($repo->pullRequests() as $pr) {
                $review = $pr->latestReview();
                if ($review) {
                    $recentReviews[] = [
                        'review' => $review,
                        'pr' => $pr,
                        'repo' => $repo
                    ];
                }
            }
        }

        // Sort by creation date
        usort($recentReviews, function($a, $b) {
            return strtotime($b['review']->created_at) - strtotime($a['review']->created_at);
        });

        $recentReviews = array_slice($recentReviews, 0, 10);

        $this->render('dashboard/index', [
            'repositories' => $repositories,
            'stats' => $stats,
            'recentReviews' => $recentReviews
        ]);
    }
}
