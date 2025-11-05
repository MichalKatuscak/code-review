<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Router;

$router = new Router();
$router->get('/', 'TestController', 'index');
$router->get('/login', 'TestController', 'login');

echo "Testing router...\n";

// Simulate request
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/login';

try {
    $router->dispatch('GET', '/login');
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
