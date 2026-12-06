<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBeritaAcara extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('berita_acara')) {
            $this->forge->addField([
                'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'permohonan_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'surat_tugas_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'format_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'nomor'                 => ['type' => 'VARCHAR', 'constraint' => 100],
                'tanggal'               => ['type' => 'DATE'],
                'tempat'                => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'judul'                 => ['type' => 'VARCHAR', 'constraint' => 150],
                'pembuka'               => ['type' => 'TEXT', 'null' => true],
                'penutup'               => ['type' => 'TEXT', 'null' => true],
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
            $this->forge->createTable('berita_acara');
        }

        if (! $this->db->tableExists('berita_acara_baris')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'berita_acara_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'urutan'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'tipe'            => ['type' => 'VARCHAR', 'constraint' => 20],
                'label'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'satuan'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'opsi'            => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'teks'            => ['type' => 'TEXT', 'null' => true],
                'nilai'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('berita_acara_id');
            $this->forge->createTable('berita_acara_baris');
        }

        if (! $this->db->tableExists('berita_acara_tim')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'berita_acara_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'urutan'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'kedudukan'       => ['type' => 'VARCHAR', 'constraint' => 50],
                'nama'            => ['type' => 'VARCHAR', 'constraint' => 150],
                'nip'             => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'jabatan'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('berita_acara_id');
            $this->forge->createTable('berita_acara_tim');
        }
    }

    public function down()
    {
        $this->forge->dropTable('berita_acara_tim', true);
        $this->forge->dropTable('berita_acara_baris', true);
        $this->forge->dropTable('berita_acara', true);
    }
}