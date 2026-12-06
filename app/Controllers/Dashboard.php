<?php

namespace App\Controllers;

use App\Libraries\Isian;
use App\Libraries\Notifikasi;
use App\Models\KategoriRegisterModel;
use App\Models\JenisIzinModel;

class Dashboard extends BaseController
{
    private array $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    // Peran yang boleh meregister berkas baru
    private array $bolehRegister = ['front_office'];

    // Peran yang dashboard-nya berupa ringkasan; daftar berkas dibuka lewat menu "Berkas Perizinan"
    //private array $dashboardRingkas = ['admin', 'kepala_dinas'];

    public function index()
    {
        // Semua peran memakai dashboard yang sama: grafik dan tugas saya
        return $this->ringkasan();
    }

    public function berkasPerizinan()
    {
        // Tanpa pilihan jenis izin: tampilkan 7 kartu dulu; tabel muncul setelah satu kartu dipilih
        if ((int) $this->request->getGet('jenis') === 0) {
            return $this->pilihJenis();
        }

        return $this->daftarBerkas('berkas-perizinan', 'Berkas Perizinan');
    }

    /** Jumlah berkas yang menunggu tindakan pengguna ini (di semua jenis izin). */
        /** Jumlah berkas yang menunggu tindakan pengguna ini, boleh dibatasi pada satu kegiatan. */
    private function jumlahTugas(?string $kegiatan = null): int
    {
        $query = \Config\Database::connect()->table('penugasan')
            ->join('langkah', 'langkah.id = penugasan.langkah_id')
            ->join('permohonan', 'permohonan.id = langkah.permohonan_id')
            ->where('penugasan.pengguna_id', (int) session()->get('user_id'))
            ->where('penugasan.status', 'menunggu')
            ->where('langkah.status', 'berjalan')
            ->where('permohonan.status', 'proses');

        if ($kegiatan !== null) {
            $query->where('langkah.kegiatan', $kegiatan);
        }

        return $query->countAllResults();
    }

    /** Kartu "menunggu tindakan": satu kartu, atau dua kartu untuk verifikator. */
    private function kartuTugas(): array
    {
        $peran = (string) session()->get('peran');

        if ($peran === 'admin') {
            return [];
        }

        if ($peran === 'verifikator') {
            return [
                ['label' => 'Menunggu verifikasi', 'jumlah' => $this->jumlahTugas('Verifikasi'), 'url' => site_url('tugas') . '?kegiatan=Verifikasi'],
                ['label' => 'Menunggu validasi',   'jumlah' => $this->jumlahTugas('Validasi'),   'url' => site_url('tugas') . '?kegiatan=Validasi'],
            ];
        }

        return [
            ['label' => 'Berkas menunggu tindakan Anda', 'jumlah' => $this->jumlahTugas(), 'url' => site_url('tugas')],
        ];
    }

    private function ringkasan()
    {
        $awal    = date('Y-m-01');
        $akhir   = date('Y-m-t');
        $tahun   = (int) date('Y');
        $awalTh  = $tahun . '-01-01';
        $akhirTh = $tahun . '-12-31';
        $db      = \Config\Database::connect();

        // Filter panel bertab: tahun, bulan (0 = semua bulan), dan tab yang aktif
        $rTahun = (int) ($this->request->getGet('rtahun') ?: $tahun);
        if ($rTahun < 2000 || $rTahun > 2100) {
            $rTahun = $tahun;
        }

        $rBulan = (int) $this->request->getGet('rbulan');
        if ($rBulan < 0 || $rBulan > 12) {
            $rBulan = 0;
        }

        $rTab = (string) $this->request->getGet('rtab');
        if (! in_array($rTab, ['jenis', 'kecamatan', 'tahap'], true)) {
            $rTab = 'jenis';
            // Kecamatan yang diklik di tab "Per kecamatan" (kosong = belum memilih)
            $rKec = trim((string) $this->request->getGet('rkec'));
        }
        // Kecamatan yang diklik di tab "Per kecamatan" (kosong = belum memilih)
        $rKec = trim((string) $this->request->getGet('rkec'));

        if ($rBulan > 0) {
            $rAwal  = sprintf('%04d-%02d-01', $rTahun, $rBulan);
            $rAkhir = date('Y-m-t', strtotime($rAwal));
        } else {
            $rAwal  = sprintf('%04d-01-01', $rTahun);
            $rAkhir = sprintf('%04d-12-31', $rTahun);
        }

        // Pilihan tahun: dari tahun berkas tertua sampai tahun ini
        $tglTertua   = $db->table('permohonan')->selectMin('tanggal_terima')->get()->getRow()->tanggal_terima ?? null;
        $tahunTertua = $tglTertua ? (int) substr($tglTertua, 0, 4) : $tahun;
        $daftarTahun = range($tahun, max(2000, min($tahunTertua, $rTahun, $tahun)), -1);

        $hitung = function (?string $status) use ($db, $awal, $akhir): int {
            $b = $db->table('permohonan')
                ->where('tanggal_terima >=', $awal)
                ->where('tanggal_terima <=', $akhir)
                ->where('status !=', 'dibatalkan');

            if ($status !== null) {
                $b->where('status', $status);
            }

            return $b->countAllResults();
        };

        // Berkas masuk per bulan pada tahun ini
        $perBulan = array_fill(1, 12, 0);

        $rows = $db->table('permohonan')
            ->select('MONTH(tanggal_terima) AS bln, COUNT(*) AS n', false)
            ->where('tanggal_terima >=', $awalTh)
            ->where('tanggal_terima <=', $akhirTh)
            ->where('status !=', 'dibatalkan')
            ->groupBy('bln')
            ->get()
            ->getResultArray();

        foreach ($rows as $r) {
            $perBulan[(int) $r['bln']] = (int) $r['n'];
        }

        // Proporsi status pada tahun ini
        $statusTahun = ['proses' => 0, 'selesai' => 0, 'dibatalkan' => 0];

        $rows = $db->table('permohonan')
            ->select('status, COUNT(*) AS n')
            ->where('tanggal_terima >=', $awalTh)
            ->where('tanggal_terima <=', $akhirTh)
            ->groupBy('status')
            ->get()
            ->getResultArray();

        foreach ($rows as $r) {
            if (isset($statusTahun[$r['status']])) {
                $statusTahun[$r['status']] = (int) $r['n'];
            }
        }

        // Jumlah berkas per jenis izin pada tahun ini
        $perJenis = $db->table('jenis_izin')
            ->select('jenis_izin.nama, COUNT(permohonan.id) AS n')
            ->join(
                'permohonan',
                "permohonan.jenis_izin_id = jenis_izin.id AND permohonan.tanggal_terima >= '{$rAwal}' AND permohonan.tanggal_terima <= '{$rAkhir}' AND permohonan.status != 'dibatalkan'",
                'left',
                false
            )
            ->where('jenis_izin.aktif', 1)
            ->groupBy('jenis_izin.id, jenis_izin.nama, jenis_izin.urutan')
            ->orderBy('jenis_izin.urutan')
            ->get()
            ->getResultArray();

        return view('dashboard/ringkasan', [
            'judul'       => 'Dashboard',
            'periode'     => $this->namaBulan[(int) date('n')] . ' ' . date('Y'),
            'tahun'       => $tahun,
            'masuk'       => $hitung(null),
            'proses'      => $hitung('proses'),
            'selesai'     => $hitung('selesai'),
            'kartuTugas'  => $this->kartuTugas(),
            'perBulan'    => $perBulan,
            'statusTahun' => $statusTahun,
            'perJenis'    => $perJenis,
            'tugas'       => Notifikasi::tugas(5),
            'berjalan'    => $this->berkasBerjalan(10),
            'pegawaiTugas' => session()->get('peran') === 'admin' ? $this->pegawaiBertugas() : [],
            'posisi'       => session()->get('peran') === 'admin' ? $this->posisiBerkas($rAwal, $rAkhir) : [],
            'pengingat'    => Notifikasi::pengingat(5),
            'perKecamatan' => $this->perKecamatan($rAwal, $rAkhir),
            'rKec'         => $rKec,
            'daftarKec'    => $rTab === 'kecamatan' ? $this->berkasPerKecamatan($rAwal, $rAkhir) : [],
            'rTahun'       => $rTahun,
            'rBulan'       => $rBulan,
            'rTab'         => $rTab,
            'daftarTahun'  => $daftarTahun,
            'namaBulan'    => $this->namaBulan,
        ]);
    }

    /** Jumlah berkas yang sedang menunggu di tiap tahap (untuk dashboard admin), pada periode yang dipilih. */
    private function posisiBerkas(string $awal, string $akhir): array
    {
        return \Config\Database::connect()->table('langkah')
            ->select('langkah.kegiatan, COUNT(DISTINCT langkah.permohonan_id) AS jumlah')
            ->join('permohonan', 'permohonan.id = langkah.permohonan_id')
            ->where('langkah.status', 'berjalan')
            ->where('permohonan.status', 'proses')
            ->where('permohonan.tanggal_terima >=', $awal)
            ->where('permohonan.tanggal_terima <=', $akhir)
            ->groupBy('langkah.kegiatan')
            ->orderBy('jumlah', 'DESC')
            ->get()
            ->getResultArray();
    }

        /** Menebak kecamatan dari teks lokasi. */
    private function namaKecamatan(string $lokasi): string
    {
        foreach (['Singkawang Barat', 'Singkawang Tengah', 'Singkawang Selatan', 'Singkawang Timur', 'Singkawang Utara'] as $nama) {
            if ($lokasi !== '' && stripos($lokasi, $nama) !== false) {
                return $nama;
            }
        }

        return 'Lainnya / tidak disebut';
    }

    /** Jumlah berkas masuk per kecamatan, dibaca dari kolom lokasi. */
    private function perKecamatan(string $awal, string $akhir): array
    {
        $hitung = [
            'Singkawang Barat'        => 0,
            'Singkawang Tengah'       => 0,
            'Singkawang Selatan'      => 0,
            'Singkawang Timur'        => 0,
            'Singkawang Utara'        => 0,
            'Lainnya / tidak disebut' => 0,
        ];

        $rows = \Config\Database::connect()->table('permohonan')
            ->select('lokasi')
            ->where('tanggal_terima >=', $awal)
            ->where('tanggal_terima <=', $akhir)
            ->where('status !=', 'dibatalkan')
            ->get()
            ->getResultArray();

        foreach ($rows as $r) {
            $hitung[$this->namaKecamatan((string) ($r['lokasi'] ?? ''))]++;
        }

        $hasil = [];

        foreach ($hitung as $nama => $n) {
            $hasil[] = ['nama' => $nama, 'n' => $n];
        }

        return $hasil;
    }

    /** Daftar berkas di periode yang dipilih, dikelompokkan per kecamatan. */
    private function berkasPerKecamatan(string $awal, string $akhir): array
    {
        $rows = \Config\Database::connect()->table('permohonan')
            ->select('permohonan.id, permohonan.nomor_register, permohonan.nama_pemohon, permohonan.lokasi, permohonan.status, permohonan.tanggal_terima, jenis_izin.nama AS nama_jenis')
            ->join('jenis_izin', 'jenis_izin.id = permohonan.jenis_izin_id', 'left')
            ->where('permohonan.tanggal_terima >=', $awal)
            ->where('permohonan.tanggal_terima <=', $akhir)
            ->where('permohonan.status !=', 'dibatalkan')
            ->orderBy('permohonan.tanggal_terima', 'DESC')
            ->orderBy('permohonan.id', 'DESC')
            ->get()
            ->getResultArray();

        $hasil = [];

        foreach ($rows as $r) {
            $hasil[$this->namaKecamatan((string) ($r['lokasi'] ?? ''))][] = $r;
        }

        return $hasil;
    }

    /** Pegawai yang masih punya tugas menunggu (untuk panel pengingat admin). */
    private function pegawaiBertugas(): array
    {
        return \Config\Database::connect()->table('penugasan')
            ->select('pengguna.id, pengguna.nama, pengguna.peran, COUNT(*) AS jumlah')
            ->join('pengguna', 'pengguna.id = penugasan.pengguna_id')
            ->join('langkah', 'langkah.id = penugasan.langkah_id')
            ->join('permohonan', 'permohonan.id = langkah.permohonan_id')
            ->where('penugasan.status', 'menunggu')
            ->where('langkah.status', 'berjalan')
            ->where('permohonan.status', 'proses')
            ->groupBy('pengguna.id, pengguna.nama, pengguna.peran')
            ->orderBy('jumlah', 'DESC')
            ->orderBy('pengguna.nama', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** Berkas yang sedang berjalan beserta tahapan dan penunggunya (untuk slider dashboard). */
    private function berkasBerjalan(int $batas = 10): array
    {
        $db = \Config\Database::connect();

        $berkas = $db->table('permohonan')
            ->select('permohonan.id, permohonan.nomor_register, permohonan.nama_pemohon, permohonan.tanggal_terima, jenis_izin.nama AS nama_jenis')
            ->join('jenis_izin', 'jenis_izin.id = permohonan.jenis_izin_id', 'left')
            ->where('permohonan.status', 'proses')
            ->orderBy('permohonan.id', 'DESC')
            ->limit($batas)
            ->get()
            ->getResultArray();

        if (empty($berkas)) {
            return [];
        }

        $langkah = $db->table('langkah')
            ->select('id, permohonan_id, urutan, kegiatan, status')
            ->whereIn('permohonan_id', array_column($berkas, 'id'))
            ->orderBy('permohonan_id')
            ->orderBy('urutan')
            ->get()
            ->getResultArray();

        $pemegang = [];

        if (! empty($langkah)) {
            $rows = $db->table('penugasan')
                ->select('penugasan.langkah_id, penugasan.status, pengguna.nama')
                ->join('pengguna', 'pengguna.id = penugasan.pengguna_id', 'left')
                ->whereIn('penugasan.langkah_id', array_column($langkah, 'id'))
                ->get()
                ->getResultArray();

            foreach ($rows as $r) {
                $pemegang[(int) $r['langkah_id']][] = $r;
            }
        }

        $perBerkas = [];

        foreach ($langkah as $l) {
            $l['penugasan'] = $pemegang[(int) $l['id']] ?? [];
            $perBerkas[(int) $l['permohonan_id']][] = $l;
        }

        foreach ($berkas as &$b) {
            $b['langkah'] = $perBerkas[(int) $b['id']] ?? [];
        }
        unset($b);

        return $berkas;
    }
    
    /** Halaman 7 kartu jenis izin (tanpa tabel). */
    private function pilihJenis()
    {
        $daftarJenis = (new JenisIzinModel())->where('aktif', 1)->orderBy('urutan')->findAll();

        $awal  = date('Y-m-01');
        $akhir = date('Y-m-t');

        $rows = \Config\Database::connect()->table('permohonan')
            ->select(
                "jenis_izin_id, "
                . "SUM(CASE WHEN tanggal_terima >= '{$awal}' AND tanggal_terima <= '{$akhir}' THEN 1 ELSE 0 END) AS bulan_ini, "
                . "SUM(CASE WHEN status = 'proses' THEN 1 ELSE 0 END) AS diproses",
                false
            )
            ->where('status !=', 'dibatalkan')
            ->groupBy('jenis_izin_id')
            ->get()
            ->getResultArray();

        $hitung = [];

        foreach ($rows as $r) {
            $hitung[(int) $r['jenis_izin_id']] = [
                'bulan_ini' => (int) $r['bulan_ini'],
                'diproses'  => (int) $r['diproses'],
            ];
        }

        return view('dashboard/pilih_jenis', [
            'judul'       => 'Berkas Perizinan',
            'periode'     => $this->namaBulan[(int) date('n')] . ' ' . date('Y'),
            'daftarJenis' => $daftarJenis,
            'hitung'      => $hitung,
        ]);
    }

    private function daftarBerkas(string $rute, string $judul)
    {
        $peran = (string) session()->get('peran');
        $saya  = (int) session()->get('user_id');

        $daftarJenis = (new JenisIzinModel())->where('aktif', 1)->orderBy('urutan')->findAll();

        if (empty($daftarJenis)) {
            return view('dashboard/index', ['judul' => $judul, 'daftarJenis' => []]);
        }

        // Jenis izin yang dipilih (tab); bawaan: yang pertama
        $idJenis = (int) $this->request->getGet('jenis');
        $jenis   = $daftarJenis[0];
        foreach ($daftarJenis as $j) {
            if ((int) $j['id'] === $idJenis) {
                $jenis = $j;
            }
        }

        $proses = ($this->request->getGet('proses') === 'pencabutan' && $jenis['punya_pencabutan'])
            ? 'pencabutan'
            : 'permohonan';

        $tahun = (int) ($this->request->getGet('tahun') ?? date('Y'));
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $bulan = (int) ($this->request->getGet('bulan') ?? date('n'));
        if ($bulan < 0 || $bulan > 12) {
            $bulan = 0;
        }

        if ($bulan > 0) {
            $awal  = sprintf('%04d-%02d-01', $tahun, $bulan);
            $akhir = date('Y-m-t', strtotime($awal));
        } else {
            $awal  = sprintf('%04d-01-01', $tahun);
            $akhir = sprintf('%04d-12-31', $tahun);
        }

        $lingkup = $this->request->getGet('lingkup') === 'saya' ? 'saya' : 'semua';

        $db = \Config\Database::connect();

        $daftarKategori = (new KategoriRegisterModel())
            ->where('jenis_izin_id', $jenis['id'])
            ->where('jenis_proses', $proses)
            ->where('aktif', 1)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->findAll();

        // Jumlah berkas masuk per kategori pada periode yang dipilih
        $jumlahKategori = [];
        $hitung = $db->table('permohonan')
            ->select('kategori_id, COUNT(*) AS n')
            ->where('jenis_izin_id', $jenis['id'])
            ->where('jenis_proses', $proses)
            ->where('status !=', 'dibatalkan')
            ->where('tanggal_terima >=', $awal)
            ->where('tanggal_terima <=', $akhir)
            ->groupBy('kategori_id')
            ->get()
            ->getResultArray();

        foreach ($hitung as $h) {
            $jumlahKategori[(int) $h['kategori_id']] = (int) $h['n'];
        }

        // Satu kategori langsung dipakai; beberapa kategori: pegawai memilih
        $kategori = null;

        if (count($daftarKategori) === 1) {
            $kategori = $daftarKategori[0];
        } elseif (count($daftarKategori) > 1) {
            $idKategori = (int) $this->request->getGet('kategori');

            foreach ($daftarKategori as $k) {
                if ((int) $k['id'] === $idKategori) {
                    $kategori = $k;
                }
            }
        }

        $susunan   = [];
        $baris     = [];
        $ringkasan = ['total' => 0, 'proses' => 0, 'selesai' => 0];

        if ($kategori) {
            $susunan = Isian::susunRekap(Isian::kolomRekap((int) $kategori['id']));

            $query = $db->table('permohonan')
                ->select("permohonan.*, (SELECT langkah.kegiatan FROM langkah WHERE langkah.permohonan_id = permohonan.id AND langkah.status = 'berjalan' LIMIT 1) AS kegiatan_sekarang", false)
                ->where('permohonan.kategori_id', $kategori['id'])
                ->where('permohonan.status !=', 'dibatalkan')
                ->where('permohonan.tanggal_terima >=', $awal)
                ->where('permohonan.tanggal_terima <=', $akhir);

            if ($lingkup === 'saya') {
                // $saya sudah berupa angka, jadi aman dipakai langsung di sini
                $query->where(
                    "EXISTS (SELECT 1 FROM penugasan JOIN langkah ON langkah.id = penugasan.langkah_id WHERE langkah.permohonan_id = permohonan.id AND penugasan.pengguna_id = {$saya})",
                    null,
                    false
                );
            }

            $rows = $query
                ->orderBy('permohonan.tanggal_terima', 'ASC')
                ->orderBy('permohonan.id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $r) {
                $nilai = Isian::nilaiBerkas($r);
                $sel   = [];

                foreach ($susunan as $s) {
                    $teks = [];

                    foreach ($s['kolom'] as $c) {
                        $t = Isian::teks($c, $nilai[$c['kunci']] ?? '');

                        if ($t !== '-') {
                            $teks[] = $t;
                        }
                    }

                    $sel[] = $teks ?: ['-'];
                }

                $baris[] = [
                    'p'       => $r,
                    'tanggal' => Isian::hariTanggal($r['tanggal_terima']),
                    'sel'     => $sel,
                ];

                $ringkasan['total']++;

                if ($r['status'] === 'selesai') {
                    $ringkasan['selesai']++;
                } elseif ($r['status'] === 'proses') {
                    $ringkasan['proses']++;
                }
            }
        }

        return view('dashboard/index', [
            'judul'          => $judul,
            'rute'           => $rute,
            'daftarJenis'    => $daftarJenis,
            'jenis'          => $jenis,
            'proses'         => $proses,
            'bulan'          => $bulan,
            'tahun'          => $tahun,
            'namaBulan'      => $this->namaBulan,
            'lingkup'        => $lingkup,
            'daftarKategori' => $daftarKategori,
            'jumlahKategori' => $jumlahKategori,
            'kategori'       => $kategori,
            'susunan'        => $susunan,
            'baris'          => $baris,
            'ringkasan'      => $ringkasan,
            'bisaRegister'   => in_array($peran, $this->bolehRegister, true),
            'bisaKelola'     => in_array($peran, ['front_office', 'admin'], true),
            'kartuTugas'     => $this->kartuTugas(),
        ]);
    }
}