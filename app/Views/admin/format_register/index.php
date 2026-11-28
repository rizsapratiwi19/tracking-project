<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2>Format Register</h2>
    <p>Atur kategori register dan kolom tabelnya untuk tiap jenis izin.</p>

    <?php if (empty($daftarJenis)): ?>
        <p>Belum ada jenis izin.</p>
    <?php else: ?>
        <div class="tab-baris">
            <?php foreach ($daftarJenis as $j): ?>
                <a class="tab <?= (int) $j['id'] === (int) $jenis['id'] ? 'aktif' : '' ?>"
                   href="<?= esc(site_url('admin/format-register') . '?jenis=' . $j['id']) ?>"><?= esc($j['nama']) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if ($jenis['punya_pencabutan']): ?>
            <div class="tab-baris sub">
                <a class="tab <?= $proses === 'permohonan' ? 'aktif' : '' ?>"
                   href="<?= esc(site_url('admin/format-register') . '?jenis=' . $jenis['id'] . '&proses=permohonan') ?>">Register Masuk</a>
                <a class="tab <?= $proses === 'pencabutan' ? 'aktif' : '' ?>"
                   href="<?= esc(site_url('admin/format-register') . '?jenis=' . $jenis['id'] . '&proses=pencabutan') ?>">Register Pencabutan</a>
            </div>
        <?php endif; ?>

        <p>
            <a class="btn" href="<?= esc(site_url('admin/format-register/kategori/tambah') . '?jenis=' . $jenis['id'] . '&proses=' . $proses) ?>">+ Tambah Kategori</a>
        </p>

        <div class="tabel-geser">
        <table>
            <thead>
                <tr>
                    <th>Urutan</th>
                    <th>Nama kategori</th>
                    <th>Kolom aktif</th>
                    <th>Berkas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($kategori)): ?>
                <tr><td colspan="6">Belum ada kategori.</td></tr>
            <?php endif; ?>
            <?php foreach ($kategori as $k): ?>
                <tr>
                    <td><?= esc($k['urutan']) ?></td>
                    <td><?= esc($k['nama']) ?></td>
                    <td><?= (int) $k['jumlah_kolom'] ?></td>
                    <td><?= (int) $k['jumlah_berkas'] ?></td>
                    <td><?= $k['aktif'] ? 'Aktif' : 'Nonaktif' ?></td>
                    <td>
                        <a class="btn kecil" href="<?= site_url('admin/format-register/kategori/' . $k['id']) ?>">Kolom</a>
                        <a class="btn kecil abu" href="<?= site_url('admin/format-register/kategori/ubah/' . $k['id']) ?>">Ubah</a>

                        <form action="<?= site_url('admin/format-register/kategori/status/' . $k['id']) ?>" method="post" style="display:inline;">
                            <?= csrf_field() ?>
                            <button class="btn kecil abu" type="submit"><?= $k['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
<?= $this->endSection() ?>