<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2>Anggota Tim</h2>
    <p>Daftar pegawai yang dipakai pada surat tugas. Cukup diisi sekali, lalu tinggal dipilih saat membuat surat.</p>

    <p><a class="btn" href="<?= site_url('admin/anggota-tim/tambah') ?>">+ Tambah Anggota</a></p>

    <div class="tabel-geser">
    <table class="tabel-pegawai">
        <thead>
            <tr>
                <th>Nama</th>
                <th>NIP</th>
                <th>Instansi / Jabatan</th>
                <th>Kedudukan biasa</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($anggota)): ?>
            <tr><td colspan="6">Belum ada anggota. Klik "Tambah Anggota" untuk memulai.</td></tr>
        <?php endif; ?>
        <?php foreach ($anggota as $a): ?>
            <tr>
                <td><?= esc($a['nama']) ?></td>
                <td><?= esc($a['nip']) ?></td>
                <td><?= esc($a['jabatan']) ?></td>
                <td><?= esc($a['kedudukan_default']) ?></td>
                <td><?= $a['aktif'] ? 'Aktif' : 'Nonaktif' ?></td>
                <td class="kolom-aksi">
                    <div class="aksi-baris satu-baris">
                        <a class="btn kecil abu" href="<?= site_url('admin/anggota-tim/ubah/' . $a['id']) ?>">Ubah</a>

                        <form action="<?= site_url('admin/anggota-tim/status/' . $a['id']) ?>" method="post">
                            <?= csrf_field() ?>
                            <button class="btn kecil abu" type="submit"><?= $a['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>

                        <form action="<?= site_url('admin/anggota-tim/hapus/' . $a['id']) ?>" method="post"
                              data-konfirmasi="<?= esc('Hapus ' . $a['nama'] . ' dari daftar anggota?') ?>">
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
<?= $this->endSection() ?>