<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UbahFormatBaJadiTemplate extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('isi', 'format_ba')) {
            $this->forge->addColumn('format_ba', [
                'template_nomor' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'isi'            => ['type' => 'TEXT', 'null' => true],
                'blok_tanggal'   => ['type' => 'TEXT', 'null' => true],
                'tampil_nip'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            ]);
        }

        if (! $this->db->fieldExists('isi', 'berita_acara')) {
            $this->forge->addColumn('berita_acara', [
                'isi'          => ['type' => 'TEXT', 'null' => true],
                'blok_tanggal' => ['type' => 'TEXT', 'null' => true],
                'tampil_nip'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'isian'        => ['type' => 'TEXT', 'null' => true],
            ]);
        }

        // Tanggal pemeriksaan boleh kosong (ditulis tangan setelah dicetak)
        $this->forge->modifyColumn('berita_acara', [
            'tanggal' => ['type' => 'DATE', 'null' => true],
        ]);
    }

    public function down()
    {
        // Dibiarkan.
    }
}