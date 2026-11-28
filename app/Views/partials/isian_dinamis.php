<?php
// Variabel: $kolom (daftar kolom), $nilai (nilai awal per kunci)
$lama  = old('f', [], false);
$ambil = function (string $kunci) use ($lama, $nilai) {
    return array_key_exists($kunci, $lama) ? $lama[$kunci] : ($nilai[$kunci] ?? '');
};
?>
<?php foreach ($kolom as $c): ?>
    <?php
    $v    = $ambil($c['kunci']);
    $id   = 'f_' . $c['kunci'];
    $nama = 'f[' . $c['kunci'] . ']';
    $teks = is_array($v) ? '' : (string) $v;
    ?>
    <div class="form-baris">
        <label for="<?= esc($id) ?>"><?= esc($c['label']) ?><?= $c['wajib'] ? ' *' : '' ?></label>

        <?php if ($c['tipe'] === 'teks_panjang'): ?>
            <textarea name="<?= esc($nama) ?>" id="<?= esc($id) ?>" rows="3"><?= esc($teks) ?></textarea>

        <?php elseif ($c['tipe'] === 'angka'): ?>
            <input type="text" inputmode="decimal" name="<?= esc($nama) ?>" id="<?= esc($id) ?>" value="<?= esc($teks) ?>">

        <?php elseif ($c['tipe'] === 'tanggal'): ?>
            <input type="date" name="<?= esc($nama) ?>" id="<?= esc($id) ?>" value="<?= esc($teks) ?>">

        <?php elseif ($c['tipe'] === 'pilihan' && $c['kunci'] === 'kelengkapan'): ?>
            <?php $pilih = $teks !== '' ? $teks : 'lengkap'; ?>
            <label class="pilihan">
                <input type="radio" name="<?= esc($nama) ?>" value="lengkap" <?= $pilih === 'lengkap' ? 'checked' : '' ?>> Lengkap
            </label>
            <label class="pilihan">
                <input type="radio" name="<?= esc($nama) ?>" value="tidak_lengkap" <?= $pilih === 'tidak_lengkap' ? 'checked' : '' ?>> Tidak lengkap
            </label>

        <?php elseif ($c['tipe'] === 'pilihan'): ?>
            <select name="<?= esc($nama) ?>" id="<?= esc($id) ?>">
                <option value="">- Pilih -</option>
                <?php foreach (preg_split('/\R/', (string) $c['pilihan']) as $opsi): ?>
                    <?php $opsi = trim($opsi); ?>
                    <?php if ($opsi === '') { continue; } ?>
                    <option value="<?= esc($opsi) ?>" <?= $teks === $opsi ? 'selected' : '' ?>><?= esc($opsi) ?></option>
                <?php endforeach; ?>
            </select>

        <?php elseif ($c['tipe'] === 'nomor_tanggal'): ?>
            <?php $nt = is_array($v) ? $v : []; ?>
            <input type="text" name="<?= esc($nama) ?>[nomor]" id="<?= esc($id) ?>" placeholder="Nomor" value="<?= esc($nt['nomor'] ?? '') ?>">
            <input type="date" name="<?= esc($nama) ?>[tanggal]" value="<?= esc($nt['tanggal'] ?? '') ?>" style="margin-top:6px;">
            <input type="text" name="<?= esc($nama) ?>[keterangan]" placeholder="Keterangan" value="<?= esc($nt['keterangan'] ?? '') ?>" style="margin-top:6px;">

        <?php else: ?>
            <input type="text" name="<?= esc($nama) ?>" id="<?= esc($id) ?>" value="<?= esc($teks) ?>">
        <?php endif; ?>
    </div>
<?php endforeach; ?>