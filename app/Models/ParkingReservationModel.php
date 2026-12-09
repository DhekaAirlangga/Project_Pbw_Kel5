<?php

namespace App\Models;

use CodeIgniter\Model;

class ParkingReservationModel extends Model
{
    protected $table = 'parking_reservations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'user_type', 'user_ref', 'user_name', 'plate', 'vehicle_type', 'location_id',
        'status', 'expires_at', 'started_at', 'ended_at', 'duration_hours', 'cost',
    ];
}
