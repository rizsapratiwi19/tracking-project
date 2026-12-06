<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <?php $urlBatal = site_url('admin/format-register') . '?jenis=' . $jenis['id'] . '&proses=' . $proses; ?>

    <div class="fr-kepala">
        <div>
            <h2 class="fr-judul-halaman"><?= esc($judul) ?></h2>
            <div class="fr-info-jenis">
                <span class="fr-chip"><?= esc($jenis['nama']) ?></span>
                <span class="fr-chip fr-chip-emas"><?= $proses === 'pencabutan' ? 'Register Pencabutan' : 'Register Masuk' ?></span>
            </div>
        </div>
        <div class="fr-aksi-kepala">
            <a class="btn abu fr-keluar" href="<?= esc($urlBatal) ?>" title="Kembali" aria-label="Kembali">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="notif error">
            <?php foreach (session()->getFlashdata('errors') as $pesan): ?>
                <div><?= esc($pesan) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form class="fr-form-kartu" action="<?= $aksi ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="jenis_izin_id" value="<?= esc($jenis['id']) ?>">
        <input type="hidden" name="jenis_proses" value="<?= esc($proses) ?>">

        <div class="form-baris">
            <label for="nama">Nama kategori</label>
            <input type="text" name="nama" id="nama" value="<?= esc(old('nama', $item['nama'] ?? '')) ?>" required>
            <small>Nama yang tampil sebagai judul register, misalnya "Register Berkas Masuk Reklame".</small>
        </div>

        <div class="form-baris">
            <label for="urutan">Urutan tampil</label>
            <input type="number" name="urutan" id="urutan" value="<?= esc(old('urutan', $item['urutan'] ?? 0)) ?>">
            <small>Angka yang lebih kecil tampil lebih dulu.</small>
        </div>

        <div class="fr-form-aksi">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn abu" href="<?= esc($urlBatal) ?>">Batal</a>
        </div>
    </form>
<?= $this->endSection() ?>