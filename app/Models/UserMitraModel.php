<?php

namespace App\Models;

use CodeIgniter\Model;

class UserMitraModel extends Model
{
    protected $table            = 'users_mitra';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';

    protected $allowedFields = [
        'id_mitra',
        'nama',
        'pic',
        'email',
        'foto_profil',
        'password',
        'plat',
        'tipe',
        'berlaku',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
