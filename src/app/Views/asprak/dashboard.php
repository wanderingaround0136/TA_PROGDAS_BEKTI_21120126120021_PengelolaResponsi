<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$fase = (string) ($sesi['fase'] ?? 'draft');
$isOpen = (bool) ($sesi['is_open'] ?? false);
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
            <h1>Dashboard Asprak</h1>
            <p class="muted" style="margin: 4px 0 0;">Kelola pembukaan sesi, review jadwal fiks, dan antrean Hari-H.</p>
        </div>
        <div class="inline-actions">
            <span class="badge badge-<?= $esc($fase) ?>">Fase: <?= $esc(strtoupper($fase)) ?></span>
            <form method="POST" action="/asprak/logout" style="margin: 0;">
                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                <button type="submit" class="btn btn-secondary btn-sm">Logout</button>
            </form>
        </div>
    </div>
</section>

<section class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2>1. Kontrol Sesi Pengajuan</h2>
            <span class="badge <?= $isOpen ? 'badge-open' : 'badge-review' ?>">
                <?= $isOpen ? 'Form Dibuka' : 'Form Tertutup' ?>
            </span>
        </div>

        <?php if (!empty($sesi['kode'])): ?>
            <div class="copy-box">
                <span class="muted">Link Form Aktif:</span>
                <code id="active-form-link" data-path="/ajukan?kode=<?= $esc($sesi['kode']) ?>">/ajukan?kode=<?= $esc($sesi['kode']) ?></code>
                <button type="button" id="copy-link-btn" class="btn btn-secondary btn-sm">Salin Link</button>
            </div>
        <?php endif; ?>

        <form method="POST" action="/asprak/sesi/buka" class="form-group">
            <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
            <label for="judul-sesi">Judul Sesi Responsi</label>
            <div class="inline-actions">
                <input id="judul-sesi" type="text" name="judul" value="<?= $esc($sesi['judul'] ?? '') ?>" placeholder="Contoh: Responsi Progdas Gelombang 1" required style="flex: 1;">
                <button type="submit" class="btn btn-success">Buka Form Pengajuan</button>
            </div>
        </form>

        <div class="inline-actions">
            <form method="POST" action="/asprak/sesi/tutup" style="margin: 0;">
                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                <button type="submit" class="btn btn-secondary">Tutup Form (Masuk Review)</button>
            </form>

            <form method="POST" action="/asprak/sesi/reset" style="margin: 0;" onsubmit="return confirm('Reset sesi dan antrean saat ini?');">
                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                <button type="submit" class="btn btn-danger">Reset Sesi</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>2. Kontrol Hari-H (Queue &amp; Stack)</h2>
            <div class="inline-actions">
                <span class="badge badge-queued">Queue: <?= count($queue) ?></span>
                <span class="badge badge-completed">Selesai: <?= count($completed) ?></span>
                <span class="badge badge-cancelled">Batal: <?= count($cancelled) ?></span>
            </div>
        </div>

        <form method="POST" action="/asprak/antrean/next" style="margin-bottom: 14px;">
            <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
            <button type="submit" class="btn btn-primary">Panggil Berikutnya (Dequeue)</button>
        </form>

        <?php if ($current): ?>
            <div class="item-box is-top">
                <div class="item-title">
                    <span>Sedang Responsi: <?= $esc($current['id']) ?> - <?= $esc($current['nama_tim']) ?></span>
                    <span class="badge badge-in_progress">Aktif</span>
                </div>
                <div class="item-meta">
                    <?= $esc($current['judul_proyek'] ?? '') ?> &middot; <?= $esc($formatAnggota($current['anggota'] ?? [])) ?>
                </div>

                <form method="POST" action="/asprak/antrean/selesai" class="inline-actions" style="margin-top: 12px;">
                    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                    <input type="text" name="catatan_hasil" placeholder="Catatan selesai (opsional)" style="flex: 1;">
                    <button type="submit" class="btn btn-success btn-sm">Tandai Selesai (CompletedStack)</button>
                </form>

                <form method="POST" action="/asprak/antrean/batal" class="inline-actions" style="margin-top: 8px;">
                    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                    <input type="text" name="alasan_batal" placeholder="Alasan tidak hadir / jadwal bentrok" required style="flex: 1;">
                    <button type="submit" class="btn btn-danger btn-sm">Batalkan (CancelledStack)</button>
                </form>
            </div>
        <?php else: ?>
            <p class="muted" style="margin: 0;">Belum ada tim di slot Sedang Responsi. Klik "Panggil Berikutnya (Dequeue)" saat antrean siap.</p>
        <?php endif; ?>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <div>
            <h2>3. Review Pengajuan &amp; Jadwal Fiks</h2>
            <p class="muted" style="margin: 4px 0 0;">Setujui atau sesuaikan jadwal tim, lalu konfirmasi untuk memasukkan ke ResponsiQueue.</p>
        </div>
        <form method="POST" action="/asprak/antrean/konfirmasi" style="margin: 0;">
            <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
            <button type="submit" class="btn btn-primary">Konfirmasi Jadwal Fiks ke Queue</button>
        </form>
    </div>

    <?php if ($pengajuanList === []): ?>
        <p class="muted" style="margin: 0;">Belum ada pengajuan masuk pada sesi ini.</p>
    <?php else: ?>
        <?php foreach ($pengajuanList as $item): ?>
            <?php $status = (string) ($item['status'] ?? 'pending'); ?>
            <div class="review-card">
                <div class="item-title">
                    <span><?= $esc($item['id']) ?> - <?= $esc($item['nama_tim']) ?> (<?= $esc($item['kelompok'] ?? '') ?>)</span>
                    <span class="badge badge-<?= $esc($status) ?>"><?= $esc(strtoupper($status)) ?></span>
                </div>
                <div class="item-meta">
                    <strong>Proyek:</strong> <?= $esc($item['judul_proyek'] ?? '') ?>
                    &middot; <strong>Anggota:</strong> <?= $esc($formatAnggota($item['anggota'] ?? [])) ?>
                </div>
                <div class="item-meta">
                    <strong>Usulan Tim:</strong> <?= $esc($item['tanggal_usulan'] ?? '-') ?> / <?= $esc($item['sesi_usulan'] ?? '-') ?>
                    <?php if (!empty($item['catatan_tim'])): ?>
                        &middot; <strong>Catatan Tim:</strong> <?= $esc($item['catatan_tim']) ?>
                    <?php endif; ?>
                </div>

                <form method="POST" action="/asprak/pengajuan/<?= $esc($item['id']) ?>/review" class="review-grid">
                    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                    <div>
                        <label class="muted" style="display:block; font-size:0.78rem;">Tanggal Fiks</label>
                        <input type="date" name="tanggal_fiks" value="<?= $esc($item['tanggal_fiks'] ?? $item['tanggal_usulan']) ?>">
                    </div>
                    <div>
                        <label class="muted" style="display:block; font-size:0.78rem;">Sesi Fiks</label>
                        <input type="text" name="sesi_fiks" value="<?= $esc($item['sesi_fiks'] ?? $item['sesi_usulan']) ?>" placeholder="Sesi Fiks">
                    </div>
                    <div>
                        <label class="muted" style="display:block; font-size:0.78rem;">Urutan</label>
                        <input type="number" name="urutan" min="1" value="<?= $esc($item['urutan'] ?? '') ?>" placeholder="#">
                    </div>
                    <div>
                        <label class="muted" style="display:block; font-size:0.78rem;">Catatan Asprak</label>
                        <input type="text" name="catatan_asprak" value="<?= $esc($item['catatan_asprak'] ?? '') ?>" placeholder="Catatan (opsional)">
                    </div>
                    <div class="inline-actions">
                        <button type="submit" name="status" value="approved" class="btn btn-success btn-sm">Setujui</button>
                        <button type="submit" name="status" value="rejected" class="btn btn-danger btn-sm">Tolak</button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
