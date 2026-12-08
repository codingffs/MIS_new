<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subsidy_claims', function (Blueprint $table) {
            $table->id();
            $table->integer('sr_no')->nullable();
            $table->foreignId('subsidy_file_id')->nullable()->constrained('subsidy_files')->nullOnDelete();
            $table->string('firm_name')->index();
            $table->decimal('loan_amount', 15, 2)->nullable();
            $table->decimal('subsidy_amount', 15, 2)->nullable();
            $table->decimal('fees_amount', 15, 2)->nullable();
            $table->decimal('expenses_amount', 15, 2)->default(0);
            $table->string('other_inspector')->nullable();
            $table->decimal('grant_charge', 15, 2)->nullable();

            $table->string('action_1')->nullable();
            $table->date('action_1_date')->nullable();
            $table->string('action_1_raw')->nullable();

            $table->string('action_2')->nullable();
            $table->date('action_2_date')->nullable();
            $table->string('action_2_raw')->nullable();

            $table->string('action_3')->nullable();
            $table->date('action_3_date')->nullable();
            $table->string('action_3_raw')->nullable();

            $table->string('action_4')->nullable();
            $table->date('action_4_date')->nullable();
            $table->string('action_4_raw')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subsidy_claims');
    }
};
