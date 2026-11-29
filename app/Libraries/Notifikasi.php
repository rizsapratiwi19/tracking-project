<?php

namespace App\Libraries;

/**
 * Ringkasan tugas yang menunggu pengguna yang sedang login.
 */
class Notifikasi
{
    private static ?array $cache = null;

    public static function tugas(int $batas = 5): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $saya  = (int) session()->get('user_id');
        $peran = (string) session()->get('peran');

        if ($saya === 0 || $peran === 'admin') {
            return self::$cache = ['jumlah' => 0, 'daftar' => []];
        }

        $db = \Config\Database::connect();

        $dasar = static function () use ($db, $saya) {
            return $db->table('penugasan')
                ->join('langkah', 'langkah.id = penugasan.langkah_id')
                ->join('permohonan', 'permohonan.id = langkah.permohonan_id')
                ->join('jenis_izin', 'jenis_izin.id = permohonan.jenis_izin_id', 'left')
                ->where('penugasan.pengguna_id', $saya)
                ->where('penugasan.status', 'menunggu')
                ->where('langkah.status', 'berjalan')
                ->where('permohonan.status', 'proses');
        };

        $jumlah = $dasar()->countAllResults();

        $daftar = $dasar()
            ->select('permohonan.id, permohonan.nomor_register, permohonan.nama_pemohon, jenis_izin.nama AS nama_jenis, langkah.kegiatan, langkah.dibuka_pada')
            ->orderBy('langkah.dibuka_pada', 'DESC')
            ->limit($batas)
            ->get()
            ->getResultArray();

        return self::$cache = ['jumlah' => $jumlah, 'daftar' => $daftar];
    }

    
    /** Pengingat belum dibaca milik pengguna yang sedang login (kosong untuk admin). */
    public static function pengingat(int $batas = 5): array
    {
        $id = (int) session()->get('user_id');

        if ($id === 0 || session()->get('peran') === 'admin') {
            return ['jumlah' => 0, 'daftar' => []];
        }

        $db = \Config\Database::connect();

        $jumlah = $db->table('pengingat')
            ->where('pengguna_id', $id)
            ->where('dibaca', 0)
            ->countAllResults();

        $daftar = $db->table('pengingat')
            ->select('pengingat.id, pengingat.pesan, pengingat.created_at, pengirim.nama AS pengirim')
            ->join('pengguna AS pengirim', 'pengirim.id = pengingat.pengirim_id', 'left')
            ->where('pengingat.pengguna_id', $id)
            ->where('pengingat.dibaca', 0)
            ->orderBy('pengingat.id', 'DESC')
            ->limit($batas)
            ->get()
            ->getResultArray();

        return ['jumlah' => $jumlah, 'daftar' => $daftar];
    }
}