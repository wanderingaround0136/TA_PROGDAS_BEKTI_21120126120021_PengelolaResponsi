<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$kelompokOptions = $state['kelompok_options'] ?? [];
$queue = $state['queue'] ?? [];
$current = $state['current'] ?? null;
$completed = $state['completed'] ?? [];
$cancelled = $state['cancelled'] ?? [];
?>

<section class="card">
    <div class="session-strip">
        <?php if (!empty($rescheduleTarget)): ?>
            <div>
                <h1 style="margin: 0; font-size: 1.2rem;">Reschedule <?= $esc($rescheduleTarget['nama'] ?? '') ?></h1>
                <p class="muted" style="margin: 2px 0 0;">
                    Pilih tanggal &amp; jam baru (format <code>xx:xx</code>) untuk memindahkan dari <strong>Cancelled</strong> ke <strong>Antrian Responsi</strong>.
                </p>
            </div>

            <div class="inline-actions">
                <form method="POST" action="/rescheduele" class="inline-actions" style="margin: 0;">
                    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                    <input type="hidden" name="nama" value="<?= $esc($rescheduleTarget['nama'] ?? '') ?>">
                    <input type="date" name="tanggal" value="<?= $esc($rescheduleTarget['tanggal'] ?? date('Y-m-d')) ?>" required style="width: auto;">
                    <input type="text" name="waktu_mulai" value="<?= $esc($rescheduleTarget['waktu_mulai'] ?? '') ?>" placeholder="08:00" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" title="Format HH:MM, contoh 08:00" required style="width: 78px; text-align: center;">
                    <span class="muted">-</span>
                    <input type="text" name="waktu_selesai" value="<?= $esc($rescheduleTarget['waktu_selesai'] ?? '') ?>" placeholder="08:45" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" title="Format HH:MM, contoh 08:45" required style="width: 78px; text-align: center;">
                    <button type="submit" class="btn btn-primary">Simpan Reschedule</button>
                    <a href="/" class="btn btn-secondary btn-sm">Batal</a>
                </form>
            </div>
        <?php else: ?>
            <div>
                <h1 style="margin: 0; font-size: 1.2rem;">Tambah Jadwal ke Antrean</h1>
                <p class="muted" style="margin: 2px 0 0;">
                    Pilih kelompok, tanggal, &amp; jam mulai–selesai (format <code>xx:xx</code>). Diurutkan otomatis berdasarkan <strong>jadwal terdekat</strong>.
                </p>
            </div>

            <div class="inline-actions">
                <form method="POST" action="/tambah" class="inline-actions" style="margin: 0;">
                    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                    <select name="nama" required style="width: auto; min-width: 185px;">
                        <option value="">-- Pilih Kelompok --</option>
                        <?php foreach ($kelompokOptions as $opt): ?>
                            <?php
                            $nama = (string) ($opt['nama'] ?? '');
                            $status = $opt['status'] ?? null;
                            $disabled = !empty($opt['disabled']);
                            $label = $status !== null ? "{$nama} ({$status})" : $nama;
                            ?>
                            <option value="<?= $esc($nama) ?>" <?= $disabled ? 'disabled' : '' ?>>
                                <?= $esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" name="tanggal" value="<?= $esc(date('Y-m-d')) ?>" required style="width: auto;">
                    <input type="text" name="waktu_mulai" placeholder="08:00" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" title="Format HH:MM, contoh 08:00" required style="width: 78px; text-align: center;">
                    <span class="muted">-</span>
                    <input type="text" name="waktu_selesai" placeholder="08:45" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" title="Format HH:MM, contoh 08:45" required style="width: 78px; text-align: center;">
                    <button type="submit" class="btn btn-primary">+ Tambah ke Antrean</button>
                </form>

                <form method="POST" action="/reset" style="margin: 0;" onsubmit="return confirm('Reset seluruh antrean dan stack saat ini?');">
                    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Reset</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="card spotlight">
    <div class="card-header" style="margin-bottom: 8px;">
        <h2>Sedang Responsi</h2>
        <?php if ($current): ?>
            <span class="badge badge-in_progress">Aktif Sekarang</span>
        <?php else: ?>
            <form method="POST" action="/next" style="margin: 0;">
                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                <button type="submit" class="btn btn-primary btn-sm">Panggil Berikutnya (Dequeue)</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($current): ?>
        <div class="item-title" style="font-size: 1.05rem;">
            <span><?= $esc($current['nama']) ?></span>
            <span class="badge badge-queued">
                <?= $esc($current['tanggal'] ?? '-') ?> &middot; <?= $esc($current['waktu'] ?? '-') ?>
            </span>
        </div>
        <div class="item-meta">Dipanggil pukul <?= $esc($current['dipanggil_pada'] ?? '-') ?></div>

        <div class="grid-2" style="margin-top: 12px;">
            <form method="POST" action="/selesai" class="inline-actions" style="margin: 0;">
                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                <input type="text" name="catatan_hasil" placeholder="Catatan selesai (opsional)" style="flex: 1;">
                <button type="submit" class="btn btn-success btn-sm">Selesai &rarr; Stack</button>
            </form>

            <form method="POST" action="/batal" class="inline-actions" style="margin: 0;">
                <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
                <input type="text" name="alasan_batal" placeholder="Alasan tidak hadir / bentrok" required style="flex: 1;">
                <button type="submit" class="btn btn-danger btn-sm">Batalkan &rarr; Stack</button>
            </form>
        </div>
    <?php else: ?>
        <p class="muted" style="margin: 0;">Slot kosong. Klik <strong>Panggil Berikutnya (Dequeue)</strong> untuk memanggil kelompok prioritas terdepan dari Queue.</p>
    <?php endif; ?>
</section>

<section class="kanban-board" aria-label="Papan Kanban Antrean Responsi">
    <div class="kanban-col kanban-done">
        <div class="kanban-col-head">
            <h3>Completed</h3>
            <span class="badge badge-completed"><?= count($completed) ?></span>
        </div>
        <?php if ($completed === []): ?>
            <p class="muted" style="margin: 0;">Belum ada kelompok yang selesai.</p>
        <?php else: ?>
            <ul class="stack-list">
                <?php foreach ($completed as $idx => $item): ?>
                    <li class="kanban-card <?= $idx === 0 ? 'is-top' : '' ?>">
                        <div class="item-title">
                            <span><?= $esc($item['nama']) ?></span>
                            <?php if ($idx === 0): ?>
                                <span class="badge badge-completed">TOP</span>
                            <?php endif; ?>
                        </div>
                        <div class="item-meta">Jadwal: <?= $esc($item['tanggal'] ?? '-') ?> &middot; <?= $esc($item['waktu'] ?? '-') ?></div>
                        <?php if (!empty($item['catatan_hasil'])): ?>
                            <div class="item-meta">Catatan: <?= $esc($item['catatan_hasil']) ?></div>
                        <?php endif; ?>
                        <div class="item-meta">Selesai: <?= $esc($item['selesai_pada'] ?? '-') ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="kanban-col kanban-queue">
        <div class="kanban-col-head">
            <h3>Antrian Responsi</h3>
            <span class="badge badge-queued"><?= count($queue) ?></span>
        </div>
        <?php if ($queue === []): ?>
            <p class="muted" style="margin: 0;">Antrean masih kosong.</p>
        <?php else: ?>
            <ul class="queue-list">
                <?php foreach ($queue as $idx => $item): ?>
                    <li class="kanban-card <?= $idx === 0 ? 'is-top' : '' ?>">
                        <div class="item-title">
                            <span><?= $esc($item['nama']) ?></span>
                            <span class="badge <?= $idx === 0 ? 'badge-live' : '' ?>">
                                <?= $idx === 0 ? 'FRONT #1' : '#' . ($idx + 1) ?>
                            </span>
                        </div>
                        <div class="item-meta">Jadwal: <?= $esc($item['tanggal'] ?? '-') ?> &middot; <?= $esc($item['waktu'] ?? '-') ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="kanban-col kanban-cancel">
        <div class="kanban-col-head">
            <h3>Cancelled</h3>
            <span class="badge badge-cancelled"><?= count($cancelled) ?></span>
        </div>
        <?php if ($cancelled === []): ?>
            <p class="muted" style="margin: 0;">Belum ada kelompok dibatalkan.</p>
        <?php else: ?>
            <ul class="stack-list">
                <?php foreach ($cancelled as $idx => $item): ?>
                    <li class="kanban-card <?= $idx === 0 ? 'is-top' : '' ?>">
                        <div class="item-title">
                            <span><?= $esc($item['nama']) ?></span>
                            <?php if ($idx === 0): ?>
                                <span class="badge badge-cancelled">TOP</span>
                            <?php endif; ?>
                        </div>
                        <div class="item-meta">Jadwal: <?= $esc($item['tanggal'] ?? '-') ?> &middot; <?= $esc($item['waktu'] ?? '-') ?></div>
                        <div class="item-meta">Alasan: <?= $esc($item['alasan_batal'] ?? '-') ?></div>
                        <div class="item-meta">Dibatalkan: <?= $esc($item['dibatalkan_pada'] ?? '-') ?></div>
                        <div style="margin-top: 8px;">
                            <a class="btn btn-secondary btn-sm" href="/rescheduele?name=<?= $esc(rawurlencode((string) ($item['nama'] ?? ''))) ?>">Reschedule</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
