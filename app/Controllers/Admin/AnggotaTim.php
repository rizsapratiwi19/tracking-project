<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class AnggotaTim extends BaseController
{
    private const KEDUDUKAN = [
        'Ketua', 'Sekretaris', 'Koordinator Tim', 'Koordinator Teknis', 'Tim Teknis', 'Pendamping Tim',
    ];

    public function index()
    {
        $anggota = db_connect()->table('anggota_tim')
            ->orderBy('aktif', 'DESC')->orderBy('nama', 'ASC')
            ->get()->getResultArray();

        return view('admin/anggota_tim/index', ['anggota' => $anggota]);
    }

    public function tambah()
    {
        return view('admin/anggota_tim/form', ['item' => null, 'kedudukan' => self::KEDUDUKAN]);
    }

    public function simpan()
    {
        return $this->proses(null);
    }

    public function ubah(int $id)
    {
        $item = $this->cari($id);

        if (! $item) {
            return redirect()->to(site_url('admin/anggota-tim'))->with('error', 'Anggota tidak ditemukan.');
        }

        return view('admin/anggota_tim/form', ['item' => $item, 'kedudukan' => self::KEDUDUKAN]);
    }

    public function perbarui(int $id)
    {
        if (! $this->cari($id)) {
            return redirect()->to(site_url('admin/anggota-tim'))->with('error', 'Anggota tidak ditemukan.');
        }

        return $this->proses($id);
    }

    public function status(int $id)
    {
        $item = $this->cari($id);

        if (! $item) {
            return redirect()->to(site_url('admin/anggota-tim'))->with('error', 'Anggota tidak ditemukan.');
        }

        $baru = (int) $item['aktif'] === 1 ? 0 : 1;
        db_connect()->table('anggota_tim')->where('id', $id)->update(['aktif' => $baru, 'updated_at' => date('Y-m-d H:i:s')]);

        return redirect()->to(site_url('admin/anggota-tim'))
            ->with('sukses', $item['nama'] . ($baru ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    public function hapus(int $id)
    {
        $db   = db_connect();
        $item = $this->cari($id);
        $balik = redirect()->to(site_url('admin/anggota-tim'));

        if (! $item) {
            return $balik->with('error', 'Anggota tidak ditemukan.');
        }

        // Nanti, setelah tabel surat tugas ada, anggota yang pernah dipakai tidak boleh dihapus.
        if ($db->tableExists('surat_tugas_anggota')
            && $db->table('surat_tugas_anggota')->where('anggota_id', $id)->countAllResults() > 0) {
            return $balik->with('error', $item['nama'] . ' sudah tercatat di surat tugas, jadi tidak dapat dihapus. Nonaktifkan saja.');
        }

        $db->table('anggota_tim')->where('id', $id)->delete();

        return $balik->with('sukses', $item['nama'] . ' dihapus dari daftar.');
    }

    private function cari(int $id): ?array
    {
        return db_connect()->table('anggota_tim')->where('id', $id)->get()->getRowArray() ?: null;
    }

    private function proses(?int $id)
    {
        $aturan = [
            'nama'      => ['label' => 'Nama', 'rules' => 'required|max_length[150]'],
            'nip'       => ['label' => 'NIP', 'rules' => 'required|max_length[30]|regex_match[/^[0-9 ]+$/]'],
            'jabatan'   => ['label' => 'Instansi/jabatan', 'rules' => 'required|max_length[255]'],
            'kedudukan' => ['label' => 'Kedudukan', 'rules' => 'required|in_list[' . implode(',', self::KEDUDUKAN) . ']'],
        ];

        $balik = $id === null
            ? redirect()->to(site_url('admin/anggota-tim/tambah'))
            : redirect()->to(site_url('admin/anggota-tim/ubah/' . $id));

        if (! $this->validate($aturan)) {
            return $balik->withInput()->with('error', implode(' ', array_values($this->validator->getErrors())));
        }

        $nip = trim(preg_replace('/\s+/', ' ', (string) $this->request->getPost('nip')));
        $db  = db_connect();

        $kembar = $db->table('anggota_tim')->where('nip', $nip);

        if ($id !== null) {
            $kembar->where('id !=', $id);
        }

        if ($kembar->countAllResults() > 0) {
            return $balik->withInput()->with('error', 'NIP tersebut sudah terdaftar di daftar anggota.');
        }

        $data = [
            'nama'              => trim((string) $this->request->getPost('nama')),
            'nip'               => $nip,
            'jabatan'           => trim((string) $this->request->getPost('jabatan')),
            'kedudukan_default' => (string) $this->request->getPost('kedudukan'),
            'updated_at'        => date('Y-m-d H:i:s'),
        ];

        if ($id === null) {
            $data['aktif']      = 1;
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('anggota_tim')->insert($data);
            $pesan = 'Anggota ' . $data['nama'] . ' ditambahkan.';
        } else {
            $db->table('anggota_tim')->where('id', $id)->update($data);
            $pesan = 'Data ' . $data['nama'] . ' diperbarui.';
        }

        return redirect()->to(site_url('admin/anggota-tim'))->with('sukses', $pesan);
    }
}