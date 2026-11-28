<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLangkah extends Migration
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
            'urutan'        => ['type' => 'INT', 'constraint' => 11],
            'kegiatan'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'berjalan'],
            'dibuat_oleh'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'dibuka_pada'   => ['type' => 'DATETIME'],
            'selesai_pada'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('permohonan_id', 'permohonan', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('langkah');
    }

    public function down()
    {
        $this->forge->dropTable('langkah');
    }
}