<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_point_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('child_profile_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 100);
            $table->integer('points');
            $table->date('activity_day')->nullable();
            $table->unique(['child_profile_id', 'event_key']);
            $table->index(['child_profile_id', 'activity_day']);
        });
        Schema::create('student_reward_preferences', function (Blueprint $table): void {
            $table->foreignId('child_profile_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('theme', 20);
            $table->json('equipped');
        });
        Schema::create('educational_conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('child_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('consent_id')->index();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('educational_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('educational_conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->text('body');
            $table->timestamps();
            $table->index(['educational_conversation_id', 'id'], 'educational_message_thread_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('educational_messages');
        Schema::dropIfExists('educational_conversations');
        Schema::dropIfExists('student_reward_preferences');
        Schema::dropIfExists('learning_point_events');
    }
};
