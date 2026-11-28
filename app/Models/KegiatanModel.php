<?php

namespace App\Models;

use CodeIgniter\Model;

class KegiatanModel extends Model
{
    protected $table         = 'kegiatan';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['nama', 'urutan', 'aktif'];
    protected $useTimestamps = true;
}