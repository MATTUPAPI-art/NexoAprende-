<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class EducationalLevelRevision extends Model
{
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Una revisión publicada no se modifica.'));
        static::deleting(fn () => throw new \LogicException('Una revisión publicada no se elimina.'));
    }

    public static function available(): bool
    {
        return Schema::hasTable('educational_level_revisions');
    }

    public static function latestFor(string $game, string $stage, int $level): ?self
    {
        return self::available() ? self::where(compact('game', 'stage', 'level'))->latest('id')->first() : null;
    }

    public static function mapFor(string $stage): array
    {
        if (!self::available()) {
            return [];
        }
        return self::query()->whereIn('id', self::selectRaw('max(id)')->where('stage', $stage)->groupBy('game', 'level'))->get(['id', 'game', 'level', 'enabled'])
            ->groupBy('game')->map(fn ($rows) => $rows->pluck('enabled', 'level')->all())->all();
    }

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'cards' => 'array'];
    }
}
