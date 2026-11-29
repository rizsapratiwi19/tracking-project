<?php

namespace App\Controllers;

class Daftar extends BaseController
{
    private array $peranDaftar = [
        'front_office' => 'Front Office',
        'verifikator'  => 'Verifikator',
        'back_office'  => 'Back Office',
        'tim_teknis'   => 'Tim Teknis',
        'cetak_izin'   => 'Cetak Izin',
        'kepala_dinas' => 'Kepala Dinas',
    ];

    public function index()
    {
        return view('auth/daftar', ['peranDaftar' => $this->peranDaftar]);
    }

    private function kolomSandi(\CodeIgniter\Database\BaseConnection $db): ?string
    {
        foreach (['password', 'kata_sandi', 'sandi'] as $k) {
            if ($db->fieldExists($k, 'pengguna')) {
                return $k;
            }
        }

        return null;
    }

    public function simpan()
    {
        $db    = \Config\Database::connect();
        $req   = $this->request;
        $balik = redirect()->to(site_url('daftar'))->withInput();

        $nama    = trim((string) $req->getPost('nama'));
        $nip     = preg_replace('/\s+/', '', (string) $req->getPost('nip'));
        $username = strtolower(trim((string) $req->getPost('username')));
        $jabatan = trim((string) $req->getPost('jabatan'));
        $unit    = trim((string) $req->getPost('unit_kerja'));
        $hp      = trim((string) $req->getPost('no_hp'));
        $email   = trim((string) $req->getPost('email'));
        $peran   = (string) $req->getPost('peran');
        $sandi   = (string) $req->getPost('sandi');
        $ulang   = (string) $req->getPost('sandi_ulang');

        if ($nama === '' || mb_strlen($nama) > 100) {
            return $balik->with('error', 'Nama lengkap wajib diisi (maksimal 100 karakter).');
        }

        if (! preg_match('/^[0-9]{8,25}$/', $nip)) {
            return $balik->with('error', 'NIP harus berupa angka (8 sampai 25 digit).');
        }

        if (! preg_match('/^[a-z0-9]{3,50}$/', $username)) {
            return $balik->with('error', 'Username 3 sampai 50 karakter, hanya huruf dan angka (tanpa spasi).');
        }

        if ($db->table('pengguna')->where('username', $username)->countAllResults() > 0) {
            return $balik->with('error', 'Username ini sudah dipakai, pilih yang lain.');
        }

        if ($jabatan === '') {
            return $balik->with('error', 'Jabatan wajib diisi.');
        }

        if (! isset($this->peranDaftar[$peran])) {
            return $balik->with('error', 'Pilih peran yang diajukan.');
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $balik->with('error', 'Format email tidak benar.');
        }

        if (mb_strlen($sandi) < 8) {
            return $balik->with('error', 'Sandi minimal 8 karakter.');
        }

        if ($sandi !== $ulang) {
            return $balik->with('error', 'Konfirmasi sandi tidak sama.');
        }

        $kolomSandi = $this->kolomSandi($db);

        if ($kolomSandi === null) {
            return $balik->with('error', 'Kolom sandi tidak ditemukan di tabel pengguna.');
        }

        if ($db->table('pengguna')->where('nip', $nip)->countAllResults() > 0) {
            return $balik->with('error', 'NIP ini sudah terdaftar.');
        }

        // Dropdown login memakai nama, jadi nama tidak boleh kembar.
        if ($db->table('pengguna')->where('nama', $nama)->where('status_akun !=', 'ditolak')->countAllResults() > 0) {
            return $balik->with('error', 'Nama ini sudah dipakai akun lain. Tambahkan gelar atau inisial agar berbeda.');
        }

        // Foto (boleh dikosongkan)
        $pathFoto = null;
        $foto     = $req->getFile('foto');

        if ($foto && $foto->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $foto->isValid() || $foto->hasMoved()) {
                return $balik->with('error', 'Foto gagal diunggah, coba lagi.');
            }

            if ($foto->getSizeByUnit('mb') > 2) {
                return $balik->with('error', 'Ukuran foto maksimal 2 MB.');
            }

            if (! in_array($foto->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                return $balik->with('error', 'Foto harus berformat JPG, PNG, atau WEBP.');
            }

            $folder = FCPATH . 'uploads/foto';

            if (! is_dir($folder)) {
                mkdir($folder, 0775, true);
            }

            $acak = $foto->getRandomName();
            $foto->move($folder, $acak);
            $pathFoto = 'uploads/foto/' . $acak;
        }

        $data = [
            'nama'          => $nama,
            'peran'         => $peran,
            'nip'           => $nip,
            'jabatan'       => $jabatan,
            'unit_kerja'    => $unit !== '' ? $unit : null,
            'no_hp'         => $hp !== '' ? $hp : null,
            'email'         => $email !== '' ? $email : null,
            'foto'          => $pathFoto,
            'status_akun'   => 'menunggu',
            'aktif'         => 0,
            'didaftar_pada' => date('Y-m-d H:i:s'),
            $kolomSandi     => password_hash($sandi, PASSWORD_DEFAULT),
        ];

        // Kolom lama yang mungkin wajib diisi.
        if ($db->fieldExists('username', 'pengguna')) {
            $data['username'] = $username;
        }

        if ($db->fieldExists('created_at', 'pengguna')) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }

        $db->table('pengguna')->insert($data);

        return redirect()->to(site_url('daftar'))->with('sukses', 'Pendaftaran terkirim. Akun akan aktif setelah disetujui admin.');
    }
}