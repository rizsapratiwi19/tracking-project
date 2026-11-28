<?php

namespace App\Models;

use CodeIgniter\Model;

class LangkahModel extends Model
{
    protected $table         = 'langkah';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'permohonan_id', 'urutan', 'kegiatan', 'status',
        'dibuat_oleh', 'dibuka_pada', 'selesai_pada',
    ];
    protected $useTimestamps = true;
}