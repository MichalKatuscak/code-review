<?php ob_start(); ?>

<div class="container">
    <div class="page-header">
        <h1>Dashboard</h1>
        <a href="/repositories/create" class="btn btn-primary">Add Repository</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?= $stats['total_repos'] ?></div>
            <div class="stat-label">Total Repositories</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= $stats['active_repos'] ?></div>
            <div class="stat-label">Active Repositories</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= $stats['total_reviews'] ?></div>
            <div class="stat-label">Total Reviews</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= $stats['pending_reviews'] ?></div>
            <div class="stat-label">Pending Reviews</div>
        </div>
    </div>

    <div class="section">
        <h2>Your Repositories</h2>
        <?php if (empty($repositories)): ?>
            <div class="empty-state">
                <p>No repositories connected yet.</p>
                <a href="/repositories/create" class="btn btn-primary">Add Your First Repository</a>
            </div>
        <?php else: ?>
            <div class="repo-grid">
                <?php foreach ($repositories as $repo): ?>
                <div class="repo-card">
                    <h3><?= htmlspecialchars($repo->name) ?></h3>
                    <p class="repo-fullname"><?= htmlspecialchars($repo->full_name) ?></p>
                    <div class="repo-meta">
                        <span class="badge <?= $repo->is_active ? 'badge-success' : 'badge-secondary' ?>">
                            <?= $repo->is_active ? 'Active' : 'Inactive' ?>
                        </span>
                        <span class="badge <?= $repo->is_private ? 'badge-warning' : 'badge-info' ?>">
                            <?= $repo->is_private ? 'Private' : 'Public' ?>
                        </span>
                    </div>
                    <a href="/repositories/<?= $repo->id ?>" class="btn btn-sm btn-secondary">View Details</a>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="section">
        <h2>Recent Reviews</h2>
        <?php if (empty($recentReviews)): ?>
            <p>No reviews yet.</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Repository</th>
                        <th>Pull Request</th>
                        <th>Status</th>
                        <th>Comments</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentReviews as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['repo']->name) ?></td>
                        <td>
                            <a href="/reviews/<?= $item['review']->id ?>">
                                #<?= $item['pr']->pr_number ?> - <?= htmlspecialchars($item['pr']->title) ?>
                            </a>
                        </td>
                        <td>
                            <span class="badge badge-<?= $item['review']->status === 'completed' ? 'success' : ($item['review']->status === 'failed' ? 'danger' : 'warning') ?>">
                                <?= htmlspecialchars($item['review']->status) ?>
                            </span>
                        </td>
                        <td><?= $item['review']->comments_count ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($item['review']->created_at)) ?></td>
                        <td>
                            <a href="/reviews/<?= $item['review']->id ?>" class="btn btn-sm btn-secondary">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="section">
        <h2>Settings</h2>
        <div class="settings-card">
            <h3>GitHub Connection</h3>
            <p>Need to add organization access or update permissions? Reconnect your GitHub account to authorize additional scopes.</p>
            <form method="POST" action="/auth/reauthorize" style="display: inline;">
                <button type="submit" class="btn btn-secondary">Reconnect GitHub Account</button>
            </form>
            <p style="margin-top: 1rem; font-size: 0.875rem; color: var(--secondary);">
                This will redirect you to GitHub to re-authorize the application with updated permissions.
            </p>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$title = 'Dashboard - AutoReview AI';
require __DIR__ . '/../layout.php';
?>
