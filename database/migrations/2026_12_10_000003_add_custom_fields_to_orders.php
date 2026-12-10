<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->json('custom_fields')->nullable());
        Schema::table('order_items', fn (Blueprint $table) => $table->json('custom_fields')->nullable());
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('custom_fields'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('custom_fields'));
    }
};
