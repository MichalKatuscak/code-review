<?php

namespace App;

class Router
{
    private array $routes = [];

    public function get(string $path, string $controller, string $method): void
    {
        $this->addRoute('GET', $path, $controller, $method);
    }

    public function post(string $path, string $controller, string $method): void
    {
        $this->addRoute('POST', $path, $controller, $method);
    }

    private function addRoute(string $httpMethod, string $path, string $controller, string $method): void
    {
        $this->routes[] = [
            'method' => $httpMethod,
            'path' => $path,
            'controller' => $controller,
            'action' => $method
        ];
    }

    public function dispatch(string $requestMethod, string $requestUri): void
    {
        // Remove query string
        $requestUri = strtok($requestUri, '?');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }

            // Convert route path to regex pattern
            $pattern = preg_replace('/\{[^\}]+\}/', '([^/]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $requestUri, $matches)) {
                array_shift($matches); // Remove full match

                $controllerClass = $route['controller'];
                $action = $route['action'];

                if (!class_exists($controllerClass)) {
                    http_response_code(500);
                    echo "Controller not found: $controllerClass";
                    return;
                }

                $controller = new $controllerClass();

                if (!method_exists($controller, $action)) {
                    http_response_code(500);
                    echo "Method not found: $action";
                    return;
                }

                // Extract named parameters from URL
                if (!empty($matches)) {
                    preg_match_all('/\{([^\}]+)\}/', $route['path'], $paramNames);
                    foreach ($paramNames[1] as $index => $name) {
                        $_GET[$name] = $matches[$index];
                    }
                }

                $controller->$action();
                return;
            }
        }

        // 404 Not Found
        http_response_code(404);
        echo "404 - Page not found";
    }
}
