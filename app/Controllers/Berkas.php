<?php

namespace App\Controllers;

use App\Libraries\Isian;
use App\Libraries\Alur;
use App\Models\PerubahanBerkasModel;
use App\Models\PenggunaModel;
use App\Models\LangkahModel;
use App\Models\PenugasanModel;
use App\Models\PermohonanModel;
use App\Models\TahapanAlurModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Berkas extends BaseController
{
    // Peran yang boleh mengalihkan bagian milik pegawai lain (selain pemilik bagian itu sendiri)
    private array $bolehAlihkanSemua = ['kepala_dinas', 'admin'];

    private function adalahAdmin(): bool
    {
        return (string) session()->get('peran') === 'admin';
    }
    private function ambil(int $id): array
    {
        $row = (new PermohonanModel())
            ->select('permohonan.*, jenis_izin.nama AS nama_jenis, kategori_register.nama AS nama_kategori')
            ->join('jenis_izin', 'jenis_izin.id = permohonan.jenis_izin_id')
            ->join('kategori_register', 'kategori_register.id = permohonan.kategori_id', 'left')
            ->where('permohonan.id', $id)
            ->first();

        if (! $row) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $row;
    }

    private function penugasanLangkah(int $langkahId): array
    {
        return (new PenugasanModel())
            ->select('penugasan.*, pengguna.nama AS nama_pengguna')
            ->join('pengguna', 'pengguna.id = penugasan.pengguna_id')
            ->where('penugasan.langkah_id', $langkahId)
            ->orderBy('pengguna.nama')
            ->findAll();
    }

    /**
     * Syarat dokumen sebelum bagian boleh diselesaikan.
     * Hanya berlaku bila jenis izin berkas ini sudah punya format berita acara.
     * Back Office dan Tim Teknis: berkas harus sudah punya surat tugas dan berita acara.
     */
    private function syaratDokumen(array $p): ?string
    {
        $peran = (string) session()->get('peran');

        if (! in_array($peran, ['back_office', 'tim_teknis'], true)) {
            return null;
        }

        $db = \Config\Database::connect();

        $adaFormat = $db->table('format_ba')
            ->where('jenis_izin_id', $p['jenis_izin_id'])
            ->where('isi IS NOT NULL', null, false)
            ->where('isi !=', '')
            ->countAllResults() > 0;

        if (! $adaFormat) {
            return null;
        }

        $kurang = [];

        if ($db->table('surat_tugas')->where('permohonan_id', $p['id'])->countAllResults() === 0) {
            $kurang[] = 'surat tugas';
        }

        if ($db->table('berita_acara')->where('permohonan_id', $p['id'])->countAllResults() === 0) {
            $kurang[] = 'berita acara';
        }

        if ($kurang) {
            return 'Berkas ini belum punya ' . implode(' dan ', $kurang)
                . '. Buat dulu sebelum menandai bagian Anda selesai.';
        }

        return null;
    }

    /**
     * Memeriksa apakah pengguna ini boleh meneruskan atau menyelesaikan berkas.
     * Mengembalikan [langkahBerjalan, pesanError].
     */
    private function cekBisaLanjut(array $p): array
    {
        $saya = (int) session()->get('user_id');

        if ($p['status'] !== 'proses') {
            return [null, 'Berkas ini sudah selesai atau dibatalkan.'];
        }

        $berjalan = (new LangkahModel())
            ->where('permohonan_id', $p['id'])
            ->where('status', 'berjalan')
            ->first();

        if (! $berjalan) {
            return [null, 'Berkas ini tidak sedang berjalan.'];
        }

        // Mencegah klik ganda atau halaman lama yang masih terbuka
        if ((int) $this->request->getPost('langkah_id') !== (int) $berjalan['id']) {
            return [null, 'Langkah berkas sudah berubah. Silakan periksa kembali.'];
        }

        // Admin boleh meneruskan atau menyelesaikan langkah mana pun
        if ($this->adalahAdmin()) {
            return [$berjalan, null];
        }
        
        $anggota = false;
        foreach ($this->penugasanLangkah((int) $berjalan['id']) as $t) {
            if ((int) $t['pengguna_id'] === $saya) {
                $anggota = true;
            }
            if ($t['status'] !== 'selesai') {
                return [null, 'Masih ada penerima yang belum menyelesaikan bagiannya.'];
            }
        }

        if (! $anggota) {
            return [null, 'Anda tidak ditugaskan pada langkah ini.'];
        }

        return [$berjalan, null];
    }

    public function tugas()
    {
        $peran       = (string) session()->get('peran');
        $semua       = ($peran === 'admin');
        $saya        = (int) session()->get('user_id');
        $filter      = trim((string) $this->request->getGet('kegiatan'));
        $peranFilter = trim((string) $this->request->getGet('peran'));

        $judulKhusus = [
            'Verifikasi' => 'Verifikasi Berkas',
            'Validasi'   => 'Validasi Berkas',
        ];

        // Admin + pilihan peran: semua berkas yang pernah dikerjakan peran itu, selesai atau belum
        if ($semua && $peranFilter !== '') {
            $db = \Config\Database::connect();
            $pa = $db->escape($peranFilter);

            $dikerjakan = "FROM langkah l JOIN penugasan pg ON pg.langkah_id = l.id "
                . "JOIN pengguna pn ON pn.id = pg.pengguna_id "
                . "WHERE l.permohonan_id = permohonan.id AND pn.peran = {$pa}";

            $daftar = (new PermohonanModel())
                ->select(
                    "permohonan.*, jenis_izin.nama AS nama_jenis, "
                    . "(SELECT l.kegiatan {$dikerjakan} ORDER BY l.urutan DESC LIMIT 1) AS kegiatan, "
                    . "(SELECT l2.kegiatan FROM langkah l2 WHERE l2.permohonan_id = permohonan.id AND l2.status = 'berjalan' LIMIT 1) AS kegiatan_sekarang",
                    false
                )
                ->join('jenis_izin', 'jenis_izin.id = permohonan.jenis_izin_id')
                ->where("EXISTS (SELECT 1 {$dikerjakan})", null, false)
                ->where('permohonan.status !=', 'dibatalkan')
                ->orderBy('permohonan.tanggal_terima', 'DESC')
                ->orderBy('permohonan.id', 'DESC')
                ->findAll();

            return view('berkas/tugas', [
                'judul'       => 'Berkas ' . ucwords(str_replace('_', ' ', $peranFilter)),
                'daftar'      => $daftar,
                'semua'       => true,
                'modePeran'   => true,
                'peranFilter' => $peranFilter,
            ]);
        }

        $query = (new PermohonanModel())
            ->join('jenis_izin', 'jenis_izin.id = permohonan.jenis_izin_id')
            ->join('langkah', 'langkah.permohonan_id = permohonan.id')
            ->where('langkah.status', 'berjalan')
            ->where('permohonan.status', 'proses');

        if ($semua) {
            $query->select('permohonan.*, jenis_izin.nama AS nama_jenis, langkah.kegiatan');
        } else {
            $query->select('permohonan.*, jenis_izin.nama AS nama_jenis, langkah.kegiatan, penugasan.status AS status_saya')
                ->join('penugasan', 'penugasan.langkah_id = langkah.id')
                ->where('penugasan.pengguna_id', $saya)
                ->orderBy('penugasan.status', 'ASC');
        }

        if ($filter !== '') {
            $query->where('langkah.kegiatan', $filter);
        }

        $daftar = $query
            ->orderBy('permohonan.tanggal_terima', 'ASC')
            ->orderBy('permohonan.id', 'ASC')
            ->findAll();

        return view('berkas/tugas', [
            'judul'     => $judulKhusus[$filter] ?? ($semua ? 'Semua Tugas' : 'Tugas Saya'),
            'daftar'    => $daftar,
            'semua'     => $semua,
            'modePeran' => false,
        ]);
    }

    public function detail($id)
    {
        $p     = $this->ambil((int) $id);
        $saya  = (int) session()->get('user_id');
        $peran = (string) session()->get('peran');

        $langkah  = [];
        $berjalan = null;

        $daftar = (new LangkahModel())
            ->where('permohonan_id', $p['id'])
            ->orderBy('urutan')
            ->findAll();

        foreach ($daftar as $l) {
            $l['penugasan'] = $this->penugasanLangkah((int) $l['id']);
            $langkah[]      = $l;

            if ($l['status'] === 'berjalan') {
                $berjalan = $l;
            }
        }

        $bagianSaya   = null;
        $anggota      = false;
        $semuaSelesai = false;
        $menungguLain = [];

        if ($berjalan && $p['status'] === 'proses') {
            $semuaSelesai = true;

            foreach ($berjalan['penugasan'] as $t) {
                if ((int) $t['pengguna_id'] === $saya) {
                    $anggota    = true;
                    $bagianSaya = $t;
                }

                if ($t['status'] !== 'selesai') {
                    $semuaSelesai = false;

                    if ((int) $t['pengguna_id'] !== $saya) {
                        $menungguLain[] = $t['nama_pengguna'];
                    }
                }
            }
        }

        // Admin dianggap ikut di langkah ini supaya semua tombol tindakan tampil
        if ($peran === 'admin' && $berjalan && $p['status'] === 'proses') {
            $anggota      = true;
            $semuaSelesai = true;
            $menungguLain = [];

            foreach ($berjalan['penugasan'] as $t) {
                if ($t['status'] === 'menunggu') {
                    $bagianSaya = $t;
                    break;
                }
            }
        }
        
        // Usulan kegiatan dan peran berikutnya, dari daftar tahapan jenis izin ini
        $defaultKegiatan = '';
        $defaultPeran    = '';

        if ($berjalan) {
            $tahapan = (new TahapanAlurModel())
                ->where('jenis_izin_id', $p['jenis_izin_id'])
                ->orderBy('urutan')
                ->findAll();

            foreach ($tahapan as $i => $t) {
                if ($t['nama_tahap'] === $berjalan['kegiatan'] && isset($tahapan[$i + 1])) {
                    $defaultKegiatan = $tahapan[$i + 1]['nama_tahap'];
                    $defaultPeran    = $tahapan[$i + 1]['peran'];
                    break;
                }
            }
        }

        // Isian register sesuai format kategori; berkas lama tanpa kategori memakai isian standar
        if ($p['kategori_id']) {
            $isian = Isian::tampilkan(Isian::kolomRegister((int) $p['kategori_id'], false), $p);
        } else {
            $isian = [
                ['label' => 'Uraian permohonan', 'teks' => (string) ($p['uraian_permohonan'] ?: '-')],
                ['label' => 'Nama pemohon', 'teks' => (string) $p['nama_pemohon']],
                ['label' => 'Kuasa pemohon', 'teks' => (string) ($p['nama_kuasa'] ?: '-')],
                ['label' => 'Lokasi', 'teks' => (string) ($p['lokasi'] ?: '-')],
                ['label' => 'No HP', 'teks' => (string) ($p['no_hp'] ?: '-')],
                ['label' => 'Kelengkapan berkas', 'teks' => $p['kelengkapan'] === 'lengkap' ? 'Lengkap' : 'Tidak lengkap'],
            ];
        }

        $perubahan = (new PerubahanBerkasModel())
            ->select('perubahan_berkas.*, pengguna.nama AS nama_pengguna')
            ->join('pengguna', 'pengguna.id = perubahan_berkas.pengguna_id', 'left')
            ->where('perubahan_berkas.permohonan_id', $p['id'])
            ->orderBy('perubahan_berkas.id', 'DESC')
            ->findAll();

        $bisaKelola = ($peran === 'front_office' && $p['status'] !== 'dibatalkan');

        $bisaAlihkan = [];

        if ($berjalan && $p['status'] === 'proses') {
            foreach ($berjalan['penugasan'] as $t) {
                if ($t['status'] !== 'menunggu') {
                    continue;
                }

                if ((int) $t['pengguna_id'] === $saya || in_array($peran, $this->bolehAlihkanSemua, true)) {
                    $bisaAlihkan[] = $t;
                }
            }
        }

        return view('berkas/detail', [
            'judul'           => 'Detail Berkas',
            'p'               => $p,
            'isian'           => $isian,
            'langkah'         => $langkah,
            'berjalan'        => $berjalan,
            'bagianSaya'      => $bagianSaya,
            'anggota'         => $anggota,
            'semuaSelesai'    => $semuaSelesai,
            'menungguLain'    => $menungguLain,
            'kegiatan'        => Alur::kegiatanAktif(),
            'defaultKegiatan' => $defaultKegiatan,
            'defaultPeran'    => $defaultPeran,
            'pegawaiPerPeran' => Alur::pegawaiPerPeran(),
            'perubahan'       => $perubahan,
            'bisaKelola'      => $bisaKelola,
            'bisaBatal'       => $bisaKelola && $p['status'] === 'proses',
            'bisaAlihkan'     => $bisaAlihkan,
            'syaratBagian'    => $this->syaratDokumen($p),
        ]);
    }

    public function cetak($id)
    {
        $p = $this->ambil((int) $id);

        $langkah = [];
        $daftar  = (new LangkahModel())
            ->where('permohonan_id', $p['id'])
            ->orderBy('urutan')
            ->findAll();

        foreach ($daftar as $l) {
            $l['penugasan'] = $this->penugasanLangkah((int) $l['id']);
            $langkah[]      = $l;
        }

        return view('berkas/cetak', [
            'p'       => $p,
            'langkah' => $langkah,
        ]);
    }

    public function selesaiBagian($id)
    {
        $p     = $this->ambil((int) $id);
        $balik = redirect()->to('/berkas/' . $p['id']);
        $saya  = (int) session()->get('user_id');

        $berjalan = (new LangkahModel())
            ->where('permohonan_id', $p['id'])
            ->where('status', 'berjalan')
            ->first();

        if ($p['status'] !== 'proses' || ! $berjalan) {
            return $balik->with('error', 'Berkas ini tidak sedang menunggu tindakan.');
        }

        if ((int) $this->request->getPost('langkah_id') !== (int) $berjalan['id']) {
            return $balik->with('error', 'Langkah berkas sudah berubah. Silakan periksa kembali.');
        }

        // Admin menandai semua bagian yang masih menunggu di langkah ini sebagai selesai
        if ($this->adalahAdmin()) {
            \Config\Database::connect()->table('penugasan')
                ->where('langkah_id', $berjalan['id'])
                ->where('status', 'menunggu')
                ->update([
                    'status'       => 'selesai',
                    'catatan'      => trim((string) $this->request->getPost('catatan')) ?: null,
                    'selesai_pada' => date('Y-m-d H:i:s'),
                ]);

            return $balik->with('sukses', 'Bagian pada langkah ini ditandai selesai oleh Admin.');
        }
        
        $model     = new PenugasanModel();
        $penugasan = $model
            ->where('langkah_id', $berjalan['id'])
            ->where('pengguna_id', $saya)
            ->first();

        if (! $penugasan) {
            return $balik->with('error', 'Anda tidak ditugaskan pada langkah ini.');
        }

        if ($penugasan['status'] === 'selesai') {
            return $balik->with('error', 'Bagian Anda sudah selesai.');
        }

        $kurang = $this->syaratDokumen($p);

        if ($kurang) {
            return $balik->with('error', $kurang);
        }

        $model->update($penugasan['id'], [
            'status'       => 'selesai',
            'catatan'      => trim((string) $this->request->getPost('catatan')) ?: null,
            'selesai_pada' => date('Y-m-d H:i:s'),
        ]);

        return $balik->with('sukses', 'Bagian Anda ditandai selesai.');
    }

    public function alihkan($id)
    {
        $p     = $this->ambil((int) $id);
        $balik = redirect()->to('/berkas/' . $p['id']);
        $saya  = (int) session()->get('user_id');
        $peran = (string) session()->get('peran');

        $berjalan = (new LangkahModel())
            ->where('permohonan_id', $p['id'])
            ->where('status', 'berjalan')
            ->first();

        if ($p['status'] !== 'proses' || ! $berjalan) {
            return $balik->with('error', 'Berkas ini tidak sedang berjalan.');
        }

        if ((int) $this->request->getPost('langkah_id') !== (int) $berjalan['id']) {
            return $balik->with('error', 'Langkah berkas sudah berubah. Silakan periksa kembali.');
        }

        $penugasan = (new PenugasanModel())
            ->where('id', (int) $this->request->getPost('penugasan_id'))
            ->where('langkah_id', $berjalan['id'])
            ->first();

        if (! $penugasan) {
            return $balik->with('error', 'Bagian yang dipilih tidak ditemukan.');
        }

        if ($penugasan['status'] !== 'menunggu') {
            return $balik->with('error', 'Bagian itu sudah selesai, jadi tidak bisa dialihkan.');
        }

        $milikSendiri = ((int) $penugasan['pengguna_id'] === $saya);

        if (! $milikSendiri && ! in_array($peran, $this->bolehAlihkanSemua, true)) {
            return $balik->with('error', 'Anda tidak berhak mengalihkan bagian ini.');
        }

        $alasan = trim((string) $this->request->getPost('alasan'));

        if (mb_strlen($alasan) < 5) {
            return $balik->with('error', 'Tulis alasan pengalihan (minimal 5 karakter).');
        }

        $penggantiId = (int) $this->request->getPost('pengganti_id');

        if (empty(Alur::validasiPenerima([$penggantiId]))) {
            return $balik->with('error', 'Pilih pegawai pengganti.');
        }

        if ($penggantiId === (int) $penugasan['pengguna_id']) {
            return $balik->with('error', 'Pengganti harus pegawai yang berbeda.');
        }

        $sudahAda = (new PenugasanModel())
            ->where('langkah_id', $berjalan['id'])
            ->where('pengguna_id', $penggantiId)
            ->countAllResults() > 0;

        if ($sudahAda) {
            return $balik->with('error', 'Pegawai itu sudah ditugaskan pada langkah ini.');
        }

        $salah = Alur::cekTujuan($berjalan['kegiatan'], [$penggantiId]);

        if ($salah) {
            return $balik->with('error', $salah);
        }

        $dari = (new PenggunaModel())->find((int) $penugasan['pengguna_id']);
        $ke   = (new PenggunaModel())->find($penggantiId);

        $db = \Config\Database::connect();
        $db->transStart();

        (new PenugasanModel())->update($penugasan['id'], ['pengguna_id' => $penggantiId]);

        (new PerubahanBerkasModel())->insert([
            'permohonan_id' => $p['id'],
            'pengguna_id'   => $saya,
            'aksi'          => 'alihkan',
            'keterangan'    => 'Bagian pada langkah "' . $berjalan['kegiatan'] . '" dialihkan dari '
                . ($dari['nama'] ?? '-') . ' ke ' . ($ke['nama'] ?? '-') . '. Alasan: ' . $alasan,
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return $balik->with('error', 'Gagal mengalihkan bagian, silakan coba lagi.');
        }

        return $balik->with('sukses', 'Bagian dialihkan ke ' . ($ke['nama'] ?? 'pegawai lain') . '.');
    }

    public function teruskan($id)
    {
        $p     = $this->ambil((int) $id);
        $balik = redirect()->to('/berkas/' . $p['id']);

        [$berjalan, $pesan] = $this->cekBisaLanjut($p);

        if ($pesan) {
            return $balik->with('error', $pesan);
        }

        [$kegiatan, $salahKegiatan] = Alur::tentukanKegiatan(
            (string) $this->request->getPost('kegiatan_berikut'),
            (string) $this->request->getPost('kegiatan_lain')
        );

        if ($salahKegiatan) {
            return $balik->with('error', $salahKegiatan);
        }

        $penerima = Alur::validasiPenerima((array) $this->request->getPost('penerima'));

        if (empty($penerima)) {
            return $balik->with('error', 'Pilih minimal satu pegawai penerima.');
        }

        $salah = Alur::cekTujuan($kegiatan, $penerima);

        if ($salah) {
            return $balik->with('error', $salah);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        (new LangkahModel())->update($berjalan['id'], [
            'status'       => 'selesai',
            'selesai_pada' => date('Y-m-d H:i:s'),
        ]);

        Alur::bukaLangkah($p['id'], (int) $berjalan['urutan'] + 1, $kegiatan, $penerima, (int) session()->get('user_id'));

        $db->transComplete();

        if (! $db->transStatus()) {
            return $balik->with('error', 'Gagal menyimpan, silakan coba lagi.');
        }

        return $balik->with('sukses', 'Berkas diteruskan ke langkah "' . $kegiatan . '".');
    }

    public function selesaiBerkas($id)
    {
        $p     = $this->ambil((int) $id);
        $balik = redirect()->to('/berkas/' . $p['id']);

        [$berjalan, $pesan] = $this->cekBisaLanjut($p);

        if ($pesan) {
            return $balik->with('error', $pesan);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        (new LangkahModel())->update($berjalan['id'], [
            'status'       => 'selesai',
            'selesai_pada' => date('Y-m-d H:i:s'),
        ]);

        (new PermohonanModel())->update($p['id'], ['status' => 'selesai']);

        $db->transComplete();

        if (! $db->transStatus()) {
            return $balik->with('error', 'Gagal menyimpan, silakan coba lagi.');
        }

        return $balik->with('sukses', 'Berkas ditandai selesai.');
    }

    
    public function validasi($id)
    {
        $p     = $this->ambil((int) $id);
        $balik = redirect()->to('/berkas/' . $p['id']);
        $saya  = (int) session()->get('user_id');
        $admin = $this->adalahAdmin();

        if (! in_array((string) session()->get('peran'), ['kepala_dinas', 'admin'], true)) {
            return $balik->with('error', 'Validasi hanya dapat dilakukan oleh Kepala Dinas.');
        }

        $berjalan = (new LangkahModel())
            ->where('permohonan_id', $p['id'])
            ->where('status', 'berjalan')
            ->first();

        if ($p['status'] !== 'proses' || ! $berjalan) {
            return $balik->with('error', 'Berkas ini tidak sedang menunggu validasi.');
        }

        if ($berjalan['kegiatan'] !== 'Validasi') {
            return $balik->with('error', 'Berkas ini belum berada di tahap Validasi.');
        }

        if ((int) $this->request->getPost('langkah_id') !== (int) $berjalan['id']) {
            return $balik->with('error', 'Langkah berkas sudah berubah. Silakan periksa kembali.');
        }

        $modelTugas = new PenugasanModel();
        $penugasan  = null;

        if (! $admin) {
            $penugasan = $modelTugas
                ->where('langkah_id', $berjalan['id'])
                ->where('pengguna_id', $saya)
                ->first();

            if (! $penugasan) {
                return $balik->with('error', 'Anda tidak ditugaskan pada langkah ini.');
            }

            if ($penugasan['status'] === 'selesai') {
                return $balik->with('error', 'Bagian Anda sudah selesai.');
            }
        }

        $hasil   = (string) $this->request->getPost('hasil');
        $catatan = trim((string) $this->request->getPost('catatan'));

        if (! in_array($hasil, ['sesuai', 'kembali'], true)) {
            return $balik->with('error', 'Pilihan tidak dikenali.');
        }

        $penerimaKembali = [];
        $kegiatanKembali = '';

        if ($hasil === 'kembali') {
            if (mb_strlen($catatan) < 5) {
                return $balik->with('error', 'Tulis catatan koreksi (minimal 5 karakter) sebelum mengembalikan berkas.');
            }

            $sebelum = (new LangkahModel())
                ->where('permohonan_id', $p['id'])
                ->where('urutan', (int) $berjalan['urutan'] - 1)
                ->first();

            if (! $sebelum) {
                return $balik->with('error', 'Tidak ada langkah sebelumnya untuk tujuan pengembalian.');
            }

            $ids             = array_map('intval', array_column($this->penugasanLangkah((int) $sebelum['id']), 'pengguna_id'));
            $penerimaKembali = Alur::validasiPenerima($ids);
            $kegiatanKembali = (string) $sebelum['kegiatan'];

            if (empty($penerimaKembali)) {
                return $balik->with('error', 'Penerima langkah sebelumnya tidak ditemukan.');
            }
        }

        $catatanSimpan = $hasil === 'kembali'
            ? 'Dikembalikan: ' . $catatan
            : ($catatan !== '' ? $catatan : null);

        $db = \Config\Database::connect();
        $db->transStart();

        if ($admin) {
            $db->table('penugasan')
                ->where('langkah_id', $berjalan['id'])
                ->where('status', 'menunggu')
                ->update([
                    'status'       => 'selesai',
                    'catatan'      => $catatanSimpan,
                    'selesai_pada' => date('Y-m-d H:i:s'),
                ]);
        } else {
            $modelTugas->update($penugasan['id'], [
                'status'       => 'selesai',
                'catatan'      => $catatanSimpan,
                'selesai_pada' => date('Y-m-d H:i:s'),
            ]);
        }

        (new LangkahModel())->update($berjalan['id'], [
            'status'       => 'selesai',
            'selesai_pada' => date('Y-m-d H:i:s'),
        ]);

        if ($hasil === 'sesuai') {
            (new PermohonanModel())->update($p['id'], ['status' => 'selesai']);
        } else {
            Alur::bukaLangkah($p['id'], (int) $berjalan['urutan'] + 1, $kegiatanKembali, $penerimaKembali, $saya);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return $balik->with('error', 'Gagal menyimpan, silakan coba lagi.');
        }

        return $balik->with(
            'sukses',
            $hasil === 'sesuai'
                ? 'Berkas dinyatakan sesuai dan ditandai selesai.'
                : 'Berkas dikembalikan ke langkah "' . $kegiatanKembali . '".'
        );
    }
}