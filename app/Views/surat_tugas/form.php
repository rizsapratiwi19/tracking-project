<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$ubah = ! empty($surat);
$v    = static fn (string $k) => esc((string) old($k, $nilai[$k] ?? '', false));
$aksi = $ubah
    ? site_url('surat-tugas/' . $surat['id'] . '/perbarui')
    : site_url('berkas/' . $p['id'] . '/surat-tugas/simpan');

$barisAwal = $baris;
$oldId     = old('anggota_id', null, false);

if (is_array($oldId)) {
    $oK = (array) old('kedudukan', [], false);
    $oN = (array) old('m_nama', [], false);
    $oP = (array) old('m_nip', [], false);
    $oJ = (array) old('m_jabatan', [], false);
    $barisAwal = [];

    foreach ($oldId as $i => $aid) {
        $barisAwal[] = [
            'anggota_id' => $aid === 'manual' ? 'manual' : ($aid === '' ? '' : (int) $aid),
            'kedudukan'  => (string) ($oK[$i] ?? 'Tim Teknis'),
            'nama'       => (string) ($oN[$i] ?? ''),
            'nip'        => (string) ($oP[$i] ?? ''),
            'jabatan'    => (string) ($oJ[$i] ?? ''),
        ];
    }
}

$bendera = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
?>
    <div class="judul-baris">
        <h2><?= $ubah ? 'Ubah Surat Tugas' : 'Buat Surat Tugas' ?></h2>
    </div>

    <div class="chip-baris">
        <span class="chip"><small>No. register</small><strong><?= esc($p['nomor_register']) ?></strong></span>
        <span class="chip"><small>Jenis izin</small><strong><?= esc($p['nama_jenis']) ?></strong></span>
        <span class="chip"><small>Pemohon</small><strong><?= esc($p['nama_pemohon']) ?></strong></span>
    </div>

    <div class="panel st-panel">
        <form action="<?= $aksi ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>

            <h3>Surat</h3>
            <div class="st-grid">
                <div class="form-baris">
                    <label for="nomor">Nomor surat *</label>
                    <input type="text" id="nomor" name="nomor" maxlength="100" required value="<?= $v('nomor') ?>">
                    <small style="color:#8d7767;">Terisi otomatis dari nomor terakhir. Ubah bila perlu; ganti "xxx" dengan nomor urut kalau belum ada.</small>
                </div>
                <div class="form-baris">
                    <label for="tanggal_ditetapkan">Tanggal ditetapkan *</label>
                    <input type="date" id="tanggal_ditetapkan" name="tanggal_ditetapkan" required value="<?= $v('tanggal_ditetapkan') ?>">
                </div>
                <div class="form-baris">
                    <label for="tempat_ditetapkan">Ditetapkan di *</label>
                    <input type="text" id="tempat_ditetapkan" name="tempat_ditetapkan" maxlength="100" required value="<?= $v('tempat_ditetapkan') ?>">
                </div>
            </div>

            <div class="form-baris">
                <label for="dasar">Dasar *</label>
                <textarea id="dasar" name="dasar" rows="3" required><?= $v('dasar') ?></textarea>
            </div>

            <h3>Tim yang ditugaskan</h3>
            <p style="margin:0 0 10px;color:#8d7767;font-size:13px;">
                Pilih dari daftar, atau pilih <b>"Ketik manual"</b> di paling bawah pilihan untuk mengetik nama, NIP, dan jabatan sendiri.
                <?php if (empty($anggotaJs)): ?>
                    Daftar masih kosong; kamu bisa menambahkannya di menu <a href="<?= site_url('admin/anggota-tim') ?>">Anggota Tim</a>.
                <?php endif; ?>
            </p>
            <div class="st-anggota" id="st-anggota"></div>
            <p><button type="button" class="btn kecil abu" id="st-tambah">+ Tambah anggota</button></p>

            <h3>Penugasan</h3>
            <div class="form-baris">
                <label for="untuk_tugas">Untuk tugas *</label>
                <textarea id="untuk_tugas" name="untuk_tugas" rows="4" required><?= $v('untuk_tugas') ?></textarea>
            </div>

            <div class="st-grid">
                <div class="form-baris">
                    <label for="tempat_tujuan">Tempat tujuan *</label>
                    <input type="text" id="tempat_tujuan" name="tempat_tujuan" maxlength="150" required
                           placeholder="Contoh: Kecamatan Singkawang Selatan" value="<?= $v('tempat_tujuan') ?>">
                </div>
                <div class="form-baris">
                    <label for="lama_penugasan">Lama penugasan *</label>
                    <input type="text" id="lama_penugasan" name="lama_penugasan" maxlength="50" required value="<?= $v('lama_penugasan') ?>">
                </div>
                <div class="form-baris">
                    <label for="tanggal_berangkat">Tanggal berangkat</label>
                    <input type="date" id="tanggal_berangkat" name="tanggal_berangkat" value="<?= $v('tanggal_berangkat') ?>">
                </div>
                <div class="form-baris">
                    <label for="tanggal_kembali">Tanggal harus kembali</label>
                    <input type="date" id="tanggal_kembali" name="tanggal_kembali" value="<?= $v('tanggal_kembali') ?>">
                </div>
            </div>

            <h3>Penandatangan</h3>
            <div class="st-grid">
                <div class="form-baris">
                    <label for="penandatangan_nama">Nama (beserta gelar) *</label>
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

            <div class="aksi-baris form-aksi">
                <button class="btn" type="submit">Simpan</button>
                <a class="btn abu" href="<?= site_url('berkas/' . $p['id']) ?>">Batal</a>
            </div>
        </form>
    </div>

    <script>
    (function () {
        var ANGGOTA   = <?= json_encode($anggotaJs, $bendera) ?>;
        var KEDUDUKAN = <?= json_encode($kedudukan, $bendera) ?>;
        var AWAL      = <?= json_encode($barisAwal, $bendera) ?>;

        var wadah = document.getElementById('st-anggota');
        var peta  = {};

        ANGGOTA.forEach(function (a) { peta[a.id] = a; });

        function tombolMini(teks, judul) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'st-mini';
            b.textContent = teks;
            b.title = judul;
            return b;
        }

        function kolomTeks(nama, placeholder, nilai) {
            var i = document.createElement('input');
            i.type = 'text';
            i.name = nama;
            i.placeholder = placeholder;
            i.value = nilai || '';
            return i;
        }

        function tambah(b) {
            b = b || {};

            var baris = document.createElement('div');
            baris.className = 'st-baris';

            var pilihA = document.createElement('select');
            pilihA.name = 'anggota_id[]';

            var kosong = document.createElement('option');
            kosong.value = '';
            kosong.textContent = '- Pilih anggota -';
            pilihA.appendChild(kosong);

            ANGGOTA.forEach(function (a) {
                var o = document.createElement('option');
                o.value = a.id;
                o.textContent = a.nama + ' (NIP ' + a.nip + ')';
                if (String(a.id) === String(b.anggota_id)) { o.selected = true; }
                pilihA.appendChild(o);
            });

            var manual = document.createElement('option');
            manual.value = 'manual';
            manual.textContent = '\u270E Ketik manual...';
            if (b.anggota_id === 'manual') { manual.selected = true; }
            pilihA.appendChild(manual);

            var pilihK = document.createElement('select');
            pilihK.name = 'kedudukan[]';

            KEDUDUKAN.forEach(function (k) {
                var o = document.createElement('option');
                o.value = k;
                o.textContent = k;
                if (k === b.kedudukan) { o.selected = true; }
                pilihK.appendChild(o);
            });

            var aksi  = document.createElement('div');
            aksi.className = 'st-aksi';

            var naik  = tombolMini('\u2191', 'Naikkan');
            var turun = tombolMini('\u2193', 'Turunkan');
            var hapus = tombolMini('\u2715', 'Hapus baris');

            aksi.appendChild(naik);
            aksi.appendChild(turun);
            aksi.appendChild(hapus);

            var jabatan = document.createElement('div');
            jabatan.className = 'st-jabatan';

            var kotakManual = document.createElement('div');
            kotakManual.className = 'st-manual';

            var adaManual = b.anggota_id === 'manual';
            var iNama = kolomTeks('m_nama[]', 'Nama (beserta gelar)', adaManual ? b.nama : '');
            var iNip  = kolomTeks('m_nip[]', 'NIP', adaManual ? b.nip : '');
            var iJab  = kolomTeks('m_jabatan[]', 'Instansi / jabatan', adaManual ? b.jabatan : '');

            iNama.maxLength = 150;
            iNip.maxLength  = 30;
            iJab.maxLength  = 255;

            kotakManual.appendChild(iNama);
            kotakManual.appendChild(iNip);
            kotakManual.appendChild(iJab);

            function segarkan() {
                var modeManual = pilihA.value === 'manual';
                var a = peta[pilihA.value];

                kotakManual.classList.toggle('tampil', modeManual);
                jabatan.textContent = (!modeManual && a) ? a.jabatan : '';
            }

            pilihA.addEventListener('change', function () {
                var a = peta[pilihA.value];

                if (a) { pilihK.value = a.kedudukan; }

                segarkan();

                if (pilihA.value === 'manual') { iNama.focus(); }
            });

            naik.addEventListener('click', function () {
                var sebelum = baris.previousElementSibling;
                if (sebelum) { wadah.insertBefore(baris, sebelum); }
            });

            turun.addEventListener('click', function () {
                var sesudah = baris.nextElementSibling;
                if (sesudah) { wadah.insertBefore(sesudah, baris); }
            });

            hapus.addEventListener('click', function () { baris.remove(); });

            baris.appendChild(pilihA);
            baris.appendChild(pilihK);
            baris.appendChild(aksi);
            baris.appendChild(jabatan);
            baris.appendChild(kotakManual);
            wadah.appendChild(baris);

            segarkan();
        }

        if (AWAL.length) {
            AWAL.forEach(function (b) { tambah(b); });
        } else {
            tambah({ anggota_id: '', kedudukan: 'Tim Teknis' });
        }

        document.getElementById('st-tambah').addEventListener('click', function () {
            tambah({ anggota_id: '', kedudukan: 'Tim Teknis' });
        });
    })();
    </script>
<?= $this->endSection() ?>