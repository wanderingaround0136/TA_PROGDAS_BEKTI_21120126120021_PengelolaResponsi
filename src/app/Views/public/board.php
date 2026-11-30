<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$current = $board['current'] ?? null;
$queue = $board['queue'] ?? [];
$completed = $board['completed'] ?? [];
$cancelled = $board['cancelled'] ?? [];
?>
<h1>Papan Pantau Antrean Responsi</h1>
<p>Sesi: <strong><?= $esc($sesi['judul'] ?: 'Belum ada sesi aktif') ?></strong> (Fase: <?= $esc($sesi['fase'] ?? 'draft') ?>)</p>

<?php if (!empty($sesi['is_open'])): ?>
    <p><a href="/ajukan?kode=<?= $esc($sesi['kode']) ?>">Form Pengajuan Dibuka — Ajukan Jadwal</a></p>
<?php endif; ?>

<section>
    <h2>Sedang Responsi</h2>
    <?php if ($current): ?>
        <p><?= $esc($current['id']) ?> - <?= $esc($current['nama_tim']) ?> (<?= $esc($current['judul_proyek']) ?>)</p>
    <?php else: ?>
        <p>Belum ada tim yang sedang responsi.</p>
    <?php endif; ?>
</section>

<section>
    <h2>Antrean Queue (FIFO)</h2>
    <ul>
        <?php foreach ($queue as $item): ?>
            <li><?= $esc($item['id']) ?> - <?= $esc($item['nama_tim']) ?> (<?= $esc($item['tanggal_fiks']) ?> / <?= $esc($item['sesi_fiks']) ?>)</li>
        <?php endforeach; ?>
    </ul>
</section>

<section>
    <h2>CompletedStack (LIFO)</h2>
    <ul>
        <?php foreach ($completed as $item): ?>
            <li><?= $esc($item['id']) ?> - <?= $esc($item['nama_tim']) ?></li>
        <?php endforeach; ?>
    </ul>
</section>

<section>
    <h2>CancelledStack (LIFO)</h2>
    <ul>
        <?php foreach ($cancelled as $item): ?>
            <li><?= $esc($item['id']) ?> - <?= $esc($item['nama_tim']) ?> (Alasan: <?= $esc($item['alasan_batal'] ?? '-') ?>)</li>
        <?php endforeach; ?>
    </ul>
</section>
