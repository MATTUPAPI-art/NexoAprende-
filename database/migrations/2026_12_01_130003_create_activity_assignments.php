<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('child_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('activity_code', 32);
            $table->string('instructions', 500)->nullable();
            $table->foreignId('activity_result_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
            $table->index(['professional_profile_id', 'child_profile_id']);
        });
        DB::statement('CREATE UNIQUE INDEX activity_assignment_open_unique ON activity_assignments
            (professional_profile_id, child_profile_id, activity_code) WHERE completed_at IS NULL AND withdrawn_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_assignments');
    }
};
