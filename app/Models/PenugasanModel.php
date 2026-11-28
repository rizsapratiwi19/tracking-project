<?php

namespace App\Models;

use CodeIgniter\Model;

class PenugasanModel extends Model
{
    protected $table         = 'penugasan';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['langkah_id', 'pengguna_id', 'status', 'catatan', 'selesai_pada'];
    protected $useTimestamps = true;
}