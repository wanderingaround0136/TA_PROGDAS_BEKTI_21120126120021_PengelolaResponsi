<?php

declare(strict_types=1);

namespace Core\Contracts;

interface LinearCollectionInterface
{
    public function put(mixed $item): void;

    public function take(): mixed;

    public function peek(): mixed;

    public function isEmpty(): bool;

    public function count(): int;
}
