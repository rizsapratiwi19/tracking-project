<?php

namespace App\Libraries;

use App\Models\LangkahModel;
use App\Models\PenugasanModel;

class Alur
{
    public const PERAN = [
        'front_office' => 'Front Office',
        'verifikator'  => 'Verifikator',
        'back_office'  => 'Back Office',
        'cetak_izin'   => 'Cetak Izin',
        'kepala_dinas' => 'Kepala Dinas',
        'tim_teknis'   => 'Tim Teknis',
    ];

    /** Semua pegawai aktif, dikelompokkan per peran (untuk pemilih penerima). */
    public static function pegawaiPerPeran(): array
    {
        $hasil = [];

        foreach (self::PERAN as $kode => $label) {
            $hasil[$kode] = ['label' => $label, 'pegawai' => []];
        }

        $baris = \Config\Database::connect()
            ->table('pengguna')
            ->select('id, nama, peran')
            ->where('aktif', 1)
            ->orderBy('nama')
            ->get()
            ->getResultArray();

        foreach ($baris as $r) {
            if (isset($hasil[$r['peran']])) {
                $hasil[$r['peran']]['pegawai'][] = ['id' => (int) $r['id'], 'nama' => $r['nama']];
            }
        }

        return $hasil;
    }

    /** Daftar kegiatan aktif untuk dropdown. */
    public static function kegiatanAktif(): array
    {
        return \Config\Database::connect()
            ->table('kegiatan')
            ->select('id, nama')
            ->where('aktif', 1)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get()
            ->getResultArray();
    }

    public static function kegiatanValid(string $nama): bool
    {
        return \Config\Database::connect()
            ->table('kegiatan')
            ->where('nama', $nama)
            ->where('aktif', 1)
            ->countAllResults() > 0;
    }

        /**
     * Menentukan kegiatan berikutnya dari dropdown dan kolom tulis sendiri.
     * Kolom tulis sendiri didahulukan kalau diisi.
     * Mengembalikan [namaKegiatan, pesanKesalahan].
     */
    public static function tentukanKegiatan(string $dropdown, string $teks): array
    {
        $teks     = trim((string) preg_replace('/\s+/', ' ', $teks));
        $dropdown = trim($dropdown);

        if ($teks !== '') {
            if (mb_strlen($teks) > 150) {
                return [null, 'Kegiatan yang ditulis maksimal 150 karakter.'];
            }

            return [$teks, null];
        }

        if ($dropdown === '') {
            return [null, 'Pilih kegiatan berikutnya atau tulis sendiri.'];
        }

        if (! self::kegiatanValid($dropdown)) {
            return [null, 'Kegiatan berikutnya tidak valid.'];
        }

        return [$dropdown, null];
    }

    /**
     * Memeriksa daftar id penerima. Mengembalikan daftar id yang valid,
     * atau array kosong jika ada yang tidak valid atau daftarnya kosong.
     */
    public static function validasiPenerima(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (empty($ids)) {
            return [];
        }

        $baris = \Config\Database::connect()
            ->table('pengguna')
            ->select('id')
            ->whereIn('id', $ids)
            ->where('aktif', 1)
            ->whereIn('peran', array_keys(self::PERAN))
            ->get()
            ->getResultArray();

        $valid = array_map('intval', array_column($baris, 'id'));

        return count($valid) === count($ids) ? $valid : [];
    }

    /**
     * Aturan tujuan berkas:
     * - ke Verifikator hanya untuk kegiatan "Verifikasi";
     * - kegiatan "Validasi" hanya dikerjakan Kepala Dinas.
     * Mengembalikan pesan kesalahan, atau null jika sudah benar.
     */
    public static function cekTujuan(string $kegiatan, array $penerima): ?string
    {
        if (empty($penerima)) {
            return null;
        }

        $baris = \Config\Database::connect()
            ->table('pengguna')
            ->select('peran')
            ->whereIn('id', array_map('intval', $penerima))
            ->get()
            ->getResultArray();

        $peranPenerima = array_column($baris, 'peran');

        if (in_array('verifikator', $peranPenerima, true) && $kegiatan !== 'Verifikasi') {
            return 'Berkas yang dikirim ke Verifikator harus bertujuan "Verifikasi".';
        }

        if ($kegiatan === 'Validasi' && array_diff($peranPenerima, ['kepala_dinas'])) {
            return 'Kegiatan "Validasi" dikerjakan oleh Kepala Dinas. Pilih Kepala Dinas sebagai penerima.';
        }

        return null;
    }

    /** Membuka langkah baru yang berjalan, lengkap dengan penugasan untuk tiap penerima. */
    public static function bukaLangkah(int $permohonanId, int $urutan, string $kegiatan, array $penerima, ?int $pembuat): int
    {
        $langkah = new LangkahModel();
        $langkah->insert([
            'permohonan_id' => $permohonanId,
            'urutan'        => $urutan,
            'kegiatan'      => $kegiatan,
            'status'        => 'berjalan',
            'dibuat_oleh'   => $pembuat,
            'dibuka_pada'   => date('Y-m-d H:i:s'),
        ]);
        $langkahId = $langkah->getInsertID();

        $penugasan = new PenugasanModel();
        foreach ($penerima as $uid) {
            $penugasan->insert([
                'langkah_id'  => $langkahId,
                'pengguna_id' => (int) $uid,
                'status'      => 'menunggu',
            ]);
        }

        return $langkahId;
    }

    /** Mencatat langkah yang langsung selesai (misalnya penerimaan dan register oleh front office). */
    public static function catatLangkahSelesai(int $permohonanId, int $urutan, string $kegiatan, int $penggunaId, string $waktu): void
    {
        $langkah = new LangkahModel();
        $langkah->insert([
            'permohonan_id' => $permohonanId,
            'urutan'        => $urutan,
            'kegiatan'      => $kegiatan,
            'status'        => 'selesai',
            'dibuat_oleh'   => $penggunaId,
            'dibuka_pada'   => $waktu,
            'selesai_pada'  => $waktu,
        ]);

        (new PenugasanModel())->insert([
            'langkah_id'   => $langkah->getInsertID(),
            'pengguna_id'  => $penggunaId,
            'status'       => 'selesai',
            'selesai_pada' => $waktu,
        ]);
    }
}