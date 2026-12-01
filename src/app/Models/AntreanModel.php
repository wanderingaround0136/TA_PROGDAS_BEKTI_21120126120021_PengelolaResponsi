<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;
use Core\Structures\ResponsiQueue;
use Core\Structures\ResponsiStack;
use DateTimeImmutable;

class AntreanModel extends BaseModel
{
    public const MAX_KELOMPOK = 20;
    private const STATE_KEY = 'antrean';

    public function tableName(): string
    {
        return 'antrean';
    }

    public function validate(array $data): array
    {
        $errors = [];
        $nama = trim((string) ($data['nama'] ?? ''));
        $tanggal = trim((string) ($data['tanggal'] ?? ''));
        $mulai = trim((string) ($data['waktu_mulai'] ?? ''));
        $selesai = trim((string) ($data['waktu_selesai'] ?? ''));

        if (!in_array($nama, $this->daftarKelompok(), true)) {
            $errors['nama'] = 'Pilih nama kelompok yang valid dari daftar.';
        }

        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        if ($dt === false || $dt->format('Y-m-d') !== $tanggal) {
            $errors['tanggal'] = 'Tanggal responsi wajib diisi dengan format YYYY-MM-DD.';
        }

        if (!$this->isValidTime($mulai) || !$this->isValidTime($selesai)) {
            $errors['waktu'] = 'Jam mulai dan selesai wajib memakai format HH:MM (contoh 08:00).';
        } elseif ($selesai <= $mulai) {
            $errors['waktu'] = 'Jam selesai harus lebih besar dari jam mulai.';
        }

        return $errors;
    }

    /**
     * @return array<int, string>
     */
    public function daftarKelompok(): array
    {
        $list = [];
        for ($i = 1; $i <= self::MAX_KELOMPOK; $i++) {
            $list[] = 'Kelompok ' . $i;
        }
        return $list;
    }

    /**
     * @return array<string, mixed>
     */
    public function getState(): array
    {
        $raw = $this->rawState();
        $queue = new ResponsiQueue($raw['queue']);
        $completed = new ResponsiStack($raw['completed_stack']);
        $cancelled = new ResponsiStack($raw['cancelled_stack']);

        $statusMap = $this->statusKelompok($raw);
        $options = [];
        foreach ($this->daftarKelompok() as $nama) {
            $status = $statusMap[$nama] ?? null;
            $options[] = [
                'nama' => $nama,
                'status' => $status,
                'disabled' => in_array($status, ['Di Antrean', 'Sedang Responsi', 'Selesai'], true),
            ];
        }

        return [
            'kelompok_options' => $options,
            'queue' => $queue->toArray(),
            'current' => $raw['current'],
            'completed' => $completed->topToBottom(),
            'cancelled' => $cancelled->topToBottom(),
        ];
    }

    /**
     * Menambahkan kelompok ke ResponsiQueue (Priority Queue: tanggal & jam terdekat).
     *
     * @return array{ok: bool, error: ?string, item: ?array<string, mixed>}
     */
    public function tambah(string $nama, string $tanggal, string $waktuMulai, string $waktuSelesai): array
    {
        $nama = trim($nama);
        $tanggal = trim($tanggal);
        $waktuMulai = trim($waktuMulai);
        $waktuSelesai = trim($waktuSelesai);

        $errors = $this->validate([
            'nama' => $nama,
            'tanggal' => $tanggal,
            'waktu_mulai' => $waktuMulai,
            'waktu_selesai' => $waktuSelesai,
        ]);
        if ($errors !== []) {
            return ['ok' => false, 'error' => (string) reset($errors), 'item' => null];
        }

        $raw = $this->rawState();
        $statusMap = $this->statusKelompok($raw);
        $statusSaatIni = $statusMap[$nama] ?? null;
        if (in_array($statusSaatIni, ['Di Antrean', 'Sedang Responsi', 'Selesai'], true)) {
            return [
                'ok' => false,
                'error' => "{$nama} sudah berstatus {$statusSaatIni}.",
                'item' => null,
            ];
        }

        $bentrok = $this->cariBentrokSlot($raw, $tanggal, $waktuMulai, $waktuSelesai);
        if ($bentrok !== null) {
            return [
                'ok' => false,
                'error' => "Rentang {$tanggal} ({$waktuMulai} - {$waktuSelesai}) bentrok dengan {$bentrok}.",
                'item' => null,
            ];
        }

        $item = [
            'nama' => $nama,
            'tanggal' => $tanggal,
            'waktu' => "{$waktuMulai} - {$waktuSelesai}",
            'waktu_mulai' => $waktuMulai,
            'waktu_selesai' => $waktuSelesai,
            'ditambahkan_pada' => date('H:i:s'),
        ];

        if ($statusSaatIni === 'Pernah Batal') {
            $raw['cancelled_stack'] = $this->hapusDariCancelledStack($raw['cancelled_stack'], $nama);
        }

        $queue = new ResponsiQueue($raw['queue']);
        $queue->put($item);

        $raw['queue'] = $queue->toArray();
        $this->saveRecord(self::STATE_KEY, $raw);

        return ['ok' => true, 'error' => null, 'item' => $item];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findCancelled(string $nama): ?array
    {
        $nama = trim($nama);
        if ($nama === '') {
            return null;
        }

        $raw = $this->rawState();
        foreach ($raw['cancelled_stack'] as $item) {
            if (is_array($item) && ($item['nama'] ?? '') === $nama) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Memindahkan kelompok dari CancelledStack kembali ke ResponsiQueue dengan jadwal baru.
     *
     * @return array{ok: bool, error: ?string, item: ?array<string, mixed>}
     */
    public function reschedule(string $nama, string $tanggal, string $waktuMulai, string $waktuSelesai): array
    {
        $nama = trim($nama);
        if ($this->findCancelled($nama) === null) {
            return [
                'ok' => false,
                'error' => "{$nama} tidak ditemukan di daftar Cancelled.",
                'item' => null,
            ];
        }

        return $this->tambah($nama, $tanggal, $waktuMulai, $waktuSelesai);
    }

    /**
     * Dequeue 1 kelompok terdepan dari ResponsiQueue ke slot Sedang Responsi.
     *
     * @return array{ok: bool, error: ?string, item: ?array<string, mixed>}
     */
    public function panggilBerikutnya(): array
    {
        $raw = $this->rawState();
        if ($raw['current'] !== null) {
            return [
                'ok' => false,
                'error' => 'Masih ada kelompok yang sedang responsi. Selesaikan atau batalkan terlebih dahulu.',
                'item' => null,
            ];
        }

        $queue = new ResponsiQueue($raw['queue']);
        if ($queue->isEmpty()) {
            return [
                'ok' => false,
                'error' => 'Antrean responsi masih kosong.',
                'item' => null,
            ];
        }

        /** @var array<string, mixed> $item */
        $item = $queue->take();
        $item['dipanggil_pada'] = date('H:i:s');

        $raw['queue'] = $queue->toArray();
        $raw['current'] = $item;
        $this->saveRecord(self::STATE_KEY, $raw);

        return ['ok' => true, 'error' => null, 'item' => $item];
    }

    /**
     * Push kelompok yang sedang responsi ke CompletedStack (LIFO).
     *
     * @return array{ok: bool, error: ?string, item: ?array<string, mixed>}
     */
    public function selesaikanSaatIni(string $catatan = ''): array
    {
        $raw = $this->rawState();
        if ($raw['current'] === null) {
            return [
                'ok' => false,
                'error' => 'Tidak ada kelompok yang sedang responsi.',
                'item' => null,
            ];
        }

        /** @var array<string, mixed> $item */
        $item = $raw['current'];
        $item['selesai_pada'] = date('H:i:s');
        $item['catatan_hasil'] = trim($catatan);

        $completed = new ResponsiStack($raw['completed_stack']);
        $completed->put($item);

        $raw['current'] = null;
        $raw['completed_stack'] = $completed->toArray();
        $this->saveRecord(self::STATE_KEY, $raw);

        return ['ok' => true, 'error' => null, 'item' => $item];
    }

    /**
     * Push kelompok yang batal/tidak hadir/bentrok ke CancelledStack (LIFO).
     *
     * @return array{ok: bool, error: ?string, item: ?array<string, mixed>}
     */
    public function batalkanSaatIni(string $alasan): array
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            return [
                'ok' => false,
                'error' => 'Alasan pembatalan wajib diisi.',
                'item' => null,
            ];
        }

        $raw = $this->rawState();
        if ($raw['current'] === null) {
            return [
                'ok' => false,
                'error' => 'Tidak ada kelompok yang sedang responsi.',
                'item' => null,
            ];
        }

        /** @var array<string, mixed> $item */
        $item = $raw['current'];
        $item['alasan_batal'] = $alasan;
        $item['dibatalkan_pada'] = date('H:i:s');

        $cancelled = new ResponsiStack($raw['cancelled_stack']);
        $cancelled->put($item);

        $raw['current'] = null;
        $raw['cancelled_stack'] = $cancelled->toArray();
        $this->saveRecord(self::STATE_KEY, $raw);

        return ['ok' => true, 'error' => null, 'item' => $item];
    }

    public function reset(): void
    {
        $this->deleteRecord(self::STATE_KEY);
    }

    /**
     * Menghapus item tertentu dari CancelledStack sambil menjaga urutan LIFO elemen lain.
     *
     * @param array<int, mixed> $items
     * @return array<int, mixed>
     */
    private function hapusDariCancelledStack(array $items, string $nama): array
    {
        $stack = new ResponsiStack($items);
        $temp = new ResponsiStack();

        while (!$stack->isEmpty()) {
            $item = $stack->take();
            if (is_array($item) && ($item['nama'] ?? '') === $nama) {
                continue;
            }
            $temp->put($item);
        }

        while (!$temp->isEmpty()) {
            $stack->put($temp->take());
        }

        return $stack->toArray();
    }

    private function isValidTime(string $time): bool
    {
        if (preg_match('/^\d{2}:\d{2}$/', $time) !== 1) {
            return false;
        }

        $dt = DateTimeImmutable::createFromFormat('!H:i', $time);
        return $dt !== false && $dt->format('H:i') === $time;
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, string>
     */
    private function statusKelompok(array $raw): array
    {
        $map = [];

        foreach ($raw['cancelled_stack'] as $item) {
            if (is_array($item) && !empty($item['nama'])) {
                $map[(string) $item['nama']] = 'Pernah Batal';
            }
        }

        foreach ($raw['queue'] as $item) {
            if (is_array($item) && !empty($item['nama'])) {
                $map[(string) $item['nama']] = 'Di Antrean';
            }
        }

        if (is_array($raw['current']) && !empty($raw['current']['nama'])) {
            $map[(string) $raw['current']['nama']] = 'Sedang Responsi';
        }

        foreach ($raw['completed_stack'] as $item) {
            if (is_array($item) && !empty($item['nama'])) {
                $map[(string) $item['nama']] = 'Selesai';
            }
        }

        return $map;
    }

    /**
     * Cek irisan interval waktu [mulai, selesai) pada tanggal yang sama.
     *
     * @param array<string, mixed> $raw
     */
    private function cariBentrokSlot(array $raw, string $tanggal, string $mulai, string $selesai): ?string
    {
        $aktif = $raw['queue'];
        if (is_array($raw['current'])) {
            $aktif[] = $raw['current'];
        }

        foreach ($aktif as $item) {
            if (!is_array($item) || ($item['tanggal'] ?? '') !== $tanggal) {
                continue;
            }

            $itemMulai = (string) ($item['waktu_mulai'] ?? '');
            $itemSelesai = (string) ($item['waktu_selesai'] ?? '');
            if ($itemMulai !== '' && $itemSelesai !== '' && $mulai < $itemSelesai && $itemMulai < $selesai) {
                return "{$item['nama']} ({$item['waktu']})";
            }
        }

        return null;
    }

    /**
     * @return array{
     *     queue: array<int, mixed>,
     *     current: ?array<string, mixed>,
     *     completed_stack: array<int, mixed>,
     *     cancelled_stack: array<int, mixed>
     * }
     */
    private function rawState(): array
    {
        $row = $this->find(self::STATE_KEY);
        if (!is_array($row)) {
            return [
                'queue' => [],
                'current' => null,
                'completed_stack' => [],
                'cancelled_stack' => [],
            ];
        }

        return [
            'queue' => is_array($row['queue'] ?? null) ? $row['queue'] : [],
            'current' => is_array($row['current'] ?? null) ? $row['current'] : null,
            'completed_stack' => is_array($row['completed_stack'] ?? null) ? $row['completed_stack'] : [],
            'cancelled_stack' => is_array($row['cancelled_stack'] ?? null) ? $row['cancelled_stack'] : [],
        ];
    }
}
