<?php

declare(strict_types=1);

namespace Core;

abstract class BaseModel
{
    protected string $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?? dirname(__DIR__) . '/storage';
    }

    abstract public function tableName(): string;

    /**
     * Kembalikan array pesan error validasi (kosong jika valid).
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    abstract public function validate(array $data): array;

    protected function storagePath(): string
    {
        return rtrim($this->storageDir, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . $this->tableName()
            . '.json';
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function all(): array
    {
        $path = $this->storagePath();
        if (!is_file($path)) {
            return [];
        }

        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            return [];
        }

        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string|int $id): ?array
    {
        $rows = $this->all();
        return $rows[$id] ?? null;
    }

    /**
     * @param array<string, mixed> $record
     */
    protected function saveRecord(string|int $id, array $record): void
    {
        $rows = $this->all();
        $rows[$id] = $record;
        $this->saveAll($rows);
    }

    protected function deleteRecord(string|int $id): void
    {
        $rows = $this->all();
        unset($rows[$id]);
        $this->saveAll($rows);
    }

    /**
     * @param array<int|string, array<string, mixed>> $rows
     */
    protected function saveAll(array $rows): void
    {
        $dir = dirname($this->storagePath());
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents(
            $this->storagePath(),
            json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL,
            LOCK_EX
        );
    }
}
