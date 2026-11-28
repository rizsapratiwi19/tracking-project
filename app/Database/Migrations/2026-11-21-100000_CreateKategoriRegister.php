<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKategoriRegister extends Migration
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
            'jenis_izin_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'jenis_proses'  => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'permohonan'],
            'nama'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'urutan'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'aktif'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['jenis_izin_id', 'jenis_proses', 'nama']);
        $this->forge->addForeignKey('jenis_izin_id', 'jenis_izin', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('kategori_register');
    }

    public function down()
    {
        $this->forge->dropTable('kategori_register');
    }
}