<?php

namespace App\Models;

use CodeIgniter\Model;

class PerubahanBerkasModel extends Model
{
    protected $table         = 'perubahan_berkas';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['permohonan_id', 'pengguna_id', 'aksi', 'keterangan'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}