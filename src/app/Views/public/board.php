<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$fase = (string) ($sesi['fase'] ?? 'draft');
$current = $board['current'] ?? null;
$queue = $board['queue'] ?? [];
$completed = $board['completed'] ?? [];
$cancelled = $board['cancelled'] ?? [];

$formatAnggota = static function (array $anggota): string {
    $parts = [];
    foreach ($anggota as $m) {
        $parts[] = ($m['nama'] ?? '') . ' (' . ($m['nim'] ?? '') . ')';
    }
    return implode(', ', $parts);
};
?>

<section class="card">
    <div class="card-header">
        <div>
            <h1>Papan Pantau Antrean Responsi</h1>
            <p class="muted" style="margin: 4px 0 0;">
                Sesi: <strong><?= $esc($sesi['judul'] ?: 'Belum ada sesi aktif') ?></strong>
                <?php if (!empty($sesi['kode'])): ?>
                    &middot; Kode: <code><?= $esc($sesi['kode']) ?></code>
                <?php endif; ?>
            </p>
        </div>
        <div class="inline-actions">
            <span class="badge badge-<?= $esc($fase) ?>">Fase: <?= $esc(strtoupper($fase)) ?></span>
            <?php if (!empty($sesi['is_open'])): ?>
                <a class="btn btn-primary" href="/ajukan?kode=<?= $esc($sesi['kode']) ?>">Isi Form Pengajuan</a>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($fase === 'review'): ?>
        <p class="muted" style="margin: 0;">Form pengajuan sudah ditutup. Asprak sedang mereview dan menyusun jadwal fiks.</p>
    <?php elseif ($fase === 'draft'): ?>
        <p class="muted" style="margin: 0;">Menunggu Asprak membuka sesi pengajuan jadwal responsi.</p>
    <?php endif; ?>
</section>

<section class="card spotlight">
    <div class="card-header">
        <h2>Sedang Responsi Saat Ini</h2>
        <span class="badge badge-in_progress"><?= $current ? 'Aktif' : 'Kosong' ?></span>
    </div>
    <?php if ($current): ?>
        <div class="item-title" style="font-size: 1.05rem;">
            <span><?= $esc($current['id']) ?> - <?= $esc($current['nama_tim']) ?></span>
            <span class="badge badge-queued"><?= $esc($current['kelompok'] ?? '') ?></span>
        </div>
        <p style="margin: 6px 0;"><strong>Proyek:</strong> <?= $esc($current['judul_proyek'] ?? '') ?></p>
        <p class="item-meta" style="margin: 0;">
            <strong>Anggota:</strong> <?= $esc($formatAnggota($current['anggota'] ?? [])) ?>
            &middot; <strong>Jadwal Fiks:</strong> <?= $esc($current['tanggal_fiks'] ?? '-') ?> / <?= $esc($current['sesi_fiks'] ?? '-') ?>
        </p>
    <?php else: ?>
        <p class="muted" style="margin: 0;">Belum ada tim yang sedang responsi.</p>
    <?php endif; ?>
</section>

<section class="grid-3">
    <div class="card">
        <div class="card-header">
            <h3>Antrean Queue (FIFO)</h3>
            <span class="badge badge-queued"><?= count($queue) ?> tim</span>
        </div>
        <?php if ($queue === []): ?>
            <p class="muted" style="margin: 0;">Belum ada tim di dalam antrean.</p>
        <?php else: ?>
            <ul class="queue-list">
                <?php foreach ($queue as $idx => $item): ?>
                    <li class="item-box <?= $idx === 0 ? 'is-top' : '' ?>">
                        <div class="item-title">
                            <span><?= $esc($item['id']) ?> - <?= $esc($item['nama_tim']) ?></span>
                            <span class="badge <?= $idx === 0 ? 'badge-live' : '' ?>">
                                <?= $idx === 0 ? 'FRONT #1' : '#' . ($idx + 1) ?>
                            </span>
                        </div>
                        <div class="item-meta"><?= $esc($item['judul_proyek'] ?? '') ?></div>
                        <div class="item-meta">
                            <?= $esc($item['tanggal_fiks'] ?? '-') ?> &middot; <?= $esc($item['sesi_fiks'] ?? '-') ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>CompletedStack (LIFO)</h3>
            <span class="badge badge-completed"><?= count($completed) ?> selesai</span>
        </div>
        <?php if ($completed === []): ?>
            <p class="muted" style="margin: 0;">Belum ada tim yang selesai responsi.</p>
        <?php else: ?>
            <ul class="stack-list">
                <?php foreach ($completed as $idx => $item): ?>
                    <li class="item-box <?= $idx === 0 ? 'is-top' : '' ?>">
                        <div class="item-title">
                            <span><?= $esc($item['id']) ?> - <?= $esc($item['nama_tim']) ?></span>
                            <?php if ($idx === 0): ?>
                                <span class="badge badge-completed">TOP</span>
                            <?php endif; ?>
                        </div>
                        <div class="item-meta"><?= $esc($item['judul_proyek'] ?? '') ?></div>
                        <div class="item-meta">Selesai: <?= $esc($item['selesai_pada'] ?? '-') ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>CancelledStack (LIFO)</h3>
            <span class="badge badge-cancelled"><?= count($cancelled) ?> batal</span>
        </div>
        <?php if ($cancelled === []): ?>
            <p class="muted" style="margin: 0;">Tidak ada tim yang dibatalkan.</p>
        <?php else: ?>
            <ul class="stack-list">
                <?php foreach ($cancelled as $idx => $item): ?>
                    <li class="item-box <?= $idx === 0 ? 'is-top' : '' ?>">
                        <div class="item-title">
                            <span><?= $esc($item['id']) ?> - <?= $esc($item['nama_tim']) ?></span>
                            <?php if ($idx === 0): ?>
                                <span class="badge badge-cancelled">TOP</span>
                            <?php endif; ?>
                        </div>
                        <div class="item-meta">Alasan: <?= $esc($item['alasan_batal'] ?? '-') ?></div>
                        <div class="item-meta">Dibatalkan: <?= $esc($item['dibatalkan_pada'] ?? '-') ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
