<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2><?= esc($judul) ?></h2>
    <p>
        No. register: <strong><?= esc($p['nomor_register']) ?></strong><br>
        Kategori: <strong><?= esc($kategori['nama']) ?></strong>
    </p>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="notif error">
            <?php foreach (session()->getFlashdata('errors') as $pesan): ?>
                <div><?= esc($pesan) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="<?= site_url('permohonan/perbarui/' . $p['id']) ?>" method="post">
        <?= csrf_field() ?>

        <div class="form-baris">
            <label for="tanggal_terima">Tanggal terima berkas *</label>
            <input type="date" name="tanggal_terima" id="tanggal_terima"
                   value="<?= esc(old('tanggal_terima', $p['tanggal_terima'])) ?>" max="<?= date('Y-m-d') ?>" required>
        </div>

        <?= view('partials/isian_dinamis', ['kolom' => $kolom, 'nilai' => $nilai]) ?>

        <button class="btn" type="submit">Simpan Perubahan</button>
        <a class="btn abu" href="<?= site_url('berkas/' . $p['id']) ?>">Batal</a>
    </form>
<?= $this->endSection() ?>