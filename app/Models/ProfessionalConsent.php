<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'child_profile_id', 'professional_profile_id', 'allow_progress', 'allow_questionnaires',
    'status', 'legacy', 'requested_at', 'accepted_at', 'closed_at',
])]
class ProfessionalConsent extends Model
{
    public const SCOPES = [
        'allow_progress' => 'Consultar progreso y asignar actividades',
        'allow_questionnaires' => 'Asignar cuestionarios y consultar sus respuestas',
    ];

    public $timestamps = false;

    public static function available(): bool
    {
        return Schema::hasTable('professional_consents');
    }

    public static function restrict(Builder|BelongsToMany|QueryBuilder $query, string $scope): void
    {
        if (self::available()) {
            $query->where('child_profile_professional.'.$scope, true);
        }
    }

    public function professionalProfile(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class);
    }

    public function childProfile(): BelongsTo
    {
        return $this->belongsTo(ChildProfile::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pendiente de aceptación',
            'active' => 'Activo',
            'declined' => 'Rechazado por el profesional',
            'revoked' => 'Retirado por el tutor',
        };
    }

    protected function casts(): array
    {
        return [
            'allow_progress' => 'boolean', 'allow_questionnaires' => 'boolean', 'legacy' => 'boolean',
            'requested_at' => 'datetime', 'accepted_at' => 'datetime', 'closed_at' => 'datetime',
        ];
    }
}
