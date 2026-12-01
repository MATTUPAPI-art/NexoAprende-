<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questionnaire_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('questionnaire_id')->constrained()->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('number');
            $table->string('origin', 24);
            $table->string('audience', 20);
            $table->string('draft_revision', 64);
            $table->json('snapshot');
            $table->json('image_paths');
            $table->timestamp('captured_at');
            $table->timestamp('published_at')->nullable();
            $table->unique(['questionnaire_id', 'number']);
            $table->unique(['questionnaire_id', 'id']);
            $table->index(['questionnaire_id', 'origin', 'number']);
        });

        Schema::table('questionnaires', function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable();
        });

        Schema::table('questionnaire_assignments', function (Blueprint $table): void {
            $table->unsignedBigInteger('questionnaire_version_id')->nullable();
            $table->index(['questionnaire_id', 'questionnaire_version_id'], 'questionnaire_assignment_version_idx');
            $table->foreign(['questionnaire_id', 'questionnaire_version_id'], 'questionnaire_assignment_version_fk')
                ->references(['questionnaire_id', 'id'])->on('questionnaire_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        $assignmentForeign = Schema::getConnection()->getDriverName() === 'sqlite'
            ? ['questionnaire_id', 'questionnaire_version_id'] : 'questionnaire_assignment_version_fk';
        Schema::table('questionnaire_assignments', function (Blueprint $table) use ($assignmentForeign): void {
            $table->dropForeign($assignmentForeign);
            $table->dropIndex('questionnaire_assignment_version_idx');
            $table->dropColumn('questionnaire_version_id');
        });
        Schema::table('questionnaires', fn (Blueprint $table) => $table->dropColumn('archived_at'));
        Schema::dropIfExists('questionnaire_versions');
    }
};
