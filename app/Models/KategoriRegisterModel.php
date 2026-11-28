<?php

namespace App\Models;

use CodeIgniter\Model;

class KategoriRegisterModel extends Model
{
    protected $table         = 'kategori_register';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['jenis_izin_id', 'jenis_proses', 'nama', 'urutan', 'aktif'];
    protected $useTimestamps = true;
}