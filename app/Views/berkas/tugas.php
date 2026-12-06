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
    <table class="tabel-berkas">
        <thead>
            <tr>
                <th>No. Register</th>
                <th>Jenis Izin</th>
                <th>Pemohon</th>
                <th>Tanggal Terima</th>
                <th><?= $modePeran ? 'Tahap Dikerjakan' : 'Kegiatan Sekarang' ?></th>
                <?php if ($modePeran): ?><th>Posisi Sekarang</th><?php endif; ?>
                <?php if (! $semua): ?><th>Status Saya</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($daftar)): ?>
            <tr><td class="kosong" colspan="<?= $modePeran ? 6 : ($semua ? 5 : 6) ?>">
                <?= $modePeran ? 'Belum ada berkas yang dikerjakan peran ini.' : 'Tidak ada tugas saat ini.' ?>
            </td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $row): ?>
            <?php
            $perlu = (! $semua && ($row['status_saya'] ?? '') === 'menunggu');
            $tujuan = site_url('berkas/' . $row['id']) . ($modePeran ? '?peran=' . urlencode($peranFilter ?? '') : '');
            ?>
            <tr class="baris-klik <?= $perlu ? 'baris-aktif' : '' ?>" data-href="<?= esc($tujuan) ?>">
                <td><a class="no-reg" href="<?= esc($tujuan) ?>"><?= esc($row['nomor_register']) ?></a></td>
                <td class="kolom-jenis"><?= esc($row['nama_jenis']) ?></td>
                <td><?= esc($row['nama_pemohon']) ?></td>
                <td class="kolom-rapat"><?= esc(date('d-m-Y', strtotime($row['tanggal_terima']))) ?></td>
                <td><?= esc($row['kegiatan']) ?></td>
                <?php if ($modePeran): ?>
                    <td class="kolom-rapat">
                        <?php if ($row['status'] === 'selesai'): ?>
                            <span class="badge hijau">Selesai</span>
                        <?php else: ?>
                            <span class="badge kuning"><?= esc($row['kegiatan_sekarang'] ?? 'Diproses') ?></span>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
                <?php if (! $semua): ?>
                    <td class="kolom-rapat">
                        <?php if ($perlu): ?>
                            <span class="badge kuning">Perlu dikerjakan</span>
                        <?php else: ?>
                            <span class="badge hijau">Bagian saya selesai</span>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <script>
    document.querySelectorAll('tr.baris-klik').forEach(function (tr) {
        tr.addEventListener('click', function (e) {
            if (e.target.closest('a')) { return; }
            window.location.href = tr.dataset.href;
        });
    });
    </script>
<?= $this->endSection() ?>