<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKolomRegister extends Migration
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
            'kategori_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kunci'               => ['type' => 'VARCHAR', 'constraint' => 50],
            'label'               => ['type' => 'VARCHAR', 'constraint' => 100],
            'tipe'                => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'teks'],
            'pilihan'             => ['type' => 'TEXT', 'null' => true],
            'wajib'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'tampil_rekap'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'urutan'              => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'diisi_oleh_peran'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'diisi_pada_kegiatan' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'aktif'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kategori_id', 'kunci']);
        $this->forge->addForeignKey('kategori_id', 'kategori_register', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('kolom_register');
    }

    public function down()
    {
        $this->forge->dropTable('kolom_register');
    }
}