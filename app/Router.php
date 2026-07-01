<?php

namespace App;

class Router
{
    private array $routes = [];

    public function add(string $method, string $path, string $handler): void
    {
        // Normalize path
        $path = '/' . trim($path, '/');
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler
        ];
    }

    public function get(string $path, string $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, string $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function dispatch(string $url, string $method): void
    {
        $url = '/' . trim($url, '/');
        $method = strtoupper($method);

        // Security check for POST requests: validate CSRF token
        if ($method === 'POST') {
            if (!$this->validateCsrf()) {
                write_log('WARNING', 'CSRF validation failed for ' . $url);
                http_response_code(403);
                die("CSRF Token validation failed. Please refresh the page and try again.");
            }
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            // Convert route definition path to regex: e.g. /jobs/{id} => /jobs/(?P<id>[a-zA-Z0-9_-]+)
            $pattern = preg_replace('/\{([a-zA-Z0-9_-]+)\}/', '(?P<$1>[a-zA-Z0-9_-]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $url, $matches)) {
                // Filter matches to get only named params
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                
                // Explode handler (e.g. AuthController@login)
                list($controllerName, $actionName) = explode('@', $route['handler']);
                $fullControllerClass = "App\\Controllers\\" . $controllerName;

                if (class_exists($fullControllerClass)) {
                    $controller = new $fullControllerClass();
                    if (method_exists($controller, $actionName)) {
                        // Call action with parameter array
                        call_user_func_array([$controller, $actionName], $params);
                        return;
                    } else {
                        die("Method $actionName does not exist on controller $controllerName");
                    }
                } else {
                    die("Controller class $fullControllerClass not found");
                }
            }
        }

        // Route not found
        write_log('INFO', "404 Not Found: $method $url");
        http_response_code(404);
        
        // Render 404 view if available, or print simple error
        $controller = new \App\Controllers\BaseController();
        $controller->render('errors/404', ['title' => 'Page Not Found']);
    }

    private function validateCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!$token || !isset($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
}
