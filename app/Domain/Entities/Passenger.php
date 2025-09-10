<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;


class Passenger extends Model
{
    protected $table = 'passengers';
    protected $fillable = ['reservation_id', 'first_name', 'last_name', 'document_number', 'email'];


    public function reservation()
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }
    
}
