<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <h2>Register Berkas Baru</h2>
    <p>
        Jenis izin: <strong><?= esc($jenis['nama']) ?></strong>
        (<?= $proses === 'pencabutan' ? 'Register Pencabutan' : 'Register Masuk' ?>).
        Pilih kategori register:
    </p>

    <div class="form-baris">
        <input type="text" id="cari" placeholder="Cari kategori...">
    </div>

    <div class="pilih-kategori" id="daftar-kategori">
        <?php foreach ($kategori as $k): ?>
            <a href="<?= esc(site_url('permohonan/tambah') . '?jenis=' . $jenis['id'] . '&proses=' . $proses . '&kategori=' . $k['id']) ?>">
                <?= esc($k['nama']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <p>
        <a class="btn abu" href="<?= esc(site_url('permohonan') . '?jenis=' . $jenis['id'] . '&proses=' . $proses) ?>">Kembali</a>
    </p>

    <script>
    (function () {
        var cari = document.getElementById('cari');
        var item = document.querySelectorAll('#daftar-kategori a');

        cari.addEventListener('input', function () {
            var kata = cari.value.toLowerCase();
            item.forEach(function (a) {
                a.style.display = a.textContent.toLowerCase().indexOf(kata) === -1 ? 'none' : 'block';
            });
        });
    })();
    </script>
<?= $this->endSection() ?>