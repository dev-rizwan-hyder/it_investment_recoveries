<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use SoftDeletes;
    protected $guarded = [];

    // Cast entries to array for JSON support
    protected $casts = [
        'entries' => 'array',
        'manually_edited_at' => 'datetime',
        'square_synced_at' => 'datetime',
        'square_conflict_at' => 'datetime',
    ];

    public function squareTimecards()
    {
        return $this->hasMany(SquareTimecard::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function policy()
    {
        return $this->belongsTo(Policy::class);
    }

    /** An absence has no times or hours, so nothing is left for payroll to count. */
    public function markAbsent(): void
    {
        $this->fill([
            'attendance' => 'Absent',
            'check_in' => null,
            'check_out' => null,
            'entries' => [],
            'break_start_time' => null,
            'break_end_time' => null,
            'working_hours' => null,
            'total_break_hours' => null,
            'stay_hours' => null,
        ]);
    }
}
