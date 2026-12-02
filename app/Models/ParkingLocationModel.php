<?php

namespace App\Models;

use CodeIgniter\Model;

class ParkingLocationModel extends Model
{
    protected $table = 'parking_locations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['name', 'capacity_car', 'capacity_motor', 'active'];
}
