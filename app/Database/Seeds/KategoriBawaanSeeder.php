<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class KategoriBawaanSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // Isian standar yang dipakai form register dan kartu kendali yang sudah ada
        $standar = [
            ['uraian_permohonan', 'Uraian permohonan',    'teks_panjang', 0, null],
            ['nama_pemohon',      'Nama pemohon',         'teks',         1, null],
            ['nama_kuasa',        'Kuasa pemohon',        'teks',         0, null],
            ['lokasi',            'Lokasi yang dimohon',  'teks_panjang', 0, null],
            ['no_hp',             'No HP',                'teks',         0, null],
            ['kelengkapan',       'Kelengkapan berkas',   'pilihan',      1, "Lengkap\nTidak lengkap"],
        ];

        foreach ($this->db->table('jenis_izin')->get()->getResultArray() as $jenis) {
            $daftar = [['Register Berkas', 'permohonan']];

            if ($jenis['punya_pencabutan']) {
                $daftar[] = ['Register Pencabutan', 'pencabutan'];
            }

            foreach ($daftar as $i => [$nama, $proses]) {
                $this->db->table('kategori_register')->insert([
                    'jenis_izin_id' => $jenis['id'],
                    'jenis_proses'  => $proses,
                    'nama'          => $nama,
                    'urutan'        => $i + 1,
                    'aktif'         => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
                $kategoriId = $this->db->insertID();

                foreach ($standar as $n => [$kunci, $label, $tipe, $wajib, $pilihan]) {
                    $this->db->table('kolom_register')->insert([
                        'kategori_id'  => $kategoriId,
                        'kunci'        => $kunci,
                        'label'        => $label,
                        'tipe'         => $tipe,
                        'pilihan'      => $pilihan,
                        'wajib'        => $wajib,
                        'tampil_rekap' => 1,
                        'urutan'       => $n + 1,
                        'aktif'        => 1,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }
            }
        }
    }
}