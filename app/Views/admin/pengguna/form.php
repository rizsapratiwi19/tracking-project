<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$ubah      = ! empty($item);
$errors    = session()->getFlashdata('errors');
$punyaFoto = $ubah && ! empty($item['foto']);
$dirinya   = $ubah && (int) $item['id'] === (int) session()->get('user_id');
?>

<div class="judul-baris">
    <h2><?= esc($judul) ?></h2>
</div>

<?php if (! empty($errors)): ?>
    <div class="notif error">
        <?php foreach ((array) $errors as $e): ?>
            <div><?= esc($e) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" action="<?= esc($aksi) ?>" enctype="multipart/form-data" autocomplete="off">
    <?= csrf_field() ?>

    <div class="panel form-lebar">
        <div class="form-foto">
            <?php if ($punyaFoto): ?>
                <img class="foto-kecil foto-besar" src="<?= base_url($item['foto']) ?>" alt="Foto">
            <?php else: ?>
                <span class="foto-kecil foto-besar foto-inisial"><?= esc(mb_strtoupper(mb_substr((string) ($item['nama'] ?? '+'), 0, 1))) ?></span>
            <?php endif; ?>

            <div>
                <label for="foto" style="font-weight: 600;">Foto profil</label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                <small>JPG, PNG, atau WEBP, maksimal 2 MB.</small>
                <?php if ($punyaFoto): ?>
                    <label class="pilihan" style="margin-top: 6px;"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto saat ini</label>
                <?php endif; ?>
            </div>
        </div>

        <div class="profil-form-grid">
            <div class="form-baris">
                <label for="nama">Nama pegawai</label>
                <input type="text" id="nama" name="nama" value="<?= esc(old('nama', $item['nama'] ?? '')) ?>" maxlength="100" required>
            </div>

            <div class="form-baris">
                <label for="username">Username (huruf dan angka, tanpa spasi)</label>
                <input type="text" id="username" name="username" value="<?= esc(old('username', $item['username'] ?? '')) ?>" maxlength="50" required>
            </div>

            <div class="form-baris">
                <label for="nip">NIP</label>
                <input type="text" id="nip" name="nip" value="<?= esc(old('nip', $item['nip'] ?? '')) ?>" inputmode="numeric" maxlength="25">
            </div>

            <div class="form-baris">
                <label for="peran">Peran</label>
                <select id="peran" name="peran" <?= $dirinya ? 'disabled' : '' ?>>
                    <?php foreach ($daftarPeran as $kode => $label): ?>
                        <option value="<?= esc($kode) ?>" <?= old('peran', $item['peran'] ?? '') === $kode ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($dirinya): ?>
                    <input type="hidden" name="peran" value="<?= esc($item['peran']) ?>">
                    <small>Peran akun sendiri tidak dapat diubah.</small>
                <?php endif; ?>
            </div>

            <div class="form-baris">
                <label for="jabatan">Jabatan</label>
                <input type="text" id="jabatan" name="jabatan" value="<?= esc(old('jabatan', $item['jabatan'] ?? '')) ?>" maxlength="100">
            </div>

            <div class="form-baris">
                <label for="unit_kerja">Bidang / unit kerja</label>
                <input type="text" id="unit_kerja" name="unit_kerja" value="<?= esc(old('unit_kerja', $item['unit_kerja'] ?? '')) ?>" maxlength="100">
            </div>

            <div class="form-baris">
                <label for="no_hp">No. HP</label>
                <input type="text" id="no_hp" name="no_hp" value="<?= esc(old('no_hp', $item['no_hp'] ?? '')) ?>" inputmode="tel" maxlength="20">
            </div>

            <div class="form-baris">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= esc(old('email', $item['email'] ?? '')) ?>" maxlength="100">
            </div>

            <div class="form-baris">
                <label for="password"><?= $ubah ? 'Kata sandi baru (kosongkan jika tidak diubah)' : 'Kata sandi (minimal 8 karakter)' ?></label>
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" <?= $ubah ? '' : 'required' ?>>
            </div>
        </div>

        <div class="form-aksi">
            <button type="submit" class="btn">Simpan</button>
            <a class="btn abu" href="<?= site_url('admin/pengguna') ?>">Batal</a>
        </div>
    </div>
</form>
<?= $this->endSection() ?>