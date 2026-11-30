<?php
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<section class="card auth-box">
    <div class="card-header">
        <h1>Login Asprak</h1>
        <span class="badge">Akses Khusus</span>
    </div>
    <p class="muted">Masukkan password Asprak yang hash-nya tersimpan di file <code>src/.env</code>.</p>

    <form method="POST" action="/asprak/login">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">

        <div class="form-group">
            <label for="asprak-password">Password Asprak</label>
            <input id="asprak-password" type="password" name="password" placeholder="Masukkan password" required autofocus>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%;">Masuk ke Dashboard</button>
    </form>
</section>
