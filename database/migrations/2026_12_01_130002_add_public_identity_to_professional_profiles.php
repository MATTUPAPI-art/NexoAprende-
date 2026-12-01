<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('professional_profiles', function (Blueprint $table): void {
            $table->string('public_id', 24)->nullable()->unique();
            $table->timestamp('verification_requested_at')->nullable();
            $table->timestamp('verification_reviewed_at')->nullable();
        });
        DB::table('professional_profiles')->select('id')->chunkById(100, function ($profiles): void {
            foreach ($profiles as $profile) {
                do {
                    $code = bin2hex(random_bytes(12));
                } while (DB::table('professional_profiles')->where('public_id', $code)->exists());
                DB::table('professional_profiles')->where('id', $profile->id)->update(['public_id' => $code]);
            }
        });
        Schema::table('professional_profiles', fn (Blueprint $table) => $table->string('public_id', 24)->nullable(false)->change());
    }

    public function down(): void
    {
        Schema::table('professional_profiles', function (Blueprint $table): void {
            $table->dropUnique(['public_id']);
            $table->dropColumn(['public_id', 'verification_requested_at', 'verification_reviewed_at']);
        });
    }
};
