<?php

namespace App\Controllers;

use App\Services\AuthService;
use App\Models\User;

abstract class Controller
{
    protected ?User $currentUser = null;

    public function __construct()
    {
        $this->currentUser = AuthService::getCurrentUser();
    }

    protected function render(string $view, array $data = []): void
    {
        $data['currentUser'] = $this->currentUser;
        $viewPath = __DIR__ . '/../Views/' . $view . '.php';

        if (!file_exists($viewPath)) {
            http_response_code(404);
            echo "View not found: $view";
            return;
        }

        extract($data);
        require $viewPath;
    }

    protected function json($data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    protected function redirect(string $url): void
    {
        header("Location: $url");
        exit;
    }

    protected function requireAuth(): void
    {
        if (!$this->currentUser) {
            if ($this->isApiRequest()) {
                $this->json(['error' => 'Unauthorized'], 401);
            } else {
                $this->redirect('/login');
            }
            exit;
        }
    }

    protected function isApiRequest(): bool
    {
        return isset($_SERVER['HTTP_ACCEPT']) &&
               strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
    }
}
