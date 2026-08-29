<?php

namespace App\Core;

class Router
{
    private array $routes = [];
    private string $basePath;

    public function __construct(string $basePath = '')
    {
        $this->basePath = rtrim($basePath, '/');
    }

    /**
     * Register a GET route.
     */
    public function get(string $uri, string $handler, array $middleware = []): void
    {
        $this->add('GET', $uri, $handler, $middleware);
    }

    /**
     * Register a POST route.
     */
    public function post(string $uri, string $handler, array $middleware = []): void
    {
        $this->add('POST', $uri, $handler, $middleware);
    }

    private function add(string $method, string $uri, string $handler, array $middleware): void
    {
        $this->routes[] = [
            'method' => $method,
            'uri' => $uri,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    /**
     * Dispatch the current request to the matching route.
     */
    public function dispatch(string $requestUri, string $requestMethod): void
    {
        $path = parse_url($requestUri, PHP_URL_PATH) ?? '/';
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '/';
        }

        // Strip base path prefix if present
        if ($this->basePath !== '' && strpos($path, $this->basePath) === 0) {
            $path = substr($path, strlen($this->basePath));
            if ($path === '') {
                $path = '/';
            }
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }

            $pattern = $this->buildPattern($route['uri']);
            if (preg_match($pattern, $path, $matches)) {
                // Run middleware
                foreach ($route['middleware'] as $mw) {
                    $middlewareClass = 'App\\Middleware\\' . $mw;
                    if (class_exists($middlewareClass)) {
                        $instance = new $middlewareClass();
                        $instance->handle();
                    }
                }

                // Extract named params
                $params = [];
                foreach ($matches as $key => $value) {
                    if (!is_int($key)) {
                        $params[$key] = $value;
                    }
                }

                [$controller, $method] = explode('@', $route['handler']);
                $controllerClass = 'App\\Controllers\\' . $controller;
                $controllerInstance = new $controllerClass();
                $controllerInstance->$method(...array_values($params));
                return;
            }
        }

        http_response_code(404);
        echo '404 Not Found';
    }

    private function buildPattern(string $uri): string
    {
        $uri = rtrim($uri, '/');
        if ($uri === '') {
            $uri = '/';
        }
        // Convert {param} to named capture groups
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $uri);
        return '#^' . $pattern . '$#';
    }
}