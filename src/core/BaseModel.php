<?php

declare(strict_types=1);

namespace Core;

abstract class BaseModel
{
    abstract public function tableName(): string;

    /**
     * Kembalikan array pesan error validasi (kosong jika valid).
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    abstract public function validate(array $data): array;

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function all(): array
    {
        $this->ensureSessionStore();
        $rows = $_SESSION['_store'][$this->tableName()] ?? [];
        return is_array($rows) ? $rows : [];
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
        $this->ensureSessionStore();
        $_SESSION['_store'][$this->tableName()] = $rows;
    }

    private function ensureSessionStore(): void
    {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        if (!isset($_SESSION['_store']) || !is_array($_SESSION['_store'])) {
            $_SESSION['_store'] = [];
        }
    }
}
