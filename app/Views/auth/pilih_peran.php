<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Tracking Perizinan</title>
    <link rel="stylesheet" href="<?= base_url('css/app.css') ?>?v=<?= @filemtime(FCPATH . 'css/app.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/login.css') ?>?v=<?= @filemtime(FCPATH . 'css/login.css') ?>">
</head>
<body class="login">
<div class="login-box">
    <div class="login-brand">
        <div class="logo">T</div>
        <h1>Tracking Perizinan</h1>
        <p>Mal Pelayanan Publik</p>
    </div>

    <h2>Masuk sebagai</h2>
    <?php foreach ($daftarPeran as $kode => $label): ?>
        <a class="peran" href="<?= site_url('login/' . $kode) ?>"><?= esc($label) ?></a>
    <?php endforeach; ?>
    <a class="login-link-daftar" href="<?= site_url('daftar') ?>">Belum punya akun? Daftar di sini</a>
</div>

<a class="admin" href="<?= site_url('login/admin') ?>">Login Admin</a>
</body>
</html>