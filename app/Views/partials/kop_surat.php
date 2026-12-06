<?php
// Logo opsional: taruh file di public/img/logo-pemkot.png, otomatis ikut tampil.
$adaLogo = is_file(FCPATH . 'img/logo-pemkot.png');
?>
<table width="100%" border="0" cellspacing="0" cellpadding="0" style="width:100%;border-collapse:collapse;table-layout:fixed;">
    <tr>
        <td width="75" align="center" valign="middle" style="width:75px;text-align:center;vertical-align:middle;">
            <?php if ($adaLogo): ?>
                <img src="<?= base_url('img/logo-pemkot.png') ?>" width="62" height="88" style="width:62px;height:88px;" alt="Logo">
            <?php endif; ?>
        </td>
        <td align="center" valign="middle" style="text-align:center;vertical-align:middle;">
            <p align="center" style="margin:0;text-align:center;font-size:14pt;line-height:1.2;">PEMERINTAH KOTA SINGKAWANG</p>
            <p align="center" style="margin:0;text-align:center;font-size:14pt;line-height:1.2;font-weight:bold;">DINAS PENANAMAN MODAL DAN TENAGA KERJA</p>
            <p align="center" style="margin:0;text-align:center;font-size:10pt;line-height:1.2;">Jalan Gunung Kerinci No. 11 Singkawang 79123</p>
            <p align="center" style="margin:0;text-align:center;font-size:10pt;line-height:1.2;">Telepon. (0562) 631189 &nbsp; Faksimili. (0562) 638189</p>
            <p align="center" style="margin:0;text-align:center;font-size:10pt;line-height:1.2;">Laman : pmnaker@singkawangkota.go.id &nbsp; Pos.sel : dpmtk.singkawangkota@gmail.com</p>
        </td>
        <td width="75" style="width:75px;">&nbsp;</td>
    </tr>
    <tr>
        <td colspan="3" style="border-bottom:3px double #000000;font-size:2pt;line-height:2pt;height:4px;">&nbsp;</td>
    </tr>
</table>
<p style="margin:0;font-size:6pt;line-height:6pt;">&nbsp;</p>