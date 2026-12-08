<?php

namespace App\Models;

use CodeIgniter\Model;

class PengajuanKendaraanModel extends Model
{
    protected $table            = 'pengajuan_kendaraan';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';

    protected $allowedFields = [
        'civitas_id',
        'plat',
        'tipe',
        'status',
        'catatan_admin',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
