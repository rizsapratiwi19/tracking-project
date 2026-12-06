<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class LonggarkanAksiPerubahan extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('perubahan_berkas')) {
            return;
        }

        $this->db->query('ALTER TABLE perubahan_berkas MODIFY aksi VARCHAR(30) NOT NULL');
    }

    public function down()
    {
        // Dibiarkan: kolom VARCHAR tetap aman dipakai
    }
}