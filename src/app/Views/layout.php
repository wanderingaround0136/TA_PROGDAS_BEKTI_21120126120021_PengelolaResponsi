<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $esc($title ?? 'Sistem Antrean Responsi') ?></title>
</head>
<body>
    <header>
        <nav>
            <a href="/">Papan Antrean</a> |
            <a href="/ajukan">Ajukan Jadwal</a> |
            <?php if (!empty($isAsprak)): ?>
                <a href="/asprak">Dashboard Asprak</a>
            <?php else: ?>
                <a href="/asprak/login">Login Asprak</a>
            <?php endif; ?>
        </nav>
    </header>
    <hr>
    <main>
        <?php if (!empty($flash)): ?>
            <div data-flash="<?= $esc($flash['type']) ?>">
                <strong><?= $esc(strtoupper($flash['type'])) ?>:</strong>
                <?= $esc($flash['message']) ?>
            </div>
        <?php endif; ?>
        <?= $content ?>
    </main>
</body>
</html>
