<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class ReservationException extends Model
{
    protected $table = 'restaurant_reservation_exceptions';

    protected $fillable = ['setting_id', 'date', 'is_closed', 'open', 'close', 'note'];

    protected $casts = [
        'date' => 'date',
        'is_closed' => 'boolean',
    ];
}
