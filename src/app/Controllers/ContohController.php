<?php

declare(strict_types=1);

namespace App\Controllers;
use Core\View;


class ContohController
{
    public function index(): void
    {
        echo 'Daftar semua produk (dummy)';
    }

    public function detail(string $id): void
    {
        echo View::render('produk/detail', [
            'title' => 'Detail Produk #' . $id,
            'id'    => $id,
        ]);
    }
}
