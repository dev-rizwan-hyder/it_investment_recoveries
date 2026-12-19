<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SquareTimecard extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'attendance_date' => 'date',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'breaks' => 'array',
        'hourly_rate_cents' => 'integer',
        'square_version' => 'integer',
        'square_synced_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}
