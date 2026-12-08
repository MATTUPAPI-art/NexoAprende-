<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('educational_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 100);
            $table->timestamp('occurred_at');
            $table->timestamp('read_at')->nullable();
            $table->unique(['user_id', 'event_key']);
            $table->index(['user_id', 'read_at', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('educational_notifications');
    }
};
