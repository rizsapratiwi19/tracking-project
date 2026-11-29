<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePengingat extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'pengguna_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'pengirim_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'pesan'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'dibaca'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('pengguna_id');
        $this->forge->createTable('pengingat');
    }

    public function down()
    {
        $this->forge->dropTable('pengingat');
    }
}