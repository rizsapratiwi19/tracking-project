<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class FormatRegisterSeeder extends Seeder
{
    private string $now;

    public function run()
    {
        $this->now = date('Y-m-d H:i:s');

        $jenis = [];
        foreach ($this->db->table('jenis_izin')->get()->getResultArray() as $j) {
            $jenis[$j['kode']] = (int) $j['id'];
        }

        // Pembuat definisi kolom. Kunci standar (nama_pemohon, uraian_permohonan, nama_kuasa, lokasi, no_hp, kelengkapan)
        // dipakai juga oleh kartu kendali. Kolom diisi_oleh 'cetak_izin' masih SEMENTARA, menunggu aturan penomoran.
        $k = function (string $kunci, string $label, string $tipe, int $wajib = 0, int $rekap = 1, ?string $kelompok = null, ?string $peran = null, ?string $pilihan = null): array {
            return compact('kunci', 'label', 'tipe', 'wajib', 'rekap', 'kelompok', 'peran', 'pilihan');
        };

        $kelengkapan = $k('kelengkapan', 'Kelengkapan berkas', 'pilihan', 1, 0, null, null, "Lengkap\nTidak lengkap");
        $pengurusHp  = 'Nama Pengurus / No. HP';

        $format = [
            'PKKPR' => [
                'judul' => 'Register Berkas Masuk KKPR',
                'kolom' => [
                    $k('nama_pemohon', 'Nama Pemohon', 'teks', 1),
                    $k('alamat_pemohon', 'Alamat Pemohon', 'teks_panjang'),
                    $k('uraian_permohonan', 'Jenis Bangunan', 'teks_panjang'),
                    $k('lokasi', 'Lokasi IPPT yang Dimohon', 'teks_panjang'),
                    $k('nama_kuasa', 'Nama Pengurus', 'teks', 0, 1, $pengurusHp),
                    $k('no_hp', 'No. HP', 'teks', 0, 1, $pengurusHp),
                    $k('nomor_terbit', 'Nomor dan Tgl Terbit / Keterangan', 'nomor_tanggal', 0, 1, null, 'cetak_izin'),
                    $k('nomor_ptp', 'Nomor PTP dan Tgl Terbit / Keterangan', 'nomor_tanggal', 0, 1, null, 'cetak_izin'),
                    $k('nomor_kkpr', 'Nomor dan Tgl Terbit / Keterangan KKPR', 'nomor_tanggal', 0, 1, null, 'cetak_izin'),
                    $kelengkapan,
                ],
            ],
            'REKLAME' => [
                'judul' => 'Register Berkas Masuk Reklame',
                'kolom' => [
                    $k('nama_pemohon', 'Nama Pemohon', 'teks', 1),
                    $k('tema', 'Tema', 'teks'),
                    $k('ukuran', 'Ukuran', 'teks'),
                    $k('jumlah', 'Jumlah', 'angka'),
                    $k('lokasi', 'Lokasi Pemasangan', 'teks_panjang'),
                    $k('jenis_pajak_reklame', 'Jenis Pajak Reklame', 'teks'),
                    $k('nama_kuasa', 'Pengurus', 'teks', 0, 1, 'Pengurus'),
                    $k('no_hp', 'No. HP', 'teks', 0, 1, 'Pengurus'),
                    $k('nomor_terbit', 'Nomor dan Tanggal Terbit', 'nomor_tanggal', 0, 1, null, 'cetak_izin'),
                    $kelengkapan,
                ],
            ],
            'PEND' => [
                'judul' => 'Register Berkas Masuk Izin Penyelenggaraan Pendidikan',
                'kolom' => [
                    $k('nama_pemohon', 'Nama Pemohon', 'teks', 1),
                    $k('alamat_pemohon', 'Alamat Pemohon', 'teks_panjang'),
                    $k('lokasi', 'Lokasi Usaha', 'teks_panjang'),
                    $k('nama_kuasa', 'Pengurus', 'teks', 0, 1, 'Pengurus / HP'),
                    $k('no_hp', 'HP', 'teks', 0, 1, 'Pengurus / HP'),
                    $k('nomor_terbit', 'Nomor dan Tgl Terbit', 'nomor_tanggal', 0, 1, null, 'cetak_izin'),
                    $kelengkapan,
                ],
            ],
            'REKPEN' => [
                'judul' => 'Register Berkas Masuk Rekomendasi Penelitian',
                'kolom' => [
                    $k('nama_pemohon', 'Nama Pemohon', 'teks', 1),
                    $k('universitas', 'Universitas', 'teks'),
                    $k('lokasi', 'Lokasi yang Dimohon / Judul', 'teks_panjang'),
                    $k('nama_kuasa', 'Nama Pengurus', 'teks', 0, 1, $pengurusHp),
                    $k('no_hp', 'No. HP', 'teks', 0, 1, $pengurusHp),
                    $k('nomor_terbit', 'Nomor dan Tgl Terbit / Keterangan', 'nomor_tanggal', 0, 1, null, 'cetak_izin'),
                    $kelengkapan,
                ],
            ],
            'LING' => [
                'judul' => 'Register Berkas Masuk Izin Lingkungan',
                'kolom' => [
                    $k('nama_pemohon', 'Nama Pemohon', 'teks', 1),
                    $k('uraian_permohonan', 'Jenis Usaha', 'teks_panjang'),
                    $k('lokasi', 'Lokasi yang Dimohon', 'teks_panjang'),
                    $k('nama_kuasa', 'Nama Pengurus', 'teks', 0, 1, $pengurusHp),
                    $k('no_hp', 'No. HP', 'teks', 0, 1, $pengurusHp),
                    $k('nomor_terbit', 'Nomor dan Tgl Terbit / Keterangan', 'nomor_tanggal', 0, 1, null, 'cetak_izin'),
                    $kelengkapan,
                ],
            ],
            'DOKHEW' => [
                'judul' => 'Register Berkas Masuk Izin Praktek Kedokteran Hewan',
                'kolom' => [
                    $k('nama_pemohon', 'Nama Pemohon', 'teks', 1),
                    $k('alamat_pemohon', 'Alamat Pemohon', 'teks_panjang'),
                    $k('lokasi', 'Lokasi Usaha', 'teks_panjang'),
                    $k('nama_kuasa', 'Pengurus', 'teks', 0, 1, 'Pengurus / HP'),
                    $k('no_hp', 'HP', 'teks', 0, 1, 'Pengurus / HP'),
                    $k('nomor_terbit', 'Nomor dan Tgl Terbit', 'nomor_tanggal', 0, 1, null, 'cetak_izin'),
                    $kelengkapan,
                ],
            ],
        ];

        // Jenis izin selain Izin Kesehatan: satu format per jenis izin
        foreach ($format as $kode => $f) {
            if (! isset($jenis[$kode])) {
                continue;
            }

            $kategori = $this->db->table('kategori_register')
                ->where('jenis_izin_id', $jenis[$kode])
                ->where('jenis_proses', 'permohonan')
                ->orderBy('id')
                ->get()
                ->getRowArray();

            if ($kategori) {
                $this->db->table('kategori_register')->where('id', $kategori['id'])->update([
                    'nama' => $f['judul'], 'urutan' => 1, 'aktif' => 1, 'updated_at' => $this->now,
                ]);
                $kategoriId = (int) $kategori['id'];
            } else {
                $kategoriId = $this->pastikanKategori($jenis[$kode], 'permohonan', $f['judul'], 1);
            }

            $this->isiKolom($kategoriId, $f['kolom']);
        }

        // Izin Kesehatan: banyak kategori dengan kolom yang sama (sementara)
        if (isset($jenis['KES'])) {
            $idKes = $jenis['KES'];

            $kolomKesehatan = [
                $k('nama_pemohon', 'Pemohon', 'teks', 1),
                $k('lokasi', 'Tempat Kerja / Alamat', 'teks_panjang'),
                $k('uraian_permohonan', 'Jenis Izin', 'teks_panjang'),
                $k('nama_kuasa', 'Pengurus', 'teks', 0, 1, 'Pengurus / No. HP'),
                $k('no_hp', 'No. HP', 'teks', 0, 1, 'Pengurus / No. HP'),
                $k('nomor_terbit', 'No dan Tanggal Terbit', 'nomor_tanggal', 0, 1, null, 'cetak_izin'),
                $kelengkapan,
            ];

            // Kategori umum bawaan dinonaktifkan, diganti kategori yang spesifik
            $this->db->table('kategori_register')
                ->where('jenis_izin_id', $idKes)
                ->whereIn('nama', ['Register Berkas', 'Register Pencabutan'])
                ->update(['aktif' => 0, 'updated_at' => $this->now]);

            $masuk = [
                'REGISTER BERKAS MASUK SIP DOKTER',
                'REGISTER BERKAS MASUK SIPB - SIPBM',
                'REGISTER BERKAS MASUK SIPTW',
                'REGISTER BERKAS MASUK SIPA',
                'REGISTER BERKAS MASUK SIKP-SIPP',
                'REGISTER BERKAS MASUK SIP-PSIKOLOG',
                'REGISTER BERKAS MASUK SIKTS',
                'REGISTER BERKAS MASUK SIPTTK',
                'REGISTER BERKAS MASUK SIP-TGM',
                'REGISTER BERKAS MASUK SIP-ATLM',
                'REGISTER BERKAS MASUK SIKTGz',
                'REGISTER BERKAS MASUK SIKRM',
                'REGISTER BERKAS MASUK SIKF - SIPF',
                'REGISTER BERKAS MASUK SIPPKM',
                'REGISTER BERKAS MASUK SIPRO - SIPO',
                'REGISTER BERKAS MASUK SIKR',
                'REGISTER BERKAS MASUK SURAT IZIN TUKANG GIGI',
                'REGISTER BERKAS MASUK SIP-E',
                'REGISTER BERKAS MASUK SIPPA (ANESTESI)',
                'REGISTER BERKAS MASUK SIP TTD',
                'REGISTER BERKAS MASUK SIPAT AKUPUNTUR',
            ];

            $cabut = [
                'Pencabutan Surat Izin Praktik Bidan (SIPB)',
                'Pencabutan Surat Izin Praktik Fisioterapis (SIKF)',
                'Pencabutan SIP-ATLM',
                'Pencabutan Surat Izin Praktik (SIP) Dokter',
                'Pencabutan SIPA',
                'Pencabutan SIPP',
                'Pencabutan SIPTGM',
                'Pencabutan SIKTS',
                'Pencabutan SIP SIKR',
                'Pencabutan SIP SIKRM',
                'Pencabutan SIP Psikolog',
                'Pencabutan SIPF',
                'Pencabutan Surat Izin Praktik TTK (SIPTTK)',
                'Pencabutan Surat Izin Apotek (SIA)',
                'Pencabutan SIPTGZ',
            ];

            foreach ($masuk as $i => $nama) {
                $this->isiKolom($this->pastikanKategori($idKes, 'permohonan', $nama, $i + 1), $kolomKesehatan);
            }

            foreach ($cabut as $i => $nama) {
                $this->isiKolom($this->pastikanKategori($idKes, 'pencabutan', $nama, $i + 1), $kolomKesehatan);
            }
        }
    }

    private function pastikanKategori(int $jenisId, string $proses, string $nama, int $urutan): int
    {
        $ada = $this->db->table('kategori_register')
            ->where('jenis_izin_id', $jenisId)
            ->where('jenis_proses', $proses)
            ->where('nama', $nama)
            ->get()
            ->getRowArray();

        if ($ada) {
            $this->db->table('kategori_register')->where('id', $ada['id'])->update([
                'urutan' => $urutan, 'aktif' => 1, 'updated_at' => $this->now,
            ]);

            return (int) $ada['id'];
        }

        $this->db->table('kategori_register')->insert([
            'jenis_izin_id' => $jenisId,
            'jenis_proses'  => $proses,
            'nama'          => $nama,
            'urutan'        => $urutan,
            'aktif'         => 1,
            'created_at'    => $this->now,
            'updated_at'    => $this->now,
        ]);

        return (int) $this->db->insertID();
    }

    private function isiKolom(int $kategoriId, array $kolom): void
    {
        // Aman hanya sebelum ada berkas yang memakai format ini
        $this->db->table('kolom_register')->where('kategori_id', $kategoriId)->delete();

        foreach ($kolom as $n => $c) {
            $this->db->table('kolom_register')->insert([
                'kategori_id'         => $kategoriId,
                'kunci'               => $c['kunci'],
                'label'               => $c['label'],
                'tipe'                => $c['tipe'],
                'pilihan'             => $c['pilihan'],
                'wajib'               => $c['wajib'],
                'tampil_rekap'        => $c['rekap'],
                'kelompok_rekap'      => $c['kelompok'],
                'urutan'              => $n + 1,
                'diisi_oleh_peran'    => $c['peran'],
                'diisi_pada_kegiatan' => null,
                'aktif'               => 1,
                'created_at'          => $this->now,
                'updated_at'          => $this->now,
            ]);
        }
    }
}