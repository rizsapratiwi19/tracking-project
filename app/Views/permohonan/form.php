<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2><?= esc($judul) ?></h2>
    <p>
        Jenis izin: <strong><?= esc($jenis['nama']) ?></strong>
        (<?= $proses === 'pencabutan' ? 'Register Pencabutan' : 'Register Masuk' ?>)<br>
        Kategori: <strong><?= esc($kategori['nama']) ?></strong>
    </p>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="notif error">
            <?php foreach (session()->getFlashdata('errors') as $pesan): ?>
                <div><?= esc($pesan) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($kolom)): ?>
        <p>Format kategori ini belum punya kolom isian. Tambahkan lewat menu Format Register.</p>
    <?php else: ?>
    <form action="<?= site_url('permohonan/simpan') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="jenis_izin_id" value="<?= esc($jenis['id']) ?>">
        <input type="hidden" name="kategori_id" value="<?= esc($kategori['id']) ?>">

        <div class="form-baris">
            <label for="tanggal_terima">Tanggal terima berkas *</label>
            <input type="date" name="tanggal_terima" id="tanggal_terima"
                   value="<?= esc(old('tanggal_terima', date('Y-m-d'))) ?>" max="<?= date('Y-m-d') ?>" required>
        </div>

        <?= view('partials/isian_dinamis', ['kolom' => $kolom, 'nilai' => $nilai]) ?>

        <?= view('partials/pilih_kegiatan', [
            'kegiatan'        => $kegiatan,
            'defaultKegiatan' => $defaultKegiatan ?? '',
        ]) ?>

        <?= view('partials/pemilih_penerima', [
            'pegawaiPerPeran' => $pegawaiPerPeran,
            'defaultPeran'    => $defaultPeran ?? '',
            'terpilih'        => (array) old('penerima', []),
        ]) ?>

        <button class="btn" type="submit">Simpan</button>
        <a class="btn abu" href="<?= esc(site_url('permohonan') . '?jenis=' . $jenis['id'] . '&proses=' . $proses) ?>">Batal</a>
    </form>
    <?php endif; ?>
<?= $this->endSection() ?>