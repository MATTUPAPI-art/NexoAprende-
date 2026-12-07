<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('suspended_at')->nullable();
            $table->unsignedInteger('access_revision')->default(0);
        });
        Schema::create('administrative_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('subject', 48);
            $table->timestamp('created_at');
        });
        Schema::create('educational_activity_settings', function (Blueprint $table): void {
            $table->string('activity_code', 32)->primary();
            $table->boolean('enabled')->default(true);
            $table->string('guidance', 240)->nullable();
            $table->timestamps();
        });
        Schema::create('administrative_incidents', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 20);
            $table->string('state', 12)->default('open');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administrative_incidents');
        Schema::dropIfExists('educational_activity_settings');
        Schema::dropIfExists('administrative_events');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['suspended_at', 'access_revision']));
    }
};
