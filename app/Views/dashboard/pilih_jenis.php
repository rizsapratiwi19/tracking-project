<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <style>
        .cari-jenis { position: relative; margin: 0 0 20px; }
        .cari-jenis input {
            width: 100%;
            box-sizing: border-box;
            padding: 11px 46px 11px 16px;
            border: 1px solid #D7BFA9;
            border-radius: 12px;
            background: #fff;
            font: inherit;
            color: inherit;
        }
        .cari-jenis input:focus { outline: none; border-color: #5C7A92; }
        .cari-jenis svg {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            color: #5C7A92;
            pointer-events: none;
        }
    </style>

    <div class="judul-baris">
        <h2><?= esc($judul) ?></h2>
        <a class="btn" href="<?= site_url('arsip') ?>">Arsip Berkas Selesai</a>
    </div>
    <p class="subjudul">Pilih jenis izin untuk melihat rekap berkasnya. Angka di kartu adalah berkas masuk bulan <?= esc($periode) ?>.</p>

    <?php if (empty($daftarJenis)): ?>
        <div class="panel">
            <p class="kosong">Belum ada jenis izin aktif. Admin bisa menambahkannya lewat menu Master Data.</p>
        </div>
    <?php else: ?>
        <div class="cari-jenis">
            <input type="text" id="cariJenis" placeholder="Cari nama jenis izin atau kode, misalnya SIPDM" autocomplete="off">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        </div>

        <div class="jenis-grid" id="gridJenis">
            <?php foreach ($daftarJenis as $j): ?>
                <?php $h = $hitung[(int) $j['id']] ?? ['bulan_ini' => 0, 'diproses' => 0]; ?>
                <a class="jenis-kartu" data-cari="<?= esc(mb_strtolower($j['nama'] . ' ' . $j['kode'])) ?>" href="<?= esc(site_url('berkas-perizinan') . '?jenis=' . $j['id']) ?>">
                    <h3><?= esc($j['nama']) ?></h3>
                    <div>
                        <div class="angka-jenis"><?= (int) $h['bulan_ini'] ?></div>
                        <small>berkas masuk bulan ini</small>
                    </div>
                    <small><?= (int) $h['diproses'] ?> sedang diproses</small>
                    <span class="lihat">Lihat rekap &rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>

        <p class="kosong" id="cariKosong" style="display:none">Tidak ada jenis izin yang cocok dengan pencarian.</p>

        <script>
        (function () {
            var input  = document.getElementById('cariJenis');
            var kartu  = document.querySelectorAll('#gridJenis .jenis-kartu');
            var kosong = document.getElementById('cariKosong');

            if (! input) { return; }

            input.addEventListener('input', function () {
                var kata  = input.value.trim().toLowerCase();
                var tampil = 0;

                kartu.forEach(function (k) {
                    var cocok = kata === '' || k.getAttribute('data-cari').indexOf(kata) !== -1;

                    k.style.display = cocok ? '' : 'none';

                    if (cocok) { tampil++; }
                });

                kosong.style.display = tampil === 0 ? '' : 'none';
            });
        })();
        </script>
    <?php endif; ?>
<?= $this->endSection() ?>