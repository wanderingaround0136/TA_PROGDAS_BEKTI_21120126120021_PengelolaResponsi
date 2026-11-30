<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;
use Core\Structures\ResponsiQueue;
use Core\Structures\ResponsiStack;

class AntreanModel extends BaseModel
{
    private const STATE_KEY = 'hari_h';

    public function tableName(): string
    {
        return 'antrean';
    }

    public function validate(array $data): array
    {
        $errors = [];

        if (trim((string) ($data['alasan_batal'] ?? '')) === '') {
            $errors['alasan_batal'] = 'Alasan pembatalan wajib diisi.';
        }

        return $errors;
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

        return [
            'kode_sesi' => $raw['kode_sesi'],
            'queue' => $queue->toArray(),
            'current' => $raw['current'],
            'completed' => $completed->topToBottom(),
            'cancelled' => $cancelled->topToBottom(),
        ];
    }

    /**
     * Memasukkan jadwal fiks terurut ke dalam ResponsiQueue (FIFO).
     *
     * @param array<int, array<string, mixed>> $daftarTim
     */
    public function muatDariJadwalFiks(string $kodeSesi, array $daftarTim): void
    {
        $queue = new ResponsiQueue();
        foreach ($daftarTim as $tim) {
            $queue->put($tim);
        }

        $this->saveRecord(self::STATE_KEY, [
            'kode_sesi' => $kodeSesi,
            'queue' => $queue->toArray(),
            'current' => null,
            'completed_stack' => [],
            'cancelled_stack' => [],
        ]);
    }

    /**
     * Dequeue 1 tim terdepan dari ResponsiQueue ke slot Sedang Responsi.
     *
     * @return array{ok: bool, error: ?string, team: ?array<string, mixed>}
     */
    public function panggilBerikutnya(): array
    {
        $raw = $this->rawState();
        if ($raw['current'] !== null) {
            return [
                'ok' => false,
                'error' => 'Masih ada tim yang sedang responsi. Selesaikan atau batalkan terlebih dahulu.',
                'team' => null,
            ];
        }

        $queue = new ResponsiQueue($raw['queue']);
        if ($queue->isEmpty()) {
            return [
                'ok' => false,
                'error' => 'Antrean responsi sudah kosong.',
                'team' => null,
            ];
        }

        /** @var array<string, mixed> $team */
        $team = $queue->take();
        $team['dipanggil_pada'] = date('Y-m-d H:i:s');

        $raw['queue'] = $queue->toArray();
        $raw['current'] = $team;
        $this->saveRecord(self::STATE_KEY, $raw);

        return ['ok' => true, 'error' => null, 'team' => $team];
    }

    /**
     * Push tim yang sedang responsi ke CompletedStack (LIFO).
     *
     * @return array{ok: bool, error: ?string, team: ?array<string, mixed>}
     */
    public function selesaikanSaatIni(?string $catatan = null): array
    {
        $raw = $this->rawState();
        if ($raw['current'] === null) {
            return [
                'ok' => false,
                'error' => 'Tidak ada tim yang sedang responsi.',
                'team' => null,
            ];
        }

        /** @var array<string, mixed> $team */
        $team = $raw['current'];
        $team['selesai_pada'] = date('Y-m-d H:i:s');
        $team['catatan_hasil'] = trim((string) $catatan);

        $completed = new ResponsiStack($raw['completed_stack']);
        $completed->put($team);

        $raw['current'] = null;
        $raw['completed_stack'] = $completed->toArray();
        $this->saveRecord(self::STATE_KEY, $raw);

        return ['ok' => true, 'error' => null, 'team' => $team];
    }

    /**
     * Push tim yang tidak hadir / bentrok ke CancelledStack (LIFO) beserta alasannya.
     *
     * @return array{ok: bool, error: ?string, team: ?array<string, mixed>}
     */
    public function batalkanSaatIni(string $alasan): array
    {
        $errors = $this->validate(['alasan_batal' => $alasan]);
        if ($errors !== []) {
            return [
                'ok' => false,
                'error' => $errors['alasan_batal'],
                'team' => null,
            ];
        }

        $raw = $this->rawState();
        if ($raw['current'] === null) {
            return [
                'ok' => false,
                'error' => 'Tidak ada tim yang sedang responsi.',
                'team' => null,
            ];
        }

        /** @var array<string, mixed> $team */
        $team = $raw['current'];
        $team['alasan_batal'] = trim($alasan);
        $team['dibatalkan_pada'] = date('Y-m-d H:i:s');

        $cancelled = new ResponsiStack($raw['cancelled_stack']);
        $cancelled->put($team);

        $raw['current'] = null;
        $raw['cancelled_stack'] = $cancelled->toArray();
        $this->saveRecord(self::STATE_KEY, $raw);

        return ['ok' => true, 'error' => null, 'team' => $team];
    }

    public function reset(): void
    {
        $this->deleteRecord(self::STATE_KEY);
    }

    /**
     * @return array{
     *     kode_sesi: string,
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
                'kode_sesi' => '',
                'queue' => [],
                'current' => null,
                'completed_stack' => [],
                'cancelled_stack' => [],
            ];
        }

        return [
            'kode_sesi' => (string) ($row['kode_sesi'] ?? ''),
            'queue' => is_array($row['queue'] ?? null) ? $row['queue'] : [],
            'current' => is_array($row['current'] ?? null) ? $row['current'] : null,
            'completed_stack' => is_array($row['completed_stack'] ?? null) ? $row['completed_stack'] : [],
            'cancelled_stack' => is_array($row['cancelled_stack'] ?? null) ? $row['cancelled_stack'] : [],
        ];
    }
}
