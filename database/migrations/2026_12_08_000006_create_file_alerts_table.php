<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subsidy_file_id')->nullable()->constrained('subsidy_files')->cascadeOnDelete();
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('alert_type')->default('target_due')->index();
            $table->string('severity')->default('warning')->index();
            $table->date('due_date')->nullable()->index();
            $table->boolean('is_resolved')->default(false)->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_alerts');
    }
};
