<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="judul-baris">
        <h2>Format Berita Acara</h2>
    </div>

    <p style="margin:0 0 12px;color:#8d7767;font-size:13px;">
        Tiap jenis izin punya format berita acara sendiri. Jenis izin yang belum punya format belum bisa dibuatkan berita acaranya.
    </p>

    <div class="panel">
        <div class="tabel-geser">
            <table class="tabel-pegawai">
                <thead>
                    <tr>
                        <th>Jenis Izin</th>
                        <th>Judul Berita Acara</th>
                        <th>Status</th>
                        <th class="kolom-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $d): ?>
                    <tr>
                        <td><?= esc($d['nama']) ?></td>
                        <td><?= $d['lengkap'] ? esc($d['judul']) : '-' ?></td>
                        <td>
                            <?php if ($d['lengkap']): ?>
                                Sudah ada &middot; <?= (int) $d['jumlah_isian'] ?> isian
                            <?php elseif ($d['format_id']): ?>
                                Belum lengkap
                            <?php else: ?>
                                Belum ada
                            <?php endif; ?>
                        </td>
                        <td class="kolom-aksi">
                            <a class="btn kecil" href="<?= site_url('admin/format-ba/' . $d['id']) ?>">
                                <?= $d['lengkap'] ? 'Atur format' : 'Buat format' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (! $daftar): ?>
                    <tr><td colspan="4">Belum ada jenis izin.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?= $this->endSection() ?>