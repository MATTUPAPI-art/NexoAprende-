<?php

namespace App\Http\Controllers;

use App\Models\EducationalLevelRevision;
use App\Services\EducationalLevels;
use App\Services\StudentExperience;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;

class EducationalLevelAdminController extends Controller
{
    public function show(Request $request)
    {
        abort_unless(EducationalLevelRevision::available(), 503);
        $key = $request->validate($this->keyRules());
        $history = count($key) === 3 ? EducationalLevelRevision::where($key)->latest('id')->limit(20)->get() : collect();
        $revision = $history->first();
        $defaults = count($key) === 3 ? EducationalLevels::defaults((int) $key['level'], $key['stage']) : [];

        return view('admin.levels', compact('key', 'revision', 'history', 'defaults'));
    }

    public function save(Request $request)
    {
        abort_unless(EducationalLevelRevision::available(), 503);
        $key = $request->validate($this->keyRules(required: true));
        $input = $request->validate(['enabled' => 'required|boolean', 'instructions' => 'nullable|string|max:500',
            'questions' => 'required|integer|between:4,12', 'options' => 'required|integer|between:3,8',
            'passing' => 'required|integer|between:50,100', 'revision' => 'required|integer|min:0', 'content' => 'nullable|string|max:18000']);
        $cards = $this->cards($input['content'] ?? null);
        DB::transaction(function () use ($key, $input, $cards, $request): void {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['lumina.level.'.implode('.', $key)]);
            }
            $last = EducationalLevelRevision::latestFor($key['game'], $key['stage'], (int) $key['level']);
            abort_unless(($last?->id ?? 0) === (int) $input['revision'], 409, 'Hay una revisión más reciente. Vuelve a abrir el nivel.');
            unset($input['revision'], $input['content']);
            $revision = new EducationalLevelRevision;
            $revision->forceFill($key + $input + ['cards' => $cards, 'created_by' => $request->user()->id])->save();
            DB::table('administrative_events')->insert(['actor_id' => $request->user()->id, 'action' => 'level.revision',
                'subject' => 'level:'.$revision->id, 'created_at' => now()]);
        });

        return redirect()->route('admin.levels', $key)->with('success', 'Nueva revisión publicada para futuros intentos.');
    }

    private function keyRules(bool $required = false): array
    {
        $presence = $required ? 'required' : 'sometimes';
        return ['game' => [$presence, Rule::in(array_keys(EducationalLevels::MODES))],
            'stage' => [$presence, Rule::in(array_keys(StudentExperience::STAGES))], 'level' => [$presence, 'integer', 'between:1,50']];
    }

    private function cards(?string $source): ?array
    {
        if (!$source) return null;
        try {
            $cards = json_decode($source, true, 10, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['content' => 'El contenido debe ser un arreglo JSON válido.']);
        }
        Validator::make(['content' => $cards], ['content' => 'required|array|list|min:4|max:12',
            'content.*' => 'required|array:prompt,options,answer,hint,preview', 'content.*.prompt' => 'required|string|max:500',
            'content.*.options' => 'required|array|list|min:2|max:8', 'content.*.options.*' => 'required|string|max:160',
            'content.*.answer' => 'required|integer|min:0', 'content.*.hint' => 'nullable|string|max:240', 'content.*.preview' => 'nullable|string|max:300'])->validate();
        foreach ($cards as &$card) {
            $card['answer'] = (int) $card['answer'];
            $options = array_map(fn ($option) => mb_strtolower(trim($option)), $card['options']);
            if (!isset($card['options'][$card['answer']]) || count(array_unique($options)) !== count($options)) {
                throw ValidationException::withMessages(['content' => 'Cada tarjeta debe tener opciones distintas y una respuesta existente.']);
            }
            $card += ['preview' => null, 'hint' => 'Revisa con calma la consigna y las opciones.'];
            $card['hint'] ??= 'Revisa con calma la consigna y las opciones.';
        }

        return $cards;
    }
}
