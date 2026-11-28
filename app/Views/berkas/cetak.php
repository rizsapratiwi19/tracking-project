<?php
$bulanId = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

$tgl = function (?string $s) use ($bulanId): string {
    if (! $s) {
        return '';
    }
    $t = strtotime($s);

    return date('d', $t) . ' ' . $bulanId[(int) date('n', $t)] . ' ' . date('Y', $t);
};

$minimalBaris = 12;
$jumlah       = count($langkah);
$lengkap      = ($p['kelengkapan'] === 'lengkap');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kartu Kendali <?= esc($p['nomor_register']) ?></title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 12px; color: #000; margin: 0; background: #f2f4f7; }
        .toolbar { max-width: 210mm; margin: 12px auto; display: flex; gap: 8px; padding: 0 8px; }
        .toolbar button, .toolbar a { padding: 8px 14px; border: 0; border-radius: 6px; background: #1f6feb; color: #fff; cursor: pointer; text-decoration: none; font-size: 14px; }
        .toolbar a.abu { background: #667085; }
        .halaman { max-width: 210mm; margin: 0 auto 20px; background: #fff; padding: 14mm; }

        .judul { display: flex; background: #b6d96b; padding: 6px 10px; font-weight: bold; font-size: 14px;
                 -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .judul .kiri { width: 28%; }
        .judul .tengah { flex: 1; text-align: center; }

        table.data { width: 100%; border-collapse: collapse; margin: 10px 0; }
        table.data td { padding: 3px 4px; vertical-align: top; }
        table.data td.l { width: 30%; text-transform: uppercase; font-size: 11px; }
        table.data td.t { width: 14px; }

        table.kartu { width: 100%; border-collapse: collapse; }
        table.kartu th, table.kartu td { border: 1px solid #000; padding: 6px; vertical-align: top; }
        table.kartu th { background: #eee; text-align: center; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        table.kartu td.no { width: 32px; text-align: center; }
        table.kartu td.tgl { width: 120px; }
        table.kartu td.paraf { width: 90px; }
        table.kartu tr { page-break-inside: avoid; height: 30px; }

        .terima { margin-top: 22px; page-break-inside: avoid; }
        .terima h4 { text-align: center; margin: 0 0 8px; font-size: 13px; }
        .kotak { display: inline-block; width: 14px; height: 14px; border: 1px solid #000; vertical-align: middle;
                 text-align: center; line-height: 12px; font-size: 11px; margin-right: 6px; }
        .kecil { font-size: 10px; color: #444; margin-top: 14px; }

        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .halaman { max-width: none; margin: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Cetak</button>
        <a class="abu" href="<?= site_url('berkas/' . $p['id']) ?>">Kembali</a>
    </div>

    <div class="halaman">
        <div class="judul">
            <div class="kiri"><?= esc(strtoupper($p['nama_jenis'])) ?></div>
            <div class="tengah">KARTU KENDALI DOKUMEN PERIZINAN</div>
        </div>

        <table class="data">
            <tr><td class="l">No. Register</td><td class="t">:</td><td><?= esc($p['nomor_register']) ?></td></tr>
            <tr><td class="l">Jenis Izin</td><td class="t">:</td><td><?= nl2br(esc((string) $p['uraian_permohonan'])) ?></td></tr>
            <tr>
                <td class="l">Nama Pemohon / Kuasa Pemohon</td><td class="t">:</td>
                <td><?= esc($p['nama_pemohon']) ?><?= $p['nama_kuasa'] ? ' / ' . esc($p['nama_kuasa']) : '' ?></td>
            </tr>
            <tr><td class="l">Lokasi yang Dimohon</td><td class="t">:</td><td><?= nl2br(esc((string) $p['lokasi'])) ?></td></tr>
            <tr><td class="l">No HP</td><td class="t">:</td><td><?= esc((string) $p['no_hp']) ?></td></tr>
        </table>

        <table class="kartu">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>KEGIATAN</th>
                    <th>TANGGAL TERIMA</th>
                    <th>NAMA PEMROSES</th>
                    <th>PARAF</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($langkah as $i => $l): ?>
                <tr>
                    <td class="no"><?= $i + 1 ?></td>
                    <td><?= esc($l['kegiatan']) ?></td>
                    <td class="tgl"><?= esc($tgl($l['dibuka_pada'])) ?></td>
                    <td>
                        <?php foreach ($l['penugasan'] as $t): ?>
                            <div><?= esc($t['nama_pengguna']) ?></div>
                        <?php endforeach; ?>
                    </td>
                    <td class="paraf"></td>
                </tr>
            <?php endforeach; ?>

            <?php for ($n = $jumlah + 1; $n <= $minimalBaris; $n++): ?>
                <tr>
                    <td class="no"><?= $n ?></td>
                    <td></td>
                    <td class="tgl"></td>
                    <td></td>
                    <td class="paraf"></td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>

        <div class="terima">
            <h4>TANDA TERIMA BERKAS PERMOHONAN</h4>
            <table class="data">
                <tr><td class="l">Tanggal Terima Berkas</td><td class="t">:</td><td><?= esc($tgl($p['tanggal_terima'])) ?></td></tr>
                <tr><td class="l">Nama</td><td class="t">:</td><td><?= esc($p['nama_pemohon']) ?></td></tr>
                <tr><td class="l">Jenis Izin</td><td class="t">:</td><td><?= nl2br(esc((string) $p['uraian_permohonan'])) ?></td></tr>
                <tr><td class="l">Atas Nama</td><td class="t">:</td><td><?= esc((string) $p['nama_kuasa']) ?></td></tr>
                <tr><td class="l">Alamat</td><td class="t">:</td><td><?= nl2br(esc((string) $p['lokasi'])) ?></td></tr>
                <tr>
                    <td class="l">Berkas dalam Keadaan</td><td class="t">:</td>
                    <td>
                        <span class="kotak"><?= $lengkap ? 'X' : '' ?></span>LENGKAP
                        &nbsp;&nbsp;
                        <span class="kotak"><?= $lengkap ? '' : 'X' ?></span>TIDAK LENGKAP
                    </td>
                </tr>
            </table>
        </div>

        <div class="kecil">Dicetak pada <?= esc($tgl(date('Y-m-d'))) ?> oleh <?= esc((string) session()->get('nama')) ?></div>
    </div>
</body>
</html>