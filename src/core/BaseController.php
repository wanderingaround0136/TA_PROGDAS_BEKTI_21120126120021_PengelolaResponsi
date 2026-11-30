<?php

declare(strict_types=1);

namespace Core;

abstract class BaseController
{
    /**
     * @param array<string, mixed> $data
     */
    protected function view(string $template, array $data = [], ?string $layout = 'layout'): void
    {
        $shared = [
            'csrfToken' => $this->csrfToken(),
            'isAsprak' => $this->isAsprak(),
            'flash' => $this->consumeFlash(),
        ];

        echo View::render($template, array_merge($shared, $data), $layout);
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

    protected function flash(string $type, string $message): void
    {
        $_SESSION['_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * @return array{type: string, message: string}|null
     */
    protected function consumeFlash(): ?array
    {
        $flash = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);

        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }

        return [
            'type' => (string) $flash['type'],
            'message' => (string) $flash['message'],
        ];
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    protected function verifyCsrfOrRedirect(string $redirectTo = '/'): void
    {
        $sessionToken = (string) ($_SESSION['_csrf_token'] ?? '');
        $submittedToken = (string) ($_POST['_csrf'] ?? '');

        if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
            $this->flash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
            $this->redirect($redirectTo);
        }
    }

    protected function isAsprak(): bool
    {
        return ($_SESSION['asprak_auth'] ?? false) === true;
    }

    protected function requireAsprak(): void
    {
        if ($this->isAsprak()) {
            return;
        }

        $this->flash('error', 'Silakan login sebagai Asprak terlebih dahulu.');
        $this->redirect('/asprak/login');
    }
}
