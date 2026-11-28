<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2><?= esc($judul) ?></h2>
    <p><?= $semua ? 'Semua berkas yang sedang diproses.' : 'Berkas yang ditujukan kepada Anda.' ?></p>

    <div class="tabel-geser">
    <table>
        <thead>
            <tr>
                <th>No. Register</th>
                <th>Jenis Izin</th>
                <th>Pemohon</th>
                <th>Tanggal Terima</th>
                <th>Kegiatan Sekarang</th>
                <?php if (! $semua): ?><th>Status Saya</th><?php endif; ?>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($daftar)): ?>
            <tr><td colspan="7">Tidak ada tugas saat ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $row): ?>
            <tr>
                <td><?= esc($row['nomor_register']) ?></td>
                <td><?= esc($row['nama_jenis']) ?></td>
                <td><?= esc($row['nama_pemohon']) ?></td>
                <td><?= esc(date('d-m-Y', strtotime($row['tanggal_terima']))) ?></td>
                <td><?= esc($row['kegiatan']) ?></td>
                <?php if (! $semua): ?>
                    <td>
                        <?php if (($row['status_saya'] ?? '') === 'menunggu'): ?>
                            <span class="badge kuning">Perlu dikerjakan</span>
                        <?php else: ?>
                            <span class="badge hijau">Bagian saya selesai</span>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
                <td><a class="btn kecil" href="<?= site_url('berkas/' . $row['id']) ?>">Buka</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?= $this->endSection() ?>