<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('installment_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('active')->default(true)->index();
            $table->unsignedSmallInteger('duration');
            $table->decimal('additional_charge_percent', 7, 4)->default(0);
            $table->decimal('down_payment_percent', 7, 4)->default(0);
            $table->string('frequency', 16)->default('monthly');
            $table->unsignedSmallInteger('interval_days')->nullable();
            $table->string('first_due_rule', 24)->default('from_order');
            $table->boolean('allow_overrides')->default(false);
            $table->json('custom_distribution')->nullable();
            $table->timestamps();
        });

        Schema::create('order_installment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('type', 24);
            $table->date('due_date');
            $table->decimal('amount', 14, 2);
            $table->timestamps();
            $table->index(['due_date', 'order_id']);
        });

        Schema::create('order_installment_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('installment_plan_id')->nullable()->constrained('installment_plans')->nullOnDelete();
            $table->json('terms_snapshot');
            $table->decimal('original_total', 14, 2);
            $table->decimal('total_payable', 14, 2);
            $table->timestamps();
        });

        Schema::create('installment_reschedule_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('reason');
            $table->json('previous_schedule');
            $table->json('new_schedule');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_reschedule_history');
        Schema::dropIfExists('order_installment_terms');
        Schema::dropIfExists('order_installment_schedules');
        Schema::dropIfExists('installment_plans');
    }
};
