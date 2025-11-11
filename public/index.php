<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Config;
use App\Config\Database;
use App\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\RepositoryController;
use App\Controllers\ReviewController;
use App\Controllers\WebhookController;

// Start session
session_start();

// Load configuration
Config::load();

// Initialize database
Database::getInstance();

// Create router
$router = new Router();

// Public routes
$router->get('/', AuthController::class, 'login');
$router->get('/login', AuthController::class, 'login');
$router->get('/auth/github', AuthController::class, 'githubAuth');
$router->get('/auth/github/callback', AuthController::class, 'githubCallback');
$router->post('/auth/reauthorize', AuthController::class, 'reauthorize');
$router->get('/logout', AuthController::class, 'logout');

// Webhook routes
$router->post('/webhook/github', WebhookController::class, 'github');

// Protected routes
$router->get('/dashboard', DashboardController::class, 'index');

$router->get('/repositories', RepositoryController::class, 'index');
$router->get('/repositories/create', RepositoryController::class, 'create');
$router->post('/repositories/create', RepositoryController::class, 'create');
$router->get('/repositories/{id}', RepositoryController::class, 'show');
$router->post('/repositories/{id}/update', RepositoryController::class, 'update');
$router->post('/repositories/{id}/delete', RepositoryController::class, 'delete');

$router->get('/reviews', ReviewController::class, 'index');
$router->get('/reviews/{id}', ReviewController::class, 'show');
$router->post('/reviews/trigger', ReviewController::class, 'trigger');

// Dispatch
$requestMethod = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];

$router->dispatch($requestMethod, $requestUri);
