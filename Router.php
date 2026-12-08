<?php

declare(strict_types=1);

class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$this->normalizePath($path)] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST'][$this->normalizePath($path)] = $handler;
    }

    public function dispatch(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $requestPath = is_string($requestPath) ? $requestPath : '/';

        $scriptPath = parse_url($_SERVER['SCRIPT_NAME'] ?? '', PHP_URL_PATH);
        $basePath = is_string($scriptPath) ? dirname($scriptPath) : '/';

        if ($basePath !== '/' && $basePath !== '.') {
            if ($requestPath === $basePath) {
                $requestPath = '/';
            } elseif (str_starts_with($requestPath, $basePath . '/')) {
                $requestPath = substr($requestPath, strlen($basePath));
            }
        }

        $requestPath = $this->normalizePath($requestPath);
        $handler = $this->routes[$method][$requestPath] ?? null;

        if ($handler === null) {
            http_response_code(404);
            echo '404 Not Found';
            return;
        }

        $response = $handler();
        if (is_string($response)) {
            echo $response;
        }
    }

    private function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : $path;
    }
}
