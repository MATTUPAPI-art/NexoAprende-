<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_profiles', function (Blueprint $table): void {
            $table->string('student_avatar', 32)->nullable();
            $table->string('student_display', 16)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('child_profiles', fn (Blueprint $table) => $table->dropColumn(['student_avatar', 'student_display']));
    }
};
