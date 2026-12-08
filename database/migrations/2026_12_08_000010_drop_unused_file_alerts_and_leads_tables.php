<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('file_alerts');
        Schema::dropIfExists('leads');
    }

    public function down(): void
    {
        // Unused legacy tables removed intentionally
    }
};
