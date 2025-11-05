<?php

namespace App\Controllers;

use App\Models\Repository;
use App\Services\GitHubService;

class RepositoryController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();

        $repositories = Repository::where('user_id', $this->currentUser->id);

        if ($this->isApiRequest()) {
            $this->json($repositories);
        } else {
            $this->render('repositories/index', ['repositories' => $repositories]);
        }
    }

    public function create(): void
    {
        $this->requireAuth();

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            // Fetch user's GitHub repositories
            $github = new GitHubService($this->currentUser->getDecryptedAccessToken());
            $githubRepos = $github->getUserRepositories();

            // Filter out already added repos
            $existingRepoIds = array_map(
                fn($r) => $r->github_repo_id,
                Repository::where('user_id', $this->currentUser->id)
            );

            $availableRepos = array_filter(
                $githubRepos,
                fn($r) => !in_array($r['id'], $existingRepoIds)
            );

            $this->render('repositories/create', ['githubRepos' => $availableRepos]);
            return;
        }

        // POST - Add repository
        $githubRepoId = $_POST['github_repo_id'] ?? null;

        if (!$githubRepoId) {
            $this->json(['error' => 'Repository ID required'], 400);
            return;
        }

        $github = new GitHubService($this->currentUser->getDecryptedAccessToken());
        $githubRepos = $github->getUserRepositories();
        $githubRepo = array_filter($githubRepos, fn($r) => $r['id'] == $githubRepoId);
        $githubRepo = reset($githubRepo);

        if (!$githubRepo) {
            $this->json(['error' => 'Repository not found'], 404);
            return;
        }

        $repo = new Repository([
            'user_id' => $this->currentUser->id,
            'github_repo_id' => $githubRepo['id'],
            'name' => $githubRepo['name'],
            'full_name' => $githubRepo['full_name'],
            'is_private' => $githubRepo['private'],
            'is_active' => true
        ]);
        $repo->save();

        // Create webhook
        try {
            $webhookUrl = \App\Config\Config::get('app.url') . '/webhook/github';
            $webhook = $github->createWebhook(
                $githubRepo['owner']['login'],
                $githubRepo['name'],
                $webhookUrl
            );

            if ($webhook) {
                $repo->webhook_id = $webhook['id'];
                $repo->save();
            }
        } catch (\Exception $e) {
            error_log("Failed to create webhook: " . $e->getMessage());
        }

        $this->redirect('/repositories/' . $repo->id);
    }

    public function show(): void
    {
        $this->requireAuth();

        $id = $_GET['id'] ?? null;
        $repo = Repository::find($id);

        if (!$repo || $repo->user_id !== $this->currentUser->id) {
            http_response_code(404);
            echo "Repository not found";
            return;
        }

        $pullRequests = $repo->pullRequests();

        $this->render('repositories/show', [
            'repository' => $repo,
            'pullRequests' => $pullRequests
        ]);
    }

    public function update(): void
    {
        $this->requireAuth();

        $id = $_POST['id'] ?? null;
        $repo = Repository::find($id);

        if (!$repo || $repo->user_id !== $this->currentUser->id) {
            $this->json(['error' => 'Repository not found'], 404);
            return;
        }

        if (isset($_POST['is_active'])) {
            $repo->is_active = (bool)$_POST['is_active'];
        }

        if (isset($_POST['target_branches'])) {
            $repo->target_branches = $_POST['target_branches'];
        }

        if (isset($_POST['review_detail_level'])) {
            $repo->review_detail_level = $_POST['review_detail_level'];
        }

        if (isset($_POST['custom_instructions'])) {
            $repo->custom_instructions = $_POST['custom_instructions'];
        }

        $repo->save();

        $this->json(['success' => true, 'repository' => $repo->toArray()]);
    }

    public function delete(): void
    {
        $this->requireAuth();

        $id = $_POST['id'] ?? null;
        $repo = Repository::find($id);

        if (!$repo || $repo->user_id !== $this->currentUser->id) {
            $this->json(['error' => 'Repository not found'], 404);
            return;
        }

        // Delete webhook
        if ($repo->webhook_id) {
            try {
                $github = new GitHubService($this->currentUser->getDecryptedAccessToken());
                [$owner, $name] = explode('/', $repo->full_name);
                $github->deleteWebhook($owner, $name, $repo->webhook_id);
            } catch (\Exception $e) {
                error_log("Failed to delete webhook: " . $e->getMessage());
            }
        }

        $repo->delete();

        $this->json(['success' => true]);
    }
}
