<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$anggotaOld = $old['anggota'] ?? [];
if (!is_array($anggotaOld) || $anggotaOld === []) {
    $anggotaOld = [['nama' => '', 'nim' => '']];
}
?>

<section class="card">
    <div class="card-header">
        <div>
            <h1>Form Pengajuan Jadwal Responsi</h1>
            <?php if ($dibuka): ?>
                <p class="muted" style="margin: 4px 0 0;">
                    Sesi Aktif: <strong><?= $esc($sesi['judul'] ?? '') ?></strong>
                    &middot; Kode: <code><?= $esc($sesi['kode'] ?? '') ?></code>
                </p>
            <?php endif; ?>
        </div>
        <a class="btn btn-secondary" href="/">Lihat Papan Antrean</a>
    </div>

    <?php if ($terkirim !== ''): ?>
        <div class="alert alert-success">
            Bukti pengajuan terkirim dengan ID <strong><?= $esc($terkirim) ?></strong>.
            Asprak akan mereview jadwal Anda setelah sesi pengajuan ditutup.
        </div>
    <?php endif; ?>

    <?php if (!$dibuka): ?>
        <div class="alert alert-error" style="margin-bottom: 0;">
            <?= $esc($alasanTutup) ?>
        </div>
    <?php else: ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <strong>Periksa kembali isian Anda:</strong>
                <ul style="margin: 6px 0 0 18px; padding: 0;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= $esc($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="/ajukan">
            <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
            <input type="hidden" name="kode_sesi" value="<?= $esc($sesi['kode'] ?? '') ?>">

            <div class="grid-2">
                <div class="form-group">
                    <label for="nama_tim">Nama Tim</label>
                    <input id="nama_tim" type="text" name="nama_tim" value="<?= $esc($old['nama_tim'] ?? '') ?>" placeholder="Contoh: Tim Rajawali" required>
                    <?php if (isset($errors['nama_tim'])): ?>
                        <div class="field-error"><?= $esc($errors['nama_tim']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="kelompok">Kelompok / Shift</label>
                    <input id="kelompok" type="text" name="kelompok" value="<?= $esc($old['kelompok'] ?? '') ?>" placeholder="Contoh: Kelompok 3 / Shift Pagi" required>
                    <?php if (isset($errors['kelompok'])): ?>
                        <div class="field-error"><?= $esc($errors['kelompok']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="judul_proyek">Judul Proyek Tugas Akhir</label>
                <input id="judul_proyek" type="text" name="judul_proyek" value="<?= $esc($old['judul_proyek'] ?? '') ?>" placeholder="Contoh: Sistem Antrean Responsi Praktikum" required>
                <?php if (isset($errors['judul_proyek'])): ?>
                    <div class="field-error"><?= $esc($errors['judul_proyek']) ?></div>
                <?php endif; ?>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="tanggal_usulan">Usulan Tanggal Responsi</label>
                    <input id="tanggal_usulan" type="date" name="tanggal_usulan" value="<?= $esc($old['tanggal_usulan'] ?? '') ?>" required>
                    <?php if (isset($errors['tanggal_usulan'])): ?>
                        <div class="field-error"><?= $esc($errors['tanggal_usulan']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="sesi_usulan">Usulan Sesi / Jam</label>
                    <input id="sesi_usulan" type="text" name="sesi_usulan" value="<?= $esc($old['sesi_usulan'] ?? '') ?>" placeholder="Contoh: Sesi 1 (08:00 - 10:00)" required>
                    <?php if (isset($errors['sesi_usulan'])): ?>
                        <div class="field-error"><?= $esc($errors['sesi_usulan']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <div class="card-header" style="margin-bottom: 8px;">
                    <label style="margin: 0;">Anggota Tim (Nama &amp; NIM)</label>
                    <button type="button" id="add-anggota-btn" class="btn btn-secondary btn-sm">+ Tambah Anggota</button>
                </div>
                <div id="anggota-list">
                    <?php foreach ($anggotaOld as $m): ?>
                        <div class="anggota-row">
                            <input type="text" name="anggota_nama[]" value="<?= $esc($m['nama'] ?? '') ?>" placeholder="Nama Lengkap" required>
                            <input type="text" name="anggota_nim[]" value="<?= $esc($m['nim'] ?? '') ?>" placeholder="NIM" required>
                            <button type="button" class="btn btn-secondary btn-sm remove-anggota-btn">Hapus</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (isset($errors['anggota'])): ?>
                    <div class="field-error"><?= $esc($errors['anggota']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="catatan_tim">Catatan Tambahan (Opsional)</label>
                <textarea id="catatan_tim" name="catatan_tim" rows="3" placeholder="Misal: preferensi jam atau kendala jadwal anggota"><?= $esc($old['catatan_tim'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Kirim Pengajuan Jadwal</button>
        </form>
    <?php endif; ?>
</section>
