<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'layout'): string
    {
        $content = self::renderFile($view, $data);

        if ($layout === null) {
            return $content;
        }

        return self::renderFile($layout, array_merge($data, [
            'content' => $content,
        ]));
    }

    private static function renderFile(string $view, array $data): string
    {
        $viewPath = dirname(__DIR__) . '/app/Views/' . ltrim($view, '/') . '.php';

        if (!is_file($viewPath)) {
            throw new RuntimeException("View tidak ditemukan: {$viewPath}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        try {
            require $viewPath;
            return ob_get_clean() ?: '';
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
