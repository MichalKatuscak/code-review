<?php ob_start(); ?>

<div class="container">
    <div class="page-header">
        <h1>Add Repository</h1>
    </div>

    <div class="card">
        <form method="POST" action="/repositories/create">
            <div class="form-group">
                <label for="github_repo_id">Select Repository</label>
                <select name="github_repo_id" id="github_repo_id" class="form-control" required>
                    <option value="">-- Select a repository --</option>
                    <?php foreach ($githubRepos as $repo): ?>
                    <option value="<?= $repo['id'] ?>">
                        <?= htmlspecialchars($repo['full_name']) ?>
                        <?= $repo['private'] ? '🔒' : '🌐' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Add Repository</button>
                <a href="/repositories" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

    <?php if (!empty($githubRepos)): ?>
    <div class="info-box">
        <h3>What happens when you add a repository?</h3>
        <ul>
            <li>A webhook will be created to listen for pull request events</li>
            <li>AutoReview AI will automatically review new pull requests</li>
            <li>You can customize review settings after adding the repository</li>
        </ul>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
$title = 'Add Repository - AutoReview AI';
require __DIR__ . '/../layout.php';
?>
