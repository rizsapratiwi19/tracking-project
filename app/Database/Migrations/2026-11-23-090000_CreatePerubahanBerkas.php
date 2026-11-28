<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePerubahanBerkas extends Migration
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
            'permohonan_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'pengguna_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'aksi'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'keterangan'    => ['type' => 'TEXT', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('permohonan_id', 'permohonan', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('perubahan_berkas');
    }

    public function down()
    {
        $this->forge->dropTable('perubahan_berkas');
    }
}