<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PenggunaModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Pengguna extends BaseController
{
    private array $daftarPeran = [
        'front_office' => 'Front Office',
        'verifikator'  => 'Verifikator dan Validator',
        'back_office'  => 'Back Office',
        'tim_teknis'   => 'Tim Teknis',
        'cetak_izin'   => 'Cetak Izin',
        'kepala_dinas' => 'Kepala Dinas',
        'admin'        => 'Admin',
    ];

    private function ambil(int $id): array
    {
        $item = (new PenggunaModel())->find($id);

        if (! $item) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $item;
    }

    private function peranValid(): string
    {
        return implode(',', array_keys($this->daftarPeran));
    }

    public function index()
    {
        return view('admin/pengguna/index', [
            'judul'       => 'Pengguna',
            'daftar'      => (new PenggunaModel())->orderBy('peran')->orderBy('nama')->findAll(),
            'daftarPeran' => $this->daftarPeran,
        ]);
    }

    public function tambah()
    {
        return view('admin/pengguna/form', [
            'judul'       => 'Tambah Pengguna',
            'item'        => null,
            'aksi'        => site_url('admin/pengguna/simpan'),
            'daftarPeran' => $this->daftarPeran,
        ]);
    }

    public function ubah($id)
    {
        return view('admin/pengguna/form', [
            'judul'       => 'Ubah Pengguna',
            'item'        => $this->ambil((int) $id),
            'aksi'        => site_url('admin/pengguna/perbarui/' . (int) $id),
            'daftarPeran' => $this->daftarPeran,
        ]);
    }

        /** Unggah foto profil. Hasil: [path atau null, pesan error atau null]. */
    private function unggahFoto(): array
    {
        $foto = $this->request->getFile('foto');

        if (! $foto || $foto->getError() === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }

        if (! $foto->isValid() || $foto->hasMoved()) {
            return [null, 'Foto gagal diunggah, coba lagi.'];
        }

        if ($foto->getSizeByUnit('mb') > 2) {
            return [null, 'Ukuran foto maksimal 2 MB.'];
        }

        if (! in_array($foto->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return [null, 'Foto harus berformat JPG, PNG, atau WEBP.'];
        }

        $folder = FCPATH . 'uploads/foto';

        if (! is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        $acak = $foto->getRandomName();
        $foto->move($folder, $acak);

        return ['uploads/foto/' . $acak, null];
    }

    private function hapusBerkasFoto(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/foto/')) {
            $berkas = FCPATH . $path;

            if (is_file($berkas)) {
                @unlink($berkas);
            }
        }
    }

    private function teks(string $kolom): ?string
    {
        $nilai = trim((string) $this->request->getPost($kolom));

        return $nilai !== '' ? $nilai : null;
    }

    public function simpan()
    {
        $rules = [
            'nama'       => 'required|max_length[100]',
            'username'   => 'required|alpha_numeric|min_length[3]|max_length[50]|is_unique[pengguna.username]',
            'password'   => 'required|min_length[8]|max_length[72]',
            'peran'      => 'required|in_list[' . $this->peranValid() . ']',
            'nip'        => 'permit_empty|is_natural|min_length[8]|max_length[25]|is_unique[pengguna.nip]',
            'jabatan'    => 'permit_empty|max_length[100]',
            'unit_kerja' => 'permit_empty|max_length[100]',
            'no_hp'      => 'permit_empty|max_length[20]',
            'email'      => 'permit_empty|valid_email|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        [$pathFoto, $galat] = $this->unggahFoto();

        if ($galat) {
            return redirect()->back()->withInput()->with('error', $galat);
        }

        $db   = \Config\Database::connect();
        $data = [
            'nama'       => trim($this->request->getPost('nama')),
            'username'   => strtolower(trim($this->request->getPost('username'))),
            'password'   => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'peran'      => $this->request->getPost('peran'),
            'aktif'      => 1,
            'nip'        => $this->teks('nip'),
            'jabatan'    => $this->teks('jabatan'),
            'unit_kerja' => $this->teks('unit_kerja'),
            'no_hp'      => $this->teks('no_hp'),
            'email'      => $this->teks('email'),
            'foto'       => $pathFoto,
        ];

        if ($db->fieldExists('created_at', 'pengguna')) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }

        $db->table('pengguna')->insert($data);

        return redirect()->to('/admin/pengguna')->with('sukses', 'Pengguna berhasil ditambahkan.');
    }

    public function perbarui($id)
    {
        $id   = (int) $id;
        $item = $this->ambil($id);

        $rules = [
            'nama'       => 'required|max_length[100]',
            'username'   => "required|alpha_numeric|min_length[3]|max_length[50]|is_unique[pengguna.username,id,{$id}]",
            'password'   => 'permit_empty|min_length[8]|max_length[72]',
            'peran'      => 'required|in_list[' . $this->peranValid() . ']',
            'nip'        => "permit_empty|is_natural|min_length[8]|max_length[25]|is_unique[pengguna.nip,id,{$id}]",
            'jabatan'    => 'permit_empty|max_length[100]',
            'unit_kerja' => 'permit_empty|max_length[100]',
            'no_hp'      => 'permit_empty|max_length[20]',
            'email'      => 'permit_empty|valid_email|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        [$pathFoto, $galat] = $this->unggahFoto();

        if ($galat) {
            return redirect()->back()->withInput()->with('error', $galat);
        }

        // Akun sendiri tidak boleh diubah perannya, supaya admin tidak mengunci dirinya
        $peran = ($id === (int) session()->get('user_id'))
            ? $item['peran']
            : $this->request->getPost('peran');

        $data = [
            'nama'       => trim($this->request->getPost('nama')),
            'username'   => strtolower(trim($this->request->getPost('username'))),
            'peran'      => $peran,
            'nip'        => $this->teks('nip'),
            'jabatan'    => $this->teks('jabatan'),
            'unit_kerja' => $this->teks('unit_kerja'),
            'no_hp'      => $this->teks('no_hp'),
            'email'      => $this->teks('email'),
        ];

        $passwordBaru = (string) $this->request->getPost('password');
        if ($passwordBaru !== '') {
            $data['password'] = password_hash($passwordBaru, PASSWORD_DEFAULT);
        }

        // Foto: ganti dengan yang baru, atau hapus.
        $fotoLama  = $item['foto'] ?? null;
        $gantiFoto = false;

        if ($pathFoto !== null) {
            $data['foto'] = $pathFoto;
            $gantiFoto    = true;
        } elseif ($this->request->getPost('hapus_foto') === '1') {
            $data['foto'] = null;
            $gantiFoto    = true;
        }

        \Config\Database::connect()->table('pengguna')->where('id', $id)->update($data);

        if ($gantiFoto) {
            $this->hapusBerkasFoto($fotoLama);
        }

        return redirect()->to('/admin/pengguna')->with('sukses', 'Data pengguna diperbarui.');
    }

    public function status($id)
    {
        $id   = (int) $id;
        $item = $this->ambil($id);

        if ($id === (int) session()->get('user_id')) {
            return redirect()->to('/admin/pengguna')->with('error', 'Akun yang sedang dipakai tidak bisa dinonaktifkan.');
        }

        (new PenggunaModel())->update($id, ['aktif' => $item['aktif'] ? 0 : 1]);

        return redirect()->to('/admin/pengguna')->with('sukses', 'Status pengguna diubah.');
    }

    
    /** Apakah akun ini sudah punya riwayat berkas? Kalau ya, tidak boleh dihapus. */
    private function punyaRiwayat(int $id): bool
    {
        $db  = \Config\Database::connect();
        $cek = [
            'penugasan'        => ['pengguna_id'],
            'permohonan'       => ['dibuat_oleh', 'pengguna_id', 'user_id', 'created_by'],
            'perubahan_berkas' => ['pengguna_id', 'user_id', 'diubah_oleh'],
        ];

        foreach ($cek as $tabel => $kolomKolom) {
            if (! $db->tableExists($tabel)) {
                continue;
            }

            foreach ($kolomKolom as $kolom) {
                if ($db->fieldExists($kolom, $tabel) && $db->table($tabel)->where($kolom, $id)->countAllResults() > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    public function hapus($id)
    {
        $id    = (int) $id;
        $item  = $this->ambil($id);
        $balik = redirect()->to('/admin/pengguna');

        if ($id === (int) session()->get('user_id')) {
            return $balik->with('error', 'Akun yang sedang dipakai tidak bisa dihapus.');
        }

        if ($this->punyaRiwayat($id)) {
            return $balik->with('error', 'Akun ' . $item['nama'] . ' sudah punya riwayat berkas, jadi tidak bisa dihapus. Nonaktifkan saja.');
        }

        try {
            $db = \Config\Database::connect();

            if ($db->tableExists('pengingat')) {
                $db->table('pengingat')->where('pengguna_id', $id)->delete();
            }

            $db->table('pengguna')->where('id', $id)->delete();
        } catch (\Throwable $e) {
            return $balik->with('error', 'Akun tidak dapat dihapus karena masih terhubung dengan data lain. Nonaktifkan saja.');
        }

        // Hapus foto profilnya.
        if (! empty($item['foto']) && str_starts_with($item['foto'], 'uploads/foto/')) {
            $berkas = FCPATH . $item['foto'];

            if (is_file($berkas)) {
                @unlink($berkas);
            }
        }

        return $balik->with('sukses', 'Akun ' . $item['nama'] . ' dihapus.');
    }
}