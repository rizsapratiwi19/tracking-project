<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2><?= esc($judul) ?></h2>
    <p>
        Jenis izin: <strong><?= esc($jenis['nama']) ?></strong>
        (<?= $proses === 'pencabutan' ? 'Register Pencabutan' : 'Register Masuk' ?>)
    </p>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="notif error">
            <?php foreach (session()->getFlashdata('errors') as $pesan): ?>
                <div><?= esc($pesan) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="<?= $aksi ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="jenis_izin_id" value="<?= esc($jenis['id']) ?>">
        <input type="hidden" name="jenis_proses" value="<?= esc($proses) ?>">

        <div class="form-baris">
            <label for="nama">Nama kategori</label>
            <input type="text" name="nama" id="nama" value="<?= esc(old('nama', $item['nama'] ?? '')) ?>" required>
        </div>

        <div class="form-baris">
            <label for="urutan">Urutan tampil</label>
            <input type="number" name="urutan" id="urutan" value="<?= esc(old('urutan', $item['urutan'] ?? 0)) ?>">
        </div>

        <button class="btn" type="submit">Simpan</button>
        <a class="btn abu" href="<?= esc(site_url('admin/format-register') . '?jenis=' . $jenis['id'] . '&proses=' . $proses) ?>">Batal</a>
    </form>
<?= $this->endSection() ?>