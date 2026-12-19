<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SquareWebhookEvent extends Model
{
    protected $guarded = [];

    protected $casts = [
        'received_at' => 'datetime',
        'processed_at' => 'datetime',
    ];
}
