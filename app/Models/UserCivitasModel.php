<?php

namespace App\Models;

use CodeIgniter\Model;

class UserCivitasModel extends Model
{
    protected $table            = 'users_civitas';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';

    protected $allowedFields = [
        'nama',
        'email',
        'foto_profil',
        'npm',
        'password',
        'peran',
        'fakultas',
        'jenjang',
        'program_studi',
        'plat',
        'tipe',
        'berlaku',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
