<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$v = static fn (string $k, string $bawaan = '') => esc((string) old($k, $bawaan, false));

$tampilNip = old('judul', null, false) !== null
    ? (old('tampil_nip', null, false) ? 1 : 0)
    : (int) ($format['tampil_nip'] ?? 1);

$bendera = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
?>
    <div class="judul-baris">
        <h2>Format Berita Acara: <?= esc($jenis['nama']) ?></h2>
    </div>

    <?php if ($lain): ?>
    <div class="panel st-panel">
        <form action="<?= site_url('admin/format-ba/' . $jenis['id'] . '/salin') ?>" method="post"
              <?= $format && trim((string) ($format['isi'] ?? '')) !== '' ? 'data-konfirmasi="Format yang sekarang akan diganti dengan salinan. Lanjutkan?"' : '' ?>>
            <?= csrf_field() ?>
            <div class="ba-salin">
                <label for="sumber"><b>Salin dari jenis izin lain</b></label>
                <select id="sumber" name="sumber" required>
                    <option value="">- Pilih jenis izin -</option>
                    <?php foreach ($lain as $l): ?>
                        <option value="<?= (int) $l['jenis_izin_id'] ?>"><?= esc($l['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn kecil abu">Salin</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="panel st-panel">
        <form action="<?= site_url('admin/format-ba/' . $jenis['id'] . '/simpan') ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>

            <div class="ba-alat">
                <span style="align-self:center;color:#8d7767;font-size:13px;">Mulai dari contoh:</span>
                <button type="button" class="btn kecil abu" data-contoh="kkpr">Isi dengan contoh KKPR</button>
                <button type="button" class="btn kecil abu" data-contoh="reklame">Isi dengan contoh Reklame</button>
            </div>

            <div class="st-grid">
                <div class="form-baris">
                    <label for="judul">Judul berita acara *</label>
                    <input type="text" id="judul" name="judul" maxlength="150" required
                           value="<?= $v('judul', $format['judul'] ?? 'BERITA ACARA PEMERIKSAAN') ?>">
                </div>
                <div class="form-baris">
                    <label for="template_nomor">Template nomor</label>
                    <input type="text" id="template_nomor" name="template_nomor" maxlength="150"
                           placeholder="B/500.16.7.2/BA/{urut}/PTSP/{tahun}"
                           value="<?= $v('template_nomor', $format['template_nomor'] ?? '') ?>">
                    <small style="color:#8d7767;">Tulis <b>{urut}</b> di tempat nomor urut dan <b>{tahun}</b> di tempat tahun.</small>
                </div>
            </div>

            <div class="form-baris">
                <label for="isi">Isi berita acara *</label>
                <div class="ba-alat">
                    <button type="button" class="btn kecil abu" data-sisip="[[Nama isian]]">+ Isian</button>
                    <button type="button" class="btn kecil abu" data-sisip="[[Nama pilihan|sesuai/tidak sesuai]]">+ Pilihan</button>
                    <button type="button" class="btn kecil abu" data-sisip="{nama_pemohon}">{nama_pemohon}</button>
                    <button type="button" class="btn kecil abu" data-sisip="{nama_kuasa}">{nama_kuasa}</button>
                    <button type="button" class="btn kecil abu" data-sisip="{no_hp}">{no_hp}</button>
                    <button type="button" class="btn kecil abu" data-sisip="{lokasi}">{lokasi}</button>
                    <button type="button" class="btn kecil abu" data-sisip="{uraian}">{uraian}</button>
                    <button type="button" class="btn kecil abu" data-sisip="{jenis_izin}">{jenis_izin}</button>
                    <button type="button" class="btn kecil abu" data-sisip="{hari}">{hari}</button>
                    <button type="button" class="btn kecil abu" data-sisip="{tgl}">{tgl}</button>
                    <button type="button" class="btn kecil abu" data-sisip="{bulan}">{bulan}</button>
                    <button type="button" class="btn kecil abu" data-sisip="{tahun_terbilang}">{tahun_terbilang}</button>
                </div>
                <textarea id="isi" name="isi" class="ba-isi-edit" required><?= $v('isi', $format['isi'] ?? '') ?></textarea>
            </div>

            <div class="ba-bantu">
                <b>Cara menulis:</b> ketik isi seperti di Word, satu baris untuk satu paragraf. Klik tombol di atas untuk menyisipkan kode di posisi kursor.
                <ul style="margin:6px 0 0 18px;padding:0;">
                    <li><code>{nama_pemohon}</code>, <code>{lokasi}</code>, dst. : otomatis dari berkas. <code>{hari}</code>, <code>{tgl}</code>, <code>{bulan}</code> : dari tanggal pemeriksaan (titik-titik bila dikosongkan).</li>
                    <li><code>[[Jarak ke as jalan]]</code> : kolom isian di form (kosong = titik-titik). Satuan seperti "m" ketik di luar kurung.</li>
                    <li><code>[[Siteplan|sesuai/tidak sesuai]]</code> : pilihan di form. Belum dipilih = kedua pilihan tercetak tebal untuk dicoret tangan.</li>
                    <li><code>Nama Pemohon :: {nama_pemohon}</code> : baris data dengan titik dua rata. Boleh diawali nomor, contoh <code>1. Nama Pemohon :: ...</code></li>
                    <li><code>1. teks</code> atau <code>a. teks</code> : daftar bernomor/berhuruf yang menjorok rapi. <code>**teks**</code> : tebal.</li>
                </ul>
            </div>

            <div class="form-baris">
                <label for="blok_tanggal">Tempat, tanggal, dan keterangan pembuat (di atas tanda tangan)</label>
                <textarea id="blok_tanggal" name="blok_tanggal" rows="3"
                          placeholder="Singkawang, {tgl} {bulan} {tahun}"><?= $v('blok_tanggal', $format['blok_tanggal'] ?? '') ?></textarea>
            </div>

            <label style="display:flex;gap:8px;align-items:center;margin:0 0 14px;">
                <input type="checkbox" name="tampil_nip" value="1" <?= $tampilNip ? 'checked' : '' ?>>
                Tampilkan NIP anggota tim pada tanda tangan
            </label>

            <div class="aksi-baris form-aksi">
                <button class="btn" type="submit">Simpan Format</button>
                <a class="btn abu" href="<?= site_url('admin/format-ba') ?>">Kembali</a>
            </div>
        </form>
    </div>

    <?php if ($format): ?>
    <form action="<?= site_url('admin/format-ba/' . $jenis['id'] . '/hapus') ?>" method="post"
          data-konfirmasi="Hapus seluruh format berita acara untuk <?= esc($jenis['nama'], 'attr') ?>?" style="margin-top:12px;">
        <?= csrf_field() ?>
        <button type="submit" class="btn kecil merah">Hapus format ini</button>
    </form>
    <?php endif; ?>

    <script>
    (function () {
        var CONTOH = <?= json_encode(\App\Libraries\TemplateBA::contoh(), $bendera) ?>;
        var isi    = document.getElementById('isi');

        document.querySelectorAll('[data-sisip]').forEach(function (b) {
            b.addEventListener('click', function () {
                var t = b.getAttribute('data-sisip');
                var s = isi.selectionStart || 0;
                var e = isi.selectionEnd || 0;

                isi.value = isi.value.slice(0, s) + t + isi.value.slice(e);
                isi.focus();
                isi.selectionStart = isi.selectionEnd = s + t.length;
            });
        });

        document.querySelectorAll('[data-contoh]').forEach(function (b) {
            b.addEventListener('click', function () {
                var c = CONTOH[b.getAttribute('data-contoh')];

                if (! c) { return; }

                document.getElementById('judul').value          = c.judul;
                document.getElementById('template_nomor').value = c.template_nomor;
                document.getElementById('isi').value            = c.isi;
                document.getElementById('blok_tanggal').value   = c.blok_tanggal;
                document.querySelector('[name="tampil_nip"]').checked = c.tampil_nip === 1;
            });
        });
    })();
    </script>
<?= $this->endSection() ?>