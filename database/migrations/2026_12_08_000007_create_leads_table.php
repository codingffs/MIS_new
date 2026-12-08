<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('mobile')->nullable()->index();
            $table->string('status')->default('New')->index();
            $table->decimal('project_cost', 12, 2)->nullable();
            $table->string('ref_name')->nullable()->index();
            $table->foreignId('marketing_person_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_file_id')->nullable()->constrained('subsidy_files')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
