<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="judul-baris">
        <h2><?= esc($judul) ?></h2>
        <a class="btn" href="<?= site_url('arsip') ?>">Arsip Berkas Selesai</a>
    </div>
    <p class="subjudul">Pilih jenis izin untuk melihat rekap berkasnya. Angka di kartu adalah berkas masuk bulan <?= esc($periode) ?>.</p>

    <?php if (empty($daftarJenis)): ?>
        <div class="panel">
            <p class="kosong">Belum ada jenis izin aktif. Admin bisa menambahkannya lewat menu Master Data.</p>
        </div>
    <?php else: ?>
        <div class="jenis-grid">
            <?php foreach ($daftarJenis as $j): ?>
                <?php $h = $hitung[(int) $j['id']] ?? ['bulan_ini' => 0, 'diproses' => 0]; ?>
                <a class="jenis-kartu" href="<?= esc(site_url('berkas-perizinan') . '?jenis=' . $j['id']) ?>">
                    <h3><?= esc($j['nama']) ?></h3>
                    <div>
                        <div class="angka-jenis"><?= (int) $h['bulan_ini'] ?></div>
                        <small>berkas masuk bulan ini</small>
                    </div>
                    <small><?= (int) $h['diproses'] ?> sedang diproses</small>
                    <span class="lihat">Lihat rekap &rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?= $this->endSection() ?>