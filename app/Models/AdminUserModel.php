<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminUserModel extends Model
{
    protected $table = 'users_admin';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['username', 'nama', 'password', 'role', 'location_id', 'active'];

    public function activeWithLocation(int $id): ?array
    {
        return $this->select('users_admin.id, users_admin.username, users_admin.nama, users_admin.role, users_admin.location_id, users_admin.active, parking_locations.name AS location_name')
            ->join('parking_locations', 'parking_locations.id = users_admin.location_id', 'left')
            ->where('users_admin.id', $id)
            ->where('users_admin.active', 1)
            ->first();
    }
}
