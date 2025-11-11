<?php

namespace App\Controllers;

use App\Config\Config;
use App\Models\User;
use App\Services\AuthService;
use App\Services\GitHubService;

class AuthController extends Controller
{
    public function login(): void
    {
        if (AuthService::getCurrentUser()) {
            $this->redirect('/dashboard');
            return;
        }

        $this->render('auth/login');
    }

    public function githubAuth(): void
    {
        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state'] = $state;

        $github = new GitHubService();
        $authUrl = $github->getAuthorizationUrl($state);

        $this->redirect($authUrl);
    }

    public function reauthorize(): void
    {
        // Must be logged in to reauthorize
        $user = AuthService::getCurrentUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state'] = $state;
        $_SESSION['reauthorizing'] = true; // Flag to track re-authorization

        $github = new GitHubService();
        $authUrl = $github->getAuthorizationUrl($state, true); // Force consent

        $this->redirect($authUrl);
    }

    public function githubCallback(): void
    {
        error_log("=== GitHub Callback Started ===");

        $code = $_GET['code'] ?? null;
        $state = $_GET['state'] ?? null;

        error_log("Code: " . ($code ? 'present' : 'missing'));
        error_log("State: " . ($state ?? 'null'));
        error_log("Session state: " . ($_SESSION['oauth_state'] ?? 'null'));

        if (!$code || !$state || $state !== ($_SESSION['oauth_state'] ?? '')) {
            error_log("OAuth state validation failed");
            $this->json(['error' => 'Invalid OAuth state'], 400);
            return;
        }

        unset($_SESSION['oauth_state']);

        try {
            error_log("Getting access token...");
            $github = new GitHubService();
            $accessToken = $github->getAccessToken($code);

            if (!$accessToken) {
                error_log("Failed to get access token");
                $this->json(['error' => 'Failed to get access token'], 400);
                return;
            }

            error_log("Access token received, getting user info...");
            $github = new GitHubService($accessToken);
            $githubUser = $github->getUser();

            if (!$githubUser) {
                error_log("Failed to get user info");
                $this->json(['error' => 'Failed to get user info'], 400);
                return;
            }

            error_log("GitHub user: " . $githubUser['login'] . " (ID: " . $githubUser['id'] . ")");

            // Find or create user
            $user = User::findByGithubId($githubUser['id']);

            if (!$user) {
                error_log("Creating new user...");
                $user = new User([
                    'github_id' => $githubUser['id'],
                    'username' => $githubUser['login'],
                    'email' => $githubUser['email'] ?? null,
                    'avatar_url' => $githubUser['avatar_url'] ?? null
                ]);
            } else {
                error_log("User already exists, updating...");
            }

            $user->setAccessToken($accessToken);
            $user->username = $githubUser['login'];
            $user->email = $githubUser['email'] ?? null;
            $user->avatar_url = $githubUser['avatar_url'] ?? null;
            $user->save();

            error_log("User saved with ID: " . $user->id);

            // Create session
            $sessionId = AuthService::createSession($user);
            setcookie('session_id', $sessionId, time() + Config::get('session.lifetime', 7200), '/', '', false, true);

            $this->redirect('/dashboard');
        } catch (\Exception $e) {
            error_log("GitHub OAuth error: " . $e->getMessage());
            $this->json(['error' => 'Authentication failed'], 500);
        }
    }

    public function logout(): void
    {
        if (isset($_COOKIE['session_id'])) {
            AuthService::deleteSession($_COOKIE['session_id']);
            setcookie('session_id', '', time() - 3600, '/', '', false, true);
        }

        session_destroy();
        $this->redirect('/');
    }
}
