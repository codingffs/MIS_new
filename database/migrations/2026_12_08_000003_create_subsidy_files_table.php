<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subsidy_files', function (Blueprint $table) {
            $table->id();
            $table->integer('sr_no')->nullable();
            $table->string('file_no')->nullable()->index();
            $table->string('priority_type')->default('Regular')->index();
            $table->string('source_reference')->nullable();
            $table->date('inward_date')->nullable()->index();
            $table->string('inward_date_raw')->nullable();

            $table->foreignId('firm_id')->constrained('firms')->cascadeOnDelete();
            $table->foreignId('handling_person_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('handling_person_name')->nullable()->index();

            $table->string('main_stage')->default('Application')->index();
            $table->string('sub_stage')->default('Paper Pending')->index();
            $table->string('current_stage')->nullable()->index();
            $table->string('next_stage_target')->nullable();
            $table->date('target_date')->nullable()->index();
            $table->string('target_date_raw')->nullable();

            $table->string('scheme')->nullable()->index();
            $table->string('product')->nullable();
            $table->string('bank_name')->nullable()->index();
            $table->string('bank_branch')->nullable();

            $table->decimal('loan_amount', 15, 2)->nullable();
            $table->string('loan_amount_raw')->nullable();
            $table->decimal('project_cost_lakhs', 10, 2)->nullable();
            $table->date('loan_sanction_date')->nullable();
            $table->string('loan_sanction_date_raw')->nullable();
            $table->string('account_no')->nullable();
            $table->date('first_disbursement_date')->nullable();
            $table->string('first_disbursement_date_raw')->nullable();

            $table->string('registered_email')->nullable();
            $table->text('email_password')->nullable();
            $table->string('portal_username')->nullable();
            $table->text('portal_password')->nullable();
            $table->string('application_no')->nullable()->index();
            $table->string('government_office')->nullable()->index();

            $table->string('fee_rate')->nullable();
            $table->text('remark')->nullable();
            $table->integer('kanban_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subsidy_files');
    }
};
