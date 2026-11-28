<?php
// Variabel: $kegiatan (daftar kegiatan aktif), $defaultKegiatan (opsional)
$dipilih  = old('kegiatan_berikut', $defaultKegiatan ?? '');
$teksLain = old('kegiatan_lain', '');
?>
<div class="form-baris" id="pilih-kegiatan">
    <label for="kegiatan_berikut">Tujuan berkas (kegiatan berikutnya)</label>
    <select name="kegiatan_berikut" id="kegiatan_berikut">
        <option value="">- Pilih kegiatan -</option>
        <?php foreach ($kegiatan as $k): ?>
            <option value="<?= esc($k['nama']) ?>" <?= $dipilih === $k['nama'] ? 'selected' : '' ?>>
                <?= esc($k['nama']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="kegiatan_lain" class="sub-label">Atau tulis kegiatan lain</label>
    <input type="text" name="kegiatan_lain" id="kegiatan_lain" maxlength="150"
           value="<?= esc($teksLain) ?>" placeholder="Tulis kegiatan jika tidak ada di daftar">
    <small>Jika kolom ini diisi, kolom ini yang dipakai.</small>
</div>

<script>
(function () {
    var pilih = document.getElementById('kegiatan_berikut');
    var teks  = document.getElementById('kegiatan_lain');

    teks.addEventListener('input', function () {
        if (teks.value.trim() !== '') { pilih.value = ''; }
    });

    pilih.addEventListener('change', function () {
        if (pilih.value !== '') { teks.value = ''; }
    });
})();
</script>