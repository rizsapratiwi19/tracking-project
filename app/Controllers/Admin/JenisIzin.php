<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\JenisIzinModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class JenisIzin extends BaseController
{
    private function model(): JenisIzinModel
    {
        return new JenisIzinModel();
    }

    // Jenis izin yang sudah punya berkas tidak boleh dihapus (nanti, setelah tabel permohonan ada)
    private function sudahDipakai(int $id): bool
    {
        $db = \Config\Database::connect();

        if (! $db->tableExists('permohonan')) {
            return false;
        }

        return $db->table('permohonan')->where('jenis_izin_id', $id)->countAllResults() > 0;
    }

    private function ambil(int $id): array
    {
        $item = $this->model()->find($id);

        if (! $item) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $item;
    }

    public function index()
    {
        return view('admin/jenis_izin/index', [
            'judul'  => 'Jenis Izin',
            'daftar' => $this->model()->orderBy('urutan')->findAll(),
        ]);
    }

    public function tambah()
    {
        return view('admin/jenis_izin/form', [
            'judul' => 'Tambah Jenis Izin',
            'item'  => null,
            'aksi'  => site_url('admin/jenis-izin/simpan'),
        ]);
    }

    public function simpan()
    {
        $rules = [
            'nama'   => 'required|max_length[100]|is_unique[jenis_izin.nama]',
            'kode'   => 'required|max_length[20]',
            'urutan' => 'permit_empty|integer',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model()->insert([
            'nama'             => trim($this->request->getPost('nama')),
            'kode'             => strtoupper(trim($this->request->getPost('kode'))),
            'urutan'           => (int) $this->request->getPost('urutan'),
            'punya_pencabutan' => $this->request->getPost('punya_pencabutan') ? 1 : 0,
            'aktif'            => 1,
        ]);

        return redirect()->to('/admin/jenis-izin')->with('sukses', 'Jenis izin berhasil ditambahkan.');
    }

    public function ubah($id)
    {
        return view('admin/jenis_izin/form', [
            'judul' => 'Ubah Jenis Izin',
            'item'  => $this->ambil((int) $id),
            'aksi'  => site_url('admin/jenis-izin/perbarui/' . (int) $id),
        ]);
    }

    public function perbarui($id)
    {
        $id = (int) $id;
        $this->ambil($id);

        $rules = [
            'nama'   => "required|max_length[100]|is_unique[jenis_izin.nama,id,{$id}]",
            'kode'   => 'required|max_length[20]',
            'urutan' => 'permit_empty|integer',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model()->update($id, [
            'nama'             => trim($this->request->getPost('nama')),
            'kode'             => strtoupper(trim($this->request->getPost('kode'))),
            'urutan'           => (int) $this->request->getPost('urutan'),
            'punya_pencabutan' => $this->request->getPost('punya_pencabutan') ? 1 : 0,
        ]);

        return redirect()->to('/admin/jenis-izin')->with('sukses', 'Jenis izin berhasil diperbarui.');
    }

    public function status($id)
    {
        $id   = (int) $id;
        $item = $this->ambil($id);

        $this->model()->update($id, ['aktif' => $item['aktif'] ? 0 : 1]);

        return redirect()->to('/admin/jenis-izin')->with('sukses', 'Status jenis izin diubah.');
    }

    public function hapus($id)
    {
        $id    = (int) $id;
        $db    = \Config\Database::connect();
        $balik = redirect()->to('/admin/jenis-izin');

        $jenis = $db->table('jenis_izin')->where('id', $id)->get()->getRowArray();

        if (! $jenis) {
            return $balik->with('error', 'Jenis izin tidak ditemukan.');
        }

        // Sudah dipakai berkas? Jangan dihapus, nonaktifkan saja.
        if ($db->tableExists('permohonan')) {
            $jumlahBerkas = $db->table('permohonan')->where('jenis_izin_id', $id)->countAllResults();

            if ($jumlahBerkas > 0) {
                return $balik->with('error', 'Jenis izin "' . $jenis['nama'] . '" sudah dipakai ' . $jumlahBerkas . ' berkas, jadi tidak bisa dihapus. Nonaktifkan saja.');
            }
        }

        // Masih punya Format Register?
        if ($db->tableExists('kategori_register')) {
            $jumlahFormat = $db->table('kategori_register')->where('jenis_izin_id', $id)->countAllResults();

            if ($jumlahFormat > 0) {
                return $balik->with('error', 'Jenis izin "' . $jenis['nama'] . '" masih punya ' . $jumlahFormat . ' Format Register. Hapus format registernya dulu, atau nonaktifkan jenis izin ini.');
            }
        }

        try {
            $db->transStart();

            // Tahapan alur adalah pengaturan milik jenis izin ini, ikut dihapus.
            if ($db->tableExists('tahapan_alur')) {
                $db->table('tahapan_alur')->where('jenis_izin_id', $id)->delete();
            }

            $db->table('jenis_izin')->where('id', $id)->delete();
            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menghapus jenis izin.');
            }
        } catch (\Throwable $e) {
            // Ambil nama tabel yang menghalangi dari pesan error MySQL.
            $tabel = null;

            if (preg_match('/`[^`]+`\.`([^`]+)`, CONSTRAINT/', $e->getMessage(), $m)) {
                $tabel = $m[1];
            }

            return $balik->with('error', 'Jenis izin tidak dapat dihapus karena masih terhubung dengan data lain'
                . ($tabel ? ' (tabel ' . $tabel . ')' : '') . '. Nonaktifkan saja.');
        }

        return $balik->with('sukses', 'Jenis izin "' . $jenis['nama'] . '" dihapus.');
    }
}