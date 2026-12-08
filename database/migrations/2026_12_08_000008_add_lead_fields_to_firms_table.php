<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('firms', function (Blueprint $table) {
            $table->string('status')->default('Converted')->after('name')->index();
            $table->decimal('project_cost', 12, 2)->nullable()->after('status');
            $table->string('ref_name')->nullable()->after('project_cost')->index();
            $table->foreignId('marketing_person_id')->nullable()->after('ref_name')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('firms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('marketing_person_id');
            $table->dropColumn(['status', 'project_cost', 'ref_name']);
        });
    }
};
