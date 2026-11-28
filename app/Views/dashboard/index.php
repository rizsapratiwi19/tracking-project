<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2><?= esc($judul) ?></h2>

    <?php if (empty($daftarJenis)): ?>
        <p>Belum ada jenis izin aktif. Admin bisa menambahkannya lewat menu Master Data.</p>
    <?php else: ?>
        <?php
        $url = function (array $ubah = []) use ($rute, $jenis, $proses, $bulan, $tahun, $lingkup, $kategori): string {
            $param = array_merge([
                'jenis'    => $jenis['id'],
                'proses'   => $proses,
                'kategori' => $kategori['id'] ?? '',
                'bulan'    => $bulan,
                'tahun'    => $tahun,
                'lingkup'  => $lingkup,
            ], $ubah);

            return site_url($rute) . '?' . http_build_query($param);
        };
        ?>

        <?php if (! empty($kartuTugas)): ?>
            <div class="kartu-baris tidak-cetak">
                <?php foreach ($kartuTugas as $k): ?>
                    <a class="kartu" href="<?= esc($k['url']) ?>" style="text-decoration:none; color:inherit;">
                        <div class="angka"><?= (int) $k['jumlah'] ?></div>
                        <div class="label"><?= esc($k['label']) ?> &rarr;</div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="tab-baris tidak-cetak">
            <?php foreach ($daftarJenis as $j): ?>
                <a class="tab <?= (int) $j['id'] === (int) $jenis['id'] ? 'aktif' : '' ?>"
                   href="<?= esc($url(['jenis' => $j['id'], 'proses' => 'permohonan', 'kategori' => ''])) ?>">
                    <?= esc($j['nama']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($jenis['punya_pencabutan']): ?>
            <div class="tab-baris sub tidak-cetak">
                <a class="tab <?= $proses === 'permohonan' ? 'aktif' : '' ?>" href="<?= esc($url(['proses' => 'permohonan', 'kategori' => ''])) ?>">Register Masuk</a>
                <a class="tab <?= $proses === 'pencabutan' ? 'aktif' : '' ?>" href="<?= esc($url(['proses' => 'pencabutan', 'kategori' => ''])) ?>">Register Pencabutan</a>
            </div>
        <?php endif; ?>

        <div class="tab-baris sub tidak-cetak">
            <a class="tab <?= $lingkup === 'semua' ? 'aktif' : '' ?>" href="<?= esc($url(['lingkup' => 'semua'])) ?>">Semua berkas</a>
            <a class="tab <?= $lingkup === 'saya' ? 'aktif' : '' ?>" href="<?= esc($url(['lingkup' => 'saya'])) ?>">Berkas saya</a>
        </div>

        <form method="get" action="<?= site_url($rute) ?>" class="filter tidak-cetak">
            <input type="hidden" name="jenis" value="<?= esc($jenis['id']) ?>">
            <input type="hidden" name="proses" value="<?= esc($proses) ?>">
            <input type="hidden" name="lingkup" value="<?= esc($lingkup) ?>">

            <?php if (count($daftarKategori) > 1): ?>
                <select name="kategori">
                    <option value="">- Pilih kategori -</option>
                    <?php foreach ($daftarKategori as $k): ?>
                        <option value="<?= esc($k['id']) ?>" <?= ($kategori['id'] ?? 0) == $k['id'] ? 'selected' : '' ?>>
                            <?= esc($k['nama']) ?> (<?= (int) ($jumlahKategori[(int) $k['id']] ?? 0) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <select name="bulan">
                <option value="0" <?= $bulan === 0 ? 'selected' : '' ?>>Semua bulan</option>
                <?php foreach ($namaBulan as $no => $nama): ?>
                    <option value="<?= $no ?>" <?= $bulan === $no ? 'selected' : '' ?>><?= $nama ?></option>
                <?php endforeach; ?>
            </select>

            <select name="tahun">
                <?php for ($t = (int) date('Y') + 1; $t >= (int) date('Y') - 5; $t--): ?>
                    <option value="<?= $t ?>" <?= $tahun === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endfor; ?>
            </select>

            <button class="btn kecil" type="submit">Tampilkan</button>
        </form>

        <?php if (empty($daftarKategori)): ?>
            <p>Belum ada format register aktif untuk jenis izin ini. Tambahkan lewat menu Format Register.</p>

        <?php elseif ($kategori === null): ?>
            <p>Pilih kategori register pada pilihan di atas untuk melihat tabelnya.</p>

        <?php else: ?>
            <div class="kartu-baris tidak-cetak">
                <div class="kartu"><div class="angka"><?= $ringkasan['total'] ?></div><div class="label">Berkas masuk</div></div>
                <div class="kartu"><div class="angka"><?= $ringkasan['proses'] ?></div><div class="label">Sedang diproses</div></div>
                <div class="kartu"><div class="angka"><?= $ringkasan['selesai'] ?></div><div class="label">Selesai</div></div>
            </div>

            <p class="tidak-cetak">
                <?php if ($bisaRegister): ?>
                    <a class="btn" href="<?= esc(site_url('permohonan/tambah') . '?jenis=' . $jenis['id'] . '&proses=' . $proses . '&kategori=' . $kategori['id']) ?>">+ Register Berkas Baru</a>
                <?php endif; ?>
                <button type="button" class="btn abu" onclick="window.print()">Cetak Rekap</button>
                <button type="button" class="btn abu tidak-cetak" onclick="unduhExcel()">Unduh Excel</button>
            </p>

            <div class="judul-rekap">
                <strong><?= esc(mb_strtoupper($kategori['nama'])) ?></strong><br>
                <?= $bulan > 0 ? 'BULAN ' . esc(mb_strtoupper($namaBulan[$bulan])) . ' ' : '' ?>TAHUN <?= (int) $tahun ?>
            </div>

            <div class="tabel-geser">
            <table class="rekap" id="tabel-rekap">
                <thead>
                    <tr>
                        <th>NO</th>
                        <th>TANGGAL TERIMA BERKAS</th>
                        <?php foreach ($susunan as $s): ?>
                            <th><?= esc(mb_strtoupper($s['judul'])) ?></th>
                        <?php endforeach; ?>
                        <th class="tidak-cetak">BERKAS</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($baris)): ?>
                    <tr><td colspan="<?= 3 + count($susunan) ?>">Belum ada berkas pada periode ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($baris as $i => $b): ?>
                    <tr>
                        <td class="tengah"><?= $i + 1 ?></td>
                        <td><?= esc($b['tanggal']) ?></td>
                        <?php foreach ($b['sel'] as $teks): ?>
                            <td>
                                <?php foreach ($teks as $n => $t): ?>
                                    <?= $n > 0 ? '<br>' : '' ?><?= nl2br(esc($t)) ?>
                                <?php endforeach; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="tidak-cetak">
                            <a href="<?= site_url('berkas/' . $b['p']['id']) ?>"><?= esc($b['p']['nomor_register']) ?></a><br>
                            <small>
                                <?= $b['p']['status'] === 'selesai' ? 'Selesai' : esc($b['p']['kegiatan_sekarang'] ?? 'Diproses') ?>
                            </small>
                            <?php if ($bisaKelola): ?>
                                <br><a class="btn kecil abu" style="margin-top:4px;" href="<?= site_url('permohonan/ubah/' . $b['p']['id']) ?>">Ubah</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <script>
    function unduhExcel() {
        var tabel = document.getElementById('tabel-rekap');

        if (! tabel) {
            alert('Tabel rekap tidak ditemukan. Pastikan tabelnya punya id="tabel-rekap".');
            return;
        }

        var salin = tabel.cloneNode(true);

        // Buang kolom aksi, tombol, dan form
        salin.querySelectorAll('.tidak-cetak, .tanpa-ekspor, form, button').forEach(function (el) { el.remove(); });

        // Tautan diganti teksnya saja
        salin.querySelectorAll('a').forEach(function (a) {
            a.replaceWith(document.createTextNode(a.textContent));
        });

        // Paksa semua sel dibaca sebagai teks (nomor HP tidak kehilangan angka 0 di depan)
        salin.querySelectorAll('td').forEach(function (td) {
            td.setAttribute('style', (td.getAttribute('style') || '') + ';mso-number-format:"\\@"');
        });

        var html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" '
            + 'xmlns:x="urn:schemas-microsoft-com:office:excel" '
            + 'xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8">'
            + '<style>table{border-collapse:collapse}td,th{border:1px solid #000;padding:3px}</style>'
            + '</head><body>' + salin.outerHTML + '</body></html>';

        var blob = new Blob(['\ufeff', html], { type: 'application/vnd.ms-excel;charset=utf-8' });
        var tanggal = new Date().toISOString().slice(0, 10);
        var a = document.createElement('a');

        a.href = URL.createObjectURL(blob);
        a.download = 'rekap-berkas-' + tanggal + '.xls';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(a.href);
    }
    </script>
    
<?= $this->endSection() ?>