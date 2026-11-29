<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$jenisDipilih = service('request')->getGet('jenis');
$tampilKartu  = empty($daftarJenis) || empty($jenisDipilih);

if ($tampilKartu && ! empty($daftarJenis)) {
    $db = db_connect();

    $jmlKategori = [];
    foreach ($db->query('SELECT jenis_izin_id, COUNT(*) AS n FROM kategori_register WHERE aktif = 1 GROUP BY jenis_izin_id')->getResultArray() as $r) {
        $jmlKategori[(int) $r['jenis_izin_id']] = (int) $r['n'];
    }

    $jmlKolom = [];
    foreach ($db->query(
        'SELECT k.jenis_izin_id, COUNT(c.id) AS n
           FROM kategori_register k
           JOIN kolom_register c ON c.kategori_id = k.id
          WHERE k.aktif = 1 AND c.aktif = 1
          GROUP BY k.jenis_izin_id'
    )->getResultArray() as $r) {
        $jmlKolom[(int) $r['jenis_izin_id']] = (int) $r['n'];
    }
}
?>

<?php if (empty($daftarJenis)): ?>
    <h2>Format Register</h2>
    <p>Belum ada jenis izin.</p>

<?php elseif ($tampilKartu): ?>
    <h2>Format Register</h2>
    <p>Pilih jenis izin untuk mengatur kategori register dan kolom tabelnya.</p>

    <div class="fr-grid">
        <?php foreach ($daftarJenis as $j): ?>
            <?php $idJ = (int) $j['id']; ?>
            <a class="fr-kartu" href="<?= esc(site_url('admin/format-register') . '?jenis=' . $idJ) ?>">
                <span class="fr-judul"><?= esc($j['nama']) ?></span>
                <span class="fr-angka"><?= $jmlKategori[$idJ] ?? 0 ?></span>
                <span class="fr-ket">kategori register aktif</span>
                <span class="fr-ket"><?= $jmlKolom[$idJ] ?? 0 ?> kolom aktif</span>
                <span class="fr-link">Atur format &rarr;</span>
            </a>
        <?php endforeach; ?>
    </div>

<?php else: ?>
    <h2>Format Register: <?= esc($jenis['nama']) ?></h2>
    <p>Atur kategori register dan kolom tabelnya untuk jenis izin ini.</p>

    <?php if ($jenis['punya_pencabutan']): ?>
        <div class="fr-proses-baris">
            <a class="fr-proses <?= $proses === 'permohonan' ? 'aktif' : '' ?>"
               href="<?= esc(site_url('admin/format-register') . '?jenis=' . $jenis['id'] . '&proses=permohonan') ?>">
                <span class="fr-proses-judul">Register Masuk</span>
                <span class="fr-proses-ket">Berkas permohonan izin</span>
            </a>
            <a class="fr-proses <?= $proses === 'pencabutan' ? 'aktif' : '' ?>"
               href="<?= esc(site_url('admin/format-register') . '?jenis=' . $jenis['id'] . '&proses=pencabutan') ?>">
                <span class="fr-proses-judul">Register Pencabutan</span>
                <span class="fr-proses-ket">Berkas pencabutan izin</span>
            </a>
        </div>
    <?php endif; ?>

    <p>
        <a class="btn" href="<?= esc(site_url('admin/format-register/kategori/tambah') . '?jenis=' . $jenis['id'] . '&proses=' . $proses) ?>">+ Tambah Kategori</a>
    </p>

    <div class="tabel-geser">
    <table class="tabel-pegawai">
        <thead>
            <tr>
                <th>Urutan</th>
                <th>Nama kategori</th>
                <th>Kolom aktif</th>
                <th>Berkas</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($kategori)): ?>
            <tr><td colspan="6">Belum ada kategori.</td></tr>
        <?php endif; ?>
        <?php foreach ($kategori as $k): ?>
            <tr>
                <td><?= esc($k['urutan']) ?></td>
                <td><?= esc($k['nama']) ?></td>
                <td><?= (int) $k['jumlah_kolom'] ?></td>
                <td><?= (int) $k['jumlah_berkas'] ?></td>
                <td><?= $k['aktif'] ? 'Aktif' : 'Nonaktif' ?></td>
                <td class="kolom-aksi">
                    <div class="aksi-baris satu-baris empat">
                        <a class="btn kecil" href="<?= site_url('admin/format-register/editor/' . $k['id']) ?>">Kolom</a>
                        <a class="btn kecil abu" href="<?= site_url('admin/format-register/kategori/ubah/' . $k['id']) ?>">Ubah</a>

                        <form action="<?= site_url('admin/format-register/kategori/status/' . $k['id']) ?>" method="post">
                            <?= csrf_field() ?>
                            <button class="btn kecil abu" type="submit"><?= $k['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>

                        <form action="<?= site_url('admin/format-register/kategori/hapus/' . $k['id']) ?>" method="post"
                              data-konfirmasi="<?= esc('Hapus kategori ' . $k['nama'] . ' beserta semua kolomnya? Tindakan ini tidak bisa dibatalkan.') ?>">
                            <?= csrf_field() ?>
                            <button class="btn kecil merah" type="submit">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <p style="margin-top:16px">
        <a class="btn" href="<?= site_url('admin/format-register') ?>">Kembali</a>
    </p>
<?php endif; ?>
<?= $this->endSection() ?>