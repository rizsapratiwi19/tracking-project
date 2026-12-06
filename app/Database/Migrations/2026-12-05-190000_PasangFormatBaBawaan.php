<?php

namespace App\Database\Migrations;

use App\Libraries\TemplateBA;
use CodeIgniter\Database\Migration;

class PasangFormatBaBawaan extends Migration
{
    public function up()
    {
        $contoh = TemplateBA::contoh();
        $skr    = date('Y-m-d H:i:s');

        // Kata kunci di nama jenis izin => contoh format yang dipasang
        $peta = ['KKPR' => 'kkpr', 'Reklame' => 'reklame'];

        foreach ($peta as $kata => $kunci) {
            $c     = $contoh[$kunci];
            $jenis = $this->db->table('jenis_izin')->like('nama', $kata)->get()->getResultArray();

            foreach ($jenis as $j) {
                $data = [
                    'judul'          => $c['judul'],
                    'isi'            => $c['isi'],
                    'template_nomor' => $c['template_nomor'],
                    'blok_tanggal'   => $c['blok_tanggal'],
                    'tampil_nip'     => $c['tampil_nip'],
                ];

                $ada = $this->db->table('format_ba')->where('jenis_izin_id', $j['id'])->get()->getRowArray();

                if ($ada) {
                    // Jangan menimpa format yang sudah diisi
                    if (trim((string) ($ada['isi'] ?? '')) !== '') {
                        continue;
                    }

                    $this->db->table('format_ba')->where('id', $ada['id'])->update($data + ['updated_at' => $skr]);
                } else {
                    $this->db->table('format_ba')->insert($data + [
                        'jenis_izin_id' => $j['id'],
                        'created_at'    => $skr,
                        'updated_at'    => $skr,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        // Dibiarkan.
    }
}