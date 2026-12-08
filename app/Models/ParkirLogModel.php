<?php

namespace App\Models;

use CodeIgniter\Model;

class ParkirLogModel extends Model
{
    protected $table            = 'parkir_log';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';

    protected $allowedFields = [
        'plat',
        'tipe',
        'peran',
        'waktu_masuk',
        'waktu_keluar',
        'durasi_jam',
        'biaya',
        'status',
    ];

    protected $useTimestamps = false;
}
