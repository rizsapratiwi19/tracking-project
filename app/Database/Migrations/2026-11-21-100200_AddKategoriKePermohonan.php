<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddKategoriKePermohonan extends Migration
{
    public function up()
    {
        $this->forge->addColumn('permohonan', [
            'kategori_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'jenis_proses',
            ],
            'data_tambahan' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'kelengkapan',
            ],
        ]);

        $this->db->query('ALTER TABLE permohonan ADD CONSTRAINT fk_permohonan_kategori FOREIGN KEY (kategori_id) REFERENCES kategori_register(id) ON UPDATE CASCADE ON DELETE RESTRICT');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE permohonan DROP FOREIGN KEY fk_permohonan_kategori');
        $this->forge->dropColumn('permohonan', ['kategori_id', 'data_tambahan']);
    }
}