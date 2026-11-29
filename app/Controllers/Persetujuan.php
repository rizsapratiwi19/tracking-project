<?php

namespace App\Controllers;

class Persetujuan extends BaseController
{
    private array $peranDaftar = [
        'front_office' => 'Front Office',
        'verifikator'  => 'Verifikator',
        'back_office'  => 'Back Office',
        'tim_teknis'   => 'Tim Teknis',
        'cetak_izin'   => 'Cetak Izin',
        'kepala_dinas' => 'Kepala Dinas',
    ];

    private function bukanAdmin(): bool
    {
        return session()->get('peran') !== 'admin';
    }

    public function index()
    {
        if ($this->bukanAdmin()) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Hanya admin yang dapat membuka halaman ini.');
        }

        $menunggu = \Config\Database::connect()->table('pengguna')
            ->where('status_akun', 'menunggu')
            ->orderBy('didaftar_pada', 'ASC')
            ->get()
            ->getResultArray();

        return view('persetujuan/index', [
            'menunggu'   => $menunggu,
            'peranDaftar' => $this->peranDaftar,
        ]);
    }

    public function setujui(int $id)
    {
        if ($this->bukanAdmin()) {
            return redirect()->to(site_url('dashboard'));
        }

        $balik = redirect()->to(site_url('persetujuan-akun'));
        $peran = (string) $this->request->getPost('peran');

        if (! isset($this->peranDaftar[$peran])) {
            return $balik->with('error', 'Pilih peran yang valid.');
        }

        $db   = \Config\Database::connect();
        $baris = $db->table('pengguna')->where('id', $id)->where('status_akun', 'menunggu')->get()->getRowArray();

        if (! $baris) {
            return $balik->with('error', 'Pendaftar tidak ditemukan atau sudah diproses.');
        }

        $db->table('pengguna')->where('id', $id)->update([
            'peran'       => $peran,
            'aktif'       => 1,
            'status_akun' => 'aktif',
        ]);

        return $balik->with('sukses', $baris['nama'] . ' disetujui sebagai ' . $this->peranDaftar[$peran] . '.');
    }

    public function tolak(int $id)
    {
        if ($this->bukanAdmin()) {
            return redirect()->to(site_url('dashboard'));
        }

        $balik = redirect()->to(site_url('persetujuan-akun'));
        $db    = \Config\Database::connect();
        $baris = $db->table('pengguna')->where('id', $id)->where('status_akun', 'menunggu')->get()->getRowArray();

        if (! $baris) {
            return $balik->with('error', 'Pendaftar tidak ditemukan atau sudah diproses.');
        }

        // Hapus foto yang diunggah saat mendaftar.
        if (! empty($baris['foto']) && str_starts_with($baris['foto'], 'uploads/foto/')) {
            $berkas = FCPATH . $baris['foto'];

            if (is_file($berkas)) {
                @unlink($berkas);
            }
        }

        $db->table('pengguna')->where('id', $id)->delete();

        return $balik->with('sukses', 'Pendaftaran ' . $baris['nama'] . ' ditolak dan dihapus.');
    }
}