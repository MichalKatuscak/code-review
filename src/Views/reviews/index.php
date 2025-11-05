<?php ob_start(); ?>

<div class="container">
    <div class="page-header">
        <h1>Review History</h1>
    </div>

    <?php if (empty($reviews)): ?>
        <div class="empty-state">
            <p>No reviews yet. Add a repository and create a pull request to get started.</p>
            <a href="/repositories/create" class="btn btn-primary">Add Repository</a>
        </div>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Repository</th>
                    <th>Pull Request</th>
                    <th>Status</th>
                    <th>Comments</th>
                    <th>Started</th>
                    <th>Completed</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reviews as $item): ?>
                <tr>
                    <td>
                        <a href="/repositories/<?= $item['repo']->id ?>">
                            <?= htmlspecialchars($item['repo']->name) ?>
                        </a>
                    </td>
                    <td>
                        <strong>#<?= $item['pr']->pr_number ?></strong><br>
                        <small><?= htmlspecialchars($item['pr']->title) ?></small>
                    </td>
                    <td>
                        <span class="badge badge-<?= $item['review']->status === 'completed' ? 'success' : ($item['review']->status === 'failed' ? 'danger' : 'warning') ?>">
                            <?= htmlspecialchars($item['review']->status) ?>
                        </span>
                    </td>
                    <td><?= $item['review']->comments_count ?></td>
                    <td><?= $item['review']->started_at ? date('Y-m-d H:i', strtotime($item['review']->started_at)) : '-' ?></td>
                    <td><?= $item['review']->completed_at ? date('Y-m-d H:i', strtotime($item['review']->completed_at)) : '-' ?></td>
                    <td>
                        <a href="/reviews/<?= $item['review']->id ?>" class="btn btn-sm btn-secondary">View Details</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
$title = 'Review History - AutoReview AI';
require __DIR__ . '/../layout.php';
?>
