<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AnggotaSuratTugasBolehKosong extends Migration
{
    public function up()
    {
        // Anggota yang diketik manual tidak punya id di daftar Anggota Tim.
        $this->forge->modifyColumn('surat_tugas_anggota', [
            'anggota_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
        ]);
    }

    public function down()
    {
        // Dibiarkan: mengembalikan ke NOT NULL akan gagal bila sudah ada anggota manual.
    }
}