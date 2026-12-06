<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="judul-baris">
        <h2>Arsip</h2>
        <a class="btn" href="<?= site_url('berkas-perizinan') ?>">&larr; Berkas Perizinan</a>
    </div>
    <p class="subjudul">Berkas yang sudah selesai dan sesuai.</p>

    <form id="formArsip" method="get" action="<?= site_url('arsip') ?>" class="filter" style="display:flex;flex-wrap:nowrap;align-items:center;gap:8px;">
        <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Cari nama / nomor arsip" style="flex:0 0 180px;min-width:0;">

        <select name="jenis" style="flex:1 1 0;min-width:0;">
            <option value="0">Semua jenis izin</option>
            <?php foreach ($daftarJenis as $j): ?>
                <option value="<?= $j['id'] ?>" <?= $jenis === (int) $j['id'] ? 'selected' : '' ?>><?= esc($j['nama']) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="bulan" style="flex:0 0 auto;">
            <option value="0">Semua bulan</option>
            <?php foreach ($namaBulan as $no => $nama): ?>
                <option value="<?= $no ?>" <?= $bulan === $no ? 'selected' : '' ?>><?= $nama ?></option>
            <?php endforeach; ?>
        </select>

        <select name="tahun" style="flex:0 0 auto;">
            <option value="0">Semua tahun</option>
            <?php for ($t = (int) date('Y') + 1; $t >= (int) date('Y') - 5; $t--): ?>
                <option value="<?= $t ?>" <?= $tahun === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endfor; ?>
        </select>

        <select name="kecamatan" style="flex:0 0 auto;">
            <option value="">Semua kecamatan</option>
            <?php foreach ($daftarKecamatan as $k): ?>
                <option value="<?= esc($k) ?>" <?= $kecamatan === $k ? 'selected' : '' ?>><?= esc($k) ?></option>
            <?php endforeach; ?>
        </select>

        <button class="btn kecil" type="submit" style="flex:0 0 auto;" title="Cari" aria-label="Cari">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;">
                <circle cx="11" cy="11" r="7"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </button>
        <a class="btn kecil" href="<?= site_url('arsip') ?>" style="flex:0 0 auto;">Reset</a>
    </form>

    <div class="tabel-geser">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Pemohon</th>
                <th>Jenis Izin</th>
                <th>Tanggal Terima</th>
                <th>Nomor Arsip</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($daftar)): ?>
            <tr><td colspan="6">Belum ada berkas di arsip.</td></tr>
        <?php endif; ?>

        <?php foreach ($daftar as $i => $r): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= esc($r['nama_pemohon']) ?></td>
                <td><?= esc($r['nama_jenis']) ?></td>
                <td><?= esc(date('d-m-Y', strtotime($r['tanggal_terima']))) ?></td>
                <td>
                    <?php if ($bisaNomor): ?>
                        <form method="post" action="<?= site_url('arsip/' . $r['id'] . '/nomor') ?>" style="display:flex;gap:6px;margin:0;">
                            <?= csrf_field() ?>
                            <input type="text" name="nomor_arsip" value="<?= esc($r['nomor_arsip'] ?? '') ?>" placeholder="Isi nomor" style="min-width:140px;">
                            <button class="btn kecil" type="submit">Simpan</button>
                        </form>
                    <?php else: ?>
                        <?= esc($r['nomor_arsip'] ?: '-') ?>
                    <?php endif; ?>
                </td>
                <td><a class="btn kecil" href="<?= site_url('berkas/' . $r['id']) ?>">Lihat</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <script>
    (function () {
        var form  = document.getElementById('formArsip');
        var cari  = form.querySelector('input[name="q"]');
        var timer = null;

        // Pilihan dropdown: langsung tampilkan
        form.querySelectorAll('select').forEach(function (s) {
            s.addEventListener('change', function () { form.submit(); });
        });

        // Ketikan di kotak cari: tampil otomatis setelah berhenti mengetik sebentar
        cari.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { form.submit(); }, 600);
        });

        // Setelah halaman dimuat ulang, kursor kembali ke kotak cari
        if (cari.value !== '') {
            cari.focus();
            cari.setSelectionRange(cari.value.length, cari.value.length);
        }
    })();
    </script>

<?= $this->endSection() ?>