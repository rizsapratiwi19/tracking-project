<?php

namespace App\Libraries;

class TemplateBA
{
    public const TITIK = '..............';

    private const BULAN = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                           7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    private const HARI  = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    // Daftar isian [[...]] dalam urutan muncul (satu label = satu isian)
    public static function bidang(string $isi): array
    {
        preg_match_all('/\[\[(.+?)\]\]/u', $isi, $m);

        $hasil = [];

        foreach ($m[1] as $dalam) {
            [$label, $opsi] = self::pecah($dalam);

            if ($label === '' || isset($hasil[$label])) {
                continue;
            }

            $hasil[$label] = ['label' => $label, 'opsi' => $opsi];
        }

        return array_values($hasil);
    }

    // Data otomatis dari berkas + tanggal berita acara
    public static function konteks(array $p, array $ba): array
    {
        $t     = ! empty($ba['tanggal']) ? strtotime((string) $ba['tanggal']) : false;
        $tahun = $t ? (int) date('Y', $t) : (int) date('Y');

        return [
            'nama_pemohon'    => (string) ($p['nama_pemohon'] ?? ''),
            'nama_kuasa'      => (string) ($p['nama_kuasa'] ?? ''),
            'no_hp'           => (string) ($p['no_hp'] ?? ''),
            'lokasi'          => (string) ($p['lokasi'] ?? ''),
            'uraian'          => (string) ($p['uraian_permohonan'] ?? ''),
            'jenis_izin'      => (string) ($p['nama_jenis'] ?? ''),
            'no_register'     => (string) ($p['nomor_register'] ?? ''),
            'nomor'           => (string) ($ba['nomor'] ?? ''),
            'hari'            => $t ? self::HARI[(int) date('N', $t)] : '',
            'tgl'             => $t ? date('j', $t) : '',
            'bulan'           => $t ? self::BULAN[(int) date('n', $t)] : '',
            'tahun'           => (string) $tahun,
            'tahun_terbilang' => self::terbilang($tahun),
        ];
    }

    public static function render(string $isi, array $k, array $n): string
    {
        $baris = explode("\n", str_replace(["\r\n", "\r"], "\n", $isi));
        $out   = '';
        $mode  = '';
        $grup  = [];

        $tutup = static function () use (&$out, &$mode, &$grup, $k, $n) {
            if ($grup) {
                $out .= $mode === 'data' ? self::tabelData($grup, $k, $n) : self::tabelDaftar($grup, $k, $n);
            }

            $grup = [];
            $mode = '';
        };

        foreach ($baris as $b) {
            $b = rtrim($b);

            if (strpos($b, '::') !== false && preg_match('/^(?:(\d+|[a-z])\.\s+)?(.*?)\s*::\s*(.*)$/u', $b, $m)) {
                if ($mode !== 'data') {
                    $tutup();
                    $mode = 'data';
                }

                $grup[] = [$m[1] ?? '', $m[2], $m[3]];
                continue;
            }

            if (preg_match('/^(\d+|[a-z])\.\s+(.*)$/u', $b, $m)) {
                if ($mode !== 'daftar') {
                    $tutup();
                    $mode = 'daftar';
                }

                $grup[] = [$m[1], $m[2]];
                continue;
            }

            $tutup();

            if (trim($b) === '') {
                $out .= '<p style="margin:0;font-size:6pt;line-height:6pt;">&nbsp;</p>';
            } else {
                $out .= '<p style="margin:0 0 6px;text-align:justify;">' . self::baris($b, $k, $n) . '</p>';
            }
        }

        $tutup();

        return $out;
    }

    // Satu baris teks: ganti [[isian]], {data}, dan **tebal**
    public static function baris(string $t, array $k, array $n): string
    {
        $simpan = [];

        $t = preg_replace_callback('/\[\[(.+?)\]\]/u', static function ($m) use (&$simpan, $n) {
            [$label, $opsi] = self::pecah($m[1]);
            $nilai          = trim((string) ($n[$label] ?? ''));

            if ($opsi) {
                $h = '<b>' . self::e($nilai !== '' ? $nilai : implode(' / ', $opsi)) . '</b>';
            } else {
                $h = $nilai !== '' ? self::e($nilai) : self::TITIK;
            }

            $simpan[] = $h;

            return "\x01" . (count($simpan) - 1) . "\x02";
        }, $t);

        $t = preg_replace_callback('/\{([a-z_]+)\}/', static function ($m) use (&$simpan, $k) {
            if (! array_key_exists($m[1], $k)) {
                return $m[0];
            }

            $v        = trim((string) $k[$m[1]]);
            $simpan[] = $v !== '' ? self::e($v) : self::TITIK;

            return "\x01" . (count($simpan) - 1) . "\x02";
        }, $t);

        $t = self::e($t);
        $t = preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', $t);

        return preg_replace_callback('/\x01(\d+)\x02/', static fn ($m) => $simpan[(int) $m[1]], $t);
    }

    public static function terbilang(int $n): string
    {
        $s = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($n < 12) {
            return $s[$n];
        }

        if ($n < 20) {
            return self::terbilang($n - 10) . ' Belas';
        }

        if ($n < 100) {
            return self::terbilang(intdiv($n, 10)) . ' Puluh' . ($n % 10 ? ' ' . self::terbilang($n % 10) : '');
        }

        if ($n < 200) {
            return 'Seratus' . ($n - 100 ? ' ' . self::terbilang($n - 100) : '');
        }

        if ($n < 1000) {
            return self::terbilang(intdiv($n, 100)) . ' Ratus' . ($n % 100 ? ' ' . self::terbilang($n % 100) : '');
        }

        if ($n < 2000) {
            return 'Seribu' . ($n - 1000 ? ' ' . self::terbilang($n - 1000) : '');
        }

        return self::terbilang(intdiv($n, 1000)) . ' Ribu' . ($n % 1000 ? ' ' . self::terbilang($n % 1000) : '');
    }

    private static function pecah(string $dalam): array
    {
        $bagian = explode('|', $dalam, 2);
        $label  = trim($bagian[0]);
        $opsi   = null;

        if (isset($bagian[1])) {
            $o = array_values(array_filter(array_map('trim', explode('/', $bagian[1])), 'strlen'));

            if (count($o) >= 2) {
                $opsi = $o;
            }
        }

        return [$label, $opsi];
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function tabelData(array $grup, array $k, array $n): string
    {
        $adaNo = false;

        foreach ($grup as $g) {
            if ($g[0] !== '') {
                $adaNo = true;
                break;
            }
        }

        $h = '<table class="pol" style="width:100%;border-collapse:collapse;margin:0 0 6px;">';

        foreach ($grup as $g) {
            $h .= '<tr>';

            if ($adaNo) {
                $h .= '<td style="width:8mm;">' . ($g[0] !== '' ? self::e($g[0]) . '.' : '') . '</td>';
            }

            $h .= '<td style="width:' . ($adaNo ? '38%' : '34%') . ';">' . self::baris($g[1], $k, $n) . '</td>';
            $h .= '<td style="width:12px;">' . ($g[1] !== '' ? ':' : '') . '</td>';
            $h .= '<td>' . self::baris($g[2], $k, $n) . '</td></tr>';
        }

        return $h . '</table>';
    }

    private static function tabelDaftar(array $grup, array $k, array $n): string
    {
        $huruf = ctype_alpha($grup[0][0]);
        $h     = '<table class="pol" style="width:100%;border-collapse:collapse;margin:0 0 6px;">';

        foreach ($grup as $g) {
            $h .= '<tr>' . ($huruf ? '<td style="width:6mm;"></td>' : '')
                . '<td style="width:8mm;">' . self::e($g[0]) . '.</td>'
                . '<td style="text-align:justify;">' . self::baris($g[1], $k, $n) . '</td></tr>';
        }

        return $h . '</table>';
    }

    // Contoh template dari dua format dinas (KKPR dan Reklame)
    public static function contoh(): array
    {
        $kkpr = <<<'TXT'
Pada hari ini {hari} tanggal {tgl} bulan {bulan} Tahun {tahun_terbilang} telah dilaksanakan pemeriksaan oleh Tim Teknis Perizinan dan Non Perizinan Kota Singkawang atas pengajuan permohonan perizinan Kesesuaian Kegiatan Pemanfaatan Ruang (KKPR) pada lokasi :

Nama Pemohon :: **{nama_pemohon}**
Alamat Lokasi Dimohon :: {lokasi}
Telepon :: {no_hp}

Adapun rincian hasil pemeriksaan adalah sebagai berikut:
1. Kondisi Bangunan [[Kondisi bangunan|sudah dibangun/belum terbangun]]
2. Jarak batas lahan terhadap As jalan adalah [[Jarak batas lahan ke as jalan]] m
3. Jarak dinding bangunan terhadap batas lahan adalah [[Jarak dinding ke batas lahan]] m
4. Jarak dinding bangunan terhadap As jalan adalah [[Jarak dinding ke as jalan]] m
5. Sempadan kiri bangunan terhadap batas lahan/pagar adalah [[Sempadan kiri]] m
6. Sempadan kanan bangunan terhadap batas lahan/pagar adalah [[Sempadan kanan]] m
7. Sempadan belakang bangunan terhadap batas lahan/pagar adalah [[Sempadan belakang]] m
8. Nama Jalan/Gang [[Nama jalan/gang]] Lebar Jalan/gang adalah [[Lebar jalan/gang]] m
9. Gambar siteplan yang diajukan [[Siteplan|sesuai/tidak sesuai]] dengan pemeriksaan.
10. Berdasarkan hasil pemeriksaan, bahwa [[Kesimpulan|sesuai/tidak sesuai]] dengan berkas permohonan yang diajukan.
11. Catatan : [[Catatan]]

Demikian Berita Acara Pemeriksaan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.
TXT;

        $reklame = <<<'TXT'
Berdasarkan :: 1. Peraturan Walikota Singkawang Nomor 99 Tahun 2021 tentang Pendelegasian Kewenangan Penyelenggaraan Perizinan Berusaha Kepada Kepala Dinas Penanaman Modal dan Tenaga Kerja Kota Singkawang.
:: 2. Keputusan Walikota Singkawang Nomor : 503/219/DPMTK.PPT-B Tahun 2021 tentang Pembentukan Tim Teknis Pelayanan Perizinan dan Non Perizinan Kota Singkawang.

Pada hari ini {hari} Tanggal {tgl} Bulan {bulan} Tahun {tahun_terbilang}, telah melaksanakan pemeriksaan Permohonan Izin Pemasangan Reklame yang dimohon oleh :

1. Nama Pemohon / Perusahaan :: **{nama_pemohon}**
2. Alamat Pemohon :: [[Alamat pemohon]]
3. Objek Reklame :: [[Objek reklame]]
4. Tema Reklame :: [[Tema reklame]]
5. Ukuran Reklame :: [[Ukuran reklame]]
6. Jumlah :: [[Jumlah reklame]]
7. Lokasi Pemasangan :: {lokasi}
8. Kelurahan / Kecamatan :: [[Kelurahan / Kecamatan]]
9. Jangka Waktu Pemasangan :: [[Jangka waktu pemasangan]]
10. Jenis Permohonan :: [[Jenis permohonan|Baru/Perpanjangan]]

Hasil pemeriksaan adalah sebagai berikut :
1. [[Hasil pemeriksaan 1]]
2. [[Hasil pemeriksaan 2]]

Berdasarkan hasil pemeriksaan, bahwa [[Kelayakan|layak/tidak layak]] dikeluarkan dengan ketentuan yang harus dipenuhi pemohon sebagai berikut :
a. Tidak akan merubah bentuk kontruksi bangunan reklame yang dimohon.
b. Tidak menggangu kepentingan umum.
c. Proyeksi dari bidang reklame tidak masuk ruang milik jalan.
d. Jarak antara tiang / pondasi struktur media iklan dari tepi ruang milik jalan minimal 3 m dan tinggi papan media iklan diluar ruang milik jalan minimal 5 m dan mendapat izin/rekomendasi dari penyelenggara jalan dan tidak berada di atas saluran.
e. Senantiasa menjaga ketertiban, keamanan dan keselamatan serta keindahan atau estetika Kota Singkawang.
f. Bertanggung jawab penuh terhadap kekuatan konstruksi reklame yang dipasang.
g. Dalam pelaksanaannya berkoordinasi dengan Dinas terkait.
h. Senantiasa melakukan perbaikan/perawatan terhadap kekuatan dan keindahan konstruksi reklame tersebut.
i. Setelah jangka waktu pemasangan berakhir atau bertentangan dengan peraturan perundangan baru lainnya atau terjadi pengembangan/penataan Kota, bersedia dan siap membongkar bangunan reklame tersebut tanpa ganti rugi.

Demikian Berita Acara Pemeriksaan ini kami buat, untuk menjadi perhatian dan digunakan sebagaimana mestinya.
TXT;

        return [
            'kkpr' => [
                'judul'          => 'BERITA ACARA PEMERIKSAAN KKPR',
                'template_nomor' => 'B/500.16.7.2/BA/{urut}/PTSP/{tahun}',
                'isi'            => $kkpr,
                'blok_tanggal'   => "Singkawang, {tgl} {bulan} {tahun}\nYang membuat Berita Acara,",
                'tampil_nip'     => 1,
            ],
            'reklame' => [
                'judul'          => 'BERITA ACARA PEMERIKSAAN IZIN REKLAME',
                'template_nomor' => 'B/500.16.7.2/{urut}/BA-REKLAME/PTSP/{tahun}',
                'isi'            => $reklame,
                'blok_tanggal'   => 'Singkawang, {tgl} {bulan} {tahun}',
                'tampil_nip'     => 0,
            ],
        ];
    }
}