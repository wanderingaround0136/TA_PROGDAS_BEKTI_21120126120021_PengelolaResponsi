<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<h1>Form Pengajuan Jadwal Responsi</h1>

<?php if ($terkirim !== ''): ?>
    <p>Bukti pengajuan terkirim: <strong><?= $esc($terkirim) ?></strong>. <a href="/">Lihat Papan Antrean</a></p>
<?php endif; ?>

<?php if (!$dibuka): ?>
    <p><?= $esc($alasanTutup) ?></p>
<?php else: ?>
    <p>Sesi Aktif: <strong><?= $esc($sesi['judul']) ?></strong> (Kode: <?= $esc($sesi['kode']) ?>)</p>

    <?php if (!empty($errors)): ?>
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= $esc($err) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" action="/ajukan">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <input type="hidden" name="kode_sesi" value="<?= $esc($sesi['kode']) ?>">

        <div>
            <label>Nama Tim: <input type="text" name="nama_tim" value="<?= $esc($old['nama_tim'] ?? '') ?>" required></label>
        </div>
        <div>
            <label>Kelompok / Shift: <input type="text" name="kelompok" value="<?= $esc($old['kelompok'] ?? '') ?>" required></label>
        </div>
        <div>
            <label>Judul Proyek: <input type="text" name="judul_proyek" value="<?= $esc($old['judul_proyek'] ?? '') ?>" required></label>
        </div>
        <div>
            <label>Usulan Tanggal: <input type="date" name="tanggal_usulan" value="<?= $esc($old['tanggal_usulan'] ?? '') ?>" required></label>
        </div>
        <div>
            <label>Usulan Sesi: <input type="text" name="sesi_usulan" value="<?= $esc($old['sesi_usulan'] ?? '') ?>" required></label>
        </div>
        <div>
            <label>Anggota 1 Nama: <input type="text" name="anggota_nama[]" value="<?= $esc($old['anggota'][0]['nama'] ?? '') ?>" required></label>
            <label>NIM: <input type="text" name="anggota_nim[]" value="<?= $esc($old['anggota'][0]['nim'] ?? '') ?>" required></label>
        </div>
        <div>
            <label>Catatan: <textarea name="catatan_tim"><?= $esc($old['catatan_tim'] ?? '') ?></textarea></label>
        </div>
        <button type="submit">Kirim Pengajuan</button>
    </form>
<?php endif; ?>
