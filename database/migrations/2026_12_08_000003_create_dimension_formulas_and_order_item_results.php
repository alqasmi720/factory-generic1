<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dimension_formulas', function (Blueprint $table) {
            $table->id();
            $table->string('kind')->unique();
            $table->string('name')->default('');
            $table->text('expression')->default('');
            $table->boolean('active')->default(false);
            $table->timestamps();
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('nali', 18, 6)->nullable();
            $table->decimal('kat', 18, 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['nali', 'kat']));
        Schema::dropIfExists('dimension_formulas');
    }
};
