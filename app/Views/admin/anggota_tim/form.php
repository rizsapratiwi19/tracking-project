<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$ubah  = ! empty($item);
$nilai = static fn (string $kunci, string $kolom) => old($kunci, $ubah ? ($item[$kolom] ?? '') : '');
$pilih = old('kedudukan', $ubah ? $item['kedudukan_default'] : 'Tim Teknis');
?>
    <h2><?= $ubah ? 'Ubah Anggota Tim' : 'Tambah Anggota Tim' ?></h2>

    <div class="panel form-lebar">
        <form action="<?= $ubah ? site_url('admin/anggota-tim/perbarui/' . $item['id']) : site_url('admin/anggota-tim/simpan') ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>

            <div class="form-baris">
                <label for="nama">Nama (beserta gelar)</label>
                <input type="text" id="nama" name="nama" maxlength="150" required value="<?= esc($nilai('nama', 'nama')) ?>">
            </div>

            <div class="form-baris">
                <label for="nip">NIP</label>
                <input type="text" id="nip" name="nip" maxlength="30" required value="<?= esc($nilai('nip', 'nip')) ?>"
                       placeholder="Contoh: 19731003 200312 1 005">
            </div>

            <div class="form-baris">
                <label for="jabatan">Instansi / jabatan</label>
                <input type="text" id="jabatan" name="jabatan" maxlength="255" required value="<?= esc($nilai('jabatan', 'jabatan')) ?>"
                       placeholder="Contoh: Penata Perizinan Ahli Muda, Dinas Penanaman Modal dan Tenaga Kerja Kota Singkawang">
            </div>

            <div class="form-baris">
                <label for="kedudukan">Kedudukan biasa dalam tim</label>
                <select id="kedudukan" name="kedudukan">
                    <?php foreach ($kedudukan as $k): ?>
                        <option value="<?= esc($k) ?>" <?= $pilih === $k ? 'selected' : '' ?>><?= esc($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <p>
                <button class="btn" type="submit">Simpan</button>
                <a class="btn abu" href="<?= site_url('admin/anggota-tim') ?>">Batal</a>
            </p>
        </form>
    </div>
<?= $this->endSection() ?>