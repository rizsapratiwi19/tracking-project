<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$peranSaya   = (string) session()->get('peran');
$bulanPendek = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$bulanIni    = (int) date('n');
$maksBulan   = max(1, max($perBulan));
$totalBulan  = array_sum($perBulan);

$totalStatus = array_sum($statusTahun);
$persen      = static fn (int $n): float => $totalStatus > 0 ? round($n / $totalStatus * 100, 2) : 0.0;
$pSelesai    = $persen($statusTahun['selesai']);
$pProses     = $persen($statusTahun['proses']);
$batasA      = $pSelesai;
$batasB      = round($pSelesai + $pProses, 2);

$donat = $totalStatus > 0
    ? "conic-gradient(var(--hijau) 0 {$batasA}%, var(--nude) {$batasA}% {$batasB}%, #D9A99D {$batasB}% 100%)"
    : 'conic-gradient(var(--garis) 0 100%)';

$nilaiJenis = array_map(static fn ($r) => (int) $r['n'], $perJenis);
$maksJenis  = max(1, $nilaiJenis ? max($nilaiJenis) : 1);
$namaBulanPanel = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$labelPeriode   = $rBulan > 0 ? $namaBulanPanel[$rBulan] . ' ' . $rTahun : 'Tahun ' . $rTahun;

$tabAktif = $rTab;
if ($tabAktif === 'tahap' && $peranSaya !== 'admin') {
    $tabAktif = 'jenis';
}

$nilaiKec = array_map(static fn ($r) => (int) $r['n'], $perKecamatan);
$maksKec  = max(1, $nilaiKec ? max($nilaiKec) : 1);

$nilaiTahap = array_map(static fn ($r) => (int) $r['jumlah'], $posisi);
$maksTahap  = max(1, $nilaiTahap ? max($nilaiTahap) : 1);

$linkTab = static fn (string $tab): string => '?' . http_build_query(['rtab' => $tab, 'rtahun' => $rTahun, 'rbulan' => $rBulan]);
?>
<div class="dash-satu">
    <div class="dash-atas">
        <h2>Dashboard</h2>
        <span>Selamat datang, <strong><?= esc(session()->get('nama')) ?></strong> &middot; <?= esc($periode) ?></span>
    </div>

    <!-- Ringkasan paling atas -->
    <div class="dash-ringkas">
        <div class="kartu"><div class="angka"><?= (int) $masuk ?></div><div class="label">Berkas masuk bulan ini</div></div>
        <div class="kartu"><div class="angka"><?= (int) $proses ?></div><div class="label">Sedang diproses</div></div>
        <div class="kartu"><div class="angka"><?= (int) $selesai ?></div><div class="label">Selesai</div></div>
    </div>

    <div class="dash-grid">
        <!-- Kiri: grafik -->
        <div class="dash-kiri">
            <div class="panel">
                <div class="panel-judul">
                    <h3>Berkas masuk per bulan</h3>
                    <small>Tahun <?= (int) $tahun ?> &middot; total <?= (int) $totalBulan ?></small>
                </div>
                <div class="grafik-bulan">
                    <?php foreach ($perBulan as $no => $n): ?>
                        <?php $tinggi = $n > 0 ? max(4, round($n / $maksBulan * 100)) : 0; ?>
                        <div class="kolom">
                            <div class="nilai"><?= $n > 0 ? (int) $n : '' ?></div>
                            <div class="batang-wadah">
                                <div class="batang <?= $no === $bulanIni ? 'sekarang' : '' ?>" style="height: <?= (int) $tinggi ?>%;"></div>
                            </div>
                            <div class="nama"><?= esc($bulanPendek[$no - 1]) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="dash-baris-dua">
                <div class="panel">
                    <div class="panel-judul">
                        <h3>Status berkas</h3>
                        <small>Tahun <?= (int) $tahun ?></small>
                    </div>
                    <div class="status-badan">
                        <div class="donat" style="background: <?= $donat ?>;">
                            <div class="donat-isi">
                                <div>
                                    <strong><?= (int) $totalStatus ?></strong>
                                    <small>berkas</small>
                                </div>
                            </div>
                        </div>
                        <ul class="legenda">
                            <li><span class="titik" style="background: var(--hijau);"></span>Selesai <span class="n"><?= (int) $statusTahun['selesai'] ?></span></li>
                            <li><span class="titik" style="background: var(--nude);"></span>Diproses <span class="n"><?= (int) $statusTahun['proses'] ?></span></li>
                            <li><span class="titik" style="background: #D9A99D;"></span>Dibatalkan <span class="n"><?= (int) $statusTahun['dibatalkan'] ?></span></li>
                        </ul>
                    </div>
                </div>

                <div class="panel panel-tab">
                    <div class="tab-baris">
                        <a class="tab <?= $tabAktif === 'jenis' ? 'aktif' : '' ?>" href="<?= $linkTab('jenis') ?>">Per jenis izin</a>
                        <a class="tab <?= $tabAktif === 'kecamatan' ? 'aktif' : '' ?>" href="<?= $linkTab('kecamatan') ?>">Per kecamatan</a>
                        <?php if ($peranSaya === 'admin'): ?>
                            <a class="tab <?= $tabAktif === 'tahap' ? 'aktif' : '' ?>" href="<?= $linkTab('tahap') ?>">Posisi tahap</a>
                        <?php endif; ?>
                    </div>

                    <form class="filter-baris" method="get" action="">
                        <input type="hidden" name="rtab" value="<?= esc($tabAktif) ?>">
                        <input type="hidden" name="rkec" value="<?= esc($rKec) ?>">
                        <select name="rbulan" onchange="this.form.submit()">
                            <option value="0" <?= $rBulan === 0 ? 'selected' : '' ?>>Semua bulan</option>
                            <?php for ($b = 1; $b <= 12; $b++): ?>
                                <option value="<?= $b ?>" <?= $rBulan === $b ? 'selected' : '' ?>><?= esc($namaBulanPanel[$b]) ?></option>
                            <?php endfor; ?>
                        </select>
                        <select name="rtahun" onchange="this.form.submit()">
                            <?php foreach ($daftarTahun as $th): ?>
                                <option value="<?= (int) $th ?>" <?= (int) $th === $rTahun ? 'selected' : '' ?>><?= (int) $th ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <small class="periode-label"><?= esc($labelPeriode) ?></small>

                    <div class="jenis-badan">
                        <?php if ($tabAktif === 'jenis'): ?>
                            <?php if (empty($perJenis)): ?>
                                <p class="kosong">Belum ada jenis izin aktif.</p>
                            <?php endif; ?>
                            <?php foreach ($perJenis as $j): ?>
                                <div class="bar-jenis">
                                    <div class="baris-atas">
                                        <span><?= esc($j['nama']) ?></span>
                                        <strong><?= (int) $j['n'] ?></strong>
                                    </div>
                                    <div class="jalur"><div class="isi-bar" style="width: <?= (int) round(((int) $j['n']) / $maksJenis * 100) ?>%;"></div></div>
                                </div>
                            <?php endforeach; ?>

                            <?php elseif ($tabAktif === 'kecamatan'): ?>
                            <?php foreach ($perKecamatan as $k): ?>
                                <?php $isiKec = $daftarKec[$k['nama']] ?? []; ?>
                                <details class="kec-item">
                                    <summary>
                                        <span class="baris-atas">
                                            <span class="kec-nama"><?= esc($k['nama']) ?></span>
                                            <strong><?= (int) $k['n'] ?></strong>
                                        </span>
                                        <span class="jalur"><span class="isi-bar" style="width: <?= (int) round(((int) $k['n']) / $maksKec * 100) ?>%;"></span></span>
                                    </summary>
                                    <div class="kec-isi">
                                        <?php if (empty($isiKec)): ?>
                                            <p class="kosong">Tidak ada berkas pada periode ini.</p>
                                        <?php endif; ?>
                                        <?php foreach ($isiKec as $b): ?>
                                            <a class="kec-berkas" href="<?= site_url('berkas/' . $b['id']) ?>">
                                                <strong><?= esc($b['nomor_register']) ?> &middot; <?= esc($b['nama_pemohon']) ?></strong>
                                                <span><?= esc($b['nama_jenis'] ?? '-') ?></span>
                                                <span><?= esc(date('d-m-Y', strtotime($b['tanggal_terima']))) ?> &middot; <?= esc(ucfirst((string) $b['status'])) ?></span>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php endforeach; ?>

                        <?php else: ?>
                            <?php if (empty($posisi)): ?>
                                <p class="kosong">Tidak ada berkas yang sedang berjalan pada periode ini.</p>
                            <?php endif; ?>
                            <?php foreach ($posisi as $p): ?>
                                <div class="bar-jenis">
                                    <div class="baris-atas">
                                        <span><?= esc($p['kegiatan']) ?></span>
                                        <strong><?= (int) $p['jumlah'] ?></strong>
                                    </div>
                                    <div class="jalur"><div class="isi-bar" style="width: <?= (int) round(((int) $p['jumlah']) / $maksTahap * 100) ?>%;"></div></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kanan: tugas saya dan berkas berjalan -->
        <div class="dash-kanan">
            <?php if ($peranSaya === 'admin'): ?>
                <div class="panel pengingat-panel">
                    <div class="panel-judul">
                        <h3>Pengingat Pegawai</h3>
                        <span class="badge hitung"><?= count($pegawaiTugas) ?> pegawai</span>
                    </div>

                    <?php if (empty($pegawaiTugas)): ?>
                        <p class="kosong">Tidak ada pegawai dengan tugas yang menunggu.</p>
                    <?php else: ?>
                        <form class="pengingat-form" method="post" action="<?= site_url('pengingat/kirim') ?>">
                            <?= csrf_field() ?>
                            <label class="pilih-semua"><input type="checkbox" id="pengingat-semua"> Pilih semua</label>

                            <div class="pengingat-daftar">
                                <?php foreach ($pegawaiTugas as $p): ?>
                                    <label class="pengingat-item">
                                        <input type="checkbox" name="pegawai[]" value="<?= (int) $p['id'] ?>">
                                        <span>
                                            <strong><?= esc($p['nama']) ?></strong>
                                            <small><?= esc(ucwords(str_replace('_', ' ', $p['peran']))) ?></small>
                                        </span>
                                        <b><?= (int) $p['jumlah'] ?> tugas</b>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <input type="text" name="pesan" maxlength="255" placeholder="Pesan (boleh dikosongkan)">
                            <button type="submit" class="btn">Kirim pengingat</button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php else: ?>
                <div class="panel tugas-panel">
                    <div class="panel-judul">
                        <h3>Tugas Saya</h3>
                        <div class="judul-kanan">
                            <span class="badge hitung"><?= (int) $tugas['jumlah'] ?> menunggu</span>

                            <?php $notifJumlah = (int) $tugas['jumlah'] + (int) $pengingat['jumlah']; ?>
                            <details class="notif-menu" id="notif-menu">
                                <summary class="lonceng" aria-label="Notifikasi">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                                    <?php if ($notifJumlah > 0): ?>
                                        <span class="lencana-notif"><?= $notifJumlah > 99 ? '99+' : $notifJumlah ?></span>
                                    <?php endif; ?>
                                </summary>

                                <div class="notif-kotak">
                                    <div class="notif-kepala">
                                        <strong>Pengingat</strong>
                                        <small><?= (int) $pengingat['jumlah'] ?> baru</small>
                                    </div>

                                    <?php if (empty($pengingat['daftar'])): ?>
                                        <p class="kosong">Belum ada pengingat.</p>
                                    <?php endif; ?>

                                    <?php foreach ($pengingat['daftar'] as $g): ?>
                                        <div class="notif-item pengingat">
                                            <div>
                                                <strong>Pengingat dari <?= esc($g['pengirim'] ?? 'Admin') ?></strong>
                                                <small><?= esc($g['pesan'] ?: 'Mohon segera selesaikan tugas Anda.') ?></small>
                                                <small><?= esc(date('d-m-Y H:i', strtotime($g['created_at']))) ?></small>
                                            </div>
                                            <form method="post" action="<?= site_url('pengingat/' . (int) $g['id'] . '/baca') ?>">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn kecil abu">Sudah</button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                                                        <?php if ((int) $tugas['jumlah'] > 0): ?>
                                        <p class="notif-catatan"><?= (int) $tugas['jumlah'] ?> tugas menunggu, lihat daftarnya di Tugas Saya.</p>
                                    <?php endif; ?>
                                </div>
                            </details>
                        </div>
                    </div>

                    <?php if (empty($tugas['daftar'])): ?>
                        <p class="kosong tugas-daftar">Tidak ada tugas yang menunggu. Semua sudah beres.</p>
                    <?php else: ?>
                        <div class="tugas-daftar">
                            <?php foreach ($tugas['daftar'] as $t): ?>
                                <a class="tugas-item" href="<?= site_url('berkas/' . $t['id']) ?>">
                                    <strong><?= esc($t['nomor_register']) ?> &middot; <?= esc($t['nama_pemohon']) ?></strong>
                                    <span><?= esc($t['kegiatan']) ?> &middot; <?= esc($t['nama_jenis'] ?? '-') ?></span>
                                    <span><?= esc(date('d-m-Y H:i', strtotime($t['dibuka_pada']))) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <a class="btn" href="<?= site_url('tugas') ?>">Lihat semua tugas</a>
                </div>
            <?php endif; ?>

            <!-- Slider berkas berjalan -->
            <div class="panel slider-panel">
                <div class="slider-kepala">
                    <h3>Berkas berjalan <small>(<?= count($berjalan) ?>)</small></h3>
                    <?php if (count($berjalan) > 1): ?>
                        <div class="slider-tombol">
                            <button type="button" id="slider-prev" aria-label="Sebelumnya">&lsaquo;</button>
                            <button type="button" id="slider-next" aria-label="Berikutnya">&rsaquo;</button>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (empty($berjalan)): ?>
                    <p class="kosong">Belum ada berkas yang sedang berjalan.</p>
                <?php else: ?>
                    <div class="slider-jalur" id="slider-jalur">
                        <?php foreach ($berjalan as $b): ?>
                            <?php
                            $lang     = $b['langkah'];
                            $sekarang = null;
                            $nomor    = 0;

                            foreach ($lang as $i => $l) {
                                if ($l['status'] === 'berjalan') {
                                    $sekarang = $l;
                                    $nomor    = $i + 1;
                                }
                            }

                            $menunggu = [];

                            if ($sekarang) {
                                foreach ($sekarang['penugasan'] as $t) {
                                    if ($t['status'] === 'menunggu') {
                                        $menunggu[] = $t['nama'] ?? '-';
                                    }
                                }
                            }
                            ?>
                            <div class="slide">
                                <a class="slide-kartu" href="<?= site_url('berkas/' . $b['id']) ?>">
                                    <strong><?= esc($b['nomor_register']) ?> &middot; <?= esc($b['nama_pemohon']) ?></strong>
                                    <small><?= esc($b['nama_jenis'] ?? '-') ?></small>

                                    <div class="tahap">
                                        <?php foreach ($lang as $i => $l): ?>
                                            <?php if ($i > 0): ?>
                                                <span class="garis-tahap <?= $lang[$i - 1]['status'] === 'selesai' ? 'selesai' : '' ?>"></span>
                                            <?php endif; ?>
                                            <span class="titik-tahap <?= $l['status'] === 'selesai' ? 'selesai' : ($l['status'] === 'berjalan' ? 'berjalan' : '') ?>" title="<?= esc($l['kegiatan']) ?>"></span>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php if ($sekarang): ?>
                                        <small>Langkah <?= (int) $nomor ?> dari <?= count($lang) ?>: <b><?= esc($sekarang['kegiatan']) ?></b></small>
                                        <small>Menunggu: <?= $menunggu ? esc(implode(', ', $menunggu)) : '-' ?></small>
                                    <?php else: ?>
                                        <small>Belum ada langkah berjalan.</small>
                                    <?php endif; ?>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (count($berjalan) > 1): ?>
                        <div class="slider-titik-baris">
                            <?php foreach ($berjalan as $n => $b): ?>
                                <button type="button" class="slider-titik <?= $n === 0 ? 'aktif' : '' ?>" aria-label="Berkas ke-<?= $n + 1 ?>"></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var jalur = document.getElementById('slider-jalur');

    if (! jalur) { return; }

    var slides = jalur.querySelectorAll('.slide');
    var titik  = document.querySelectorAll('.slider-titik');
    var prev   = document.getElementById('slider-prev');
    var next   = document.getElementById('slider-next');

    function indeks() { return Math.round(jalur.scrollLeft / jalur.clientWidth); }
    function ke(i) { jalur.scrollTo({ left: i * jalur.clientWidth, behavior: 'smooth' }); }

    function segar() {
        var i = indeks();

        titik.forEach(function (d, n) { d.classList.toggle('aktif', n === i); });

        if (prev) { prev.disabled = i <= 0; }
        if (next) { next.disabled = i >= slides.length - 1; }
    }

    if (prev) { prev.addEventListener('click', function () { ke(indeks() - 1); }); }
    if (next) { next.addEventListener('click', function () { ke(indeks() + 1); }); }
    titik.forEach(function (d, n) { d.addEventListener('click', function () { ke(n); }); });

    jalur.addEventListener('scroll', segar, { passive: true });
    segar();
})();

(function () {
    var semua = document.getElementById('pengingat-semua');

    if (! semua) { return; }

    semua.addEventListener('change', function () {
        document.querySelectorAll('.pengingat-item input').forEach(function (c) { c.checked = semua.checked; });
    });
})();

document.addEventListener('click', function (e) {
    var d = document.getElementById('notif-menu');

    if (d && d.open && ! d.contains(e.target)) { d.open = false; }
});
</script>
<?= $this->endSection() ?>