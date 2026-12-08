<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class TableBlock extends Model
{
    protected $table = 'restaurant_table_blocks';

    protected $fillable = ['site_id', 'table_id', 'date', 'time_from', 'time_to', 'reason'];

    protected $casts = [
        'date' => 'date',
    ];

    public function restaurantTable()
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id', 'id');
    }
}
