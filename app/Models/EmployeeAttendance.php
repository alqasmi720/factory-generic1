<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class EmployeeAttendance extends Model
{
    use HasFactory;

    protected $table = 'employee_attendance';

    protected $fillable = [
        'employee_id',
        'work_date',
        'status',
        'checked_in_at',
        'checked_out_at',
        'working_hours',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'work_date' => 'date:Y-m-d',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
        'working_hours' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Compute working hours decimal from checked_in_at and checked_out_at
     */
    public function calculateWorkingHours(): ?float
    {
        if (!$this->checked_in_at || !$this->checked_out_at) {
            return null;
        }

        $in = Carbon::parse($this->checked_in_at);
        $out = Carbon::parse($this->checked_out_at);

        if ($out->lt($in)) {
            return 0.00;
        }

        $minutes = $in->diffInMinutes($out);
        return round($minutes / 60, 2);
    }

    /**
     * Format working hours as 'Xh Ym' (e.g. 9h 09m)
     */
    public function getFormattedWorkingHoursAttribute(): string
    {
        if (!$this->checked_in_at || !$this->checked_out_at) {
            return '—';
        }

        $in = Carbon::parse($this->checked_in_at);
        $out = Carbon::parse($this->checked_out_at);

        if ($out->lt($in)) {
            return '0h 00m';
        }

        $totalMinutes = $in->diffInMinutes($out);
        $hours = floor($totalMinutes / 60);
        $mins = $totalMinutes % 60;

        return sprintf('%dh %02dm', $hours, $mins);
    }
}
