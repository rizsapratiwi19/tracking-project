<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2><?= esc($judul) ?></h2>
    <p>
        Kategori: <strong><?= esc($kategori['nama']) ?></strong>
        (<?= esc($kategori['nama_jenis']) ?>)
    </p>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="notif error">
            <?php foreach (session()->getFlashdata('errors') as $pesan): ?>
                <div><?= esc($pesan) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="<?= $aksi ?>" method="post">
        <?= csrf_field() ?>

        <div class="form-baris">
            <label for="label">Nama kolom</label>
            <input type="text" name="label" id="label" value="<?= esc(old('label', $item['label'] ?? '')) ?>" required>
        </div>

        <?php if ($item === null): ?>
            <?php if (! empty($standar)): ?>
                <div class="form-baris">
                    <label for="isian_standar">Isian standar (opsional)</label>
                    <select name="isian_standar" id="isian_standar">
                        <option value="">- Bukan isian standar -</option>
                        <?php foreach ($standar as $kunci => $s): ?>
                            <option value="<?= esc($kunci) ?>" <?= old('isian_standar') === $kunci ? 'selected' : '' ?>><?= esc($s['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small>Isian standar dipakai juga oleh kartu kendali. Jenis isiannya mengikuti isian standar.</small>
                </div>
            <?php endif; ?>

            <div class="form-baris">
                <label for="tipe">Jenis isian</label>
                <select name="tipe" id="tipe" required>
                    <?php foreach ($tipe as $kode => $nama): ?>
                        <option value="<?= esc($kode) ?>" <?= old('tipe', 'teks') === $kode ? 'selected' : '' ?>><?= esc($nama) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php else: ?>
            <div class="form-baris">
                <label>Jenis isian</label>
                <div><?= esc($tipe[$item['tipe']] ?? $item['tipe']) ?> <small>(tidak bisa diubah setelah dibuat)</small></div>
            </div>
        <?php endif; ?>

        <?php if ($item === null || $item['tipe'] === 'pilihan'): ?>
            <div class="form-baris">
                <label for="pilihan">Daftar pilihan (untuk jenis isian Pilihan)</label>
                <textarea name="pilihan" id="pilihan" rows="4" placeholder="Satu pilihan per baris"><?= esc(old('pilihan', $item['pilihan'] ?? '')) ?></textarea>
            </div>
        <?php endif; ?>

        <div class="form-baris">
            <label for="urutan">Urutan tampil</label>
            <input type="number" name="urutan" id="urutan" value="<?= esc(old('urutan', $item['urutan'] ?? 0)) ?>">
        </div>

        <div class="form-baris">
            <label><input type="checkbox" name="wajib" value="1" <?= old('wajib', $item['wajib'] ?? 0) ? 'checked' : '' ?>> Wajib diisi</label>
            <label><input type="checkbox" name="tampil_rekap" value="1" <?= old('tampil_rekap', $item['tampil_rekap'] ?? 1) ? 'checked' : '' ?>> Tampil di rekap</label>
        </div>

        <div class="form-baris">
            <label for="kelompok_rekap">Gabung di rekap dengan (opsional)</label>
            <input type="text" name="kelompok_rekap" id="kelompok_rekap"
                   value="<?= esc(old('kelompok_rekap', $item['kelompok_rekap'] ?? '')) ?>"
                   placeholder="Contoh: Nama Pengurus / No. HP">
            <small>Kolom yang memakai tulisan yang sama ditampilkan dalam satu sel di rekap.</small>
        </div>

        <div class="form-baris">
            <label for="diisi_oleh_peran">Diisi oleh peran (opsional)</label>
            <?php $dipilihPeran = old('diisi_oleh_peran', $item['diisi_oleh_peran'] ?? ''); ?>
            <select name="diisi_oleh_peran" id="diisi_oleh_peran">
                <option value="">- Saat register (Front Office) -</option>
                <?php foreach ($peran as $kode => $nama): ?>
                    <option value="<?= esc($kode) ?>" <?= $dipilihPeran === $kode ? 'selected' : '' ?>><?= esc($nama) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-baris">
            <label for="diisi_pada_kegiatan">Diisi pada kegiatan (opsional)</label>
            <?php $dipilihKegiatan = old('diisi_pada_kegiatan', $item['diisi_pada_kegiatan'] ?? ''); ?>
            <select name="diisi_pada_kegiatan" id="diisi_pada_kegiatan">
                <option value="">- Tidak ditentukan -</option>
                <?php foreach ($kegiatan as $kg): ?>
                    <option value="<?= esc($kg['nama']) ?>" <?= $dipilihKegiatan === $kg['nama'] ? 'selected' : '' ?>><?= esc($kg['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <small>Dipakai nanti untuk kolom yang diisi di tengah alur, misalnya nomor.</small>
        </div>

        <button class="btn" type="submit">Simpan</button>
        <a class="btn abu" href="<?= site_url('admin/format-register/kategori/' . $kategori['id']) ?>">Batal</a>
    </form>
<?= $this->endSection() ?>