<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_code',
        'name',
        'father_name',
        'photo',
        'cnic',
        'phone',
        'address',
        'position',
        'role',
        'department_id',
        'joining_date',
        'joined_at',
        'status',
        'active',
        'pay_type',
        'pay_amount',
        'weekly_pay',
        'notes',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'joined_at' => 'date',
        'active' => 'boolean',
        'pay_amount' => 'decimal:2',
        'weekly_pay' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::saving(function ($employee) {
            // Keep role and position in sync
            if (!empty($employee->position) && empty($employee->role)) {
                $employee->role = $employee->position;
            } elseif (!empty($employee->role) && empty($employee->position)) {
                $employee->position = $employee->role;
            }
            // Keep joined_at and joining_date in sync
            if (!empty($employee->joining_date) && empty($employee->joined_at)) {
                $employee->joined_at = $employee->joining_date;
            } elseif (!empty($employee->joined_at) && empty($employee->joining_date)) {
                $employee->joining_date = $employee->joined_at;
            }
            // Keep active and status in sync
            if (isset($employee->status)) {
                $employee->active = ($employee->status === 'active');
            } elseif (isset($employee->active)) {
                $employee->status = $employee->active ? 'active' : 'inactive';
            }
            // Keep weekly_pay and pay_amount in sync
            if ($employee->pay_type === 'weekly' && $employee->pay_amount > 0 && empty($employee->weekly_pay)) {
                $employee->weekly_pay = $employee->pay_amount;
            } elseif ($employee->weekly_pay > 0 && empty($employee->pay_amount)) {
                $employee->pay_amount = $employee->weekly_pay;
                if (empty($employee->pay_type)) {
                    $employee->pay_type = 'weekly';
                }
            }
        });
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(EmployeeAttendance::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(EmployeeHistory::class)->orderByDesc('created_at');
    }

    public function hasRecords(): bool
    {
        return $this->attendances()->exists()
            || $this->payrolls()->exists()
            || DB::table('employee_payments')->where('employee_id', $this->id)->exists();
    }

    public function recordHistory(string $eventType, string $title, ?string $description = null, ?array $metadata = null, ?int $userId = null): EmployeeHistory
    {
        return $this->histories()->create([
            'event_type' => $eventType,
            'title' => $title,
            'description' => $description,
            'metadata' => $metadata,
            'user_id' => $userId ?? auth()->id(),
        ]);
    }
}
