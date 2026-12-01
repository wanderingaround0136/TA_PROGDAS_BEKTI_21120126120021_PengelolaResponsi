<?php

declare(strict_types=1);

namespace Core\Structures;

use Core\Contracts\LinearCollectionInterface;

/**
 * Priority Queue berdasarkan tanggal & blok waktu terdekat, lalu FIFO jika sama.
 */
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
        $this->sortByPriority();
    }

    public function put(mixed $item): void
    {
        $this->items[] = $item;
        $this->sortByPriority();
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

    private function sortByPriority(): void
    {
        $hasSchedule = false;
        foreach ($this->items as $item) {
            if (is_array($item) && isset($item['tanggal'])) {
                $hasSchedule = true;
                break;
            }
        }

        if (!$hasSchedule) {
            return;
        }

        // PHP 8+ usort bersifat stabil: tanggal & waktu sama tetap mempertahankan urutan masuk (FIFO)
        usort($this->items, static function (mixed $a, mixed $b): int {
            $tglA = is_array($a) ? (string) ($a['tanggal'] ?? '9999-12-31') : '9999-12-31';
            $tglB = is_array($b) ? (string) ($b['tanggal'] ?? '9999-12-31') : '9999-12-31';

            $cmpTgl = strcmp($tglA, $tglB);
            if ($cmpTgl !== 0) {
                return $cmpTgl;
            }

            $waktuA = is_array($a) ? (string) ($a['waktu'] ?? '99:99') : '99:99';
            $waktuB = is_array($b) ? (string) ($b['waktu'] ?? '99:99') : '99:99';

            return strcmp($waktuA, $waktuB);
        });
    }
}
