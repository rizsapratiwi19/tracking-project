<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login <?= esc($labelPeran) ?></title>
    <link rel="stylesheet" href="<?= base_url('css/app.css') ?>?v=<?= @filemtime(FCPATH . 'css/app.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/login.css') ?>?v=<?= @filemtime(FCPATH . 'css/login.css') ?>">
</head>
<body class="login">
<div class="login-box">
    <div class="login-brand">
        <div class="logo">T</div>
        <h1>Tracking Perizinan</h1>
        <p>Login: <?= esc($labelPeran) ?></p>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="error"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?php if (empty($pengguna)): ?>
        <p>Belum ada akun aktif untuk peran ini.</p>
    <?php else: ?>
        <form action="<?= site_url('login/proses') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="peran" value="<?= esc($peran) ?>">

            <label for="pengguna_id">Nama</label>
            <select name="pengguna_id" id="pengguna_id" required>
                <?php foreach ($pengguna as $p): ?>
                    <option value="<?= esc($p['id']) ?>"><?= esc($p['nama']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="password">Kata sandi</label>
            <input type="password" name="password" id="password" required>

            <button class="btn masuk" type="submit">Masuk</button>
        </form>
    <?php endif; ?>

    <a class="kembali" href="<?= site_url('login') ?>">&larr; Pilih peran lain</a>
</div>
</body>
</html>