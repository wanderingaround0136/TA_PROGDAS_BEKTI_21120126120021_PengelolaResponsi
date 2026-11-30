<?php

declare(strict_types=1);

namespace App\Controllers;

class ContohController
{
    public function index(): void
    {
        echo 'Daftar semua produk (dummy)';
    }

    public function detail(string $id): void
    {
        echo 'Detail produk ID: ' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
    }

    public function create(string $id): void
    {
        echo 'Create produk';
    }
}
