<?php

declare(strict_types=1);

namespace Core;

class Router
{
    /** @var array<int, array{method: string, path: string, handler: array{0: class-string, 1: string}}> */
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, array $handler): void
    {
        $this->routes[] = [
            'method'  => strtoupper($method),
            'path'    => $this->normalizePath($path),
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $rawUri): void
    {
        $method = strtoupper($method);
        $path   = parse_url($rawUri, PHP_URL_PATH) ?: '/';
        $path   = $this->normalizePath($path);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $pattern = $this->compilePattern($route['path']);

            if (preg_match($pattern, $path, $matches) === 1) {
                array_shift($matches); // Buang full match, sisakan parameter tangkapan saja
                [$controllerClass, $action] = $route['handler'];

                $controller = new $controllerClass();
                $controller->$action(...$matches);
                return;
            }
        }

        http_response_code(404);
        echo '404 Not Found';
    }

    private function normalizePath(string $path): string
    {
        $trimmed = trim($path, '/');
        return $trimmed === '' ? '/' : '/' . $trimmed;
    }

    private function compilePattern(string $routePath): string
    {
        $regex = preg_replace('/\{[a-zA-Z_][a-zA-Z0-9_]*\}/', '([^/]+)', $routePath);
        return '#^' . $regex . '$#';
    }
}