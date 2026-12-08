<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('professional_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('questionnaire_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->json('content');
            $table->json('assets');
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
            $table->index(['withdrawn_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_templates');
    }
};
