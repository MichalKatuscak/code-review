<?php

namespace App\Services;

use App\Config\Config;
use App\Models\User;

class GitHubService
{
    private string $apiBase = 'https://api.github.com';
    private ?string $accessToken = null;

    public function __construct(?string $accessToken = null)
    {
        $this->accessToken = $accessToken;
    }

    public function getAuthorizationUrl(string $state, bool $forceConsent = false): string
    {
        $params = [
            'client_id' => Config::get('github.client_id'),
            'redirect_uri' => Config::get('github.redirect_uri'),
            'scope' => 'repo,user:email,write:repo_hook,read:org',
            'state' => $state
        ];

        // GitHub will automatically prompt for new permissions if scopes have changed
        // No need for 'prompt' parameter - just requesting different/additional scopes
        // will trigger re-authorization screen

        $queryString = http_build_query($params);

        return "https://github.com/login/oauth/authorize?$queryString";
    }

    public function getAccessToken(string $code): ?string
    {
        $ch = curl_init('https://github.com/login/oauth/access_token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'User-Agent: AutoReview-AI'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'client_id' => Config::get('github.client_id'),
            'client_secret' => Config::get('github.client_secret'),
            'code' => $code,
            'redirect_uri' => Config::get('github.redirect_uri')
        ]));

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            error_log("GitHub OAuth error: HTTP $httpCode - $response");
            return null;
        }

        $data = json_decode($response, true);

        if (isset($data['error'])) {
            error_log("GitHub OAuth error: " . $data['error_description'] ?? $data['error']);
            return null;
        }

        return $data['access_token'] ?? null;
    }

    public function getUser(): ?array
    {
        return $this->makeRequest('/user');
    }

    public function getUserRepositories(): array
    {
        // Get personal repos
        $personalRepos = $this->makeRequest('/user/repos?per_page=100&sort=updated&affiliation=owner,collaborator,organization_member') ?? [];

        return $personalRepos;
    }

    public function getUserOrganizations(): array
    {
        return $this->makeRequest('/user/orgs') ?? [];
    }

    public function getRepository(string $owner, string $repo): ?array
    {
        return $this->makeRequest("/repos/$owner/$repo");
    }

    public function getPullRequest(string $owner, string $repo, int $prNumber): ?array
    {
        return $this->makeRequest("/repos/$owner/$repo/pulls/$prNumber");
    }

    public function getPullRequestDiff(string $owner, string $repo, int $prNumber): ?string
    {
        $url = "$this->apiBase/repos/$owner/$repo/pulls/$prNumber";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken,
            'Accept: application/vnd.github.v3.diff',
            'User-Agent: AutoReview-AI'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode === 200 ? $response : null;
    }

    public function createReviewComment(string $owner, string $repo, int $prNumber, array $comment): ?array
    {
        $endpoint = "/repos/$owner/$repo/pulls/$prNumber/comments";
        return $this->makeRequest($endpoint, 'POST', $comment);
    }

    public function createIssueComment(string $owner, string $repo, int $prNumber, string $body): ?array
    {
        $endpoint = "/repos/$owner/$repo/issues/$prNumber/comments";
        return $this->makeRequest($endpoint, 'POST', ['body' => $body]);
    }

    public function createWebhook(string $owner, string $repo, string $webhookUrl): ?array
    {
        $endpoint = "/repos/$owner/$repo/hooks";

        $data = [
            'name' => 'web',
            'active' => true,
            'events' => ['pull_request', 'pull_request_review_comment'],
            'config' => [
                'url' => $webhookUrl,
                'content_type' => 'json',
                'secret' => Config::get('github.webhook_secret'),
                'insecure_ssl' => '0'
            ]
        ];

        return $this->makeRequest($endpoint, 'POST', $data);
    }

    public function deleteWebhook(string $owner, string $repo, int $hookId): bool
    {
        $endpoint = "/repos/$owner/$repo/hooks/$hookId";
        $this->makeRequest($endpoint, 'DELETE');
        return true;
    }

    public static function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $secret = Config::get('github.webhook_secret');
        $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $secret);
        return hash_equals($expectedSignature, $signature);
    }

    private function makeRequest(string $endpoint, string $method = 'GET', ?array $data = null, bool $useApiBase = true): mixed
    {
        $url = $useApiBase ? $this->apiBase . $endpoint : $endpoint;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        $headers = [
            'Accept: application/vnd.github.v3+json',
            'User-Agent: AutoReview-AI'
        ];

        if ($this->accessToken) {
            $headers[] = 'Authorization: Bearer ' . $this->accessToken;
        }

        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            $headers[] = 'Content-Type: application/json';
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return $response ? json_decode($response, true) : null;
        }

        return null;
    }
}
