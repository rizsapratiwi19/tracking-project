<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPemegangKePermohonan extends Migration
{
    public function up()
    {
        $this->forge->addColumn('permohonan', [
            'pemegang_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'tahapan_id',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('permohonan', 'pemegang_id');
    }
}