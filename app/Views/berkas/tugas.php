<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <?php $modePeran = $modePeran ?? false; ?>

    <div class="judul-baris">
        <h2><?= esc($judul) ?></h2>
        <span class="badge hitung"><?= count($daftar) ?> berkas</span>
    </div>
    <p class="subjudul">
        <?php if ($modePeran): ?>
            Semua berkas yang dikerjakan peran ini, yang sudah selesai maupun yang belum.
        <?php else: ?>
            <?= $semua ? 'Semua berkas yang sedang diproses.' : 'Berkas yang ditujukan kepada Anda.' ?>
        <?php endif; ?>
    </p>

    <div class="tabel-geser">
    <table>
        <thead>
            <tr>
                <th>No. Register</th>
                <th>Jenis Izin</th>
                <th>Pemohon</th>
                <th>Tanggal Terima</th>
                <th><?= $modePeran ? 'Tahap Dikerjakan' : 'Kegiatan Sekarang' ?></th>
                <?php if ($modePeran): ?><th>Posisi Sekarang</th><?php endif; ?>
                <?php if (! $semua): ?><th>Status Saya</th><?php endif; ?>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($daftar)): ?>
            <tr><td class="kosong" colspan="<?= $modePeran ? 7 : ($semua ? 6 : 7) ?>">
                <?= $modePeran ? 'Belum ada berkas yang dikerjakan peran ini.' : 'Tidak ada tugas saat ini.' ?>
            </td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $row): ?>
            <?php $perlu = (! $semua && ($row['status_saya'] ?? '') === 'menunggu'); ?>
            <tr class="<?= $perlu ? 'baris-aktif' : '' ?>">
                <td><strong><?= esc($row['nomor_register']) ?></strong></td>
                <td><?= esc($row['nama_jenis']) ?></td>
                <td><?= esc($row['nama_pemohon']) ?></td>
                <td><?= esc(date('d-m-Y', strtotime($row['tanggal_terima']))) ?></td>
                <td><?= esc($row['kegiatan']) ?></td>
                <?php if ($modePeran): ?>
                    <td>
                        <?php if ($row['status'] === 'selesai'): ?>
                            <span class="badge hijau">Selesai</span>
                        <?php else: ?>
                            <span class="badge kuning"><?= esc($row['kegiatan_sekarang'] ?? 'Diproses') ?></span>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
                <?php if (! $semua): ?>
                    <td>
                        <?php if ($perlu): ?>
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