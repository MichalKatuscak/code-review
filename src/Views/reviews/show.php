<?php ob_start(); ?>

<div class="container">
    <div class="page-header">
        <h1>Review Details</h1>
        <a href="/repositories/<?= $repo->id ?>" class="btn btn-secondary">Back to Repository</a>
    </div>

    <div class="card">
        <h2>Pull Request Information</h2>
        <dl class="details-list">
            <dt>Repository:</dt>
            <dd><?= htmlspecialchars($repo->name) ?></dd>

            <dt>PR Number:</dt>
            <dd>#<?= $pr->pr_number ?></dd>

            <dt>Title:</dt>
            <dd><?= htmlspecialchars($pr->title) ?></dd>

            <dt>Author:</dt>
            <dd><?= htmlspecialchars($pr->author) ?></dd>

            <dt>Branches:</dt>
            <dd><?= htmlspecialchars($pr->head_branch) ?> → <?= htmlspecialchars($pr->base_branch) ?></dd>

            <dt>Status:</dt>
            <dd>
                <span class="badge badge-<?= $review->status === 'completed' ? 'success' : ($review->status === 'failed' ? 'danger' : 'warning') ?>">
                    <?= htmlspecialchars($review->status) ?>
                </span>
            </dd>

            <?php if ($review->started_at): ?>
            <dt>Started:</dt>
            <dd><?= date('Y-m-d H:i:s', strtotime($review->started_at)) ?></dd>
            <?php endif; ?>

            <?php if ($review->completed_at): ?>
            <dt>Completed:</dt>
            <dd><?= date('Y-m-d H:i:s', strtotime($review->completed_at)) ?></dd>
            <?php endif; ?>

            <?php if ($review->error_message): ?>
            <dt>Error:</dt>
            <dd class="error"><?= htmlspecialchars($review->error_message) ?></dd>
            <?php endif; ?>
        </dl>
    </div>

    <div class="section">
        <h2>Review Comments (<?= count($comments) ?>)</h2>

        <?php if (empty($comments)): ?>
            <p>No comments generated.</p>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
            <div class="comment-card severity-<?= htmlspecialchars($comment->severity) ?>">
                <div class="comment-header">
                    <span class="file-path"><?= htmlspecialchars($comment->file_path) ?></span>
                    <?php if ($comment->line_number): ?>
                        <span class="line-number">Line <?= $comment->line_number ?></span>
                    <?php endif; ?>
                    <span class="severity-badge badge-<?= $comment->severity === 'error' ? 'danger' : ($comment->severity === 'warning' ? 'warning' : 'info') ?>">
                        <?= htmlspecialchars($comment->severity) ?>
                    </span>
                    <?php if ($comment->posted_to_github): ?>
                        <span class="badge badge-success">Posted to GitHub</span>
                    <?php endif; ?>
                </div>
                <div class="comment-body">
                    <?= nl2br(htmlspecialchars($comment->comment)) ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($review->claude_output): ?>
    <div class="section">
        <h2>Claude Output</h2>
        <pre class="code-block"><?= htmlspecialchars($review->claude_output) ?></pre>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
$title = 'Review #' . $review->id . ' - AutoReview AI';
require __DIR__ . '/../layout.php';
?>
