<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'child_profiles'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->json('dashboard_preferences')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['users', 'child_profiles'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->dropColumn('dashboard_preferences'));
        }
    }
};
