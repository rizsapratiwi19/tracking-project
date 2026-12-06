<?php
$uri         = uri_string();
$kegiatanGet = (string) service('request')->getGet('kegiatan');
$peranGet    = (string) service('request')->getGet('peran');
$peranSaya   = (string) session()->get('peran');
$namaSaya    = (string) session()->get('nama');

$awal  = static fn (string $p): bool => $uri === $p || str_starts_with($uri, $p . '/');
$aktif = static fn (bool $kondisi): string => $kondisi ? 'aktif' : '';

// Halaman detail berkas yang dibuka dari menu peran Admin dianggap masih di menu peran itu
if ($peranGet !== '' && str_starts_with($uri, 'berkas/')) {
    $uri = 'tugas';
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($judul ?? 'Tracking Perizinan') ?></title>
    <link rel="stylesheet" href="<?= base_url('css/app.css') ?>?v=<?= @filemtime(FCPATH . 'css/app.css') ?>">
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <span class="logo">T</span>
            <span>Tracking Perizinan</span>
        </div>

        <nav>
            <a class="<?= $aktif($awal('dashboard')) ?>" href="<?= site_url('dashboard') ?>">Dashboard</a>

            <?php if ($peranSaya === 'admin'): ?>
                <a class="<?= $aktif($awal('berkas-perizinan') || $awal('permohonan')) ?>" href="<?= site_url('berkas-perizinan') ?>">Berkas Perizinan</a>

                <details class="lipat" <?= ($uri === 'tugas' && $peranGet === 'front_office') || $awal('admin/format-register') ? 'open' : '' ?>>
                    <summary class="grup">Front Office</summary>
                    <a class="<?= $aktif($uri === 'tugas' && $peranGet === 'front_office') ?>" href="<?= site_url('tugas') . '?peran=front_office' ?>">Berkas</a>
                    <a class="<?= $aktif($awal('admin/format-register')) ?>" href="<?= site_url('admin/format-register') ?>">Format Register</a>
                </details>

                <details class="lipat" <?= ($uri === 'tugas' && $peranGet === 'verifikator') ? 'open' : '' ?>>
                    <summary class="grup">Verifikator</summary>
                    <a class="<?= $aktif($uri === 'tugas' && $peranGet === 'verifikator') ?>" href="<?= site_url('tugas') . '?peran=verifikator' ?>">Berkas</a>
                </details>

                <details class="lipat" <?= ($uri === 'tugas' && $peranGet === 'back_office') || $awal('admin/anggota-tim') || $awal('admin/format-ba') ? 'open' : '' ?>>
                    <summary class="grup">Back Office</summary>
                    <a class="<?= $aktif($uri === 'tugas' && $peranGet === 'back_office') ?>" href="<?= site_url('tugas') . '?peran=back_office' ?>">Berkas</a>
                    <a class="<?= $aktif($awal('admin/anggota-tim')) ?>" href="<?= site_url('admin/anggota-tim') ?>">Anggota Tim Surat Tugas</a>
                    <a class="<?= $aktif($awal('admin/format-ba')) ?>" href="<?= site_url('admin/format-ba') ?>">Format Berita Acara</a>
                </details>

                <details class="lipat" <?= ($uri === 'tugas' && $peranGet === 'tim_teknis') ? 'open' : '' ?>>
                    <summary class="grup">Tim Teknis</summary>
                    <a class="<?= $aktif($uri === 'tugas' && $peranGet === 'tim_teknis') ?>" href="<?= site_url('tugas') . '?peran=tim_teknis' ?>">Berkas</a>
                </details>

                <details class="lipat" <?= ($uri === 'tugas' && $peranGet === 'cetak_izin') ? 'open' : '' ?>>
                    <summary class="grup">Cetak Izin</summary>
                    <a class="<?= $aktif($uri === 'tugas' && $peranGet === 'cetak_izin') ?>" href="<?= site_url('tugas') . '?peran=cetak_izin' ?>">Berkas</a>
                </details>

                <details class="lipat" <?= ($uri === 'tugas' && $peranGet === 'kepala_dinas') ? 'open' : '' ?>>
                    <summary class="grup">Kepala Dinas</summary>
                    <a class="<?= $aktif($uri === 'tugas' && $peranGet === 'kepala_dinas') ?>" href="<?= site_url('tugas') . '?peran=kepala_dinas' ?>">Berkas</a>
                </details>

                <?php $jmlMenunggu = (int) \Config\Database::connect()->table('pengguna')->where('status_akun', 'menunggu')->countAllResults(); ?>
                <details class="lipat" <?= $awal('admin/jenis-izin') || $awal('admin/pengguna') || $awal('admin/kegiatan') || $awal('persetujuan-akun') ? 'open' : '' ?>>
                    <summary class="grup">Master Data<?php if ($jmlMenunggu > 0): ?> <span class="badge-menu"><?= $jmlMenunggu ?></span><?php endif; ?></summary>
                    <a class="<?= $aktif($awal('admin/jenis-izin')) ?>" href="<?= site_url('admin/jenis-izin') ?>">Jenis Izin</a>
                    <a class="<?= $aktif($awal('admin/pengguna')) ?>" href="<?= site_url('admin/pengguna') ?>">Pengguna</a>
                    <a class="<?= $aktif($awal('admin/kegiatan')) ?>" href="<?= site_url('admin/kegiatan') ?>">Kegiatan</a>
                    <a class="<?= $aktif($awal('persetujuan-akun')) ?>" href="<?= site_url('persetujuan-akun') ?>">Persetujuan Akun<?php if ($jmlMenunggu > 0): ?> <span class="badge-menu"><?= $jmlMenunggu ?></span><?php endif; ?></a>
                </details>

            <?php else: ?>
                <?php if ($peranSaya === 'verifikator'): ?>
                    <a class="<?= $aktif($uri === 'tugas' && $kegiatanGet === 'Verifikasi') ?>" href="<?= site_url('tugas') . '?kegiatan=Verifikasi' ?>">Verifikasi Berkas</a>
                <?php elseif ($peranSaya === 'kepala_dinas'): ?>
                    <a class="<?= $aktif($uri === 'tugas' && $kegiatanGet === 'Validasi') ?>" href="<?= site_url('tugas') . '?kegiatan=Validasi' ?>">Validasi Berkas</a>
                <?php else: ?>
                    <a class="<?= $aktif($awal('tugas')) ?>" href="<?= site_url('tugas') ?>">Tugas Saya</a>
                <?php endif; ?>

                <div class="grup">Perizinan</div>
                <a class="<?= $aktif($awal('berkas-perizinan') || $awal('permohonan')) ?>" href="<?= site_url('berkas-perizinan') ?>">Berkas Perizinan</a>

                <?php if ($peranSaya === 'front_office'): ?>
                    <div class="grup">Register</div>
                    <a class="<?= $aktif($awal('admin/format-register')) ?>" href="<?= site_url('admin/format-register') ?>">Format Register</a>
                <?php endif; ?>

                <?php if ($peranSaya === 'back_office'): ?>
                    <div class="grup">Surat</div>
                    <a class="<?= $aktif($awal('admin/anggota-tim')) ?>" href="<?= site_url('admin/anggota-tim') ?>">Anggota Tim Surat Tugas</a>
                    <a class="<?= $aktif($awal('admin/format-ba')) ?>" href="<?= site_url('admin/format-ba') ?>">Format Berita Acara</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
        
        <?php $fotoSaya = \Config\Database::connect()->table('pengguna')->select('foto')->where('id', (int) session()->get('user_id'))->get()->getRowArray()['foto'] ?? null; ?>
            <div class="akun-bawah">
                <a class="akun-link" href="<?= site_url('profil-saya') ?>" title="Buka profil saya">
                    <?php if ($fotoSaya): ?>
                        <img class="akun-bulat" src="<?= base_url($fotoSaya) ?>" alt="">
                    <?php else: ?>
                        <span class="akun-bulat"><?= esc(mb_strtoupper(mb_substr($namaSaya, 0, 1))) ?></span>
                    <?php endif; ?>
                    <span class="akun-wadah">
                        <span class="akun-nama"><?= esc($namaSaya) ?></span>
                        <span class="akun-peran"><?= esc(ucwords(str_replace('_', ' ', $peranSaya))) ?></span>
                    </span>
                </a>
                <a class="keluar" href="<?= site_url('logout') ?>">Keluar</a>
            </div>
    </aside>

    <script>
    (function () {
        var nav = document.querySelector('.sidebar nav');

        if (! nav) { return; }

        var kunci = 'sidebarGulir';

        try {
            var simpan = sessionStorage.getItem(kunci);

            if (simpan !== null) {
                nav.scrollTop = parseInt(simpan, 10) || 0;
            } else {
                // Kunjungan pertama: gulir ke menu yang sedang aktif
                var aktif = nav.querySelector('a.aktif');

                if (aktif) {
                    nav.scrollTop += aktif.getBoundingClientRect().top
                        - nav.getBoundingClientRect().top
                        - nav.clientHeight / 2;
                }
            }
        } catch (e) {}

        nav.addEventListener('scroll', function () {
            try { sessionStorage.setItem(kunci, nav.scrollTop); } catch (e) {}
        }, { passive: true });
    })();
    </script>

    <main class="isi">
        <?= $this->renderSection('content') ?>
    </main>
<?php
$pesanError  = session()->getFlashdata('error');
$pesanSukses = session()->getFlashdata('sukses');
$popup       = $pesanError ? ['error', $pesanError] : ($pesanSukses ? ['sukses', $pesanSukses] : null);
?>
<?php if ($popup): ?>
    <div class="popup-lapisan tidak-cetak" id="popup" role="dialog" aria-modal="true" aria-labelledby="popup-judul">
        <div class="popup-kartu <?= esc($popup[0]) ?>">
            <div class="popup-ikon">
                <?php if ($popup[0] === 'sukses'): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7v6"/><path d="M12 17h.01"/></svg>
                <?php endif; ?>
            </div>
            <h3 id="popup-judul"><?= $popup[0] === 'sukses' ? 'Berhasil' : 'Terjadi Kesalahan' ?></h3>
            <p><?= esc($popup[1]) ?></p>
            <button type="button" class="btn" id="popup-tutup">OK</button>
            <?php if ($popup[0] === 'sukses'): ?>
                <div class="popup-waktu"><span></span></div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    (function () {
        var p = document.getElementById('popup');

        if (! p) { return; }

        var timer;

        function tutup() {
            if (p.classList.contains('keluar')) { return; }

            p.classList.add('keluar');
            clearTimeout(timer);
            setTimeout(function () { p.remove(); }, 280);
        }

        var tombol = document.getElementById('popup-tutup');

        tombol.addEventListener('click', tutup);
        p.addEventListener('click', function (e) { if (e.target === p) { tutup(); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { tutup(); } });

        if (p.querySelector('.popup-kartu.sukses')) { timer = setTimeout(tutup, 3500); }

        tombol.focus();
    })();
    </script>
<?php endif; ?>

<script>
(function () {
    var POLA = /confirm\(\s*(['"])((?:\\.|(?!\1)[^\\])*)\1\s*\)/;

    var IKON_TANYA  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 9a3 3 0 1 1 4.5 2.6c-1 .6-1.5 1.1-1.5 2.4"/><path d="M12 17h.01"/></svg>';
    var IKON_BAHAYA = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 2.4 17.5a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>';

    function bersihkan(s) {
        return s
            .replace(/\\x([0-9A-Fa-f]{2})/g, function (_, h) { return String.fromCharCode(parseInt(h, 16)); })
            .replace(/\\u([0-9A-Fa-f]{4})/g, function (_, h) { return String.fromCharCode(parseInt(h, 16)); })
            .replace(/\\(['"\\\/])/g, '$1');
    }

    // Ubah confirm() bawaan browser menjadi atribut data-konfirmasi.
    document.querySelectorAll('[onsubmit*="confirm("], [onclick*="confirm("]').forEach(function (el) {
        ['onsubmit', 'onclick'].forEach(function (a) {
            var v = el.getAttribute(a);

            if (! v) { return; }

            var m = v.match(POLA);

            if (m) {
                el.dataset.konfirmasi = bersihkan(m[2]);
                el.removeAttribute(a);
            }
        });
    });

    function tanya(pesan, ya) {
        var bahaya = /hapus|tolak|batalkan|buang/i.test(pesan);
        var p      = document.createElement('div');

        p.className = 'popup-lapisan tidak-cetak';
        p.setAttribute('role', 'dialog');
        p.setAttribute('aria-modal', 'true');
        p.innerHTML =
            '<div class="popup-kartu ' + (bahaya ? 'bahaya' : 'tanya') + '">' +
                '<div class="popup-ikon">' + (bahaya ? IKON_BAHAYA : IKON_TANYA) + '</div>' +
                '<h3>Konfirmasi</h3>' +
                '<p></p>' +
                '<div class="popup-aksi">' +
                    '<button type="button" class="btn abu" data-a="batal">Batal</button>' +
                    '<button type="button" class="btn ' + (bahaya ? 'merah' : '') + '" data-a="ya">Ya, lanjutkan</button>' +
                '</div>' +
            '</div>';
        p.querySelector('p').textContent = pesan;
        document.body.appendChild(p);

        function tutup(lanjut) {
            document.removeEventListener('keydown', tekan);
            p.classList.add('keluar');
            setTimeout(function () { p.remove(); }, 260);

            if (lanjut) { ya(); }
        }

        function tekan(e) { if (e.key === 'Escape') { tutup(false); } }

        document.addEventListener('keydown', tekan);
        p.addEventListener('click', function (e) {
            if (e.target === p) { tutup(false); }
        });
        p.querySelector('[data-a="batal"]').addEventListener('click', function () { tutup(false); });
        p.querySelector('[data-a="ya"]').addEventListener('click', function () { tutup(true); });
        p.querySelector('[data-a="batal"]').focus();
    }

    // Form yang perlu konfirmasi
    document.addEventListener('submit', function (e) {
        var f = e.target;

        if (! f.dataset || ! f.dataset.konfirmasi) { return; }

        if (f.dataset.lanjut === '1') {
            f.dataset.lanjut = '';
            return;
        }

        e.preventDefault();

        var pengirim = e.submitter || null;

        tanya(f.dataset.konfirmasi, function () {
            f.dataset.lanjut = '1';

            if (f.requestSubmit) { f.requestSubmit(pengirim); } else { f.submit(); }
        });
    }, true);

    // Tombol atau tautan yang perlu konfirmasi
    document.addEventListener('click', function (e) {
        var el = e.target.closest ? e.target.closest('[data-konfirmasi]') : null;

        if (! el || el.tagName === 'FORM') { return; }

        if (el.dataset.lanjut === '1') {
            el.dataset.lanjut = '';
            return;
        }

        e.preventDefault();

        tanya(el.dataset.konfirmasi, function () {
            el.dataset.lanjut = '1';
            el.click();
        });
    }, true);
})();
</script>
</body>
</html>