<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFormatBa extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('format_ba')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'jenis_izin_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'judul'         => ['type' => 'VARCHAR', 'constraint' => 150],
                'pembuka'       => ['type' => 'TEXT', 'null' => true],
                'penutup'       => ['type' => 'TEXT', 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('jenis_izin_id');
            $this->forge->createTable('format_ba');
        }

        if (! $this->db->tableExists('format_ba_baris')) {
            $this->forge->addField([
                'id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'format_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'urutan'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'tipe'      => ['type' => 'VARCHAR', 'constraint' => 20],
                'label'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'satuan'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'opsi'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'teks'      => ['type' => 'TEXT', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('format_id');
            $this->forge->createTable('format_ba_baris');
        }
    }

    public function down()
    {
        $this->forge->dropTable('format_ba_baris', true);
        $this->forge->dropTable('format_ba', true);
    }
}