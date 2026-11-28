<?php

namespace App\Controllers;

use App\Libraries\Alur;
use App\Libraries\Isian;
use App\Models\JenisIzinModel;
use App\Models\KategoriRegisterModel;
use App\Models\PerubahanBerkasModel;
use App\Models\PermohonanModel;
use App\Models\TahapanAlurModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Permohonan extends BaseController
{
    private function jenisDipilih(int $id): ?array
    {
        $daftar = (new JenisIzinModel())->where('aktif', 1)->orderBy('urutan')->findAll();

        foreach ($daftar as $j) {
            if ((int) $j['id'] === $id) {
                return $j;
            }
        }

        return $daftar[0] ?? null;
    }

    private function ambil(int $id): array
    {
        $p = (new PermohonanModel())->find($id);

        if (! $p) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $p;
    }

    private function buatNomor(array $jenis, int $tahun): string
    {
        $model = new PermohonanModel();

        $urut = $model->where('jenis_izin_id', $jenis['id'])
            ->where('tanggal_terima >=', "$tahun-01-01")
            ->where('tanggal_terima <=', "$tahun-12-31")
            ->countAllResults() + 1;

        do {
            $nomor = sprintf('%s/%d/%04d', $jenis['kode'], $tahun, $urut++);
            $ada   = (new PermohonanModel())->where('nomor_register', $nomor)->countAllResults() > 0;
        } while ($ada);

        return $nomor;
    }

    // Usulan kegiatan dan peran berikutnya: tahap pertama setelah yang dikerjakan Front Office
    private function usulanAwal(int $jenisId): ?array
    {
        $tahapan = (new TahapanAlurModel())
            ->where('jenis_izin_id', $jenisId)
            ->orderBy('urutan')
            ->findAll();

        foreach ($tahapan as $t) {
            if ($t['peran'] !== 'front_office') {
                return $t;
            }
        }

        return null;
    }

    private function alamatDaftar(array $p): string
    {
        $waktu = strtotime($p['tanggal_terima']);

        return '/permohonan?jenis=' . $p['jenis_izin_id']
            . '&proses=' . $p['jenis_proses']
            . '&bulan=' . (int) date('n', $waktu)
            . '&tahun=' . (int) date('Y', $waktu);
    }

    public function tambah()
    {
        $jenis = $this->jenisDipilih((int) $this->request->getGet('jenis'));

        if ($jenis === null) {
            return redirect()->to('/permohonan')->with('error', 'Belum ada jenis izin aktif.');
        }

        $proses = ($this->request->getGet('proses') === 'pencabutan' && $jenis['punya_pencabutan'])
            ? 'pencabutan'
            : 'permohonan';

        $daftarKategori = (new KategoriRegisterModel())
            ->where('jenis_izin_id', $jenis['id'])
            ->where('jenis_proses', $proses)
            ->where('aktif', 1)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->findAll();

        $alamatKembali = '/permohonan?jenis=' . $jenis['id'] . '&proses=' . $proses;

        if (empty($daftarKategori)) {
            return redirect()->to($alamatKembali)
                ->with('error', 'Belum ada format register aktif untuk jenis izin ini. Tambahkan lewat menu Format Register.');
        }

        // Satu kategori langsung dipakai; beberapa kategori: pegawai memilih dulu
        $kategori = null;

        if (count($daftarKategori) === 1) {
            $kategori = $daftarKategori[0];
        } else {
            $idKategori = (int) $this->request->getGet('kategori');

            foreach ($daftarKategori as $k) {
                if ((int) $k['id'] === $idKategori) {
                    $kategori = $k;
                }
            }
        }

        if ($kategori === null) {
            return view('permohonan/pilih_kategori', [
                'judul'    => 'Register Berkas Baru',
                'jenis'    => $jenis,
                'proses'   => $proses,
                'kategori' => $daftarKategori,
            ]);
        }

        $kolom = Isian::kolomRegister((int) $kategori['id'], true);
        $usulan = $this->usulanAwal((int) $jenis['id']);

        return view('permohonan/form', [
            'judul'           => 'Register Berkas Baru',
            'jenis'           => $jenis,
            'proses'          => $proses,
            'kategori'        => $kategori,
            'kolom'           => $kolom,
            'nilai'           => [],
            'kegiatan'        => Alur::kegiatanAktif(),
            'defaultKegiatan' => $usulan['nama_tahap'] ?? '',
            'defaultPeran'    => $usulan['peran'] ?? '',
            'pegawaiPerPeran' => Alur::pegawaiPerPeran(),
        ]);
    }

    public function simpan()
    {
        $jenis = (new JenisIzinModel())
            ->where('aktif', 1)
            ->find((int) $this->request->getPost('jenis_izin_id'));

        if (! $jenis) {
            return redirect()->to('/permohonan')->with('error', 'Jenis izin tidak valid.');
        }

        $kategori = (new KategoriRegisterModel())
            ->where('id', (int) $this->request->getPost('kategori_id'))
            ->where('jenis_izin_id', $jenis['id'])
            ->where('aktif', 1)
            ->first();

        if (! $kategori) {
            return redirect()->back()->withInput()->with('error', 'Kategori register tidak valid.');
        }

        $proses  = $kategori['jenis_proses'];
        $tanggal = (string) $this->request->getPost('tanggal_terima');

        if (! Isian::tanggalValid($tanggal)) {
            return redirect()->back()->withInput()->with('error', 'Tanggal terima tidak valid.');
        }

        if ($tanggal > date('Y-m-d')) {
            return redirect()->back()->withInput()->with('error', 'Tanggal terima tidak boleh di masa depan.');
        }

        $kolom = Isian::kolomRegister((int) $kategori['id'], true);

        [$standar, $tambahan, $galat] = Isian::baca($kolom, (array) $this->request->getPost('f'));

        if (! empty($galat)) {
            return redirect()->back()->withInput()->with('errors', $galat);
        }

        [$kegiatanBerikut, $salahKegiatan] = Alur::tentukanKegiatan(
            (string) $this->request->getPost('kegiatan_berikut'),
            (string) $this->request->getPost('kegiatan_lain')
        );

        if ($salahKegiatan) {
            return redirect()->back()->withInput()->with('error', $salahKegiatan);
        }

        $penerima = Alur::validasiPenerima((array) $this->request->getPost('penerima'));

        if (empty($penerima)) {
            return redirect()->back()->withInput()->with('error', 'Pilih minimal satu pegawai penerima.');
        }

        $salah = Alur::cekTujuan($kegiatanBerikut, $penerima);

        if ($salah) {
            return redirect()->back()->withInput()->with('error', $salah);
        }

        $tahun = (int) substr($tanggal, 0, 4);
        $nomor = $this->buatNomor($jenis, $tahun);
        $saya  = (int) session()->get('user_id');

        $tambahanBersih = array_filter($tambahan, fn ($v) => $v !== '' && $v !== null);

        $data = array_merge([
            'nomor_register'    => $nomor,
            'jenis_izin_id'     => $jenis['id'],
            'jenis_proses'      => $proses,
            'kategori_id'       => $kategori['id'],
            'uraian_permohonan' => '',
            'nama_pemohon'      => '',
            'nama_kuasa'        => '',
            'lokasi'            => '',
            'no_hp'             => '',
            'kelengkapan'       => 'lengkap',
            'data_tambahan'     => $tambahanBersih ? json_encode($tambahanBersih, JSON_UNESCAPED_UNICODE) : null,
            'tanggal_terima'    => $tanggal,
            'status'            => 'proses',
            'dibuat_oleh'       => $saya,
        ], $standar);

        $db = \Config\Database::connect();
        $db->transStart();

        $model = new PermohonanModel();
        $model->insert($data);
        $permohonanId = $model->getInsertID();

        $waktu = date('Y-m-d H:i:s');
        Alur::catatLangkahSelesai($permohonanId, 1, 'Penerimaan Berkas', $saya, $waktu);
        Alur::catatLangkahSelesai($permohonanId, 2, 'Register Berkas', $saya, $waktu);
        Alur::bukaLangkah($permohonanId, 3, $kegiatanBerikut, $penerima, $saya);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan berkas, silakan coba lagi.');
        }

        $bulan = (int) date('n', strtotime($tanggal));

        return redirect()
            ->to('/permohonan?jenis=' . $jenis['id'] . '&proses=' . $proses . '&bulan=' . $bulan . '&tahun=' . $tahun)
            ->with('sukses', 'Berkas terdaftar dengan nomor ' . $nomor);
    }

    public function ubah($id)
    {
        $p     = $this->ambil((int) $id);
        $balik = redirect()->to('/berkas/' . $p['id']);

        if ($p['status'] === 'dibatalkan') {
            return $balik->with('error', 'Berkas yang dibatalkan tidak bisa diubah.');
        }

        $kategori = $p['kategori_id'] ? (new KategoriRegisterModel())->find($p['kategori_id']) : null;

        if (! $kategori) {
            return $balik->with('error', 'Berkas ini belum punya format register, jadi belum bisa diubah.');
        }

        return view('permohonan/ubah', [
            'judul'    => 'Ubah Data Register',
            'p'        => $p,
            'kategori' => $kategori,
            'kolom'    => Isian::kolomRegister((int) $kategori['id'], true),
            'nilai'    => Isian::nilaiBerkas($p),
        ]);
    }

    public function perbarui($id)
    {
        $p     = $this->ambil((int) $id);
        $balik = redirect()->to('/berkas/' . $p['id']);

        if ($p['status'] === 'dibatalkan') {
            return $balik->with('error', 'Berkas yang dibatalkan tidak bisa diubah.');
        }

        $kategori = $p['kategori_id'] ? (new KategoriRegisterModel())->find($p['kategori_id']) : null;

        if (! $kategori) {
            return $balik->with('error', 'Berkas ini belum punya format register, jadi belum bisa diubah.');
        }

        $tanggal = (string) $this->request->getPost('tanggal_terima');

        if (! Isian::tanggalValid($tanggal)) {
            return redirect()->back()->withInput()->with('error', 'Tanggal terima tidak valid.');
        }

        if ($tanggal > date('Y-m-d')) {
            return redirect()->back()->withInput()->with('error', 'Tanggal terima tidak boleh di masa depan.');
        }

        $kolom = Isian::kolomRegister((int) $kategori['id'], true);

        [$standar, $tambahan, $galat] = Isian::baca($kolom, (array) $this->request->getPost('f'));

        if (! empty($galat)) {
            return redirect()->back()->withInput()->with('errors', $galat);
        }

        $lama = Isian::nilaiBerkas($p);
        $baru = array_merge($standar, $tambahan);

        $ringkasan = Isian::ringkasPerubahan($kolom, $lama, $baru, $p['tanggal_terima'], $tanggal);

        if ($ringkasan === '') {
            return $balik->with('sukses', 'Tidak ada perubahan data.');
        }

        // Data tambahan yang diisi belakangan (misalnya nomor) dipertahankan
        $tambahanLama = json_decode((string) ($p['data_tambahan'] ?? ''), true);
        $tambahanLama = is_array($tambahanLama) ? $tambahanLama : [];
        $gabung       = array_filter(array_merge($tambahanLama, $tambahan), fn ($v) => $v !== '' && $v !== null);

        $db = \Config\Database::connect();
        $db->transStart();

        (new PermohonanModel())->update($p['id'], array_merge($standar, [
            'tanggal_terima' => $tanggal,
            'data_tambahan'  => $gabung ? json_encode($gabung, JSON_UNESCAPED_UNICODE) : null,
        ]));

        (new PerubahanBerkasModel())->insert([
            'permohonan_id' => $p['id'],
            'pengguna_id'   => (int) session()->get('user_id'),
            'aksi'          => 'ubah',
            'keterangan'    => $ringkasan,
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan perubahan, silakan coba lagi.');
        }

        return $balik->with('sukses', 'Data register diperbarui.');
    }

    public function batal($id)
    {
        $p     = $this->ambil((int) $id);
        $balik = redirect()->to('/berkas/' . $p['id']);

        if ($p['status'] !== 'proses') {
            return $balik->with('error', 'Hanya berkas yang sedang diproses yang bisa dibatalkan.');
        }

        $alasan = trim((string) $this->request->getPost('alasan'));

        if (mb_strlen($alasan) < 5) {
            return $balik->with('error', 'Tulis alasan pembatalan (minimal 5 karakter).');
        }

        $db    = \Config\Database::connect();
        $waktu = date('Y-m-d H:i:s');

        $db->transStart();

        (new PermohonanModel())->update($p['id'], ['status' => 'dibatalkan']);

        $db->table('langkah')
            ->where('permohonan_id', $p['id'])
            ->where('status', 'berjalan')
            ->update(['status' => 'dibatalkan', 'selesai_pada' => $waktu, 'updated_at' => $waktu]);

        (new PerubahanBerkasModel())->insert([
            'permohonan_id' => $p['id'],
            'pengguna_id'   => (int) session()->get('user_id'),
            'aksi'          => 'batal',
            'keterangan'    => $alasan,
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return $balik->with('error', 'Gagal membatalkan berkas, silakan coba lagi.');
        }

        return redirect()->to($this->alamatDaftar($p))
            ->with('sukses', 'Berkas dibatalkan dan tidak tampil lagi di rekap.');
    }
}