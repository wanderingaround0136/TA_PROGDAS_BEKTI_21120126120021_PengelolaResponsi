<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

class SesiModel extends BaseModel
{
    public const FASE_DRAFT = 'draft';
    public const FASE_OPEN = 'open';
    public const FASE_REVIEW = 'review';
    public const FASE_LIVE = 'live';

    private const ACTIVE_KEY = 'aktif';

    public function tableName(): string
    {
        return 'sesi';
    }

    public function validate(array $data): array
    {
        $errors = [];

        if (trim((string) ($data['judul'] ?? '')) === '') {
            $errors['judul'] = 'Judul sesi responsi wajib diisi.';
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function getActive(): array
    {
        $row = $this->find(self::ACTIVE_KEY);
        if (is_array($row)) {
            return $row;
        }

        return [
            'kode' => '',
            'judul' => '',
            'fase' => self::FASE_DRAFT,
            'is_open' => false,
            'opened_at' => null,
            'closed_at' => null,
        ];
    }

    /**
     * @return array{errors: array<string, string>, sesi: array<string, mixed>}
     */
    public function buka(string $judul): array
    {
        $judul = trim($judul);
        $errors = $this->validate(['judul' => $judul]);
        if ($errors !== []) {
            return ['errors' => $errors, 'sesi' => $this->getActive()];
        }

        $current = $this->getActive();
        $kode = $current['kode'] !== ''
            ? (string) $current['kode']
            : 'RESP-' . strtoupper(bin2hex(random_bytes(3)));

        $record = [
            'kode' => $kode,
            'judul' => $judul,
            'fase' => self::FASE_OPEN,
            'is_open' => true,
            'opened_at' => $current['opened_at'] ?? date('Y-m-d H:i:s'),
            'closed_at' => null,
        ];

        $this->saveRecord(self::ACTIVE_KEY, $record);

        return ['errors' => [], 'sesi' => $record];
    }

    /**
     * @return array<string, mixed>
     */
    public function tutup(): array
    {
        $current = $this->getActive();
        $current['is_open'] = false;
        $current['fase'] = self::FASE_REVIEW;
        $current['closed_at'] = date('Y-m-d H:i:s');

        $this->saveRecord(self::ACTIVE_KEY, $current);
        return $current;
    }

    /**
     * @return array<string, mixed>
     */
    public function mulaiLive(): array
    {
        $current = $this->getActive();
        $current['is_open'] = false;
        $current['fase'] = self::FASE_LIVE;

        $this->saveRecord(self::ACTIVE_KEY, $current);
        return $current;
    }

    public function reset(): void
    {
        $this->deleteRecord(self::ACTIVE_KEY);
    }
}
