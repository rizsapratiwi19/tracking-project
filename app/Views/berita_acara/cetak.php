<?php
use App\Libraries\TemplateBA;

$word    = ($mode ?? 'cetak') === 'word';
$namaKop = 'Kepala Dinas Penanaman Modal dan Tenaga Kerja';

$kertas = ($kertas ?? 'a4') === 'f4' ? 'f4' : 'a4';
$lebar  = $kertas === 'f4' ? '215mm' : '210mm';
$tinggi = $kertas === 'f4' ? '330mm' : '297mm';

$konteks = TemplateBA::konteks($p, $ba);
$nilai   = json_decode((string) ($ba['isian'] ?? ''), true) ?: [];
$tampNip = (int) ($ba['tampil_nip'] ?? 1) === 1;
$titik   = TemplateBA::TITIK;
?>
<!DOCTYPE html>
<html lang="id"<?= $word ? ' xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <title>Berita Acara <?= esc($ba['nomor']) ?></title>
    <?php if ($word): ?>
    <!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->
    <?php endif; ?>
    <style>
        @page Section1 { size: <?= $lebar ?> <?= $tinggi ?>; margin: 18mm 20mm 18mm 25mm; }
        @page { size: <?= $lebar ?> <?= $tinggi ?>; margin: 18mm 20mm 18mm 25mm; }
        div.Section1 { page: Section1; }
        body { font-family: "Bookman Old Style", "Book Antiqua", Georgia, serif; font-size: 11pt; color: #000; margin: 0; <?= $word ? '' : 'background:#f2f4f7;' ?> }
        .judul { text-align: center; font-weight: bold; text-decoration: underline; font-size: 12pt; margin: 0; }
        .nomor { text-align: center; margin: 0 0 12px; font-weight: bold; }
        table.pol { width: 100%; border-collapse: collapse; }
        table.pol td { border: 0; padding: 1px 2px; vertical-align: top; }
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
        <a href="<?= site_url('berita-acara/' . $ba['id'] . '/unduh') ?>?kertas=<?= $kertas ?>">Unduh Word</a>
        <a class="abu" href="<?= site_url('berkas/' . $p['id']) ?>">Kembali</a>
    </div>
    <script>
        document.getElementById('pilih-kertas').addEventListener('change', function () {
            window.location.href = '<?= site_url('berita-acara/' . $ba['id'] . '/cetak') ?>?kertas=' + this.value;
        });
    </script>
<?php endif; ?>

<div class="<?= $word ? 'Section1' : 'halaman' ?>">
    <?= view('partials/kop_surat') ?>

    <p class="judul"><?= esc(mb_strtoupper($ba['judul'])) ?></p>
    <p class="nomor">Nomor : <?= esc($ba['nomor']) ?></p>

    <?= TemplateBA::render((string) $ba['isi'], $konteks, $nilai) ?>

    <table class="pol" style="margin-top:14px;">
        <?php if (! empty($ba['blok_tanggal'])): ?>
        <tr>
            <td style="width:46%;"></td>
            <td>
                <?php foreach (explode("\n", (string) $ba['blok_tanggal']) as $baris): ?>
                    <div><?= TemplateBA::baris($baris, $konteks, $nilai) ?></div>
                <?php endforeach; ?>
            </td>
        </tr>
        <?php endif; ?>
        <tr>
            <td style="width:46%;">
                <div>Mengetahui,</div>
                <div><?= esc($namaKop) ?> Kota Singkawang</div>
                <div style="height:60px;">&nbsp;</div>
                <div><b><?= esc($ba['penandatangan_nama']) ?></b></div>
                <?php if (! empty($ba['penandatangan_pangkat'])): ?>
                    <div><?= esc($ba['penandatangan_pangkat']) ?></div>
                <?php endif; ?>
                <?php if (! empty($ba['penandatangan_nip'])): ?>
                    <div>NIP. <?= esc($ba['penandatangan_nip']) ?></div>
                <?php endif; ?>
            </td>
            <td>
                <table class="pol">
                    <?php if ($tim): ?>
                        <?php foreach ($tim as $i => $a): ?>
                            <tr>
                                <td style="width:8mm;padding-bottom:14px;"><?= $i + 1 ?>.</td>
                                <td style="padding-bottom:14px;">
                                    <?= esc($a['nama']) ?>
                                    <?= $tampNip && ! empty($a['nip']) ? '<br>NIP. ' . esc($a['nip']) : '' ?>
                                </td>
                                <td style="width:30%;padding-bottom:14px;vertical-align:bottom;"><?= $titik ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?php for ($i = 1; $i <= 4; $i++): ?>
                            <tr>
                                <td style="width:8mm;padding-bottom:14px;"><?= $i ?>.</td>
                                <td style="padding-bottom:14px;"><?= $titik . $titik ?></td>
                                <td style="width:30%;padding-bottom:14px;"><?= $titik ?></td>
                            </tr>
                        <?php endfor; ?>
                    <?php endif; ?>
                </table>
            </td>
        </tr>
    </table>
</div>
</body>
</html>