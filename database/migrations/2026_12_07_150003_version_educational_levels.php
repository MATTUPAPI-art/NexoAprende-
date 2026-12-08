<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('educational_level_revisions', function (Blueprint $table): void {
            $table->id();
            $table->string('game', 32);
            $table->string('stage', 20);
            $table->unsignedSmallInteger('level');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('enabled');
            $table->string('instructions', 500)->nullable();
            $table->unsignedSmallInteger('questions');
            $table->unsignedSmallInteger('options');
            $table->unsignedSmallInteger('passing');
            $table->json('cards')->nullable();
            $table->timestamps();
            $table->index(['game', 'stage', 'level', 'id'], 'level_revisions_lookup');
        });
        Schema::table('educational_game_attempts', function (Blueprint $table): void {
            $table->foreignId('educational_level_revision_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('educational_game_attempts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('educational_level_revision_id');
        });
        Schema::dropIfExists('educational_level_revisions');
    }
};
