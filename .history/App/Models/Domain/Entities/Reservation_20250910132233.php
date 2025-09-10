<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\Domain\Entities\Passenger;

class Reservation extends Model
{
    use HasUuids;
    protected $table = 'reservations';
    protected $fillable = ['flight_number', 'departure_time', 'status'];


    public function passengers()
    {
        return $this->hasMany(Passenger::class, 'reservation_id');
    }
}
