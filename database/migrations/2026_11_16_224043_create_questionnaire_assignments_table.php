<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'questionnaire_assignments',
            function (Blueprint $table): void {
                $table->id();

                $table->foreignId('questionnaire_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table->foreignId('child_profile_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table->timestamp('assigned_at')
                    ->useCurrent();

                $table->timestamp('completed_at')
                    ->nullable();

                $table->timestamps();

                $table->unique([
                    'questionnaire_id',
                    'child_profile_id',
                ]);
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'questionnaire_assignments'
        );
    }
};
