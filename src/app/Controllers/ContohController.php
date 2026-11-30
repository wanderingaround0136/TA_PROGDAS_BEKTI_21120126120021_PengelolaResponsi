<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\BaseController;

class ContohController extends BaseController
{
    public function index(): void
    {
        echo 'Daftar semua produk (dummy)';
    }

    public function detail(string $id): void
    {
        $this->view('produk/detail', [
            'title' => 'Detail Produk #' . $id,
            'id'    => $id,
        ]);
    }
}
