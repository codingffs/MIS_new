<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dropdown_options', function (Blueprint $table) {
            $table->id();
            $table->string('category')->index();
            $table->string('label');
            $table->timestamps();

            $table->unique(['category', 'label']);
        });

        Schema::table('firms', function (Blueprint $table) {
            $table->decimal('project_cost', 15, 2)->nullable()->change();
        });

        Schema::table('subsidy_files', function (Blueprint $table) {
            $table->decimal('project_cost_lakhs', 15, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dropdown_options');
    }
};
