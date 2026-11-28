<?php

namespace App\Models;

use CodeIgniter\Model;

class KolomRegisterModel extends Model
{
    protected $table         = 'kolom_register';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'kategori_id', 'kunci', 'label', 'tipe', 'pilihan', 'wajib',
        'tampil_rekap', 'kelompok_rekap', 'urutan', 'diisi_oleh_peran', 'diisi_pada_kegiatan', 'aktif',
    ];
    protected $useTimestamps = true;
}