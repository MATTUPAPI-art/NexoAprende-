<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'specialty',
    'license_number',
    'years_experience',
    'biography',
])]
class ProfessionalProfile extends Model
{
    public static function identityAvailable(): bool
    {
        return Schema::hasColumn('professional_profiles', 'public_id');
    }

    protected static function booted(): void
    {
        static::creating(function (ProfessionalProfile $profile): void {
            if (!self::identityAvailable()) return;
            do {
                $code = bin2hex(random_bytes(12));
            } while ($profile->newQuery()->where('public_id', $code)->exists());
            $profile->public_id = $code;
        });
        static::updating(function (ProfessionalProfile $profile): void {
            if ($profile->isDirty('public_id')) throw new \LogicException('El identificador público es inmutable.');
        });
    }

    public function verificationLabel(): string
    {
        return match (true) {
            $this->verified => 'Perfil verificado',
            $this->verification_requested_at !== null => 'Solicitud en revisión',
            $this->verification_reviewed_at !== null => 'Credenciales no verificadas tras la revisión',
            default => 'Verificación pendiente',
        };
    }

    public function verificationRevision(): string
    {
        return hash('sha256', json_encode([
            $this->public_id, $this->specialty, $this->license_number, $this->verification_requested_at?->toISOString(),
        ], JSON_THROW_ON_ERROR));
    }

    protected function casts(): array
    {
        return [
            'years_experience' => 'integer',
            'verified' => 'boolean',
            'verification_requested_at' => 'datetime',
            'verification_reviewed_at' => 'datetime',
        ];
    }

    /**
     * Cuenta perteneciente al profesional.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Perfiles infantiles autorizados.
     */
    public function childProfiles(): BelongsToMany
    {
        return $this->belongsToMany(
            ChildProfile::class,
            'child_profile_professional'
        )->withTimestamps();
    }

    /**
     * Limpiar espacios innecesarios en la especialidad.
     */
    protected function specialty(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => trim($value),
        );
    }
    /**
 * Cuestionarios creados por el profesional.
 */
public function questionnaires(): HasMany
{
    return $this->hasMany(Questionnaire::class);
}
}
