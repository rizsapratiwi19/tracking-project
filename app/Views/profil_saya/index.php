<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$peranLabel = ucwords(str_replace('_', ' ', (string) ($akun['peran'] ?? '')));
$punyaFoto  = ! empty($akun['foto']);
$inisial    = mb_strtoupper(mb_substr((string) ($akun['nama'] ?? '?'), 0, 1));
?>
<div class="profil-satu">

    <!-- Kepala profil -->
    <div class="profil-kepala">
        <div class="profil-avatar">
            <img id="foto-tampil" src="<?= $punyaFoto ? base_url($akun['foto']) : '' ?>" alt="Foto profil" class="<?= $punyaFoto ? '' : 'sembunyi' ?>">
            <div id="foto-inisial" class="inisial <?= $punyaFoto ? 'sembunyi' : '' ?>"><?= esc($inisial) ?></div>
        </div>

        <div class="profil-identitas">
            <h2><?= esc($akun['nama'] ?? '-') ?></h2>
            <div>
                <span class="badge hitung"><?= esc($peranLabel) ?></span>
                <small><?= esc($akun['nip'] ?? '-') ?> &middot; <?= esc($akun['jabatan'] ?? '-') ?></small>
            </div>
            <div class="profil-foto-aksi">
                <button type="button" class="btn kecil" id="btn-foto">Ubah foto</button>
                <button type="button" class="btn kecil abu" id="btn-hapus-foto">Hapus foto</button>
                <small>JPG, PNG, atau WEBP, maks. 2 MB. Klik "Simpan perubahan" untuk menerapkan.</small>
            </div>
        </div>
    </div>

    <!-- Satu form: data di kiri, sandi di kanan, satu tombol simpan -->
    <form id="form-profil" class="profil-isi" method="post" action="<?= site_url('profil-saya/simpan') ?>" enctype="multipart/form-data" autocomplete="off">
        <?= csrf_field() ?>
        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" hidden>
        <input type="hidden" id="hapus-foto" name="hapus_foto" value="0">

        <div class="profil-dua">
            <!-- Kiri: data pegawai -->
            <section class="profil-kolom">
                <h3>Edit Profil</h3>

                <div class="profil-form-grid">
                    <div class="form-baris">
                        <label>Nama lengkap</label>
                        <input type="text" value="<?= esc($akun['nama'] ?? '') ?>" readonly>
                    </div>

                    <div class="form-baris">
                        <label>NIP</label>
                        <input type="text" value="<?= esc($akun['nip'] ?? '-') ?>" readonly>
                    </div>

                    <div class="form-baris">
                        <label for="jabatan">Jabatan</label>
                        <input type="text" id="jabatan" name="jabatan" value="<?= esc(old('jabatan', $akun['jabatan'] ?? '')) ?>" maxlength="100" required>
                    </div>

                    <div class="form-baris">
                        <label for="unit_kerja">Bidang / unit kerja</label>
                        <input type="text" id="unit_kerja" name="unit_kerja" value="<?= esc(old('unit_kerja', $akun['unit_kerja'] ?? '')) ?>" maxlength="100">
                    </div>

                    <div class="form-baris">
                        <label for="no_hp">No. HP</label>
                        <input type="text" id="no_hp" name="no_hp" value="<?= esc(old('no_hp', $akun['no_hp'] ?? '')) ?>" inputmode="tel" maxlength="20">
                    </div>

                    <div class="form-baris">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= esc(old('email', $akun['email'] ?? '')) ?>" maxlength="100">
                    </div>
                </div>

                <p class="profil-catatan">Nama, NIP, dan peran diubah oleh admin.</p>
            </section>

            <!-- Kanan: ganti sandi -->
            <section class="profil-kolom">
                <h3>Ganti Sandi</h3>

                <div class="profil-form-grid satu">
                    <div class="form-baris">
                        <label for="sandi_lama">Sandi lama</label>
                        <input type="password" id="sandi_lama" name="sandi_lama" autocomplete="new-password">
                    </div>

                    <div class="form-baris">
                        <label for="sandi_baru">Sandi baru (min. 8 karakter)</label>
                        <input type="password" id="sandi_baru" name="sandi_baru" autocomplete="new-password">
                    </div>

                    <div class="form-baris">
                        <label for="sandi_ulang">Ulangi sandi baru</label>
                        <input type="password" id="sandi_ulang" name="sandi_ulang" autocomplete="new-password">
                    </div>
                </div>

                <p class="profil-catatan">Kosongkan bagian ini kalau tidak ingin mengganti sandi.</p>
            </section>
        </div>

        <div class="profil-aksi">
            <button type="submit" class="btn">Simpan perubahan</button>
        </div>
    </form>
</div>

<script>
(function () {
    var input   = document.getElementById('foto');
    var tampil  = document.getElementById('foto-tampil');
    var inisial = document.getElementById('foto-inisial');
    var hapus   = document.getElementById('hapus-foto');

    document.getElementById('btn-foto').addEventListener('click', function () { input.click(); });

    input.addEventListener('change', function () {
        var f = input.files[0];

        if (! f) { return; }

        var baca = new FileReader();

        baca.onload = function (e) {
            tampil.src = e.target.result;
            tampil.classList.remove('sembunyi');
            inisial.classList.add('sembunyi');
            hapus.value = '0';
        };

        baca.readAsDataURL(f);
    });

    document.getElementById('btn-hapus-foto').addEventListener('click', function () {
        input.value = '';
        tampil.classList.add('sembunyi');
        inisial.classList.remove('sembunyi');
        hapus.value = '1';
    });
})();
</script>
<?= $this->endSection() ?>