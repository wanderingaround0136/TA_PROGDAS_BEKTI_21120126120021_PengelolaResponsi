<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<h1>Login Asprak</h1>
<form method="POST" action="/asprak/login">
    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
    <label>Password Asprak: <input type="password" name="password" required></label>
    <button type="submit">Masuk</button>
</form>
