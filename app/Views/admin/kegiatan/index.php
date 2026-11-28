<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<h2>Kelola Kegiatan</h2>
<p>Daftar ini muncul di dropdown "Kegiatan berikutnya". Kegiatan tidak dihapus, hanya dinonaktifkan.</p>

<form action="<?= site_url('admin/kegiatan/tambah') ?>" method="post">
    <?= csrf_field() ?>
    <div class="form-baris">
        <label for="nama_baru">Tambah kegiatan</label>
        <input type="text" name="nama" id="nama_baru" maxlength="150" required>
    </div>
    <button class="btn" type="submit">Tambah</button>
</form>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Nama kegiatan</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($daftar as $i => $k): ?>
            <?php $kunci = in_array($k['nama'], $terkunci, true); ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td>
                    <?php if ($kunci): ?>
                        <?= esc($k['nama']) ?> <small>(terkunci)</small>
                    <?php else: ?>
                        <form action="<?= site_url('admin/kegiatan/' . $k['id'] . '/ubah') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="text" name="nama" value="<?= esc($k['nama']) ?>" maxlength="150" required>
                            <button class="btn abu" type="submit">Simpan</button>
                        </form>
                    <?php endif; ?>
                </td>
                <td><?= $k['aktif'] ? 'Aktif' : 'Nonaktif' ?></td>
                <td>
                    <?php if (! $kunci): ?>
                        <form action="<?= site_url('admin/kegiatan/' . $k['id'] . '/status') ?>" method="post">
                            <?= csrf_field() ?>
                            <button class="btn abu" type="submit">
                                <?= $k['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?= $this->endSection() ?>