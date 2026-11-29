<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="judul-baris">
    <h2>Persetujuan Akun</h2>
    <span class="badge hitung"><?= count($menunggu) ?> menunggu</span>
</div>
<p class="subjudul">Setujui pendaftar agar namanya muncul di pilihan login sesuai perannya.</p>

<?php if (empty($menunggu)): ?>
    <div class="panel"><p class="kosong">Tidak ada pendaftar yang menunggu persetujuan.</p></div>
<?php else: ?>
    <div class="tabel-geser">
        <table>
            <thead>
                <tr>
                    <th>Pegawai</th>
                    <th>Jabatan</th>
                    <th>Kontak</th>
                    <th>Peran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($menunggu as $p): ?>
                    <tr>
                        <td>
                            <div class="pegawai-sel">
                                <?php if (! empty($p['foto'])): ?>
                                    <img class="foto-kecil" src="<?= base_url($p['foto']) ?>" alt="Foto <?= esc($p['nama']) ?>">
                                <?php else: ?>
                                    <span class="foto-kecil foto-inisial"><?= esc(mb_strtoupper(mb_substr($p['nama'], 0, 1))) ?></span>
                                <?php endif; ?>
                                <div>
                                    <strong><?= esc($p['nama']) ?></strong><br>
                                    <small>NIP <?= esc($p['nip'] ?? '-') ?></small><br>
                                    <small>Daftar <?= ! empty($p['didaftar_pada']) ? esc(date('d-m-Y H:i', strtotime($p['didaftar_pada']))) : '-' ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?= esc($p['jabatan'] ?? '-') ?><br>
                            <small><?= esc($p['unit_kerja'] ?? '') ?></small>
                        </td>
                        <td>
                            <small><?= esc($p['no_hp'] ?? '-') ?></small><br>
                            <small><?= esc($p['email'] ?? '') ?></small>
                        </td>
                        <td>
                            <form id="setuju-<?= (int) $p['id'] ?>" method="post" action="<?= site_url('persetujuan-akun/' . (int) $p['id'] . '/setujui') ?>">
                                <?= csrf_field() ?>
                                <select name="peran" required>
                                    <?php foreach ($peranDaftar as $kode => $label): ?>
                                        <option value="<?= esc($kode) ?>" <?= $p['peran'] === $kode ? 'selected' : '' ?>><?= esc($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td>
                            <div class="aksi-baris" style="margin-top: 0;">
                                <button type="submit" form="setuju-<?= (int) $p['id'] ?>" class="btn kecil">Setujui</button>
                                <form method="post" action="<?= site_url('persetujuan-akun/' . (int) $p['id'] . '/tolak') ?>" onsubmit="return confirm('Tolak dan hapus pendaftaran ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn kecil merah">Tolak</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>