<?php

declare(strict_types=1);

namespace Core;

abstract class BaseModel
{
    /** @var array<string, array<int|string, array<string, mixed>>> */
    protected static array $memoryStore = [];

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
        return static::$memoryStore[$this->tableName()] ?? [];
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
        static::$memoryStore[$this->tableName()][$id] = $record;
    }
}
