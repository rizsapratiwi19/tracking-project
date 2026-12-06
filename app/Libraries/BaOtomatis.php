<?php

namespace App\Libraries;

class BaOtomatis
{
    // Dipanggil setelah surat tugas disimpan: buatkan berita acara kosong untuk berkasnya.
    // Mengembalikan null bila berhasil dibuat, atau tulisan alasan bila tidak dibuat.
    public static function dariSuratTugas(int $suratId): ?string
    {
        $db = db_connect();
        $st = $db->table('surat_tugas')->where('id', $suratId)->get()->getRowArray();

        if (! $st) {
            return 'surat tugas tidak ditemukan';
        }

        $p = $db->table('permohonan')->where('id', $st['permohonan_id'])->get()->getRowArray();

        if (! $p) {
            return 'berkas tidak ditemukan';
        }

        $format = $db->table('format_ba')->where('jenis_izin_id', $p['jenis_izin_id'])->get()->getRowArray();

        if (! $format || trim((string) ($format['isi'] ?? '')) === '') {
            return 'jenis izin berkas ini belum punya format berita acara';
        }

        // Satu berkas cukup satu berita acara otomatis
        if ($db->table('berita_acara')->where('permohonan_id', $p['id'])->countAllResults() > 0) {
            return 'berkas ini sudah punya berita acara';
        }

        $tpl   = trim((string) ($format['template_nomor'] ?? '')) ?: 'B/500.16.7.2/BA/{urut}/PTSP/{tahun}';
        $tpl   = str_replace('{tahun}', date('Y'), $tpl);
        $sem   = 'xxx-' . $p['id'];
        $nomor = strpos($tpl, '{urut}') !== false ? str_replace('{urut}', $sem, $tpl) : $tpl . ' ' . $sem;

        $sekarang = date('Y-m-d H:i:s');

        $db->transStart();

        $db->table('berita_acara')->insert([
            'permohonan_id'         => (int) $p['id'],
            'surat_tugas_id'        => (int) $st['id'],
            'format_id'             => (int) $format['id'],
            'nomor'                 => $nomor,
            'tanggal'               => null,
            'judul'                 => (string) $format['judul'],
            'isi'                   => (string) $format['isi'],
            'blok_tanggal'          => $format['blok_tanggal'],
            'tampil_nip'            => (int) $format['tampil_nip'],
            'penandatangan_nama'    => (string) $st['penandatangan_nama'],
            'penandatangan_pangkat' => $st['penandatangan_pangkat'],
            'penandatangan_nip'     => $st['penandatangan_nip'],
            'dibuat_oleh'           => (int) session()->get('user_id') ?: null,
            'created_at'            => $sekarang,
            'updated_at'            => $sekarang,
        ]);

        $baId = (int) $db->insertID();

        $rows  = $db->table('surat_tugas_anggota')->where('surat_tugas_id', $st['id'])->orderBy('urutan', 'ASC')->get()->getResultArray();
        $batch = [];

        foreach ($rows as $n => $a) {
            $batch[] = [
                'berita_acara_id' => $baId,
                'urutan'          => $n + 1,
                'kedudukan'       => $a['kedudukan'],
                'nama'            => $a['nama'],
                'nip'             => $a['nip'],
                'jabatan'         => $a['jabatan'],
            ];
        }

        if ($batch) {
            $db->table('berita_acara_tim')->insertBatch($batch);
        }

        $db->transComplete();

        return $db->transStatus() === false ? 'gagal menyimpan ke database' : null;
    }
}