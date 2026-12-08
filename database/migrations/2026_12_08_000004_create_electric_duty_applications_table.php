<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('electric_duty_applications', function (Blueprint $table) {
            $table->id();
            $table->integer('sr_no')->nullable();
            $table->foreignId('subsidy_file_id')->nullable()->constrained('subsidy_files')->nullOnDelete();
            $table->string('firm_name')->index();
            $table->string('status')->default('Process Pending')->index();
            $table->string('application_no')->nullable()->index();
            $table->date('submission_date')->nullable();
            $table->string('portal_username')->nullable();
            $table->text('portal_password')->nullable();
            $table->string('application_type')->nullable(); // New, Exp, Expansion, Exp But New
            $table->string('connection_type')->nullable(); // LT, HT
            $table->decimal('fee_amount', 12, 2)->nullable();
            $table->date('query_raise_date')->nullable();
            $table->text('query_note')->nullable();
            $table->string('process_by')->nullable();
            $table->string('outward_by')->nullable();
            $table->string('file_given')->nullable();
            $table->string('file_received')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('electric_duty_applications');
    }
};
