<?php

namespace App\Models;

use CodeIgniter\Model;

class MitraUserModel extends Model
{
    protected $table = 'users_mitra';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'id_mitra', 'nama', 'pic', 'email', 'foto_profil', 'password', 'plat', 'tipe', 'berlaku',
    ];

    public function byMitraId(string $id): ?array
    {
        return $this->where('id_mitra', $id)->first();
    }
}
