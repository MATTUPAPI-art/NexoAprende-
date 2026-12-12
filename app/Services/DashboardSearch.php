<?php

namespace App\Services;

use App\Models\ChildProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DashboardSearch
{
    public static function filters(Request $request, bool $professional = false): array
    {
        return $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'age' => ['nullable', 'integer', 'between:5,18'],
            ...($professional ? ['tutor' => ['nullable', 'string', 'max:100']] : []),
        ]);
    }

    public static function apply(Collection $profiles, array $filters): Collection
    {
        return $profiles->filter(fn (ChildProfile $profile) => self::matches($profile->name, $filters['name'] ?? null)
            && (!isset($filters['age']) || $profile->age === (int) $filters['age'])
            && (!isset($filters['tutor']) || self::matches($profile->user?->name ?? '', $filters['tutor'])));
    }

    private static function matches(string $name, ?string $query): bool
    {
        return $query === null || str_contains(Str::lower(Str::ascii($name)), Str::lower(Str::ascii(trim($query))));
    }
}
