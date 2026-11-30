<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;
use DateTimeImmutable;

class PengajuanModel extends BaseModel
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public function tableName(): string
    {
        return 'pengajuan';
    }

    public function validate(array $data): array
    {
        $errors = [];

        if (trim((string) ($data['nama_tim'] ?? '')) === '') {
            $errors['nama_tim'] = 'Nama tim wajib diisi.';
        }

        if (trim((string) ($data['kelompok'] ?? '')) === '') {
            $errors['kelompok'] = 'Kelompok atau shift wajib diisi.';
        }

        if (trim((string) ($data['judul_proyek'] ?? '')) === '') {
            $errors['judul_proyek'] = 'Judul proyek wajib diisi.';
        }

        $tanggal = trim((string) ($data['tanggal_usulan'] ?? ''));
        if (!$this->isValidDate($tanggal)) {
            $errors['tanggal_usulan'] = 'Tanggal usulan tidak valid (gunakan format YYYY-MM-DD).';
        }

        if (trim((string) ($data['sesi_usulan'] ?? '')) === '') {
            $errors['sesi_usulan'] = 'Sesi atau jam usulan wajib diisi.';
        }

        $anggota = $this->normalizeAnggota($data['anggota'] ?? []);
        if ($anggota === []) {
            $errors['anggota'] = 'Minimal harus ada 1 anggota lengkap dengan Nama dan NIM.';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{errors: array<string, string>, record: ?array<string, mixed>}
     */
    public function ajukan(array $data, string $kodeSesi): array
    {
        $errors = $this->validate($data);
        if ($errors !== []) {
            return ['errors' => $errors, 'record' => null];
        }

        $id = $this->nextId();
        $now = date('Y-m-d H:i:s');

        $record = [
            'id' => $id,
            'kode_sesi' => $kodeSesi,
            'nama_tim' => trim((string) $data['nama_tim']),
            'anggota' => $this->normalizeAnggota($data['anggota'] ?? []),
            'kelompok' => trim((string) $data['kelompok']),
            'judul_proyek' => trim((string) $data['judul_proyek']),
            'tanggal_usulan' => trim((string) $data['tanggal_usulan']),
            'sesi_usulan' => trim((string) $data['sesi_usulan']),
            'catatan_tim' => trim((string) ($data['catatan_tim'] ?? '')),
            'status' => self::STATUS_PENDING,
            'tanggal_fiks' => null,
            'sesi_fiks' => null,
            'urutan' => null,
            'catatan_asprak' => '',
            'alasan_batal' => '',
            'created_at' => $now,
        ];

        $this->saveRecord($id, $record);

        return ['errors' => [], 'record' => $record];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{errors: array<string, string>, record: ?array<string, mixed>}
     */
    public function review(string $id, array $input): array
    {
        $record = $this->find($id);
        if ($record === null) {
            return ['errors' => ['id' => 'Pengajuan tidak ditemukan.'], 'record' => null];
        }

        $status = (string) ($input['status'] ?? '');
        if (!in_array($status, [self::STATUS_APPROVED, self::STATUS_REJECTED], true)) {
            return ['errors' => ['status' => 'Status review tidak valid.'], 'record' => null];
        }

        $errors = [];
        $tanggalFiks = trim((string) ($input['tanggal_fiks'] ?? $record['tanggal_usulan']));
        $sesiFiks = trim((string) ($input['sesi_fiks'] ?? $record['sesi_usulan']));

        if ($status === self::STATUS_APPROVED) {
            if (!$this->isValidDate($tanggalFiks)) {
                $errors['tanggal_fiks'] = 'Tanggal fiks tidak valid.';
            }
            if ($sesiFiks === '') {
                $errors['sesi_fiks'] = 'Sesi fiks wajib diisi saat menyetujui.';
            }
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'record' => null];
        }

        $urutanRaw = $input['urutan'] ?? null;
        $urutan = is_numeric($urutanRaw) && (int) $urutanRaw > 0 ? (int) $urutanRaw : null;

        $record['status'] = $status;
        $record['tanggal_fiks'] = $status === self::STATUS_APPROVED ? $tanggalFiks : null;
        $record['sesi_fiks'] = $status === self::STATUS_APPROVED ? $sesiFiks : null;
        $record['urutan'] = $status === self::STATUS_APPROVED ? $urutan : null;
        $record['catatan_asprak'] = trim((string) ($input['catatan_asprak'] ?? ''));

        $this->saveRecord($id, $record);

        return ['errors' => [], 'record' => $record];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function bySesi(string $kodeSesi): array
    {
        $rows = array_filter(
            $this->all(),
            static fn (array $row): bool => ($row['kode_sesi'] ?? '') === $kodeSesi
        );

        return array_values($rows);
    }

    /**
     * Ambil pengajuan berstatus disetujui yang sudah diurutkan untuk masuk ke Queue.
     *
     * @return array<int, array<string, mixed>>
     */
    public function approvedForQueue(string $kodeSesi): array
    {
        $approved = array_values(array_filter(
            $this->bySesi($kodeSesi),
            static fn (array $row): bool => ($row['status'] ?? '') === self::STATUS_APPROVED
        ));

        usort($approved, static function (array $a, array $b): int {
            $cmpDate = strcmp((string) ($a['tanggal_fiks'] ?? ''), (string) ($b['tanggal_fiks'] ?? ''));
            if ($cmpDate !== 0) {
                return $cmpDate;
            }

            $cmpSesi = strcmp((string) ($a['sesi_fiks'] ?? ''), (string) ($b['sesi_fiks'] ?? ''));
            if ($cmpSesi !== 0) {
                return $cmpSesi;
            }

            $urutanA = (int) ($a['urutan'] ?? PHP_INT_MAX);
            $urutanB = (int) ($b['urutan'] ?? PHP_INT_MAX);
            if ($urutanA !== $urutanB) {
                return $urutanA <=> $urutanB;
            }

            $cmpCreated = strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? ''));
            if ($cmpCreated !== 0) {
                return $cmpCreated;
            }

            return strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? ''));
        });

        return $approved;
    }

    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>|null
     */
    public function ubahStatus(string $id, string $status, array $extra = []): ?array
    {
        $record = $this->find($id);
        if ($record === null) {
            return null;
        }

        $record['status'] = $status;
        foreach ($extra as $key => $value) {
            $record[$key] = $value;
        }

        $this->saveRecord($id, $record);
        return $record;
    }

    private function isValidDate(string $date): bool
    {
        if ($date === '') {
            return false;
        }

        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    /**
     * @return array<int, array{nama: string, nim: string}>
     */
    private function normalizeAnggota(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $list = [];
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $nama = trim((string) ($item['nama'] ?? ''));
            $nim = trim((string) ($item['nim'] ?? ''));
            if ($nama !== '' && $nim !== '') {
                $list[] = ['nama' => $nama, 'nim' => $nim];
            }
        }

        return $list;
    }

    private function nextId(): string
    {
        $max = 0;
        foreach (array_keys($this->all()) as $id) {
            if (preg_match('/^TIM-(\d+)$/', (string) $id, $m) === 1) {
                $max = max($max, (int) $m[1]);
            }
        }

        return sprintf('TIM-%03d', $max + 1);
    }
}
