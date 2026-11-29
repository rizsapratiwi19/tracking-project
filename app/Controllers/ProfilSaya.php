<?php

namespace App\Controllers;

class ProfilSaya extends BaseController
{
    /** Cari nama kolom sandi di tabel pengguna. */
    private function kolomSandi(): ?string
    {
        $db = \Config\Database::connect();

        foreach (['password', 'kata_sandi', 'sandi'] as $k) {
            if ($db->fieldExists($k, 'pengguna')) {
                return $k;
            }
        }

        return null;
    }

    private function ambilAkun(): array
    {
        return \Config\Database::connect()->table('pengguna')
            ->where('id', (int) session()->get('user_id'))
            ->get()
            ->getRowArray() ?? [];
    }

    public function index()
    {
        return view('profil_saya/index', ['akun' => $this->ambilAkun()]);
    }

    /** Simpan data pegawai, foto, dan (kalau diisi) sandi baru, sekaligus. */
    public function simpan()
    {
        $balik = redirect()->to(site_url('profil-saya'))->withInput();
        $akun  = $this->ambilAkun();

        if (! $akun) {
            return $balik->with('error', 'Akun tidak ditemukan.');
        }

        $req     = $this->request;
        $jabatan = trim((string) $req->getPost('jabatan'));
        $unit    = trim((string) $req->getPost('unit_kerja'));
        $hp      = trim((string) $req->getPost('no_hp'));
        $email   = trim((string) $req->getPost('email'));

        if ($jabatan === '' || mb_strlen($jabatan) > 100) {
            return $balik->with('error', 'Jabatan wajib diisi (maksimal 100 karakter).');
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $balik->with('error', 'Format email tidak benar.');
        }

        $perubahan = [
            'jabatan'    => $jabatan,
            'unit_kerja' => $unit !== '' ? $unit : null,
            'no_hp'      => $hp !== '' ? $hp : null,
            'email'      => $email !== '' ? $email : null,
        ];

        // Sandi: hanya diproses kalau kolom sandi baru atau ulangi diisi.
        $lama      = (string) $req->getPost('sandi_lama');
        $baru      = (string) $req->getPost('sandi_baru');
        $ulang     = (string) $req->getPost('sandi_ulang');
        $ubahSandi = ($baru !== '' || $ulang !== '');

        if ($ubahSandi) {
            $kolom = $this->kolomSandi();

            if ($kolom === null) {
                return $balik->with('error', 'Kolom sandi tidak ditemukan di tabel pengguna.');
            }

            if (! password_verify($lama, (string) $akun[$kolom])) {
                return $balik->with('error', 'Sandi lama salah.');
            }

            if (mb_strlen($baru) < 8) {
                return $balik->with('error', 'Sandi baru minimal 8 karakter.');
            }

            if ($baru !== $ulang) {
                return $balik->with('error', 'Konfirmasi sandi baru tidak sama.');
            }

            $perubahan[$kolom] = password_hash($baru, PASSWORD_DEFAULT);
        }

        // Foto: unggah baru, atau hapus foto lama.
        $fotoLama  = $akun['foto'] ?? null;
        $gantiFoto = false;
        $foto      = $req->getFile('foto');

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

            $perubahan['foto'] = 'uploads/foto/' . $acak;
            $gantiFoto         = true;
        } elseif ($req->getPost('hapus_foto') === '1') {
            $perubahan['foto'] = null;
            $gantiFoto         = true;
        }

        \Config\Database::connect()->table('pengguna')
            ->where('id', (int) $akun['id'])
            ->update($perubahan);

        if ($gantiFoto && $fotoLama && str_starts_with($fotoLama, 'uploads/foto/')) {
            $berkas = FCPATH . $fotoLama;

            if (is_file($berkas)) {
                @unlink($berkas);
            }
        }

        return redirect()->to(site_url('profil-saya'))
            ->with('sukses', $ubahSandi ? 'Profil dan sandi berhasil diperbarui.' : 'Profil berhasil diperbarui.');
    }
}