<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAnggotaTim extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('anggota_tim')) {
            return;
        }

        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama'              => ['type' => 'VARCHAR', 'constraint' => 150],
            'nip'               => ['type' => 'VARCHAR', 'constraint' => 30],
            'jabatan'           => ['type' => 'VARCHAR', 'constraint' => 255],
            'kedudukan_default' => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Tim Teknis'],
            'aktif'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('anggota_tim');
    }

    public function down()
    {
        $this->forge->dropTable('anggota_tim', true);
    }
}