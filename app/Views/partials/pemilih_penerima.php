<?php
// Variabel yang dipakai: $pegawaiPerPeran (wajib), $defaultPeran (opsional), $terpilih (opsional, daftar id)
$terpilih = array_map('intval', $terpilih ?? []);
?>
<div class="form-baris" id="pemilih-penerima">
    <label for="pp-peran">Ditujukan ke</label>

    <select id="pp-peran">
        <option value="">- Pilih peran -</option>
        <?php foreach ($pegawaiPerPeran as $kode => $data): ?>
            <option value="<?= esc($kode) ?>" <?= ($defaultPeran ?? '') === $kode ? 'selected' : '' ?>>
                <?= esc($data['label']) ?> (<?= count($data['pegawai']) ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <?php foreach ($pegawaiPerPeran as $kode => $data): ?>
        <div class="pp-daftar" data-peran="<?= esc($kode) ?>" style="display:none;">
            <?php if (empty($data['pegawai'])): ?>
                <p class="pp-kosong">Belum ada pegawai aktif pada peran ini.</p>
            <?php else: ?>
                <?php foreach ($data['pegawai'] as $x): ?>
                    <label class="pp-item">
                        <input type="checkbox" name="penerima[]" value="<?= esc($x['id']) ?>"
                               data-nama="<?= esc($x['nama']) ?>"
                               <?= in_array($x['id'], $terpilih, true) ? 'checked' : '' ?>>
                        <?= esc($x['nama']) ?>
                    </label>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="pp-ringkasan" id="pp-ringkasan"></div>
</div>

<script>
(function () {
    var kotak = document.getElementById('pemilih-penerima');
    var pilih = document.getElementById('pp-peran');
    var daftar = kotak.querySelectorAll('.pp-daftar');
    var ringkasan = document.getElementById('pp-ringkasan');

    function tampil() {
        daftar.forEach(function (d) {
            d.style.display = (d.getAttribute('data-peran') === pilih.value) ? 'block' : 'none';
        });
    }

    function rangkum() {
        var nama = [];
        kotak.querySelectorAll('input[type=checkbox]:checked').forEach(function (c) {
            nama.push(c.getAttribute('data-nama'));
        });
        ringkasan.textContent = nama.length ? 'Dipilih: ' + nama.join(', ') : 'Belum ada pegawai dipilih.';
    }

    pilih.addEventListener('change', tampil);
    kotak.addEventListener('change', rangkum);
    tampil();
    rangkum();
})();
</script>