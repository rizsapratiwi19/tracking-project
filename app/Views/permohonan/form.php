<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="judul-baris">
        <h2><?= esc($judul) ?></h2>
    </div>

    <div class="chip-baris">
        <span class="chip"><small>Jenis izin</small><strong><?= esc($jenis['nama']) ?></strong></span>
        <span class="chip"><small>Register</small><strong><?= $proses === 'pencabutan' ? 'Register Pencabutan' : 'Register Masuk' ?></strong></span>
        <span class="chip"><small>Kategori</small><strong><?= esc($kategori['nama']) ?></strong></span>
    </div>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="notif error">
            <?php foreach (session()->getFlashdata('errors') as $pesan): ?>
                <div><?= esc($pesan) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($kolom)): ?>
        <div class="panel sempit">
            <p>Format kategori ini belum punya kolom isian. Tambahkan lewat menu Format Register.</p>
        </div>
    <?php else: ?>
    <div class="panel sempit">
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

            <div class="aksi-baris form-aksi">
                <button class="btn" type="submit">Simpan</button>
                <a class="btn abu" href="<?= esc(site_url('permohonan') . '?jenis=' . $jenis['id'] . '&proses=' . $proses) ?>">Batal</a>
            </div>
        </form>
    </div>
    <?php endif; ?>
<?= $this->endSection() ?>