<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('electric_duty_applications');
    }

    public function down(): void
    {
        // Unused legacy table removed intentionally
    }
};
