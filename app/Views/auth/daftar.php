<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun Pegawai</title>
    <link rel="stylesheet" href="<?= base_url('css/app.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/login.css') ?>">
</head>
<body class="login daftar-halaman">
<div class="login-box daftar-box">
    <h2>Daftar Akun Pegawai</h2>
    <p class="daftar-ket">Isi data di bawah ini. Akun baru aktif setelah disetujui admin.</p>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="notif error"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('sukses')): ?>
        <div class="notif sukses"><?= esc(session()->getFlashdata('sukses')) ?></div>
        <a class="btn" href="<?= site_url('login') ?>">Kembali ke halaman login</a>
    <?php else: ?>
        <form method="post" action="<?= site_url('daftar') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="daftar-grid">
                <div class="penuh">
                    <label for="nama">Nama lengkap</label>
                    <input type="text" id="nama" name="nama" value="<?= esc(old('nama')) ?>" maxlength="100" required>
                </div>

                <div>
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= esc(old('username')) ?>" maxlength="50" pattern="[A-Za-z0-9]{3,50}" autocomplete="off" required>
                    <small>Huruf dan angka saja, tanpa spasi.</small>
                </div>

                <div>
                    <label for="nip">NIP</label>
                    <input type="text" id="nip" name="nip" value="<?= esc(old('nip')) ?>" inputmode="numeric" required>
                </div>

                <div>
                    <label for="jabatan">Jabatan</label>
                    <input type="text" id="jabatan" name="jabatan" value="<?= esc(old('jabatan')) ?>" maxlength="100" required>
                </div>

                <div>
                    <label for="unit_kerja">Bidang / unit kerja</label>
                    <input type="text" id="unit_kerja" name="unit_kerja" value="<?= esc(old('unit_kerja')) ?>" maxlength="100">
                </div>

                <div>
                    <label for="peran">Peran yang diajukan</label>
                    <select id="peran" name="peran" required>
                        <option value="">- pilih peran -</option>
                        <?php foreach ($peranDaftar as $kode => $label): ?>
                            <option value="<?= esc($kode) ?>" <?= old('peran') === $kode ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small>Admin dapat mengubahnya saat menyetujui.</small>
                </div>

                <div>
                    <label for="no_hp">No. HP</label>
                    <input type="text" id="no_hp" name="no_hp" value="<?= esc(old('no_hp')) ?>" inputmode="tel" maxlength="20">
                </div>

                <div>
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" maxlength="100">
                </div>

                <div class="penuh">
                    <label for="foto">Foto profil (boleh dikosongkan)</label>
                    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                    <small>Format JPG, PNG, atau WEBP, maksimal 2 MB.</small>
                </div>

                <div>
                    <label for="sandi">Sandi (minimal 8 karakter)</label>
                    <input type="password" id="sandi" name="sandi" minlength="8" required>
                </div>

                <div>
                    <label for="sandi_ulang">Ulangi sandi</label>
                    <input type="password" id="sandi_ulang" name="sandi_ulang" minlength="8" required>
                </div>
            </div>

            <div class="daftar-aksi">
                <button type="submit" class="btn">Kirim pendaftaran</button>
                <a class="btn abu" href="<?= site_url('login') ?>">Batal</a>
            </div>
        </form>
    <?php endif; ?>
</div>
</body>
</html>