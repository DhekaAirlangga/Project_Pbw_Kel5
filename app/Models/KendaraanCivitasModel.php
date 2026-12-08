<?php

namespace App\Models;

use CodeIgniter\Model;

class KendaraanCivitasModel extends Model
{
    protected $table = 'kendaraan_civitas';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'civitas_id',
        'plat',
        'tipe',
        'status',
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
}
