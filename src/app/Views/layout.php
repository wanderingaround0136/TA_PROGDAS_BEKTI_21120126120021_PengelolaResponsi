<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title ?? 'MVC App', ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body>
    <header><strong>Kerangka MVC PHP Native</strong></header>
    <hr>
    <main>
        <?= $content ?>
    </main>
</body>
</html>
