<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSuratTugas extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('surat_tugas')) {
            $this->forge->addField([
                'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'permohonan_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'nomor'                 => ['type' => 'VARCHAR', 'constraint' => 100],
                'tanggal_ditetapkan'    => ['type' => 'DATE'],
                'tempat_ditetapkan'     => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Singkawang'],
                'dasar'                 => ['type' => 'TEXT'],
                'untuk_tugas'           => ['type' => 'TEXT'],
                'tempat_tujuan'         => ['type' => 'VARCHAR', 'constraint' => 150],
                'lama_penugasan'        => ['type' => 'VARCHAR', 'constraint' => 50],
                'tanggal_berangkat'     => ['type' => 'DATE', 'null' => true],
                'tanggal_kembali'       => ['type' => 'DATE', 'null' => true],
                'penandatangan_nama'    => ['type' => 'VARCHAR', 'constraint' => 150],
                'penandatangan_pangkat' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'penandatangan_nip'     => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'dibuat_oleh'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'            => ['type' => 'DATETIME', 'null' => true],
                'updated_at'            => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('permohonan_id');
            $this->forge->addUniqueKey('nomor');
            $this->forge->createTable('surat_tugas');
        }

        if (! $this->db->tableExists('surat_tugas_anggota')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'surat_tugas_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'anggota_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'urutan'         => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'default' => 1],
                'kedudukan'      => ['type' => 'VARCHAR', 'constraint' => 50],
                'nama'           => ['type' => 'VARCHAR', 'constraint' => 150],
                'nip'            => ['type' => 'VARCHAR', 'constraint' => 30],
                'jabatan'        => ['type' => 'VARCHAR', 'constraint' => 255],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('surat_tugas_id');
            $this->forge->addKey('anggota_id');
            $this->forge->createTable('surat_tugas_anggota');
        }
    }

    public function down()
    {
        $this->forge->dropTable('surat_tugas_anggota', true);
        $this->forge->dropTable('surat_tugas', true);
    }
}