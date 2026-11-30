<?php

declare(strict_types=1);

namespace Core;

class Autoloader
{
    public static function register(string $basePath): void
    {
        $basePath = rtrim($basePath, DIRECTORY_SEPARATOR);

        $prefixes = [
            'App\\'  => $basePath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR,
            'Core\\' => $basePath . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR,
        ];

        spl_autoload_register(static function (string $className) use ($prefixes): void {
            foreach ($prefixes as $prefix => $baseDir) {
                if (!str_starts_with($className, $prefix)) {
                    continue;
                }

                $relativeClass = substr($className, strlen($prefix));
                $file = $baseDir
                    . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass)
                    . '.php';

                if (is_file($file)) {
                    require_once $file;
                }

                return;
            }
        });
    }
}
