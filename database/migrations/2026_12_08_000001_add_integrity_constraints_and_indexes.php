<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('payrolls')) {
            $hasDuplicates = DB::table('payrolls')
                ->select('employee_id', 'period_start', 'period_end')
                ->groupBy('employee_id', 'period_start', 'period_end')
                ->havingRaw('count(*) > 1')
                ->exists();

            if (!$hasDuplicates) {
                Schema::table('payrolls', function (Blueprint $table) {
                    $table->unique(['employee_id', 'period_start', 'period_end'], 'payrolls_emp_period_unique');
                });
            }
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->index('ordered_at', 'orders_ordered_at_idx');
            $table->index('status', 'orders_status_idx');
            $table->index('expected_at', 'orders_expected_at_idx');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->index('purchased_at', 'purchases_purchased_at_idx');
        });

        Schema::table('customer_payments', function (Blueprint $table) {
            $table->index('paid_at', 'customer_payments_paid_at_idx');
        });

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->index('paid_at', 'supplier_payments_paid_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->dropIndex('supplier_payments_paid_at_idx');
        });

        Schema::table('customer_payments', function (Blueprint $table) {
            $table->dropIndex('customer_payments_paid_at_idx');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropIndex('purchases_purchased_at_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_expected_at_idx');
            $table->dropIndex('orders_status_idx');
            $table->dropIndex('orders_ordered_at_idx');
        });

        if (Schema::hasTable('payrolls')) {
            try {
                Schema::table('payrolls', function (Blueprint $table) {
                    $table->dropUnique('payrolls_emp_period_unique');
                });
            } catch (\Throwable) {
            }
        }
    }
};
