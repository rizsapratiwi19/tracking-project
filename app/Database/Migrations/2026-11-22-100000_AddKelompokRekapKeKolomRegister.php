<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddKelompokRekapKeKolomRegister extends Migration
{
    public function up()
    {
        $this->forge->addColumn('kolom_register', [
            'kelompok_rekap' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'tampil_rekap',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('kolom_register', 'kelompok_rekap');
    }
}