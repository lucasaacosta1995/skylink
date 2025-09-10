<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;


class Notification extends Model
{
    protected $table = 'notifications';
    protected $fillable = ['type', 'payload'];
    protected $casts = ['payload' => 'array'];
}
