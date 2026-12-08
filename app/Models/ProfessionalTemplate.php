<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class ProfessionalTemplate extends Model
{
    protected $hidden = ['assets', 'questionnaire_id'];

    public static function available(): bool
    {
        return Schema::hasTable('professional_templates');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class, 'professional_profile_id');
    }

    protected function casts(): array
    {
        return ['assets' => 'array', 'content' => 'array', 'withdrawn_at' => 'datetime'];
    }
}
