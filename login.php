<?php
require_once __DIR__ . '/config/app.php';
if (is_logged_in()) {
    redirect('index.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    // Akun awal untuk pengembangan lokal. Ganti dengan tabel users dan password_hash
    // sebelum aplikasi dipakai di lingkungan produksi.
    if ($username === 'admin' && $password === 'admin123') {
        session_regenerate_id(true);
        $_SESSION['user'] = ['username' => 'admin', 'name' => 'Administrator'];
        redirect('index.php');
    }
    $error = 'Username atau password tidak sesuai.';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <form class="login-card" method="post">
        <div class="brand-mark">M</div>
        <h1>Masuk ke Mango Monitoring</h1>
        <p class="muted">Dashboard pemantauan kematangan mangga</p>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <label>Username</label>
        <input name="username" autocomplete="username" required>
        <label>Password</label>
        <input type="password" name="password" autocomplete="current-password" required>
        <button class="btn btn-primary btn-block" type="submit">Masuk</button>
        <p class="hint">Akun pengembangan: <b>admin</b> / <b>admin123</b></p>
    </form>
</body>
</html>
