<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // The clean core order schema now creates these columns directly.
    }

    public function down(): void
    {
        // No-op.
    }
};
