<?php ob_start(); ?>

<div class="container">
    <div class="page-header">
        <h1><?= htmlspecialchars($repository->name) ?></h1>
        <div>
            <button onclick="deleteRepository()" class="btn btn-danger">Delete Repository</button>
        </div>
    </div>

    <div class="card">
        <h2>Repository Settings</h2>
        <form id="settingsForm" onsubmit="updateRepository(event)">
            <input type="hidden" name="id" value="<?= $repository->id ?>">

            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_active" value="1" <?= $repository->is_active ? 'checked' : '' ?>>
                    Active (automatically review new PRs)
                </label>
            </div>

            <div class="form-group">
                <label for="target_branches">Target Branches (comma-separated)</label>
                <input type="text" name="target_branches" id="target_branches" class="form-control"
                       value="<?= htmlspecialchars($repository->target_branches ?? 'main,master,develop') ?>">
                <small>Only PRs targeting these branches will be reviewed</small>
            </div>

            <div class="form-group">
                <label for="review_detail_level">Review Detail Level</label>
                <select name="review_detail_level" id="review_detail_level" class="form-control">
                    <option value="low" <?= ($repository->review_detail_level ?? 'medium') === 'low' ? 'selected' : '' ?>>Low (Critical issues only)</option>
                    <option value="medium" <?= ($repository->review_detail_level ?? 'medium') === 'medium' ? 'selected' : '' ?>>Medium (Balanced)</option>
                    <option value="high" <?= ($repository->review_detail_level ?? 'medium') === 'high' ? 'selected' : '' ?>>High (Detailed analysis)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="custom_instructions">Custom Instructions for Claude</label>
                <textarea name="custom_instructions" id="custom_instructions" class="form-control" rows="5"><?= htmlspecialchars($repository->custom_instructions ?? '') ?></textarea>
                <small>Optional: Provide specific guidelines for reviewing this repository</small>
            </div>

            <button type="submit" class="btn btn-primary">Save Settings</button>
        </form>
    </div>

    <div class="section">
        <h2>Pull Requests</h2>
        <?php if (empty($pullRequests)): ?>
            <p>No pull requests reviewed yet.</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>PR #</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Branches</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pullRequests as $pr): ?>
                    <tr>
                        <td>#<?= $pr->pr_number ?></td>
                        <td><?= htmlspecialchars($pr->title) ?></td>
                        <td><?= htmlspecialchars($pr->author) ?></td>
                        <td><?= htmlspecialchars($pr->head_branch) ?> → <?= htmlspecialchars($pr->base_branch) ?></td>
                        <td>
                            <span class="badge badge-<?= $pr->status === 'completed' ? 'success' : ($pr->status === 'failed' ? 'danger' : 'warning') ?>">
                                <?= htmlspecialchars($pr->status) ?>
                            </span>
                        </td>
                        <td>
                            <button onclick="triggerReview(<?= $pr->id ?>)" class="btn btn-sm btn-secondary">Re-run Review</button>
                            <?php if ($review = $pr->latestReview()): ?>
                                <a href="/reviews/<?= $review->id ?>" class="btn btn-sm btn-info">View Review</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
async function updateRepository(event) {
    event.preventDefault();
    const formData = new FormData(event.target);

    try {
        const response = await fetch('/repositories/<?= $repository->id ?>/update', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (data.success) {
            alert('Settings updated successfully');
        } else {
            alert('Error: ' + (data.error || 'Unknown error'));
        }
    } catch (error) {
        alert('Error updating repository: ' + error.message);
    }
}

async function deleteRepository() {
    if (!confirm('Are you sure you want to delete this repository? This will also delete all associated reviews.')) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('id', <?= $repository->id ?>);

        const response = await fetch('/repositories/<?= $repository->id ?>/delete', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (data.success) {
            window.location.href = '/repositories';
        } else {
            alert('Error: ' + (data.error || 'Unknown error'));
        }
    } catch (error) {
        alert('Error deleting repository: ' + error.message);
    }
}

async function triggerReview(prId) {
    try {
        const formData = new FormData();
        formData.append('pull_request_id', prId);

        const response = await fetch('/reviews/trigger', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (data.success) {
            alert('Review queued successfully. Refresh the page in a few moments to see the results.');
        } else {
            alert('Error: ' + (data.error || 'Unknown error'));
        }
    } catch (error) {
        alert('Error triggering review: ' + error.message);
    }
}
</script>

<?php
$content = ob_get_clean();
$title = htmlspecialchars($repository->name) . ' - AutoReview AI';
require __DIR__ . '/../layout.php';
?>
