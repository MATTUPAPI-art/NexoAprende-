<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_assignments', fn (Blueprint $table) => $table->unsignedSmallInteger('target_level')->nullable());
        Schema::table('activity_results', function (Blueprint $table): void {
            $table->unsignedSmallInteger('game_version')->nullable();
            $table->unsignedSmallInteger('hints_used')->nullable();
            $table->index(['child_profile_id', 'activity_code', 'game_version', 'completed', 'level'], 'activity_game_progress_index');
        });
        Schema::create('educational_game_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('child_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('activity_assignment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('activity_result_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('game', 32);
            $table->string('stage', 20);
            $table->unsignedSmallInteger('level');
            $table->unsignedSmallInteger('version');
            $table->json('cards');
            $table->unsignedSmallInteger('step')->default(0);
            $table->unsignedSmallInteger('correct')->default(0);
            $table->unsignedSmallInteger('hints')->default(0);
            $table->boolean('ready')->default(false);
            $table->boolean('hinted')->default(false);
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['child_profile_id', 'game', 'level', 'finished_at'], 'educational_attempt_open_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('educational_game_attempts');
        Schema::table('activity_results', function (Blueprint $table): void {
            $table->dropIndex('activity_game_progress_index');
            $table->dropColumn(['game_version', 'hints_used']);
        });
        Schema::table('activity_assignments', fn (Blueprint $table) => $table->dropColumn('target_level'));
    }
};
