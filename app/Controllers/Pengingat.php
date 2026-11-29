<?php

namespace App\Controllers;

class Pengingat extends BaseController
{
    /** Admin mengirim pengingat ke pegawai yang masih punya tugas menunggu. */
    public function kirim()
    {
        if (session()->get('peran') !== 'admin') {
            return redirect()->to(site_url('dashboard'))->with('error', 'Hanya admin yang dapat mengirim pengingat.');
        }

        $dipilih = array_filter(array_map('intval', (array) $this->request->getPost('pegawai')));

        if (empty($dipilih)) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Pilih minimal satu pegawai.');
        }

        $pesan = mb_substr(trim((string) $this->request->getPost('pesan')), 0, 255);
        $db    = \Config\Database::connect();

        // Hanya pegawai yang benar-benar masih punya tugas menunggu.
        $sah = $db->table('penugasan')
            ->distinct()
            ->select('penugasan.pengguna_id')
            ->join('langkah', 'langkah.id = penugasan.langkah_id')
            ->join('permohonan', 'permohonan.id = langkah.permohonan_id')
            ->where('penugasan.status', 'menunggu')
            ->where('langkah.status', 'berjalan')
            ->where('permohonan.status', 'proses')
            ->whereIn('penugasan.pengguna_id', $dipilih)
            ->get()
            ->getResultArray();

        if (empty($sah)) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Pegawai yang dipilih sudah tidak punya tugas menunggu.');
        }

        $baris = [];
        $waktu = date('Y-m-d H:i:s');

        foreach ($sah as $s) {
            $baris[] = [
                'pengguna_id' => (int) $s['pengguna_id'],
                'pengirim_id' => (int) session()->get('user_id'),
                'pesan'       => $pesan !== '' ? $pesan : null,
                'dibaca'      => 0,
                'created_at'  => $waktu,
            ];
        }

        $db->table('pengingat')->insertBatch($baris);

        return redirect()->to(site_url('dashboard'))->with('sukses', 'Pengingat terkirim ke ' . count($baris) . ' pegawai.');
    }

    /** Pegawai menandai pengingatnya sudah dibaca. */
    public function baca(int $id)
    {
        \Config\Database::connect()->table('pengingat')
            ->where('id', $id)
            ->where('pengguna_id', (int) session()->get('user_id'))
            ->update(['dibaca' => 1]);

        return redirect()->back();
    }
}