<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$current = $board['current'] ?? null;
?>
<h1>Dashboard Asprak</h1>
<form method="POST" action="/asprak/logout">
    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
    <button type="submit">Logout</button>
</form>

<section>
    <h2>Kontrol Sesi (Fase: <?= $esc($sesi['fase'] ?? 'draft') ?>)</h2>
    <?php if (!empty($sesi['kode'])): ?>
        <p>Link Form Aktif: <code>/ajukan?kode=<?= $esc($sesi['kode']) ?></code></p>
    <?php endif; ?>
    <form method="POST" action="/asprak/sesi/buka">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <input type="text" name="judul" value="<?= $esc($sesi['judul'] ?? '') ?>" placeholder="Judul Sesi Responsi" required>
        <button type="submit">Buka Form Pengajuan</button>
    </form>
    <form method="POST" action="/asprak/sesi/tutup">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <button type="submit">Tutup Form Pengajuan</button>
    </form>
    <form method="POST" action="/asprak/sesi/reset">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <button type="submit">Reset Sesi</button>
    </form>
</section>

<section>
    <h2>Daftar Pengajuan</h2>
    <?php foreach ($pengajuanList as $item): ?>
        <form method="POST" action="/asprak/pengajuan/<?= $esc($item['id']) ?>/review">
            <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
            <strong><?= $esc($item['id']) ?> - <?= $esc($item['nama_tim']) ?></strong>
            (Status: <?= $esc($item['status']) ?>)
            <input type="date" name="tanggal_fiks" value="<?= $esc($item['tanggal_fiks'] ?? $item['tanggal_usulan']) ?>">
            <input type="text" name="sesi_fiks" value="<?= $esc($item['sesi_fiks'] ?? $item['sesi_usulan']) ?>">
            <input type="number" name="urutan" value="<?= $esc($item['urutan'] ?? '') ?>" placeholder="Urutan">
            <input type="text" name="catatan_asprak" value="<?= $esc($item['catatan_asprak'] ?? '') ?>" placeholder="Catatan">
            <button type="submit" name="status" value="approved">Setujui</button>
            <button type="submit" name="status" value="rejected">Tolak</button>
        </form>
    <?php endforeach; ?>
    <form method="POST" action="/asprak/antrean/konfirmasi">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <button type="submit">Konfirmasi Jadwal Fiks ke Queue</button>
    </form>
</section>

<section>
    <h2>Kontrol Hari-H (Queue & Stack)</h2>
    <form method="POST" action="/asprak/antrean/next">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <button type="submit">Panggil Berikutnya (Dequeue)</button>
    </form>
    <?php if ($current): ?>
        <p>Sedang Responsi: <strong><?= $esc($current['id']) ?> - <?= $esc($current['nama_tim']) ?></strong></p>
        <form method="POST" action="/asprak/antrean/selesai">
            <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
            <input type="text" name="catatan_hasil" placeholder="Catatan selesai (opsional)">
            <button type="submit">Tandai Selesai (CompletedStack)</button>
        </form>
        <form method="POST" action="/asprak/antrean/batal">
            <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
            <input type="text" name="alasan_batal" placeholder="Alasan tidak hadir / bentrok" required>
            <button type="submit">Batalkan (CancelledStack)</button>
        </form>
    <?php endif; ?>
</section>
