<?php

declare(strict_types=1);

namespace Core\Structures;

use Core\Contracts\LinearCollectionInterface;

class ResponsiQueue implements LinearCollectionInterface
{
    /** @var array<int, mixed> */
    private array $items = [];

    /**
     * @param array<int, mixed> $items
     */
    public function __construct(array $items = [])
    {
        $this->items = array_values($items);
    }

    public function put(mixed $item): void
    {
        $this->items[] = $item;
    }

    public function take(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }

        return array_shift($this->items);
    }

    public function peek(): mixed
    {
        return $this->items[0] ?? null;
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return array<int, mixed>
     */
    public function toArray(): array
    {
        return $this->items;
    }
}
