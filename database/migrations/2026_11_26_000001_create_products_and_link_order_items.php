<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_code')->unique();
            $table->string('name');
            $table->foreignId('product_type_id')->nullable()->constrained('product_types')->nullOnDelete();
            $table->string('product_type');
            $table->string('paper_grade')->nullable();
            $table->string('paper_type')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('active')->index();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('order_id')->constrained('products')->restrictOnDelete();
            $table->string('product_code')->nullable()->after('product_id');
            $table->string('product_name')->nullable()->after('product_code');
            $table->string('paper_type')->nullable()->after('paper_grade');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn(['product_code', 'product_name', 'paper_type']);
        });

        Schema::dropIfExists('products');
        Schema::dropIfExists('product_types');
    }
};
