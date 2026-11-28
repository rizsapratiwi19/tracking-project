<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KegiatanModel;

class Kegiatan extends BaseController
{
    // Nama yang dipakai filter menu Verifikator, jadi tidak boleh diubah
    private array $terkunci = ['Verifikasi', 'Validasi'];

    public function index()
    {
        return view('admin/kegiatan/index', [
            'judul'    => 'Kelola Kegiatan',
            'daftar'   => (new KegiatanModel())->orderBy('id')->findAll(),
            'terkunci' => $this->terkunci,
        ]);
    }

    public function tambah()
    {
        $nama = trim((string) $this->request->getPost('nama'));
        $balik = redirect()->to('/admin/kegiatan');

        if ($salah = $this->cekNama($nama, null)) {
            return $balik->with('error', $salah);
        }

        (new KegiatanModel())->insert(['nama' => $nama, 'aktif' => 1]);

        return $balik->with('sukses', 'Kegiatan ditambahkan.');
    }

    public function ubah($id)
    {
        $model = new KegiatanModel();
        $k     = $model->find((int) $id);
        $balik = redirect()->to('/admin/kegiatan');

        if (! $k) {
            return $balik->with('error', 'Kegiatan tidak ditemukan.');
        }

        if (in_array($k['nama'], $this->terkunci, true)) {
            return $balik->with('error', 'Kegiatan "' . $k['nama'] . '" tidak boleh diubah.');
        }

        $nama = trim((string) $this->request->getPost('nama'));

        if ($salah = $this->cekNama($nama, (int) $k['id'])) {
            return $balik->with('error', $salah);
        }

        $model->update($k['id'], ['nama' => $nama]);

        return $balik->with('sukses', 'Nama kegiatan diperbarui.');
    }

    public function status($id)
    {
        $model = new KegiatanModel();
        $k     = $model->find((int) $id);
        $balik = redirect()->to('/admin/kegiatan');

        if (! $k) {
            return $balik->with('error', 'Kegiatan tidak ditemukan.');
        }

        if (in_array($k['nama'], $this->terkunci, true)) {
            return $balik->with('error', 'Kegiatan "' . $k['nama'] . '" tidak boleh dinonaktifkan.');
        }

        $baru = $k['aktif'] ? 0 : 1;
        $model->update($k['id'], ['aktif' => $baru]);

        return $balik->with('sukses', 'Kegiatan ' . ($baru ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    private function cekNama(string $nama, ?int $kecuali): ?string
    {
        if ($nama === '' || mb_strlen($nama) > 150) {
            return 'Nama kegiatan wajib diisi (maksimal 150 karakter).';
        }

        $q = (new KegiatanModel())->where('nama', $nama);

        if ($kecuali) {
            $q->where('id !=', $kecuali);
        }

        return $q->countAllResults() > 0 ? 'Nama kegiatan itu sudah ada.' : null;
    }
}