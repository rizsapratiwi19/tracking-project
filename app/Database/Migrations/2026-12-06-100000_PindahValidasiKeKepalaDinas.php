<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class PindahValidasiKeKepalaDinas extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('tahapan_alur')) {
            return;
        }

        // Tahap "Validasi" dikerjakan Kepala Dinas, bukan Verifikator
        $this->db->table('tahapan_alur')
            ->where('nama_tahap', 'Validasi')
            ->update(['peran' => 'kepala_dinas']);
    }

    public function down()
    {
        if (! $this->db->tableExists('tahapan_alur')) {
            return;
        }

        $this->db->table('tahapan_alur')
            ->where('nama_tahap', 'Validasi')
            ->update(['peran' => 'verifikator']);
    }
}