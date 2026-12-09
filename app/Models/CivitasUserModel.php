<?php

namespace App\Models;

use CodeIgniter\Model;

class CivitasUserModel extends Model
{
    protected $table = 'users_civitas';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'nama', 'email', 'foto_profil', 'npm', 'password', 'peran', 'fakultas',
        'jenjang', 'program_studi', 'plat', 'tipe', 'berlaku',
    ];

    public function byNpm(string $npm): ?array
    {
        return $this->where('npm', $npm)->first();
    }
}
