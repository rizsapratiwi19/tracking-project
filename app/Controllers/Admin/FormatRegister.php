<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Alur;
use App\Models\JenisIzinModel;
use App\Models\KategoriRegisterModel;
use App\Models\KolomRegisterModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class FormatRegister extends BaseController
{
    private array $tipe = [
        'teks'         => 'Teks pendek',
        'teks_panjang' => 'Teks panjang',
        'angka'        => 'Angka',
        'tanggal'      => 'Tanggal',
        'pilihan'      => 'Pilihan',
        'nomor_tanggal' => 'Nomor dan tanggal terbit',
    ];

    // Isian standar yang sudah dipakai form register dan kartu kendali
    private array $standar = [
        'uraian_permohonan' => ['label' => 'Uraian permohonan',   'tipe' => 'teks_panjang'],
        'nama_pemohon'      => ['label' => 'Nama pemohon',        'tipe' => 'teks'],
        'nama_kuasa'        => ['label' => 'Kuasa pemohon',       'tipe' => 'teks'],
        'lokasi'            => ['label' => 'Lokasi yang dimohon', 'tipe' => 'teks_panjang'],
        'no_hp'             => ['label' => 'No HP',               'tipe' => 'teks'],
        'kelengkapan'       => ['label' => 'Kelengkapan berkas',  'tipe' => 'pilihan'],
    ];

    private function ambilKategori(int $id): array
    {
        $k = (new KategoriRegisterModel())
            ->select('kategori_register.*, jenis_izin.nama AS nama_jenis')
            ->join('jenis_izin', 'jenis_izin.id = kategori_register.jenis_izin_id')
            ->where('kategori_register.id', $id)
            ->first();

        if (! $k) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $k;
    }

    private function ambilKolom(int $id): array
    {
        $k = (new KolomRegisterModel())->find($id);

        if (! $k) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $k;
    }

    private function rapikanPilihan(string $teks): string
    {
        $baris = array_filter(array_map('trim', preg_split('/\R/', $teks)), fn ($b) => $b !== '');

        return implode("\n", array_unique($baris));
    }

    private function buatKunci(string $label, int $kategoriId): string
    {
        $dasar = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($label)), '_');
        $dasar = $dasar === '' ? 'kolom' : substr($dasar, 0, 40);

        if (isset($this->standar[$dasar])) {
            $dasar .= '_2';
        }

        $kunci = $dasar;
        $i     = 2;

        while ((new KolomRegisterModel())->where('kategori_id', $kategoriId)->where('kunci', $kunci)->countAllResults() > 0) {
            $kunci = $dasar . '_' . $i++;
        }

        return $kunci;
    }

    private function alamatDaftar(array $kategori): string
    {
        return '/admin/format-register?jenis=' . $kategori['jenis_izin_id'] . '&proses=' . $kategori['jenis_proses'];
    }

    // ---------- Kategori ----------

    public function index()
    {
        $daftarJenis = (new JenisIzinModel())->orderBy('urutan')->findAll();

        if (empty($daftarJenis)) {
            return view('admin/format_register/index', ['judul' => 'Format Register', 'daftarJenis' => []]);
        }

        $idJenis = (int) $this->request->getGet('jenis');
        $jenis   = $daftarJenis[0];
        foreach ($daftarJenis as $j) {
            if ((int) $j['id'] === $idJenis) {
                $jenis = $j;
            }
        }

        $proses = ($this->request->getGet('proses') === 'pencabutan' && $jenis['punya_pencabutan'])
            ? 'pencabutan'
            : 'permohonan';

        $kategori = (new KategoriRegisterModel())
            ->select(
                "kategori_register.*,
                 (SELECT COUNT(*) FROM kolom_register WHERE kolom_register.kategori_id = kategori_register.id AND kolom_register.aktif = 1) AS jumlah_kolom,
                 (SELECT COUNT(*) FROM permohonan WHERE permohonan.kategori_id = kategori_register.id) AS jumlah_berkas",
                false
            )
            ->where('kategori_register.jenis_izin_id', $jenis['id'])
            ->where('kategori_register.jenis_proses', $proses)
            ->orderBy('kategori_register.urutan')
            ->orderBy('kategori_register.nama')
            ->findAll();

        return view('admin/format_register/index', [
            'judul'       => 'Format Register',
            'daftarJenis' => $daftarJenis,
            'jenis'       => $jenis,
            'proses'      => $proses,
            'kategori'    => $kategori,
        ]);
    }

    public function kategoriTambah()
    {
        $jenis = (new JenisIzinModel())->find((int) $this->request->getGet('jenis'));

        if (! $jenis) {
            return redirect()->to('/admin/format-register');
        }

        $proses = ($this->request->getGet('proses') === 'pencabutan' && $jenis['punya_pencabutan'])
            ? 'pencabutan'
            : 'permohonan';

        return view('admin/format_register/kategori_form', [
            'judul'  => 'Tambah Kategori',
            'item'   => null,
            'jenis'  => $jenis,
            'proses' => $proses,
            'aksi'   => site_url('admin/format-register/kategori/simpan'),
        ]);
    }

    public function kategoriSimpan()
    {
        $jenis = (new JenisIzinModel())->find((int) $this->request->getPost('jenis_izin_id'));

        if (! $jenis) {
            return redirect()->to('/admin/format-register')->with('error', 'Jenis izin tidak valid.');
        }

        $proses = ($this->request->getPost('jenis_proses') === 'pencabutan' && $jenis['punya_pencabutan'])
            ? 'pencabutan'
            : 'permohonan';

        $rules = [
            'nama'   => 'required|max_length[150]',
            'urutan' => 'permit_empty|integer',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $nama = trim($this->request->getPost('nama'));

        $ada = (new KategoriRegisterModel())
            ->where('jenis_izin_id', $jenis['id'])
            ->where('jenis_proses', $proses)
            ->where('nama', $nama)
            ->countAllResults() > 0;

        if ($ada) {
            return redirect()->back()->withInput()->with('error', 'Kategori dengan nama itu sudah ada.');
        }

        (new KategoriRegisterModel())->insert([
            'jenis_izin_id' => $jenis['id'],
            'jenis_proses'  => $proses,
            'nama'          => $nama,
            'urutan'        => (int) $this->request->getPost('urutan'),
            'aktif'         => 1,
        ]);

        return redirect()
            ->to('/admin/format-register?jenis=' . $jenis['id'] . '&proses=' . $proses)
            ->with('sukses', 'Kategori ditambahkan.');
    }

    public function kategoriUbah($id)
    {
        $item = $this->ambilKategori((int) $id);

        return view('admin/format_register/kategori_form', [
            'judul'  => 'Ubah Kategori',
            'item'   => $item,
            'jenis'  => ['id' => $item['jenis_izin_id'], 'nama' => $item['nama_jenis']],
            'proses' => $item['jenis_proses'],
            'aksi'   => site_url('admin/format-register/kategori/perbarui/' . $item['id']),
        ]);
    }

    public function kategoriPerbarui($id)
    {
        $item = $this->ambilKategori((int) $id);

        $rules = [
            'nama'   => 'required|max_length[150]',
            'urutan' => 'permit_empty|integer',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $nama = trim($this->request->getPost('nama'));

        $kembar = (new KategoriRegisterModel())
            ->where('jenis_izin_id', $item['jenis_izin_id'])
            ->where('jenis_proses', $item['jenis_proses'])
            ->where('nama', $nama)
            ->where('id !=', $item['id'])
            ->countAllResults() > 0;

        if ($kembar) {
            return redirect()->back()->withInput()->with('error', 'Kategori dengan nama itu sudah ada.');
        }

        (new KategoriRegisterModel())->update($item['id'], [
            'nama'   => $nama,
            'urutan' => (int) $this->request->getPost('urutan'),
        ]);

        return redirect()->to($this->alamatDaftar($item))->with('sukses', 'Kategori diperbarui.');
    }

    public function kategoriStatus($id)
    {
        $item = $this->ambilKategori((int) $id);

        (new KategoriRegisterModel())->update($item['id'], ['aktif' => $item['aktif'] ? 0 : 1]);

        return redirect()->to($this->alamatDaftar($item))->with('sukses', 'Status kategori diubah.');
    }

    // ---------- Kolom ----------

    public function kolom($id)
    {
        $kategori = $this->ambilKategori((int) $id);

        $kolom = (new KolomRegisterModel())
            ->where('kategori_id', $kategori['id'])
            ->orderBy('urutan')
            ->orderBy('id')
            ->findAll();

        return view('admin/format_register/kolom', [
            'judul'    => 'Kolom Format Register',
            'kategori' => $kategori,
            'kolom'    => $kolom,
            'tipe'     => $this->tipe,
            'peran'    => Alur::PERAN,
        ]);
    }

    public function kolomTambah($kategoriId)
    {
        $kategori = $this->ambilKategori((int) $kategoriId);

        $dipakai = array_column(
            (new KolomRegisterModel())->select('kunci')->where('kategori_id', $kategori['id'])->findAll(),
            'kunci'
        );

        return view('admin/format_register/kolom_form', [
            'judul'    => 'Tambah Kolom',
            'kategori' => $kategori,
            'item'     => null,
            'aksi'     => site_url('admin/format-register/kategori/' . $kategori['id'] . '/kolom/simpan'),
            'tipe'     => $this->tipe,
            'standar'  => array_diff_key($this->standar, array_flip($dipakai)),
            'peran'    => Alur::PERAN,
            'kegiatan' => Alur::kegiatanAktif(),
        ]);
    }

    public function kolomSimpan($kategoriId)
    {
        $kategori = $this->ambilKategori((int) $kategoriId);

        $rules = [
            'label'               => 'required|max_length[100]',
            'tipe'                => 'required|in_list[' . implode(',', array_keys($this->tipe)) . ']',
            'urutan'              => 'permit_empty|integer',
            'diisi_pada_kegiatan' => 'permit_empty|max_length[150]',
            'kelompok_rekap'      => 'permit_empty|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $label    = trim($this->request->getPost('label'));
        $tipe     = (string) $this->request->getPost('tipe');
        $standarK = (string) $this->request->getPost('isian_standar');
        $peran    = (string) $this->request->getPost('diisi_oleh_peran');

        if ($peran !== '' && ! isset(Alur::PERAN[$peran])) {
            return redirect()->back()->withInput()->with('error', 'Peran tidak valid.');
        }

        if ($standarK !== '') {
            if (! isset($this->standar[$standarK])) {
                return redirect()->back()->withInput()->with('error', 'Isian standar tidak valid.');
            }

            $sudah = (new KolomRegisterModel())
                ->where('kategori_id', $kategori['id'])
                ->where('kunci', $standarK)
                ->countAllResults() > 0;

            if ($sudah) {
                return redirect()->back()->withInput()->with('error', 'Isian standar itu sudah dipakai di kategori ini.');
            }

            $tipe  = $this->standar[$standarK]['tipe'];
            $kunci = $standarK;
        } else {
            $kunci = $this->buatKunci($label, (int) $kategori['id']);
        }

        $pilihan = $this->rapikanPilihan((string) $this->request->getPost('pilihan'));

        if ($tipe === 'pilihan' && $pilihan === '') {
            return redirect()->back()->withInput()->with('error', 'Isi daftar pilihan, satu pilihan per baris.');
        }

        (new KolomRegisterModel())->insert([
            'kategori_id'         => $kategori['id'],
            'kunci'               => $kunci,
            'label'               => $label,
            'tipe'                => $tipe,
            'pilihan'             => $tipe === 'pilihan' ? $pilihan : null,
            'wajib'               => $this->request->getPost('wajib') ? 1 : 0,
            'tampil_rekap'        => $this->request->getPost('tampil_rekap') ? 1 : 0,
            'kelompok_rekap'      => trim((string) $this->request->getPost('kelompok_rekap')) ?: null,
            'urutan'              => (int) $this->request->getPost('urutan'),
            'diisi_oleh_peran'    => $peran !== '' ? $peran : null,
            'diisi_pada_kegiatan' => trim((string) $this->request->getPost('diisi_pada_kegiatan')) ?: null,
            'aktif'               => 1,
        ]);

        return redirect()->to('/admin/format-register/kategori/' . $kategori['id'])->with('sukses', 'Kolom ditambahkan.');
    }

    public function kolomUbah($id)
    {
        $item = $this->ambilKolom((int) $id);

        return view('admin/format_register/kolom_form', [
            'judul'    => 'Ubah Kolom',
            'kategori' => $this->ambilKategori((int) $item['kategori_id']),
            'item'     => $item,
            'aksi'     => site_url('admin/format-register/kolom/perbarui/' . $item['id']),
            'tipe'     => $this->tipe,
            'standar'  => [],
            'peran'    => Alur::PERAN,
            'kegiatan' => Alur::kegiatanAktif(),
        ]);
    }

    public function kolomPerbarui($id)
    {
        $item = $this->ambilKolom((int) $id);

        $rules = [
            'label'               => 'required|max_length[100]',
            'urutan'              => 'permit_empty|integer',
            'diisi_pada_kegiatan' => 'permit_empty|max_length[150]',
            'kelompok_rekap'      => 'permit_empty|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $peran = (string) $this->request->getPost('diisi_oleh_peran');

        if ($peran !== '' && ! isset(Alur::PERAN[$peran])) {
            return redirect()->back()->withInput()->with('error', 'Peran tidak valid.');
        }

        $pilihan = $this->rapikanPilihan((string) $this->request->getPost('pilihan'));

        // Jenis isian dan kunci tidak diubah setelah dibuat, supaya data lama tetap terbaca
        if ($item['tipe'] === 'pilihan' && $pilihan === '') {
            return redirect()->back()->withInput()->with('error', 'Daftar pilihan tidak boleh kosong.');
        }

        (new KolomRegisterModel())->update($item['id'], [
            'label'               => trim($this->request->getPost('label')),
            'pilihan'             => $item['tipe'] === 'pilihan' ? $pilihan : null,
            'wajib'               => $this->request->getPost('wajib') ? 1 : 0,
            'tampil_rekap'        => $this->request->getPost('tampil_rekap') ? 1 : 0,
            'kelompok_rekap'      => trim((string) $this->request->getPost('kelompok_rekap')) ?: null,
            'urutan'              => (int) $this->request->getPost('urutan'),
            'diisi_oleh_peran'    => $peran !== '' ? $peran : null,
            'diisi_pada_kegiatan' => trim((string) $this->request->getPost('diisi_pada_kegiatan')) ?: null,
        ]);

        return redirect()->to('/admin/format-register/kategori/' . $item['kategori_id'])->with('sukses', 'Kolom diperbarui.');
    }

    public function kolomStatus($id)
    {
        $item = $this->ambilKolom((int) $id);

        (new KolomRegisterModel())->update($item['id'], ['aktif' => $item['aktif'] ? 0 : 1]);

        return redirect()->to('/admin/format-register/kategori/' . $item['kategori_id'])->with('sukses', 'Status kolom diubah.');
    }
}