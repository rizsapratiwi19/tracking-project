<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2>Dashboard</h2>
    <p>Selamat datang, <strong><?= esc(session()->get('nama')) ?></strong>.</p>

    <?php if (! empty($kartuTugas)): ?>
        <div class="kartu-baris">
            <?php foreach ($kartuTugas as $k): ?>
                <a class="kartu" href="<?= esc($k['url']) ?>" style="text-decoration:none; color:inherit;">
                    <div class="angka"><?= (int) $k['jumlah'] ?></div>
                    <div class="label"><?= esc($k['label']) ?> &rarr;</div>    
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h3>Ringkasan berkas, <?= esc($periode) ?></h3>
    <div class="kartu-baris">
        <div class="kartu"><div class="angka"><?= $masuk ?></div><div class="label">Berkas masuk</div></div>
        <div class="kartu"><div class="angka"><?= $proses ?></div><div class="label">Sedang diproses</div></div>
        <div class="kartu"><div class="angka"><?= $selesai ?></div><div class="label">Selesai</div></div>
    </div>

    <p>
        Daftar berkas per jenis izin ada di menu
        <a href="<?= site_url('berkas-perizinan') ?>"><strong>Berkas Perizinan</strong></a>.
    </p>
<?= $this->endSection() ?>