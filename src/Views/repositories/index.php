<?php ob_start(); ?>

<div class="container">
    <div class="page-header">
        <h1>Repositories</h1>
        <a href="/repositories/create" class="btn btn-primary">Add Repository</a>
    </div>

    <?php if (empty($repositories)): ?>
        <div class="empty-state">
            <p>No repositories connected yet.</p>
            <a href="/repositories/create" class="btn btn-primary">Add Your First Repository</a>
        </div>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Visibility</th>
                    <th>Target Branches</th>
                    <th>Review Level</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($repositories as $repo): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($repo->name) ?></strong><br>
                        <small><?= htmlspecialchars($repo->full_name) ?></small>
                    </td>
                    <td>
                        <span class="badge <?= $repo->is_active ? 'badge-success' : 'badge-secondary' ?>">
                            <?= $repo->is_active ? 'Active' : 'Inactive' ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= $repo->is_private ? 'badge-warning' : 'badge-info' ?>">
                            <?= $repo->is_private ? 'Private' : 'Public' ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($repo->target_branches ?? 'main,master,develop') ?></td>
                    <td><?= htmlspecialchars($repo->review_detail_level ?? 'medium') ?></td>
                    <td>
                        <a href="/repositories/<?= $repo->id ?>" class="btn btn-sm btn-secondary">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
$title = 'Repositories - AutoReview AI';
require __DIR__ . '/../layout.php';
?>
