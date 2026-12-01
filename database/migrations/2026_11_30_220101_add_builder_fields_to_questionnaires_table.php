<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questionnaires', function (Blueprint $table) {
            $table->string('visibility', 20)
                ->default('private')
                ->index();
        });

        // Conservar la disponibilidad de cuestionarios ya asignados.
        DB::table('questionnaires')
            ->whereIn('id', function ($query) {
                $query->select('questionnaire_id')
                    ->from('questionnaire_assignments');
            })
            ->update([
                'visibility' => 'assigned',
            ]);
    }

    public function down(): void
    {
        Schema::table('questionnaires', function (Blueprint $table) {
            $table->dropIndex(['visibility']);
            $table->dropColumn('visibility');
        });
    }
};
