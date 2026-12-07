<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class EducationalGameAttempt extends Model
{
    protected $hidden = ['cards'];

    public static function available(): bool
    {
        return Schema::hasTable('educational_game_attempts');
    }

    protected function casts(): array
    {
        return ['cards' => 'array', 'ready' => 'boolean', 'hinted' => 'boolean', 'finished_at' => 'datetime'];
    }
}
