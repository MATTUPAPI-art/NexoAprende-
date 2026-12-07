<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_profiles', function (Blueprint $table): void {
            $table->string('routine_activity', 32)->nullable();
            $table->unsignedSmallInteger('routine_weekly_target')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('child_profiles', function (Blueprint $table): void {
            $table->dropColumn(['routine_activity', 'routine_weekly_target']);
        });
    }
};
