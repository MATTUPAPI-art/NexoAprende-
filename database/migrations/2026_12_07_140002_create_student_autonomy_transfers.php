<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_profiles', fn (Blueprint $table) => $table->timestamp('autonomous_at')->nullable());
        Schema::create('student_autonomy_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('child_profile_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('requester_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recipient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('tutor_confirmed_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_autonomy_transfers');
        Schema::table('child_profiles', fn (Blueprint $table) => $table->dropColumn('autonomous_at'));
    }
};
