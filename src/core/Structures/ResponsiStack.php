<?php

declare(strict_types=1);

namespace Core\Structures;

use Core\Contracts\LinearCollectionInterface;

class ResponsiStack implements LinearCollectionInterface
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

        return array_pop($this->items);
    }

    public function peek(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }

        return $this->items[count($this->items) - 1];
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

    /**
     * Urutan dari elemen teratas (terbaru) ke terbawah untuk ditampilkan di UI.
     *
     * @return array<int, mixed>
     */
    public function topToBottom(): array
    {
        return array_reverse($this->items);
    }
}
