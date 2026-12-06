<?php
$bulanId = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

$tgl = static function (?string $s) use ($bulanId): string {
    if (! $s) {
        return '';
    }
    $t = strtotime($s);

    return date('j', $t) . ' ' . $bulanId[(int) date('n', $t)] . ' ' . date('Y', $t);
};

$word    = ($mode ?? 'cetak') === 'word';
$jumlah  = count($anggota);
$titik   = '..............................';
$namaKop = 'Kepala Dinas Penanaman Modal dan Tenaga Kerja';

$kertas  = ($kertas ?? 'a4') === 'f4' ? 'f4' : 'a4';
$lebar   = $kertas === 'f4' ? '215mm' : '210mm';
$tinggi  = $kertas === 'f4' ? '330mm' : '297mm';
?>
<!DOCTYPE html>
<html lang="id"<?= $word ? ' xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <title>Surat Tugas <?= esc($surat['nomor']) ?></title>
    <?php if ($word): ?>
    <!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->
    <?php endif; ?>
    <style>
        @page Section1 { size: <?= $lebar ?> <?= $tinggi ?>; margin: 18mm 20mm 18mm 25mm; }
        @page { size: <?= $lebar ?> <?= $tinggi ?>; margin: 18mm 20mm 18mm 25mm; }
        div.Section1 { page: Section1; }
        body { font-family: "Bookman Old Style", "Book Antiqua", Georgia, serif; font-size: 11pt; color: #000; margin: 0; <?= $word ? '' : 'background:#f2f4f7;' ?> }
        .judul { text-align: center; font-weight: bold; text-decoration: underline; font-size: 12pt; margin: 0; }
        .nomor { text-align: center; margin: 0 0 10px; }
        table.st { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.st td { border: 1px solid #000; padding: 2px 6px; vertical-align: top; }
        table.st td.c { text-align: center; }
        table.pol td { border: 0; padding: 0 2px; vertical-align: top; }
        <?php if (! $word): ?>
        .toolbar { max-width: <?= $lebar ?>; margin: 12px auto; display: flex; gap: 8px; padding: 0 8px; font-family: Arial, sans-serif; align-items: center; }
        .toolbar select { padding: 8px 10px; border: 1px solid #d8c7b6; border-radius: 6px; background: #fffcf8; color: #5c4636; font-size: 14px; }
        .toolbar button, .toolbar a { padding: 8px 14px; border: 0; border-radius: 6px; background: #a8785a; color: #fff; cursor: pointer; text-decoration: none; font-size: 14px; }
        .toolbar a.abu { background: #8d7767; }
        .halaman { max-width: <?= $lebar ?>; margin: 0 auto 20px; background: #fff; padding: 18mm 20mm 18mm 25mm; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .halaman { max-width: none; margin: 0; padding: 0; }
        }
        <?php endif; ?>
    </style>
</head>
<body>
<?php if (! $word): ?>
    <div class="toolbar">
        <select id="pilih-kertas" title="Ukuran kertas">
            <option value="a4" <?= $kertas === 'a4' ? 'selected' : '' ?>>Kertas A4</option>
            <option value="f4" <?= $kertas === 'f4' ? 'selected' : '' ?>>Kertas F4</option>
        </select>
        <button type="button" onclick="window.print()">Cetak</button>
        <a href="<?= site_url('surat-tugas/' . $surat['id'] . '/unduh') ?>?kertas=<?= $kertas ?>">Unduh Word</a>
        <a class="abu" href="<?= site_url('berkas/' . $p['id']) ?>">Kembali</a>
    </div>
    <script>
        document.getElementById('pilih-kertas').addEventListener('change', function () {
            window.location.href = '<?= site_url('surat-tugas/' . $surat['id'] . '/cetak') ?>?kertas=' + this.value;
        });
    </script>
<?php endif; ?>

<div class="<?= $word ? 'Section1' : 'halaman' ?>">
    <?= view('partials/kop_surat') ?>

    <p class="judul">SURAT TUGAS</p>
    <p class="nomor">Nomor : <?= esc($surat['nomor']) ?></p>

    <table class="pol" style="width:100%;border-collapse:collapse;">
        <tr>
            <td style="width:52px;">Dasar</td>
            <td style="width:10px;">:</td>
            <td><?= nl2br(esc($surat['dasar'])) ?></td>
        </tr>
    </table>

    <table class="st">
        <tr>
            <td class="c" style="width:5%;">1.</td>
            <td colspan="2" style="width:35%;">Pejabat Berwenang Yang Memberikan Tugas</td>
            <td colspan="2" style="width:60%;"><?= esc($namaKop) ?></td>
        </tr>

        <tr>
            <td class="c" rowspan="<?= $jumlah + 1 ?>">2.</td>
            <td colspan="2" class="c"><b>Nama / NIP</b></td>
            <td class="c"><b>Instansi</b></td>
            <td class="c"><b>Kedudukan Dalam Tim</b></td>
        </tr>
        <?php foreach ($anggota as $i => $a): ?>
            <tr>
                <td class="c" style="width:5%;"><?= $i + 1 ?></td>
                <td style="width:30%;"><?= esc($a['nama']) ?><?= $a['nip'] !== '' ? '<br>NIP. ' . esc($a['nip']) : '' ?></td>
                <td style="width:38%;"><?= esc($a['jabatan']) ?></td>
                <td class="c" style="width:22%;"><?= esc($a['kedudukan']) ?></td>
            </tr>
        <?php endforeach; ?>

        <tr>
            <td class="c">3.</td>
            <td colspan="2">Untuk Tugas</td>
            <td colspan="2"><?= nl2br(esc($surat['untuk_tugas'])) ?></td>
        </tr>
        <tr>
            <td class="c">4.</td>
            <td colspan="2">Tempat Tujuan</td>
            <td colspan="2"><?= esc($surat['tempat_tujuan']) ?></td>
        </tr>
        <tr>
            <td class="c" rowspan="3">5.</td>
            <td class="c">a.</td>
            <td>Lama Penugasan</td>
            <td colspan="2"><?= esc($surat['lama_penugasan']) ?></td>
        </tr>
        <tr>
            <td class="c">b.</td>
            <td>Tanggal Berangkat</td>
            <td colspan="2"><?= $surat['tanggal_berangkat'] ? esc($tgl($surat['tanggal_berangkat'])) : $titik ?></td>
        </tr>
        <tr>
            <td class="c">c.</td>
            <td>Tanggal Harus Kembali</td>
            <td colspan="2"><?= $surat['tanggal_kembali'] ? esc($tgl($surat['tanggal_kembali'])) : $titik ?></td>
        </tr>
    </table>

    <table class="pol" style="width:100%;border-collapse:collapse;margin-top:18px;">
        <tr>
            <td style="width:48%;"></td>
            <td>
                <table class="pol" style="border-collapse:collapse;">
                    <tr><td>Ditetapkan di</td><td>:</td><td><?= esc($surat['tempat_ditetapkan']) ?></td></tr>
                    <tr><td>Pada tanggal</td><td>:</td><td><?= esc($tgl($surat['tanggal_ditetapkan'])) ?></td></tr>
                </table>
                <div><?= esc($namaKop) ?> Kota Singkawang</div>
                <div style="height:70px;">&nbsp;</div>
                <div><b><?= esc($surat['penandatangan_nama']) ?></b></div>
                <?php if (! empty($surat['penandatangan_pangkat'])): ?>
                    <div><?= esc($surat['penandatangan_pangkat']) ?></div>
                <?php endif; ?>
                <?php if (! empty($surat['penandatangan_nip'])): ?>
                    <div>NIP. <?= esc($surat['penandatangan_nip']) ?></div>
                <?php endif; ?>
            </td>
        </tr>
    </table>
</div>
</body>
</html>