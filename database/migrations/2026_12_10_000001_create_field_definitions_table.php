<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('field_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 24);
            $table->string('key', 80)->unique();
            $table->string('label', 120);
            $table->string('label_alt', 120)->nullable();
            $table->text('help_text')->nullable();
            $table->string('placeholder')->nullable();
            $table->string('type', 24)->default('text');
            $table->json('options')->nullable();
            $table->string('unit', 24)->nullable();
            $table->text('default_value')->nullable();
            $table->boolean('required')->default(false);
            $table->decimal('min', 14, 4)->nullable();
            $table->decimal('max', 14, 4)->nullable();
            $table->unsignedInteger('max_length')->nullable();
            $table->string('section', 80)->nullable();
            $table->string('column_width', 12)->default('full');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('show_on_form')->default(true);
            $table->boolean('show_on_list')->default(false);
            $table->boolean('show_on_invoice')->default(false);
            $table->boolean('show_in_statements')->default(false);
            $table->boolean('show_in_reports')->default(false);
            $table->boolean('show_in_export')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['scope', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_definitions');
    }
};
