<?php

namespace App\Controllers;

use App\Libraries\Isian;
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
    private array $dashboardRingkas = ['admin', 'kepala_dinas'];

    public function index()
    {
        $peran = (string) session()->get('peran');

        if (in_array($peran, $this->dashboardRingkas, true)) {
            return $this->ringkasan();
        }

        return $this->daftarBerkas('dashboard', 'Dashboard');
    }

    public function berkasPerizinan()
    {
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
        $awal  = date('Y-m-01');
        $akhir = date('Y-m-t');
        $db    = \Config\Database::connect();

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

        return view('dashboard/ringkasan', [
            'judul'     => 'Dashboard',
            'periode'   => $this->namaBulan[(int) date('n')] . ' ' . date('Y'),
            'masuk'     => $hitung(null),
            'proses'    => $hitung('proses'),
            'selesai'   => $hitung('selesai'),
            'kartuTugas' => $this->kartuTugas(),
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
            'bisaKelola'     => ($peran === 'front_office'),
            'kartuTugas'     => $this->kartuTugas(),
        ]);
    }
}