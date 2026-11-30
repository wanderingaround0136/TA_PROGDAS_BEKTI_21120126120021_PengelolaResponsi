<?php

declare(strict_types=1);

namespace Core;

abstract class BaseController
{
    protected function view(string $template, array $data = [], ?string $layout = 'layout'): void
    {
        echo View::render($template, $data, $layout);
    }

    protected function json(mixed $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_THROW_ON_ERROR);
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }

    protected function postInput(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    protected function queryInput(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }
}
