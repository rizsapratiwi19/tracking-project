<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TambahDataPegawai extends Migration
{
    private function kolom(): array
    {
        return [
            'nip'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'jabatan'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'unit_kerja'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'no_hp'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'foto'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status_akun'   => ['type' => 'VARCHAR', 'constraint' => 15, 'default' => 'aktif'],
            'didaftar_pada' => ['type' => 'DATETIME', 'null' => true],
        ];
    }

    public function up()
    {
        // Hanya tambah kolom yang belum ada (supaya aman kalau temanmu sudah menambah sebagian).
        foreach ($this->kolom() as $nama => $definisi) {
            if (! $this->db->fieldExists($nama, 'pengguna')) {
                $this->forge->addColumn('pengguna', [$nama => $definisi]);
            }
        }
    }

    public function down()
    {
        foreach (array_keys($this->kolom()) as $nama) {
            if ($this->db->fieldExists($nama, 'pengguna')) {
                $this->forge->dropColumn('pengguna', $nama);
            }
        }
    }
}