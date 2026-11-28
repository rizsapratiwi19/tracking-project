<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class KegiatanSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // Nama kegiatan diambil dari daftar tahapan yang sudah ada, urut menurut kemunculannya
        $nama = $this->db->table('tahapan_alur')
            ->select('nama_tahap, MIN(urutan) AS u')
            ->groupBy('nama_tahap')
            ->orderBy('u')
            ->orderBy('nama_tahap')
            ->get()
            ->getResultArray();

        $rows   = [];
        $urutan = 1;

        foreach ($nama as $n) {
            $rows[] = [
                'nama'       => $n['nama_tahap'],
                'urutan'     => $urutan++,
                'aktif'      => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (! empty($rows)) {
            $this->db->table('kegiatan')->insertBatch($rows);
        }
    }
}