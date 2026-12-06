<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TambahJenisIzinSop extends Migration
{
    // [nama, kode, label register, tipe]  tipe: umum | kesehatan | kosong
    private function daftar(): array
    {
        return [
            ['Jenis Pelayanan Surat Keputusan Kelayakan Lingkungan Hidup (SKKL)', 'SKKL', 'SKKL', 'umum'],
            ['Izin Persetujuan Pernyataan Kesanggupan Pengelolaan Dan Pemantauan Lingkungan Hidup (PKPLH)', 'PKPLH', 'PKPLH', 'umum'],
            ['Surat Kelayakan Operasional (SLO) Pembuangan Dan /Atau Pemanfaatan Air Atau Pembuangan', 'SLO', 'SLO', 'umum'],
            ['Jenis Pelayanan Penerbitan Persetujuan Teknis', 'PERSTEK', 'PERSETUJUAN TEKNIS', 'umum'],
            ['Pengintegrasian Penyimpanan Limbah B3 Ke Dalam Persetujuan Lingkungan', 'LIMB3', 'PENGINTEGRASIAN LIMBAH B3', 'umum'],
            ['Permohonan Pertimbangan Teknis Penerbitan Persetujuan Teknis Pengumpulan Limbah B3 Skala Kota', 'PTLIMB3', 'PERTIMBANGAN TEKNIS LIMBAH B3', 'umum'],
            ['Izin Pendaurulangan/Pengolahan, Pengangkutan Dan Pemrosesan Akhir Sampah Oleh Swasta', 'SAMPAH', 'SAMPAH SWASTA', 'umum'],
            ['Pelayanan Izin Penyelenggaraan Pelatihan Kerja', 'LATKER', 'PELATIHAN KERJA', 'umum'],
            ['Jenis Pelayanan Penerbitan Dan Perpanjangan Kartu Pencari Kerja (Ak.1)', 'AK1', 'KARTU PENCARI KERJA', 'umum'],
            ['Penerbitan Rekomendasi Pembukaan Kantor Cabang PPTKIS', 'PPTKIS', 'PPTKIS', 'umum'],
            ['Jenis Penerbitan Perpanjangan Izin Memperkerjakan Tenaga Asing', 'IMTA', 'IZIN TENAGA ASING', 'umum'],
            ['Jenis Pelayanan Penerbitan Rekomendasi Pembuatan Paspor Calon Tenaga Kerja Indonesia', 'PASPOR', 'REKOMENDASI PASPOR', 'umum'],

            ['Jenis Pelayanan Izin Praktek Perawat Mandiri (SIPPM)', 'SIPPM', 'SIPPM', 'kesehatan'],
            ['Jenis Pelayanan Izin Praktik Dokter Mandiri (SIPDM)', 'SIPDM', 'SIPDM', 'kesehatan'],
            ['Jenis Pelayanan Izin Praktek Bidan Mandiri (SIPMB)', 'SIPMB', 'SIPMB', 'kesehatan'],
            ['Jenis Pelayanan Surat Izin Praktik Mandiri Terapis Gigi Dan Mulut (SIPTGM)', 'SIPTGM', 'SIPTGM', 'kesehatan'],
            ['Jenis Pelayanan Izin Praktek/Kerja Fisioterapis', 'FISIO', 'FISIOTERAPIS', 'kesehatan'],
            ['Jenis Pelayanan Izin Tukang Gigi', 'TUKGIGI', 'TUKANG GIGI', 'kesehatan'],
            ['Jenis Pelayanan Surat Terdaftar Pengobatan Tradisional (STPT)', 'STPT', 'STPT', 'kesehatan'],

            ['Jenis Pelayanan Izin Pengumpulan Uang Dan Barang (PUB)', 'IZINPUB', 'IZIN PUB', 'umum'],
            ['Jenis Pelayanan Rekomendasi Pengumpulan Uang Dan Barang (PUB)', 'REKPUB', 'REKOMENDASI PUB', 'umum'],
            ['Jenis Layanan Tanda Daftar Lembaga Kesejahteraan Sosial (LKS)', 'LKS', 'LKS', 'umum'],
            ['Jenis Pelayanan Penanganan Pengaduan Perizinan', 'ADUAN', 'PENGADUAN', 'umum'],
            ['SOP Surat Izin Pelayanan Perkawinan Ternak', 'TERNAK', 'PERKAWINAN TERNAK', 'umum'],
            ['Jenis Perizinan Dan Non Perizinan Untuk Pendaftaran Ulang/Perpanjangan Izin', 'ULANG', 'PENDAFTARAN ULANG', 'umum'],

            // SiCantik: dibuat kosong, foldernya diisi admin lewat Format Register
            ['SiCantik', 'SICANTIK', 'SICANTIK', 'kosong'],
        ];
    }

    private function kolomDari(int $kategoriId): array
    {
        $baris = $this->db->table('kolom_register')
            ->where('kategori_id', $kategoriId)
            ->where('aktif', 1)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->getResultArray();

        return array_map(static fn (array $k) => [
            'kunci'               => $k['kunci'],
            'label'               => $k['label'],
            'tipe'                => $k['tipe'],
            'pilihan'             => $k['pilihan'],
            'wajib'               => $k['wajib'],
            'tampil_rekap'        => $k['tampil_rekap'],
            'kelompok_rekap'      => $k['kelompok_rekap'] ?? null,
            'diisi_oleh_peran'    => $k['diisi_oleh_peran'],
            'diisi_pada_kegiatan' => $k['diisi_pada_kegiatan'],
        ], $baris);
    }

    private function buatKategori(int $jenisId, string $proses, string $nama, array $kolom): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('kategori_register')->insert([
            'jenis_izin_id' => $jenisId,
            'jenis_proses'  => $proses,
            'nama'          => $nama,
            'urutan'        => 1,
            'aktif'         => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        $kategoriId = $this->db->insertID();

        foreach (array_values($kolom) as $i => $k) {
            $this->db->table('kolom_register')->insert($k + [
                'kategori_id' => $kategoriId,
                'urutan'      => $i + 1,
                'aktif'       => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
    }

    public function up()
    {
        $db  = $this->db;
        $now = date('Y-m-d H:i:s');

        // Format Izin Kesehatan dijadikan contoh untuk tujuh izin kesehatan baru
        $kes        = $db->table('jenis_izin')->where('kode', 'KES')->get()->getRowArray();
        $kolomMasuk = [];
        $kolomCabut = [];
        $prosesCabut = 'pencabutan';

        if ($kes) {
            $masuk = $db->table('kategori_register')
                ->where('jenis_izin_id', $kes['id'])
                ->where('jenis_proses', 'permohonan')
                ->where('aktif', 1)
                ->orderBy('urutan')->orderBy('id')
                ->get()->getRowArray();

            $cabut = $db->table('kategori_register')
                ->where('jenis_izin_id', $kes['id'])
                ->where('jenis_proses !=', 'permohonan')
                ->where('aktif', 1)
                ->orderBy('urutan')->orderBy('id')
                ->get()->getRowArray();

            if ($masuk) {
                $kolomMasuk = $this->kolomDari((int) $masuk['id']);
            }

            if ($cabut) {
                $kolomCabut  = $this->kolomDari((int) $cabut['id']);
                $prosesCabut = $cabut['jenis_proses'];
            }
        }

        if (empty($kolomMasuk)) {
            throw new \RuntimeException('Format register Izin Kesehatan tidak ditemukan, jadi tujuh izin kesehatan baru tidak bisa dibuat.');
        }

        if (empty($kolomCabut)) {
            $kolomCabut = $kolomMasuk;
        }

        // Kolom tambahan khusus tujuh izin kesehatan: Surat IP ke-1 sampai 3
        $kolomMasukBaru   = $kolomMasuk;
        $kolomMasukBaru[] = [
            'kunci'               => 'surat_ip_ke',
            'label'               => 'Surat IP Ke-',
            'tipe'                => 'pilihan',
            'pilihan'             => "1\n2\n3",
            'wajib'               => 0,
            'tampil_rekap'        => 1,
            'kelompok_rekap'      => null,
            'diisi_oleh_peran'    => null,
            'diisi_pada_kegiatan' => null,
        ];

        // Dua kolom contoh untuk izin lainnya
        $kolomUmum = [
            ['kunci' => 'nama_pemohon', 'label' => 'Pemohon', 'tipe' => 'teks', 'pilihan' => null, 'wajib' => 1,
             'tampil_rekap' => 1, 'kelompok_rekap' => null, 'diisi_oleh_peran' => null, 'diisi_pada_kegiatan' => null],
            ['kunci' => 'uraian_permohonan', 'label' => 'Uraian Permohonan', 'tipe' => 'teks_panjang', 'pilihan' => null, 'wajib' => 0,
             'tampil_rekap' => 1, 'kelompok_rekap' => null, 'diisi_oleh_peran' => null, 'diisi_pada_kegiatan' => null],
        ];

        $urutan = (int) ($db->table('jenis_izin')->selectMax('urutan')->get()->getRow()->urutan ?? 0);

        $db->transStart();

        foreach ($this->daftar() as [$nama, $kode, $label, $tipe]) {
            // Sudah ada? Lewati, supaya tidak dobel
            if ($db->table('jenis_izin')->where('nama', $nama)->countAllResults() > 0) {
                continue;
            }

            $db->table('jenis_izin')->insert([
                'nama'             => $nama,
                'kode'             => $kode,
                'urutan'           => ++$urutan,
                'punya_pencabutan' => $tipe === 'kesehatan' ? 1 : 0,
                'aktif'            => 1,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            $jenisId = (int) $db->insertID();

            if ($tipe === 'umum') {
                $this->buatKategori($jenisId, 'permohonan', 'REGISTER BERKAS MASUK ' . $label, $kolomUmum);
            } elseif ($tipe === 'kesehatan') {
                $this->buatKategori($jenisId, 'permohonan', 'REGISTER BERKAS MASUK ' . $label, $kolomMasukBaru);
                $this->buatKategori($jenisId, $prosesCabut, 'REGISTER PENCABUTAN ' . $label, $kolomCabut);
            }
        }

        $db->transComplete();
    }

    public function down()
    {
        $db = $this->db;

        foreach ($this->daftar() as [$nama]) {
            $jenis = $db->table('jenis_izin')->where('nama', $nama)->get()->getRowArray();

            if (! $jenis) {
                continue;
            }

            // Yang sudah dipakai berkas tidak dihapus
            if ($db->table('permohonan')->where('jenis_izin_id', $jenis['id'])->countAllResults() > 0) {
                continue;
            }

            $kategori = array_column(
                $db->table('kategori_register')->select('id')->where('jenis_izin_id', $jenis['id'])->get()->getResultArray(),
                'id'
            );

            if ($kategori) {
                $db->table('kolom_register')->whereIn('kategori_id', $kategori)->delete();
                $db->table('kategori_register')->where('jenis_izin_id', $jenis['id'])->delete();
            }

            $db->table('jenis_izin')->where('id', $jenis['id'])->delete();
        }
    }
}