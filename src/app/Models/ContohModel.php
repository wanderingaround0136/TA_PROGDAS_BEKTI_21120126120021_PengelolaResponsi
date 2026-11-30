<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

class ProdukModel extends BaseModel
{
    public function __construct()
    {
        // Seed dummy sekali saja untuk pengujian Fase 1
        if (empty($this->all())) {
            $this->saveRecord('1', ['id' => '1', 'nama' => 'Keyboard Mekanik', 'harga' => 450000]);
            $this->saveRecord('2', ['id' => '2', 'nama' => 'Mouse Wireless', 'harga' => 250000]);
        }
    }

    public function tableName(): string
    {
        return 'produk';
    }

    public function validate(array $data): array
    {
        $errors = [];

        if (empty(trim((string) ($data['nama'] ?? '')))) {
            $errors['nama'] = 'Nama produk wajib diisi.';
        }

        if (!is_numeric($data['harga'] ?? null) || (float) $data['harga'] < 0) {
            $errors['harga'] = 'Harga produk tidak boleh negatif.';
        }

        return $errors;
    }

    /**
     * Enkapsulasi: simpan hanya jika lolos validasi aturan bisnis Model.
     *
     * @return array<string, string> daftar error (kosong jika berhasil)
     */
    public function create(array $data): array
    {
        $errors = $this->validate($data);
        if (!empty($errors)) {
            return $errors;
        }

        $id = (string) (count($this->all()) + 1);
        $this->saveRecord($id, [
            'id'    => $id,
            'nama'  => trim((string) $data['nama']),
            'harga' => (float) $data['harga'],
        ]);

        return [];
    }
}
