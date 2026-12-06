<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TambahSuratIpKeKesehatan extends Migration
{
    public function up()
    {
        $db  = $this->db;
        $now = date('Y-m-d H:i:s');

        $kes = $db->table('jenis_izin')->where('kode', 'KES')->get()->getRowArray();

        if (! $kes) {
            return;
        }

        $kategori = $db->table('kategori_register')
            ->where('jenis_izin_id', $kes['id'])
            ->where('jenis_proses', 'permohonan')
            ->get()
            ->getResultArray();

        $db->transStart();

        foreach ($kategori as $k) {
            // Sudah punya kolom ini? Lewati, supaya tidak dobel
            $sudah = $db->table('kolom_register')
                ->where('kategori_id', $k['id'])
                ->where('kunci', 'surat_ip_ke')
                ->countAllResults() > 0;

            if ($sudah) {
                continue;
            }

            $maks = (int) ($db->table('kolom_register')
                ->selectMax('urutan')
                ->where('kategori_id', $k['id'])
                ->get()->getRow()->urutan ?? 0);

            $db->table('kolom_register')->insert([
                'kategori_id'         => $k['id'],
                'kunci'               => 'surat_ip_ke',
                'label'               => 'Surat IP Ke-',
                'tipe'                => 'pilihan',
                'pilihan'             => "1\n2\n3",
                'wajib'               => 0,
                'tampil_rekap'        => 1,
                'kelompok_rekap'      => null,
                'urutan'              => $maks + 1,
                'diisi_oleh_peran'    => null,
                'diisi_pada_kegiatan' => null,
                'aktif'               => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
        }

        $db->transComplete();
    }

    public function down()
    {
        $db  = $this->db;
        $kes = $db->table('jenis_izin')->where('kode', 'KES')->get()->getRowArray();

        if (! $kes) {
            return;
        }

        $ids = array_column(
            $db->table('kategori_register')
                ->select('id')
                ->where('jenis_izin_id', $kes['id'])
                ->where('jenis_proses', 'permohonan')
                ->get()->getResultArray(),
            'id'
        );

        if ($ids) {
            $db->table('kolom_register')
                ->whereIn('kategori_id', $ids)
                ->where('kunci', 'surat_ip_ke')
                ->delete();
        }
    }
}