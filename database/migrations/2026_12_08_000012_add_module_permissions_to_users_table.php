<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_access_firms')->default(true)->after('phone');
            $table->boolean('can_access_subsidy_files')->default(true)->after('can_access_firms');
            $table->boolean('can_access_users')->default(false)->after('can_access_subsidy_files');
        });

        DB::table('users')
            ->where('role', 'admin')
            ->update([
                'can_access_firms' => true,
                'can_access_subsidy_files' => true,
                'can_access_users' => true,
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'can_access_firms',
                'can_access_subsidy_files',
                'can_access_users',
            ]);
        });
    }
};
