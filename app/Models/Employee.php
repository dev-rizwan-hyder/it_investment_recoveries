<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    // Allows all fields to be mass-assigned
    protected $guarded = [];

    /**
     * RELATIONSHIPS
     */

    // Linked login account (nullable; self-service portal)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Department relation
    public function department()
    {
        // NOTE: If your model is named 'Department' instead of 'EmployeeDepartment', 
        // change 'EmployeeDepartment::class' to 'Department::class' below.
        if (class_exists('App\Models\EmployeeDepartment')) {
            return $this->belongsTo(EmployeeDepartment::class, 'employee_department_id');
        }
        return $this->belongsTo(Department::class, 'employee_department_id');
    }

    // Project relation
    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // Attendance relation
    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'employee_id', 'id');
    }

    // Payroll relation
    public function payrolls()
    {
        return $this->hasMany(Payroll::class, 'employee_id', 'id');
    }

    /** Why this employee can't be permanently deleted, or null if they can. Trashed records count too. */
    public function permanentDeleteBlocker(): ?string
    {
        $payrolls = $this->payrolls()->withTrashed()->count();
        $attendances = $this->attendances()->withTrashed()->count();

        if ($payrolls + $attendances === 0) {
            return null;
        }

        return "{$this->name} can't be permanently deleted: they have {$payrolls} payroll and {$attendances} attendance record(s). "
            .'These must be kept, so the employee stays in the trash.';
    }

    // Leaves relation
    public function leaves()
    {
        return $this->hasMany(Leave::class, 'employee_id');
    }

    // Attendance correction requests
    public function attendanceCorrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class, 'employee_id');
    }

    // Policy acknowledgments
    public function policyAcknowledgments(): HasMany
    {
        return $this->hasMany(PolicyAcknowledgment::class, 'employee_id');
    }

    // Bank relation
    public function bank()
    {
        return $this->belongsTo(CompanyBank::class, 'company_bank_id');
    }

    // Add this inside your Employee class
    public function locations()
    {
        return $this->belongsToMany(Location::class, 'employee_location', 'employee_id', 'location_id');
    }

    /**
     * HELPER ATTRIBUTES
     */

    // Example: $employee->status_label
    public function getStatusLabelAttribute()
    {
        return $this->is_resigned ? 'Resigned' : 'Active';
    }

    protected $casts = [
        'application_data' => 'array',
        'is_resigned' => 'boolean',
        'square_synced_at' => 'datetime',
        'square_link_locked_at' => 'datetime',
    ];
}
