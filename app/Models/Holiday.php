<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = [
        'name',
        'holiday_date',
        'is_paid',
        'paid_hours',
        'worked_multiplier',
        'notes',
    ];

    protected $casts = [
        'holiday_date' => 'date',
        'is_paid' => 'boolean',
        'paid_hours' => 'float',
        'worked_multiplier' => 'float',
    ];
}
