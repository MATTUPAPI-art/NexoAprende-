<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_profile_professional', function (Blueprint $table): void {
            // Existing authorizations retain exactly the access they had.
            $table->boolean('allow_progress')->default(true);
            $table->boolean('allow_questionnaires')->default(true);
        });
        Schema::create('professional_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('child_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->boolean('allow_progress');
            $table->boolean('allow_questionnaires');
            $table->string('status', 16);
            $table->boolean('legacy')->default(false);
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->index(['child_profile_id', 'status']);
            $table->index(['professional_profile_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_consents');
        Schema::table('child_profile_professional', function (Blueprint $table): void {
            $table->dropColumn(['allow_progress', 'allow_questionnaires']);
        });
    }
};
