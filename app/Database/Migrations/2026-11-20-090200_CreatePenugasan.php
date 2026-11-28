<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePenugasan extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'langkah_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'pengguna_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'menunggu'],
            'catatan'      => ['type' => 'TEXT', 'null' => true],
            'selesai_pada' => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['langkah_id', 'pengguna_id']);
        $this->forge->addForeignKey('langkah_id', 'langkah', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('pengguna_id', 'pengguna', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('penugasan');
    }

    public function down()
    {
        $this->forge->dropTable('penugasan');
    }
}