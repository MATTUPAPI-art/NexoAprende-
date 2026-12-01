<?php

namespace App\Http\Controllers;

use App\Services\ProgressInsights;
use App\Services\ActivityCatalog;
use App\Models\ActivityAssignment;
use App\Models\ChildProfile;
use App\Models\ProfessionalProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfessionalAccessController extends Controller
{
    /**
     * Mostrar los profesionales disponibles para un perfil infantil.
     */
    public function manage(
        Request $request,
        int $childProfile
    ): View {
        $this->ensureTutor($request);

        $profile = $request->user()
            ->childProfiles()
            ->findOrFail($childProfile);

        $identityAvailable = ProfessionalProfile::identityAvailable();
        $linked = $profile->professionals()->with('user:id,name')->orderBy('specialty')->get();
        $authorizedIds = $linked->modelKeys();
        $publicId = null;
        if ($identityAvailable) {
            $validated = $request->validate(['public_id' => ['nullable', 'string', 'regex:/^[a-fA-F0-9]{24}$/D']]);
            $publicId = isset($validated['public_id']) ? strtolower($validated['public_id']) : null;
            $match = $publicId ? ProfessionalProfile::query()->with('user:id,name')->where('public_id', $publicId)->first() : null;
            $professionals = $match && !in_array($match->id, $authorizedIds, true) ? $linked->concat([$match]) : $linked;
        } else {
            $professionals = ProfessionalProfile::query()->with('user:id,name')->orderBy('specialty')->get();
        }

        return view('child-profiles.professionals', [
            'childProfile' => $profile,
            'professionals' => $professionals,
            'authorizedIds' => $authorizedIds,
            'identityAvailable' => $identityAvailable,
            'publicId' => $publicId,
        ]);
    }

    /**
     * Autorizar a un profesional.
     */
    public function store(
        Request $request,
        int $childProfile
    ): RedirectResponse {
        $this->ensureTutor($request);

        $profile = $request->user()
            ->childProfiles()
            ->findOrFail($childProfile);

        if (ProfessionalProfile::identityAvailable()) {
            $validated = $request->validate(['public_id' => ['required', 'string', 'regex:/^[a-fA-F0-9]{24}$/D']]);
            $id = ProfessionalProfile::query()->where('public_id', strtolower($validated['public_id']))->firstOrFail()->id;
        } else {
            $validated = $request->validate([
            'professional_profile_id' => [
                'required',
                'integer',
                Rule::exists(
                    'professional_profiles',
                    'id'
                ),
            ],
            ]);
            $id = $validated['professional_profile_id'];
        }

        DB::transaction(function () use ($profile, $id): void {
            $this->lockConsentProfile($profile)->professionals()->syncWithoutDetaching([$id]);
        });

        return redirect()
            ->route(
                'child-profiles.professionals',
                $profile
            )
            ->with(
                'success',
                'Profesional autorizado correctamente.'
            );
    }

    /**
     * Retirar la autorización de un profesional.
     */
    public function destroy(
        Request $request,
        int $childProfile,
        int $professionalProfile
    ): RedirectResponse {
        $this->ensureTutor($request);

        $profile = $request->user()
            ->childProfiles()
            ->findOrFail($childProfile);

        DB::transaction(function () use ($profile, $professionalProfile): void {
            $this->lockConsentProfile($profile)->professionals()->detach($professionalProfile);
        });

        return redirect()
            ->route(
                'child-profiles.professionals',
                $profile
            )
            ->with(
                'success',
                'La autorización fue retirada.'
            );
    }

    /**
     * Mostrar al profesional el progreso de un niño autorizado.
     */
    public function progress(
    Request $request,
    int $childProfile,
    ProgressInsights $progressInsights
): View {
    abort_unless(
        $request->user()->isProfessional(),
        403
    );

    $professional = $request->user()
        ->professionalProfile()
        ->firstOrFail();

    $profile = $professional
        ->childProfiles()
        ->findOrFail($childProfile);

    $results = $profile
    ->activityResults()
    ->latest('id')
    ->limit(20)
    ->get();

    $progress = $progressInsights->for($profile);
    $activityAssignments = ActivityAssignment::available()
        ? ActivityAssignment::query()->where('professional_profile_id', $professional->id)->where('child_profile_id', $profile->id)
            ->consented()->whereNull('withdrawn_at')->latest('id')->limit(15)->get()
        : null;

    return view('progress', [
        'results' => $results,
        'summary' => $progress['summary'],
        'activitySummaries' => (
            $progress['activitySummaries']
        ),
        'insight' => $progress['insight'],
        'childProfile' => $profile,
        'activityAssignments' => $activityAssignments,
        'activityCatalog' => ActivityCatalog::ITEMS,
    ]);
}

    /**
     * Comprobar que el usuario sea tutor.
     */
    private function ensureTutor(Request $request): void
    {
        abort_unless(
            $request->user()->isTutor(),
            403
        );
    }

    private function lockConsentProfile(ChildProfile $profile): ChildProfile
    {
        $query = $profile->newQuery();
        // Serialize consent changes while allowing foreign-key references to the profile.
        $lock = $profile->getConnection()->getDriverName() === 'pgsql' ? 'for no key update' : true;
        return $query->lock($lock)->findOrFail($profile->getKey());
    }
}
