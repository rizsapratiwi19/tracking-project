<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\TemplateBA;

class FormatBa extends BaseController
{
    private const INDEX = 'admin/format-ba';

    public function index()
    {
        $daftar = db_connect()->table('jenis_izin j')
            ->select('j.id, j.nama, f.id AS format_id, f.judul, f.isi')
            ->join('format_ba f', 'f.jenis_izin_id = j.id', 'left')
            ->orderBy('j.nama', 'ASC')
            ->get()->getResultArray();

        foreach ($daftar as &$d) {
            $d['lengkap']      = trim((string) ($d['isi'] ?? '')) !== '';
            $d['jumlah_isian'] = $d['lengkap'] ? count(TemplateBA::bidang((string) $d['isi'])) : 0;
        }
        unset($d);

        return view('admin/format_ba/index', ['daftar' => $daftar]);
    }

    public function ubah(int $jenisId)
    {
        $db    = db_connect();
        $jenis = $db->table('jenis_izin')->where('id', $jenisId)->get()->getRowArray();

        if (! $jenis) {
            return redirect()->to(site_url(self::INDEX))->with('error', 'Jenis izin tidak ditemukan.');
        }

        $format = $db->table('format_ba')->where('jenis_izin_id', $jenisId)->get()->getRowArray();

        $lain = $db->table('format_ba f')
            ->select('f.jenis_izin_id, j.nama')
            ->join('jenis_izin j', 'j.id = f.jenis_izin_id')
            ->where('f.jenis_izin_id !=', $jenisId)
            ->where('f.isi IS NOT NULL', null, false)
            ->where('f.isi !=', '')
            ->orderBy('j.nama', 'ASC')
            ->get()->getResultArray();

        return view('admin/format_ba/form', [
            'jenis'  => $jenis,
            'format' => $format,
            'lain'   => $lain,
        ]);
    }

    public function simpan(int $jenisId)
    {
        $db = db_connect();

        if ($db->table('jenis_izin')->where('id', $jenisId)->countAllResults() === 0) {
            return redirect()->to(site_url(self::INDEX))->with('error', 'Jenis izin tidak ditemukan.');
        }

        $balik = redirect()->to(site_url(self::INDEX . '/' . $jenisId));

        $aturan = [
            'judul'          => ['label' => 'Judul berita acara', 'rules' => 'required|max_length[150]'],
            'isi'            => ['label' => 'Isi berita acara', 'rules' => 'required'],
            'template_nomor' => ['label' => 'Template nomor', 'rules' => 'permit_empty|max_length[150]'],
            'blok_tanggal'   => ['label' => 'Tempat, tanggal, dan pembuat', 'rules' => 'permit_empty'],
        ];

        if (! $this->validate($aturan)) {
            return $balik->withInput()->with('error', implode(' ', array_values($this->validator->getErrors())));
        }

        $req = $this->request;

        $data = [
            'judul'          => trim((string) $req->getPost('judul')),
            'isi'            => trim(str_replace("\r\n", "\n", (string) $req->getPost('isi'))),
            'template_nomor' => trim((string) $req->getPost('template_nomor')) ?: null,
            'blok_tanggal'   => trim(str_replace("\r\n", "\n", (string) $req->getPost('blok_tanggal'))) ?: null,
            'tampil_nip'     => $req->getPost('tampil_nip') ? 1 : 0,
        ];

        if (! $this->simpanFormat($jenisId, $data)) {
            return $balik->withInput()->with('error', 'Format gagal disimpan. Coba lagi.');
        }

        return $balik->with('sukses', 'Format berita acara disimpan.');
    }

    public function salin(int $jenisId)
    {
        $db     = db_connect();
        $balik  = redirect()->to(site_url(self::INDEX . '/' . $jenisId));
        $sumber = $db->table('format_ba')->where('jenis_izin_id', (int) $this->request->getPost('sumber'))->get()->getRowArray();

        if (! $sumber || (int) $sumber['jenis_izin_id'] === $jenisId || trim((string) ($sumber['isi'] ?? '')) === '') {
            return $balik->with('error', 'Pilih jenis izin sumber yang sudah punya format.');
        }

        $data = [
            'judul'          => $sumber['judul'],
            'isi'            => $sumber['isi'],
            'template_nomor' => $sumber['template_nomor'],
            'blok_tanggal'   => $sumber['blok_tanggal'],
            'tampil_nip'     => (int) $sumber['tampil_nip'],
        ];

        if (! $this->simpanFormat($jenisId, $data)) {
            return $balik->with('error', 'Format gagal disalin. Coba lagi.');
        }

        return $balik->with('sukses', 'Format disalin. Sesuaikan isinya lalu simpan bila ada yang berbeda.');
    }

    public function hapus(int $jenisId)
    {
        $db     = db_connect();
        $format = $db->table('format_ba')->where('jenis_izin_id', $jenisId)->get()->getRowArray();

        if ($format) {
            $db->transStart();

            if ($db->tableExists('format_ba_baris')) {
                $db->table('format_ba_baris')->where('format_id', $format['id'])->delete();
            }

            $db->table('format_ba')->where('id', $format['id'])->delete();
            $db->transComplete();
        }

        return redirect()->to(site_url(self::INDEX))->with('sukses', 'Format berita acara dihapus.');
    }

    private function simpanFormat(int $jenisId, array $data): bool
    {
        $db  = db_connect();
        $skr = date('Y-m-d H:i:s');
        $ada = $db->table('format_ba')->where('jenis_izin_id', $jenisId)->get()->getRowArray();

        $db->transStart();

        if ($ada) {
            $db->table('format_ba')->where('id', $ada['id'])->update($data + ['updated_at' => $skr]);
        } else {
            $db->table('format_ba')->insert($data + ['jenis_izin_id' => $jenisId, 'created_at' => $skr, 'updated_at' => $skr]);
        }

        $db->transComplete();

        return $db->transStatus() !== false;
    }
}