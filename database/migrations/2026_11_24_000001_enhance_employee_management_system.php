<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'employee_code')) {
                $table->string('employee_code', 50)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('employees', 'father_name')) {
                $table->string('father_name', 160)->nullable()->after('name');
            }
            if (!Schema::hasColumn('employees', 'photo')) {
                $table->string('photo')->nullable()->after('father_name');
            }
            if (!Schema::hasColumn('employees', 'cnic')) {
                $table->string('cnic', 50)->nullable()->after('photo');
            }
            if (!Schema::hasColumn('employees', 'address')) {
                $table->text('address')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('employees', 'position')) {
                $table->string('position', 120)->nullable()->after('address');
            }
            if (!Schema::hasColumn('employees', 'department_id')) {
                $table->foreignId('department_id')->nullable()->after('position')->constrained('departments')->nullOnDelete();
            }
            if (!Schema::hasColumn('employees', 'joining_date')) {
                $table->date('joining_date')->nullable()->after('department_id');
            }
            if (!Schema::hasColumn('employees', 'status')) {
                $table->string('status', 30)->default('active')->index()->after('joining_date');
            }
            if (!Schema::hasColumn('employees', 'pay_type')) {
                $table->string('pay_type', 30)->default('weekly')->after('status');
            }
            if (!Schema::hasColumn('employees', 'pay_amount')) {
                $table->decimal('pay_amount', 14, 2)->default(0)->after('pay_type');
            }
            if (!Schema::hasColumn('employees', 'notes')) {
                $table->text('notes')->nullable()->after('pay_amount');
            }
        });

        Schema::table('employee_attendance', function (Blueprint $table) {
            if (!Schema::hasColumn('employee_attendance', 'working_hours')) {
                $table->decimal('working_hours', 6, 2)->nullable()->after('checked_out_at');
            }
            if (!Schema::hasColumn('employee_attendance', 'notes')) {
                $table->text('notes')->nullable()->after('working_hours');
            }
        });

        if (!Schema::hasTable('payrolls')) {
            Schema::create('payrolls', function (Blueprint $table) {
                $table->id();
                $table->string('payroll_number', 60)->unique();
                $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
                $table->string('period_type', 30)->default('monthly'); // weekly, monthly
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('basic_pay', 14, 2)->default(0);
                $table->decimal('bonuses', 14, 2)->default(0);
                $table->decimal('deductions', 14, 2)->default(0);
                $table->decimal('net_pay', 14, 2)->default(0);
                $table->string('status', 30)->default('Generated'); // Generated, Paid, Cancelled
                $table->string('payment_status', 30)->default('Unpaid'); // Unpaid, Paid
                $table->string('payment_method', 40)->default('Cash');
                $table->json('attendance_summary')->nullable();
                $table->text('notes')->nullable();
                $table->dateTime('paid_at')->nullable();
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['employee_id', 'period_start', 'period_end']);
                $table->index(['period_start', 'period_end']);
                $table->index('payment_status');
            });
        }

        if (!Schema::hasTable('payslips')) {
            Schema::create('payslips', function (Blueprint $table) {
                $table->id();
                $table->string('payslip_number', 60)->unique();
                $table->foreignId('payroll_id')->constrained('payrolls')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
                $table->dateTime('generated_at');
                $table->string('file_path')->nullable();
                $table->json('summary_data')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee_histories')) {
            Schema::create('employee_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('event_type', 60);
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['employee_id', 'created_at']);
            });
        }

        // Backfill existing employee data if any exists
        $existing = DB::table('employees')->get();
        foreach ($existing as $emp) {
            $updates = [];
            if (empty($emp->employee_code)) {
                $updates['employee_code'] = 'EMP-' . str_pad((string)$emp->id, 4, '0', STR_PAD_LEFT);
            }
            if (empty($emp->position) && !empty($emp->role)) {
                $updates['position'] = $emp->role;
            }
            if (empty($emp->joining_date) && !empty($emp->joined_at)) {
                $updates['joining_date'] = $emp->joined_at;
            }
            if (empty($emp->pay_amount) && !empty($emp->weekly_pay)) {
                $updates['pay_amount'] = $emp->weekly_pay;
                $updates['pay_type'] = 'weekly';
            }
            $updates['status'] = (!isset($emp->active) || $emp->active) ? 'active' : 'inactive';
            if (!empty($updates)) {
                DB::table('employees')->where('id', $emp->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_histories');
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('payrolls');
        
        Schema::table('employee_attendance', function (Blueprint $table) {
            if (Schema::hasColumn('employee_attendance', 'notes')) $table->dropColumn('notes');
            if (Schema::hasColumn('employee_attendance', 'working_hours')) $table->dropColumn('working_hours');
        });

        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'department_id')) $table->dropConstrainedForeignId('department_id');
            $cols = ['employee_code', 'father_name', 'photo', 'cnic', 'address', 'position', 'joining_date', 'status', 'pay_type', 'pay_amount', 'notes'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('employees', $col)) $table->dropColumn($col);
            }
        });

        Schema::dropIfExists('departments');
    }
};
