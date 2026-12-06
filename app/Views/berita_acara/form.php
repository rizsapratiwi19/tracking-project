<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$ubah = ! empty($ba);
$v    = static fn (string $k) => esc((string) old($k, $nilai[$k] ?? '', false));
$aksi = $ubah
    ? site_url('berita-acara/' . $ba['id'] . '/perbarui')
    : site_url('berkas/' . $p['id'] . '/berita-acara/simpan');

$oIsian  = (array) old('isian', [], false);
$suratPl = (int) old('surat_tugas_id', $nilai['surat_tugas_id'] ?? 0, false);
?>
    <div class="judul-baris">
        <h2><?= $ubah ? 'Ubah Berita Acara' : 'Buat Berita Acara' ?></h2>
    </div>

    <div class="chip-baris">
        <span class="chip"><small>No. register</small><strong><?= esc($p['nomor_register']) ?></strong></span>
        <span class="chip"><small>Jenis izin</small><strong><?= esc($p['nama_jenis']) ?></strong></span>
        <span class="chip"><small>Pemohon</small><strong><?= esc($p['nama_pemohon']) ?></strong></span>
        <?php if ($ubah && ! $bagian['nomor']): ?>
            <span class="chip"><small>No. berita acara</small><strong><?= esc($ba['nomor']) ?></strong></span>
        <?php endif; ?>
    </div>

    <div class="panel st-panel">
        <form action="<?= $aksi ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>

            <?php if ($bagian['nomor']): ?>
                <h3>Berita acara</h3>
                <div class="form-baris">
                    <label for="nomor">Nomor berita acara *</label>
                    <input type="text" id="nomor" name="nomor" maxlength="100" required value="<?= $v('nomor') ?>">
                    <small style="color:#8d7767;">Bila ada "xxx", ganti dengan nomor urut yang sebenarnya.</small>
                </div>
            <?php endif; ?>

            <?php if ($bagian['tim']): ?>
                <h3>Tim &amp; penandatangan</h3>
                <div class="form-baris">
                    <label for="surat_tugas_id">Tim mengikuti surat tugas</label>
                    <select id="surat_tugas_id" name="surat_tugas_id">
                        <option value="0">- Tanpa surat tugas -</option>
                        <?php foreach ($surats as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= $suratPl === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['nomor']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color:#8d7767;">Nama anggota tim disalin dari surat tugas ini sebagai penandatangan berita acara.</small>
                </div>

                <div class="st-grid">
                    <div class="form-baris">
                        <label for="penandatangan_nama">Nama Kepala Dinas (beserta gelar) *</label>
                        <input type="text" id="penandatangan_nama" name="penandatangan_nama" maxlength="150" required value="<?= $v('penandatangan_nama') ?>">
                    </div>
                    <div class="form-baris">
                        <label for="penandatangan_pangkat">Pangkat / golongan</label>
                        <input type="text" id="penandatangan_pangkat" name="penandatangan_pangkat" maxlength="100" value="<?= $v('penandatangan_pangkat') ?>">
                    </div>
                    <div class="form-baris">
                        <label for="penandatangan_nip">NIP</label>
                        <input type="text" id="penandatangan_nip" name="penandatangan_nip" maxlength="30" value="<?= $v('penandatangan_nip') ?>">
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($bagian['hasil']): ?>
                <h3>Hasil pemeriksaan</h3>
                <p style="margin:0 0 10px;color:#8d7767;font-size:13px;">
                    Data pemohon diambil otomatis dari berkas. Kolom yang dibiarkan kosong akan tercetak sebagai titik-titik.
                </p>

                <div class="form-baris">
                    <label for="tanggal">Tanggal pemeriksaan</label>
                    <input type="date" id="tanggal" name="tanggal" value="<?= $v('tanggal') ?>">
                    <small style="color:#8d7767;">Boleh dikosongkan; hari, tanggal, dan bulan di dokumen jadi titik-titik untuk ditulis tangan.</small>
                </div>

                <?php foreach ($bidang as $i => $b): ?>
                    <?php $isi = array_key_exists($i, $oIsian) ? (string) $oIsian[$i] : (string) $b['nilai']; ?>
                    <div class="form-baris">
                        <label for="isian<?= $i ?>"><?= esc($b['label']) ?></label>
                        <?php if ($b['opsi']): ?>
                            <select id="isian<?= $i ?>" name="isian[<?= $i ?>]">
                                <option value="">- Kosongkan (dicoret tangan) -</option>
                                <?php foreach ($b['opsi'] as $o): ?>
                                    <option value="<?= esc($o, 'attr') ?>" <?= $isi === $o ? 'selected' : '' ?>><?= esc($o) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" id="isian<?= $i ?>" name="isian[<?= $i ?>]" maxlength="500" value="<?= esc($isi, 'attr') ?>">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="aksi-baris form-aksi">
                <button class="btn" type="submit">Simpan</button>
                <a class="btn abu" href="<?= site_url('berkas/' . $p['id']) ?>">Batal</a>
            </div>
        </form>
    </div>
<?= $this->endSection() ?>