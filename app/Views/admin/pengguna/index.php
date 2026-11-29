<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $idSaya = (int) session()->get('user_id'); ?>

<div class="judul-baris">
    <h2>Pengguna</h2>
    <a class="btn" href="<?= site_url('admin/pengguna/tambah') ?>">+ Tambah Pengguna</a>
</div>

<div class="tabel-geser">
    <table class="tabel-pegawai">
        <thead>
            <tr>
                <th>Pegawai</th>
                <th>NIP</th>
                <th>Jabatan</th>
                <th>Peran</th>
                <th>Kontak</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($daftar as $row): ?>
            <?php
            $menunggu = ($row['status_akun'] ?? 'aktif') === 'menunggu';
            ?>
            <tr>
                <td>
                    <div class="pegawai-sel">
                        <?php if (! empty($row['foto'])): ?>
                            <img class="foto-kecil" src="<?= base_url($row['foto']) ?>" alt="Foto <?= esc($row['nama']) ?>">
                        <?php else: ?>
                            <span class="foto-kecil foto-inisial"><?= esc(mb_strtoupper(mb_substr($row['nama'], 0, 1))) ?></span>
                        <?php endif; ?>
                        <div>
                            <strong><?= esc($row['nama']) ?></strong><br>
                            <small><?= esc($row['username'] ?? '') ?></small>
                        </div>
                    </div>
                </td>
                <td><?= esc($row['nip'] ?? '-') ?: '-' ?></td>
                <td>
                    <?= esc($row['jabatan'] ?? '-') ?: '-' ?><br>
                    <small><?= esc($row['unit_kerja'] ?? '') ?></small>
                </td>
                <td><?= esc($daftarPeran[$row['peran']] ?? $row['peran']) ?></td>
                <td>
                    <small><?= esc($row['no_hp'] ?? '-') ?: '-' ?></small><br>
                    <small><?= esc($row['email'] ?? '') ?></small>
                </td>
                <td>
                    <?php if ($menunggu): ?>
                        <span class="badge kuning">Menunggu</span>
                    <?php elseif ($row['aktif']): ?>
                        <span class="badge hijau">Aktif</span>
                    <?php else: ?>
                        <span class="badge merah">Nonaktif</span>
                    <?php endif; ?>
                </td>
                <td class="kolom-aksi">
                    <div class="aksi-baris satu-baris">
                        <?php if ($menunggu): ?>
                            <a class="btn kecil" href="<?= site_url('persetujuan-akun') ?>">Proses</a>
                        <?php else: ?>
                            <a class="btn kecil" href="<?= site_url('admin/pengguna/ubah/' . $row['id']) ?>">Ubah</a>

                            <form action="<?= site_url('admin/pengguna/status/' . $row['id']) ?>" method="post">
                                <?= csrf_field() ?>
                                <button class="btn kecil abu" type="submit"><?= $row['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                            </form>

                            <?php if ((int) $row['id'] !== $idSaya): ?>
                                <form action="<?= site_url('admin/pengguna/hapus/' . $row['id']) ?>" method="post"
                                      onsubmit="return confirm('Hapus akun <?= esc($row['nama'], 'js') ?>? Tindakan ini tidak bisa dibatalkan.');">
                                    <?= csrf_field() ?>
                                    <button class="btn kecil merah" type="submit">Hapus</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>