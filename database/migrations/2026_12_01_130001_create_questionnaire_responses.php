<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questionnaire_assignments', function (Blueprint $table): void {
            $table->unique(['id', 'questionnaire_version_id'], 'questionnaire_assignment_response_key');
        });
        Schema::create('questionnaire_responses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('assignment_id')->unique();
            $table->unsignedBigInteger('questionnaire_version_id');
            $table->foreign(['assignment_id', 'questionnaire_version_id'], 'questionnaire_response_assignment_fk')
                ->references(['id', 'questionnaire_version_id'])->on('questionnaire_assignments')->cascadeOnDelete();
            $table->json('answers');
            $table->timestamp('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questionnaire_responses');
        Schema::table('questionnaire_assignments', fn (Blueprint $table) => $table->dropUnique('questionnaire_assignment_response_key'));
    }
};
