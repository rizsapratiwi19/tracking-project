<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$jenisDipilih = service('request')->getGet('jenis');
$tampilKartu  = empty($daftarJenis) || empty($jenisDipilih);

if ($tampilKartu && ! empty($daftarJenis)) {
    $db = db_connect();

    $jmlKategori = [];
    foreach ($db->query('SELECT jenis_izin_id, COUNT(*) AS n FROM kategori_register WHERE aktif = 1 GROUP BY jenis_izin_id')->getResultArray() as $r) {
        $jmlKategori[(int) $r['jenis_izin_id']] = (int) $r['n'];
    }

    $jmlKolom = [];
    foreach ($db->query(
        'SELECT k.jenis_izin_id, COUNT(c.id) AS n
           FROM kategori_register k
           JOIN kolom_register c ON c.kategori_id = k.id
          WHERE k.aktif = 1 AND c.aktif = 1
          GROUP BY k.jenis_izin_id'
    )->getResultArray() as $r) {
        $jmlKolom[(int) $r['jenis_izin_id']] = (int) $r['n'];
    }
}
?>

<?php if (empty($daftarJenis)): ?>
    <h2>Format Register</h2>
    <p>Belum ada jenis izin.</p>

<?php elseif ($tampilKartu): ?>
    <h2>Format Register</h2>
    <p>Pilih jenis izin untuk mengatur kategori register dan kolom tabelnya.</p>

    <style>
        .cari-fr { position: relative; margin: 0 0 18px; }
        .cari-fr input {
            width: 100%;
            padding: 12px 46px 12px 18px;
            border: 1px solid var(--garis);
            border-radius: 12px;
            background: var(--putih);
            color: var(--tinta);
            font-family: inherit;
            font-size: 14px;
        }
        .cari-fr input:focus { outline: none; border-color: var(--biru); box-shadow: 0 0 0 3px rgba(28, 65, 114, .12); }
        .cari-fr svg { position: absolute; top: 50%; right: 16px; transform: translateY(-50%); color: var(--redup); pointer-events: none; }
    </style>

    <div class="cari-fr">
        <input type="text" id="cariFr" placeholder="Cari nama jenis izin atau kode, misalnya SIPDM" autocomplete="off">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
    </div>

    <div class="fr-grid" id="gridFr">
        <?php foreach ($daftarJenis as $j): ?>
            <?php $idJ = (int) $j['id']; ?>
            <a class="fr-kartu" data-cari="<?= esc(mb_strtolower($j['nama'] . ' ' . ($j['kode'] ?? ''))) ?>" href="<?= esc(site_url('admin/format-register') . '?jenis=' . $idJ) ?>">
                <span class="fr-judul"><?= esc($j['nama']) ?></span>
                <span class="fr-angka"><?= $jmlKategori[$idJ] ?? 0 ?></span>
                <span class="fr-ket">kategori register aktif</span>
                <span class="fr-ket"><?= $jmlKolom[$idJ] ?? 0 ?> kolom aktif</span>
                <span class="fr-link">Atur format &rarr;</span>
            </a>
        <?php endforeach; ?>
    </div>

    <p class="kosong" id="cariFrKosong" style="display:none">Tidak ada jenis izin yang cocok.</p>

    <script>
    (function () {
        var kotak  = document.getElementById('cariFr');
        var kartu  = document.querySelectorAll('#gridFr .fr-kartu');
        var kosong = document.getElementById('cariFrKosong');

        kotak.addEventListener('input', function () {
            var kata = kotak.value.trim().toLowerCase();
            var ada  = 0;

            kartu.forEach(function (k) {
                var cocok = k.getAttribute('data-cari').indexOf(kata) !== -1;
                k.style.display = cocok ? '' : 'none';
                if (cocok) { ada++; }
            });

            kosong.style.display = ada === 0 ? '' : 'none';
        });
    })();
    </script>

<?php else: ?>

    <div class="fr-kepala">
        <div>
            <h2 class="fr-judul-halaman"><?= esc($jenis['nama']) ?></h2>
            <p class="fr-sub">Atur kategori register dan kolom tabelnya untuk jenis izin ini.</p>
        </div>
        <div class="fr-aksi-kepala">
            <a class="btn" id="btnTambah" href="<?= esc(site_url('admin/format-register/kategori/tambah') . '?jenis=' . $jenis['id'] . '&proses=' . $proses) ?>">+ Tambah Kategori</a>
            <a class="btn abu fr-keluar" href="<?= site_url('admin/format-register') ?>" title="Semua jenis izin" aria-label="Semua jenis izin">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
            </a>
        </div>
    </div>

    <?php if ($jenis['punya_pencabutan']): ?>
        <div class="fr-proses-baris">
            <a class="fr-proses <?= $proses === 'permohonan' ? 'aktif' : '' ?>"
               href="<?= esc(site_url('admin/format-register') . '?jenis=' . $jenis['id'] . '&proses=permohonan') ?>">
                <span class="fr-proses-judul">Register Masuk</span>
                <span class="fr-proses-ket">Berkas permohonan izin</span>
            </a>
            <a class="fr-proses <?= $proses === 'pencabutan' ? 'aktif' : '' ?>"
               href="<?= esc(site_url('admin/format-register') . '?jenis=' . $jenis['id'] . '&proses=pencabutan') ?>">
                <span class="fr-proses-judul">Register Pencabutan</span>
                <span class="fr-proses-ket">Berkas pencabutan izin</span>
            </a>
        </div>
    <?php endif; ?>

    <div class="tabel-geser">
    <table class="tabel-pegawai tabel-kategori">
        <thead>
            <tr>
                <th class="tengah">Urutan</th>
                <th>Nama kategori</th>
                <th class="tengah">Kolom aktif</th>
                <th class="tengah">Berkas</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($kategori)): ?>
            <tr><td colspan="6" class="kosong">Belum ada kategori.</td></tr>
        <?php endif; ?>
        <?php foreach ($kategori as $k): ?>
            <tr>
                <td class="tengah"><?= esc($k['urutan']) ?></td>
                <td><strong><?= esc($k['nama']) ?></strong></td>
                <td class="tengah"><?= (int) $k['jumlah_kolom'] ?></td>
                <td class="tengah"><?= (int) $k['jumlah_berkas'] ?></td>
                <td><span class="badge <?= $k['aktif'] ? 'hijau' : '' ?>"><?= $k['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
                <td class="kolom-aksi">
                    <div class="aksi-baris satu-baris empat">
                        <a class="btn kecil" href="<?= site_url('admin/format-register/editor/' . $k['id']) ?>">Kolom</a>
                        <a class="btn kecil abu btn-ubah" href="<?= site_url('admin/format-register/kategori/ubah/' . $k['id']) ?>"
                           data-id="<?= (int) $k['id'] ?>" data-nama="<?= esc($k['nama']) ?>" data-urutan="<?= esc($k['urutan']) ?>">Ubah</a>

                        <form action="<?= site_url('admin/format-register/kategori/status/' . $k['id']) ?>" method="post">
                            <?= csrf_field() ?>
                            <button class="btn kecil abu" type="submit"><?= $k['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>

                        <form action="<?= site_url('admin/format-register/kategori/hapus/' . $k['id']) ?>" method="post"
                              data-konfirmasi="<?= esc('Hapus kategori ' . $k['nama'] . ' beserta semua kolomnya? Tindakan ini tidak bisa dibatalkan.') ?>">
                            <?= csrf_field() ?>
                            <button class="btn kecil merah" type="submit">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?php
    $bukaPopup = old('jenis_izin_id') !== null;
    $bukaUbah  = old('id_edit') !== null;
    ?>
    <div class="modal-lapisan" id="modalTambah" <?= $bukaPopup ? '' : 'hidden' ?>>
        <div class="modal-kartu" role="dialog" aria-modal="true" aria-labelledby="modalJudul">
            <div class="modal-kepala">
                <h3 id="modalJudul">Tambah Kategori</h3>
                <button type="button" class="modal-tutup" data-tutup aria-label="Tutup">&times;</button>
            </div>

            <div class="fr-info-jenis">
                <span class="fr-chip"><?= esc($jenis['nama']) ?></span>
                <span class="fr-chip fr-chip-emas"><?= $proses === 'pencabutan' ? 'Register Pencabutan' : 'Register Masuk' ?></span>
            </div>

            <?php if ($bukaPopup && session()->getFlashdata('errors')): ?>
                <div class="notif error">
                    <?php foreach (session()->getFlashdata('errors') as $pesan): ?>
                        <div><?= esc($pesan) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('admin/format-register/kategori/simpan') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="jenis_izin_id" value="<?= esc($jenis['id']) ?>">
                <input type="hidden" name="jenis_proses" value="<?= esc($proses) ?>">

                <div class="form-baris">
                    <label for="modalNama">Nama kategori</label>
                    <input type="text" name="nama" id="modalNama" value="<?= esc(old('nama', '')) ?>" required>
                    <small>Nama yang tampil sebagai judul register, misalnya "Register Berkas Masuk Reklame".</small>
                </div>

                <div class="form-baris">
                    <label for="modalUrutan">Urutan tampil</label>
                    <input type="number" name="urutan" id="modalUrutan" value="<?= esc(old('urutan', 0)) ?>">
                    <small>Angka yang lebih kecil tampil lebih dulu.</small>
                </div>

                <div class="fr-form-aksi">
                    <button class="btn" type="submit">Simpan</button>
                    <button class="btn abu" type="button" data-tutup>Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    (function () {
        var modal = document.getElementById('modalTambah');
        var tombol = document.getElementById('btnTambah');
        if (! modal || ! tombol) { return; }

        function buka() {
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            var kotak = document.getElementById('modalNama');
            if (kotak) { kotak.focus(); }
        }

        function tutup() {
            modal.hidden = true;
            document.body.style.overflow = '';
        }

        tombol.addEventListener('click', function (e) { e.preventDefault(); buka(); });

        modal.addEventListener('click', function (e) {
            if (e.target === modal || e.target.closest('[data-tutup]')) { tutup(); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && ! modal.hidden) { tutup(); }
        });

        if (! modal.hidden) { document.body.style.overflow = 'hidden'; }
    })();
    </script>

    
    <div class="modal-lapisan" id="modalUbah" <?= $bukaUbah ? '' : 'hidden' ?>>
        <div class="modal-kartu" role="dialog" aria-modal="true" aria-labelledby="modalUbahJudul">
            <div class="modal-kepala">
                <h3 id="modalUbahJudul">Ubah Kategori</h3>
                <button type="button" class="modal-tutup" data-tutup aria-label="Tutup">&times;</button>
            </div>

            <div class="fr-info-jenis">
                <span class="fr-chip"><?= esc($jenis['nama']) ?></span>
                <span class="fr-chip fr-chip-emas"><?= $proses === 'pencabutan' ? 'Register Pencabutan' : 'Register Masuk' ?></span>
            </div>

            <?php if ($bukaUbah && session()->getFlashdata('errors')): ?>
                <div class="notif error">
                    <?php foreach (session()->getFlashdata('errors') as $pesan): ?>
                        <div><?= esc($pesan) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form id="formUbah" method="post"
                  action="<?= site_url('admin/format-register/kategori/perbarui/' . (int) old('id_edit', 0)) ?>"
                  data-dasar="<?= site_url('admin/format-register/kategori/perbarui') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id_edit" id="ubahId" value="<?= esc(old('id_edit', '')) ?>">

                <div class="form-baris">
                    <label for="ubahNama">Nama kategori</label>
                    <input type="text" name="nama" id="ubahNama" value="<?= esc(old('nama', '')) ?>" required>
                    <small>Nama yang tampil sebagai judul register.</small>
                </div>

                <div class="form-baris">
                    <label for="ubahUrutan">Urutan tampil</label>
                    <input type="number" name="urutan" id="ubahUrutan" value="<?= esc(old('urutan', 0)) ?>">
                    <small>Angka yang lebih kecil tampil lebih dulu.</small>
                </div>

                <div class="fr-form-aksi">
                    <button class="btn" type="submit">Simpan</button>
                    <button class="btn abu" type="button" data-tutup>Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    (function () {
        var modal = document.getElementById('modalUbah');
        if (! modal) { return; }

        var form = document.getElementById('formUbah');

        function buka(id, nama, urutan) {
            document.getElementById('ubahId').value = id;
            document.getElementById('ubahNama').value = nama;
            document.getElementById('ubahUrutan').value = urutan;
            form.action = form.getAttribute('data-dasar') + '/' + id;
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            document.getElementById('ubahNama').focus();
        }

        function tutup() {
            modal.hidden = true;
            document.body.style.overflow = '';
        }

        document.querySelectorAll('.btn-ubah').forEach(function (b) {
            b.addEventListener('click', function (e) {
                e.preventDefault();
                buka(b.dataset.id, b.dataset.nama, b.dataset.urutan);
            });
        });

        modal.addEventListener('click', function (e) {
            if (e.target === modal || e.target.closest('[data-tutup]')) { tutup(); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && ! modal.hidden) { tutup(); }
        });

        if (! modal.hidden) { document.body.style.overflow = 'hidden'; }
    })();
    </script>
<?php endif; ?>
<?= $this->endSection() ?>