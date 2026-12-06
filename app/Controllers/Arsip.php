<?php

namespace App\Controllers;

class Arsip extends BaseController
{
    // Peran yang boleh mengisi nomor arsip (ganti di sini bila perlu)
    private array $bolehNomor = ['admin', 'back_office', 'cetak_izin'];

    public function index()
    {
        $q         = trim((string) $this->request->getGet('q'));
        $jenis     = (int) $this->request->getGet('jenis');
        $bulan     = (int) $this->request->getGet('bulan');
        $tahun     = (int) $this->request->getGet('tahun');
        $kecamatan = trim((string) $this->request->getGet('kecamatan'));

        $daftarKecamatan = [
            'Singkawang Barat', 'Singkawang Tengah', 'Singkawang Selatan',
            'Singkawang Timur', 'Singkawang Utara',
        ];

        $db = \Config\Database::connect();

        $b = $db->table('permohonan')
            ->select('permohonan.*, jenis_izin.nama AS nama_jenis')
            ->join('jenis_izin', 'jenis_izin.id = permohonan.jenis_izin_id')
            ->where('permohonan.status', 'selesai');

        if ($q !== '') {
            $b->groupStart()
                ->like('permohonan.nama_pemohon', $q)
                ->orLike('permohonan.nomor_arsip', $q)
                ->orLike('jenis_izin.nama', $q)
                ->groupEnd();
        }

        if ($jenis > 0) {
            $b->where('permohonan.jenis_izin_id', $jenis);
        }

        if ($bulan >= 1 && $bulan <= 12) {
            $b->where('MONTH(permohonan.tanggal_terima) = ' . $bulan, null, false);
        }

        if ($tahun > 0) {
            $b->where('YEAR(permohonan.tanggal_terima) = ' . $tahun, null, false);
        }

        if ($kecamatan !== '' && in_array($kecamatan, $daftarKecamatan, true)) {
            $b->like('permohonan.lokasi', $kecamatan);
        }

        $daftar = $b->orderBy('permohonan.id', 'DESC')->get()->getResultArray();

        $daftarJenis = $db->table('jenis_izin')->select('id, nama')->orderBy('nama')->get()->getResultArray();

        return view('arsip/index', [
            'judul'           => 'Arsip',
            'daftar'          => $daftar,
            'q'               => $q,
            'jenis'           => $jenis,
            'bulan'           => $bulan,
            'tahun'           => $tahun,
            'kecamatan'       => $kecamatan,
            'daftarJenis'     => $daftarJenis,
            'daftarKecamatan' => $daftarKecamatan,
            'namaBulan'       => [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ],
            'bisaNomor'       => in_array((string) session()->get('peran'), $this->bolehNomor, true),
        ]);
    }

    public function nomor($id)
    {
        $balik = redirect()->to('/arsip');

        if (! in_array((string) session()->get('peran'), $this->bolehNomor, true)) {
            return $balik->with('error', 'Anda tidak berhak mengisi nomor arsip.');
        }

        $db = \Config\Database::connect();
        $p  = $db->table('permohonan')->where('id', (int) $id)->where('status', 'selesai')->get()->getRowArray();

        if (! $p) {
            return $balik->with('error', 'Berkas arsip tidak ditemukan.');
        }

        $nomor = trim((string) $this->request->getPost('nomor_arsip'));

        if (mb_strlen($nomor) > 100) {
            return $balik->with('error', 'Nomor arsip terlalu panjang (maksimal 100 karakter).');
        }

        if ($nomor !== '') {
            $kembar = $db->table('permohonan')
                ->where('nomor_arsip', $nomor)
                ->where('id !=', (int) $id)
                ->countAllResults() > 0;

            if ($kembar) {
                return $balik->with('error', 'Nomor arsip "' . $nomor . '" sudah dipakai berkas lain.');
            }
        }

        $db->table('permohonan')->where('id', (int) $id)->update([
            'nomor_arsip' => $nomor !== '' ? $nomor : null,
        ]);

        return $balik->with('sukses', 'Nomor arsip disimpan.');
    }
}