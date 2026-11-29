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

    public function kategoriHapus($id)
    {
        $item  = $this->ambilKategori((int) $id);
        $balik = redirect()->to($this->alamatDaftar($item));
        $db    = \Config\Database::connect();

        $jumlahBerkas = $db->table('permohonan')->where('kategori_id', $item['id'])->countAllResults();

        if ($jumlahBerkas > 0) {
            return $balik->with('error', 'Kategori "' . $item['nama'] . '" sudah dipakai ' . $jumlahBerkas . ' berkas, jadi tidak bisa dihapus. Nonaktifkan saja.');
        }

        try {
            $db->transStart();
            $db->table('kolom_register')->where('kategori_id', $item['id'])->delete();
            $db->table('kategori_register')->where('id', $item['id'])->delete();
            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menghapus kategori.');
            }
        } catch (\Throwable $e) {
            return $balik->with('error', 'Kategori tidak dapat dihapus karena masih terhubung dengan data lain. Nonaktifkan saja.');
        }

        return $balik->with('sukses', 'Kategori "' . $item['nama'] . '" dihapus.');
    }

    // =====================================================================
    //  EDITOR KOLOM ALA EXCEL (balasan JSON, dipanggil tanpa pindah halaman)
    // =====================================================================

    public function editor(int $id)
    {
        $db = db_connect();

        $kategori = $db->table('kategori_register')->where('id', $id)->get()->getRowArray();

        if (! $kategori) {
            return redirect()->to(site_url('admin/format-register'))->with('error', 'Kategori tidak ditemukan.');
        }

        $kolom = $db->table('kolom_register')
            ->where('kategori_id', $id)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        return view('admin/format_register/editor', [
            'kategori' => $kategori,
            'kolom'    => $kolom,
        ]);
    }

    private function balasJson(bool $ok, string $pesan = '', array $data = [])
    {
        return $this->response->setJSON(['ok' => $ok, 'pesan' => $pesan, 'data' => $data]);
    }

    private function ambilKolomRegister(int $id): ?array
    {
        return db_connect()->table('kolom_register')->where('id', $id)->get()->getRowArray() ?: null;
    }

    public function ajaxTambah()
    {
        $db         = db_connect();
        $kategoriId = (int) $this->request->getPost('kategori_id');
        $label      = trim((string) $this->request->getPost('label'));
        $tipe       = (string) ($this->request->getPost('tipe') ?: 'teks');

        $tipeBoleh = ['teks', 'teks_panjang', 'angka', 'tanggal', 'nomor_tanggal'];

        if (! in_array($tipe, $tipeBoleh, true)) {
            return $this->balasJson(false, 'Jenis isian tidak dikenal.');
        }

        if ($label === '' || mb_strlen($label) > 100) {
            return $this->balasJson(false, 'Nama kolom wajib diisi (maksimal 100 karakter).');
        }

        if (! $db->table('kategori_register')->where('id', $kategoriId)->countAllResults()) {
            return $this->balasJson(false, 'Kategori tidak ditemukan.');
        }

        // Kunci dibuat otomatis dari nama kolom, dijaga tetap unik di kategori ini.
        $dasar = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($label)), '_');
        $dasar = $dasar === '' ? 'kolom' : substr($dasar, 0, 40);
        $kunci = $dasar;
        $n     = 2;

        while ($db->table('kolom_register')->where('kategori_id', $kategoriId)->where('kunci', $kunci)->countAllResults() > 0) {
            $kunci = $dasar . '_' . $n++;
        }

        $maks = $db->table('kolom_register')->selectMax('urutan')
            ->where('kategori_id', $kategoriId)->get()->getRowArray();
        $urutan = (int) ($maks['urutan'] ?? 0) + 1;

        $baris = [
            'kategori_id'         => $kategoriId,
            'kunci'               => $kunci,
            'label'               => $label,
            'tipe'                => $tipe,
            'pilihan'             => null,
            'wajib'               => 0,
            'tampil_rekap'        => 1,
            'kelompok_rekap'      => null,
            'urutan'              => $urutan,
            'diisi_oleh_peran'    => 'front_office',
            'diisi_pada_kegiatan' => null,
            'aktif'               => 1,
        ];

        if ($db->fieldExists('created_at', 'kolom_register')) {
            $baris['created_at'] = date('Y-m-d H:i:s');
        }

        try {
            $db->table('kolom_register')->insert($baris);
        } catch (\Throwable $e) {
            return $this->balasJson(false, 'Gagal menambah kolom: ' . $e->getMessage());
        }

        return $this->balasJson(true, 'Kolom ditambahkan.', [
            'id'     => (int) $db->insertID(),
            'kunci'  => $kunci,
            'label'  => $label,
            'tipe'   => $tipe,
            'urutan' => $urutan,
        ]);
    }

    public function ajaxNama()
    {
        $id    = (int) $this->request->getPost('id');
        $label = trim((string) $this->request->getPost('label'));

        if (! $this->ambilKolomRegister($id)) {
            return $this->balasJson(false, 'Kolom tidak ditemukan.');
        }

        if ($label === '' || mb_strlen($label) > 100) {
            return $this->balasJson(false, 'Nama kolom wajib diisi (maksimal 100 karakter).');
        }

        db_connect()->table('kolom_register')->where('id', $id)->update(['label' => $label]);

        return $this->balasJson(true, 'Nama kolom diperbarui.', ['label' => $label]);
    }

    public function ajaxGeser()
    {
        $db   = db_connect();
        $id   = (int) $this->request->getPost('id');
        $arah = (string) $this->request->getPost('arah');
        $kol  = $this->ambilKolomRegister($id);

        if (! $kol || ! in_array($arah, ['kiri', 'kanan'], true)) {
            return $this->balasJson(false, 'Permintaan tidak valid.');
        }

        $semua = $db->table('kolom_register')->select('id')
            ->where('kategori_id', $kol['kategori_id'])
            ->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $ids    = array_map('intval', array_column($semua, 'id'));
        $posisi = array_search($id, $ids, true);
        $tujuan = $arah === 'kiri' ? $posisi - 1 : $posisi + 1;

        if ($posisi === false || $tujuan < 0 || $tujuan >= count($ids)) {
            return $this->balasJson(true, 'Sudah di ujung.');
        }

        [$ids[$posisi], $ids[$tujuan]] = [$ids[$tujuan], $ids[$posisi]];

        $db->transStart();
        foreach ($ids as $i => $kid) {
            $db->table('kolom_register')->where('id', $kid)->update(['urutan' => $i + 1]);
        }
        $db->transComplete();

        return $this->balasJson($db->transStatus() !== false, 'Urutan diperbarui.');
    }

    public function ajaxAktif()
    {
        $id  = (int) $this->request->getPost('id');
        $kol = $this->ambilKolomRegister($id);

        if (! $kol) {
            return $this->balasJson(false, 'Kolom tidak ditemukan.');
        }

        $baru = (int) $kol['aktif'] === 1 ? 0 : 1;
        db_connect()->table('kolom_register')->where('id', $id)->update(['aktif' => $baru]);

        return $this->balasJson(true, $baru ? 'Kolom diaktifkan.' : 'Kolom dinonaktifkan.', ['aktif' => $baru]);
    }

    public function ajaxHapus()
    {
        $id  = (int) $this->request->getPost('id');
        $kol = $this->ambilKolomRegister($id);

        if (! $kol) {
            return $this->balasJson(false, 'Kolom tidak ditemukan.');
        }

        try {
            db_connect()->table('kolom_register')->where('id', $id)->delete();
        } catch (\Throwable $e) {
            return $this->balasJson(false, 'Kolom tidak dapat dihapus karena sudah dipakai data berkas. Nonaktifkan saja.');
        }

        return $this->balasJson(true, 'Kolom dihapus.');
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