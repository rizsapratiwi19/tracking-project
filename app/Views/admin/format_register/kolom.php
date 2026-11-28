<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2>Kolom: <?= esc($kategori['nama']) ?></h2>
    <p>
        <?= esc($kategori['nama_jenis']) ?>
        (<?= $kategori['jenis_proses'] === 'pencabutan' ? 'Register Pencabutan' : 'Register Masuk' ?>)
    </p>

    <p>
        <a class="btn" href="<?= site_url('admin/format-register/kategori/' . $kategori['id'] . '/kolom/tambah') ?>">+ Tambah Kolom</a>
        <a class="btn abu" href="<?= esc(site_url('admin/format-register') . '?jenis=' . $kategori['jenis_izin_id'] . '&proses=' . $kategori['jenis_proses']) ?>">Kembali</a>
    </p>

    <div class="tabel-geser">
    <table>
        <thead>
            <tr>
                <th>Urutan</th>
                <th>Nama kolom</th>
                <th>Jenis isian</th>
                <th>Wajib</th>
                <th>Di rekap</th>
                <th>Gabung di rekap</th>
                <th>Diisi oleh</th>
                <th>Pada kegiatan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($kolom)): ?>
            <tr><td colspan="10">Belum ada kolom.</td></tr>
        <?php endif; ?>
        <?php foreach ($kolom as $k): ?>
            <tr>
                <td><?= esc($k['urutan']) ?></td>
                <td><?= esc($k['label']) ?></td>
                <td><?= esc($tipe[$k['tipe']] ?? $k['tipe']) ?></td>
                <td><?= $k['wajib'] ? 'Ya' : 'Tidak' ?></td>
                <td><?= $k['tampil_rekap'] ? 'Ya' : 'Tidak' ?></td>
                <td><?= esc($k['kelompok_rekap'] ?: '-') ?></td>
                <td><?= esc($peran[$k['diisi_oleh_peran']] ?? '-') ?></td>
                <td><?= esc($k['diisi_pada_kegiatan'] ?: '-') ?></td>
                <td><?= $k['aktif'] ? 'Aktif' : 'Nonaktif' ?></td>
                <td>
                    <a class="btn kecil" href="<?= site_url('admin/format-register/kolom/ubah/' . $k['id']) ?>">Ubah</a>

                    <form action="<?= site_url('admin/format-register/kolom/status/' . $k['id']) ?>" method="post" style="display:inline;">
                        <?= csrf_field() ?>
                        <button class="btn kecil abu" type="submit"><?= $k['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?= $this->endSection() ?>