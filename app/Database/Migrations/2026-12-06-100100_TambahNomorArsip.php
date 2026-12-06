<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TambahNomorArsip extends Migration
{
    public function up()
    {
        if ($this->db->fieldExists('nomor_arsip', 'permohonan')) {
            return;
        }

        $this->forge->addColumn('permohonan', [
            'nomor_arsip' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {
        if ($this->db->fieldExists('nomor_arsip', 'permohonan')) {
            $this->forge->dropColumn('permohonan', 'nomor_arsip');
        }
    }
}