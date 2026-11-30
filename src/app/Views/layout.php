<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $esc($title ?? 'Sistem Antrean Responsi') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a class="brand" href="/">Antrean Responsi Praktikum</a>
            <nav class="nav">
                <a href="/">Papan Antrean</a>
                <a href="/ajukan">Ajukan Jadwal</a>
                <?php if (!empty($isAsprak)): ?>
                    <a class="nav-cta" href="/asprak">Dashboard Asprak</a>
                <?php else: ?>
                    <a class="nav-cta" href="/asprak/login">Login Asprak</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if (!empty($flash)): ?>
            <?php $flashClass = ($flash['type'] ?? '') === 'error' ? 'alert-error' : 'alert-success'; ?>
            <div class="alert <?= $flashClass ?>" role="alert">
                <?= $esc($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="footer">
        <div class="container">
            Sistem Antrean Responsi Praktikum &middot; PHP Native MVC &middot; Queue (FIFO) &amp; Stack (LIFO)
        </div>
    </footer>
</body>
</html>
