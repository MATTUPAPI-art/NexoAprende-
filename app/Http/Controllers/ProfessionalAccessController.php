<?php

namespace App\Http\Controllers;

use App\Services\ProgressInsights;
use App\Services\ActivityCatalog;
use App\Models\ActivityAssignment;
use App\Models\ChildProfile;
use App\Models\ProfessionalProfile;
use App\Models\ProfessionalConsent;
use App\Services\EducationalTracking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
        $consentAvailable = ProfessionalConsent::available();
        $linked = $profile->professionals()->with('user:id,name')->orderBy('specialty')->get();
        $authorizedIds = $linked->modelKeys();
        $pending = $consentAvailable ? $this->consents($profile)->where('status', 'pending')
            ->with('professionalProfile.user:id,name')->get() : collect();
        $history = $consentAvailable ? $this->consents($profile)->with('professionalProfile.user:id,name')
            ->latest('id')->simplePaginate(12)->withQueryString() : null;
        $publicId = null;
        if ($identityAvailable) {
            $validated = $request->validate(['public_id' => ['nullable', 'string', 'regex:/^[a-fA-F0-9]{24}$/D']]);
            $publicId = isset($validated['public_id']) ? strtolower($validated['public_id']) : null;
            $match = $publicId ? $this->availableProfessional($publicId) : null;
            $professionals = $match && !in_array($match->id, $authorizedIds, true) ? $linked->concat([$match]) : $linked;
        } else {
            $professionals = $linked;
        }

        return view('child-profiles.professionals', [
            'childProfile' => $profile,
            'professionals' => $professionals,
            'authorizedIds' => $authorizedIds,
            'identityAvailable' => $identityAvailable,
            'publicId' => $publicId,
            'consentAvailable' => $consentAvailable,
            'pending' => $pending,
            'history' => $history,
            'scopeLabels' => ProfessionalConsent::SCOPES,
            'threads' => \App\Services\EducationalMessaging::available()
                ? \App\Services\EducationalMessaging::conversations($request->user())->where('thread.child_profile_id', $profile->id)
                    ->pluck('thread.id', 'thread.professional_profile_id') : collect(),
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

        abort_unless(ProfessionalConsent::available() && ProfessionalProfile::identityAvailable(), 503);
        $validated = $request->validate([
            'public_id' => ['required', 'string', 'regex:/^[a-fA-F0-9]{24}$/D'],
            'consent' => ['accepted'],
            'allow_progress' => ['sometimes', 'boolean'],
            'allow_questionnaires' => ['sometimes', 'boolean'],
        ]);
        $scopes = [
            'allow_progress' => (bool) ($validated['allow_progress'] ?? false),
            'allow_questionnaires' => (bool) ($validated['allow_questionnaires'] ?? false),
        ];
        if (!in_array(true, $scopes, true)) throw ValidationException::withMessages(['consent' => 'Selecciona al menos un permiso.']);
        $professional = $this->availableProfessional(strtolower($validated['public_id']));
        abort_unless($professional, 404);
        $id = $professional->id;

        DB::transaction(function () use ($profile, $id, $scopes): void {
            $locked = $this->lockConsentProfile($profile->id);
            abort_unless($locked->user_id === $profile->user_id, 404);
            abort_if($locked->professionals()->whereKey($id)->exists()
                || $this->consents($locked)->where('professional_profile_id', $id)->where('status', 'pending')->exists(),
                409, 'Ya hay una autorización vigente o pendiente para este profesional.');
            ProfessionalConsent::create($scopes + [
                'child_profile_id' => $locked->id, 'professional_profile_id' => $id,
                'status' => 'pending', 'requested_at' => now(),
            ]);
        });

        return redirect()
            ->route(
                'child-profiles.professionals',
                $profile
            )
            ->with(
                'success',
                'Solicitud enviada. El acceso comienza cuando el profesional acepte.'
            );
    }

    private function availableProfessional(string $publicId): ?ProfessionalProfile
    {
        $profile = ProfessionalProfile::query()->with('user:id,name')->where('public_id', $publicId)
            ->whereHas('user', fn ($user) => $user->whereNull('suspended_at')->whereNotNull('email_verified_at')->where('role', 'professional'))
            ->first();

        return $profile && ProfessionalPhotoController::hasPhoto($profile) ? $profile : null;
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
            $locked = $this->lockConsentProfile($profile->id);
            abort_unless($locked->user_id === $profile->user_id, 404);
            $pivot = DB::table('child_profile_professional')->where('child_profile_id', $locked->id)
                ->where('professional_profile_id', $professionalProfile)->first();
            if (ProfessionalConsent::available()) {
                $closed = $this->consents($locked)->where('professional_profile_id', $professionalProfile)
                    ->whereIn('status', ['pending', 'active'])->update(['status' => 'revoked', 'closed_at' => now()]);
                if ($pivot && !$closed) {
                    ProfessionalConsent::create([
                        'child_profile_id' => $locked->id, 'professional_profile_id' => $professionalProfile,
                        'allow_progress' => (bool) $pivot->allow_progress, 'allow_questionnaires' => (bool) $pivot->allow_questionnaires,
                        'status' => 'revoked', 'legacy' => true, 'closed_at' => now(),
                    ]);
                }
            }
            $locked->professionals()->detach($professionalProfile);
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

    public static function linkedProfile(Request $request, int $childProfile, int $professionalProfile): ProfessionalProfile
    {
        abort_unless($request->user()->isTutor(), 403);
        $profile = $request->user()->childProfiles()->findOrFail($childProfile);

        return $profile->professionals()->whereHas('user', fn ($user) => $user->whereNull('suspended_at')
            ->whereNotNull('email_verified_at')->where('role', 'professional'))->with('user:id,name')
            ->findOrFail($professionalProfile);
    }

    public function presentation(Request $request, int $childProfile, int $professionalProfile): View
    {
        $professional = self::linkedProfile($request, $childProfile, $professionalProfile);
        $supervised = $request->session()->has('student.supervision');
        $shared = ProfessionalPhotoController::shared($professional);
        $presentation = !$supervised && ProfessionalConsent::available()
            && ProfessionalConsent::query()->where('child_profile_id', $childProfile)
                ->where('professional_profile_id', $professional->id)->where('status', 'active')
                ->where(fn ($scope) => $scope->where('allow_progress', true)->orWhere('allow_questionnaires', true))->exists()
            ? \App\Services\DashboardPreferences::read($professional->user()->firstOrFail()) : [];
        $thread = !$supervised && \App\Services\EducationalMessaging::available()
            ? \App\Services\EducationalMessaging::conversations($request->user())->where('thread.child_profile_id', $childProfile)
                ->where('thread.professional_profile_id', $professional->id)->value('thread.id') : null;

        return view('child-profiles.professional-presentation', compact('professional', 'childProfile', 'supervised', 'shared', 'thread', 'presentation'));
    }

    public function restrict(Request $request, int $childProfile, int $professionalProfile): RedirectResponse
    {
        $this->ensureTutor($request);
        abort_unless(ProfessionalConsent::available(), 404);
        $data = $request->validate(['remove' => ['required', 'array', 'min:1'],
            'remove.*' => ['distinct', \Illuminate\Validation\Rule::in(array_keys(ProfessionalConsent::SCOPES))]]);
        DB::transaction(function () use ($request, $childProfile, $professionalProfile, $data): void {
            $profile = ChildProfile::lockOwned($childProfile, $request->user()->id);
            $links = DB::table('child_profile_professional')->where('child_profile_id', $profile->id)
                ->where('professional_profile_id', $professionalProfile);
            $pivot = (clone $links)->lockForUpdate()->first();
            abort_unless($pivot, 404);
            $removed = array_fill_keys($data['remove'], false);
            $remaining = array_replace(array_intersect_key((array) $pivot, ProfessionalConsent::SCOPES), $removed);
            if (!array_filter($remaining)) {
                throw ValidationException::withMessages(['remove' => 'Para retirar todos los permisos, usa Desvincular.']);
            }
            $links->update($removed);
            $this->consents($profile)->where('professional_profile_id', $professionalProfile)->where('status', 'active')->update($removed);
        });

        return back()->with('success', 'Permisos restringidos.');
    }

    public function invitations(Request $request): View
    {
        $professional = $this->ownProfessional($request);
        abort_unless(ProfessionalConsent::available(), 404);
        $invitations = ProfessionalConsent::where('professional_profile_id', $professional->id)
            ->where('status', 'pending')->with('childProfile:id,user_id', 'childProfile.user:id,name')
            ->latest('id')->simplePaginate(12);

        return view('professional-invitations', ['invitations' => $invitations, 'scopeLabels' => ProfessionalConsent::SCOPES]);
    }

    public function decide(Request $request, int $consent): RedirectResponse
    {
        $professional = $this->ownProfessional($request);
        abort_unless(ProfessionalConsent::available(), 404);
        $decision = $request->validate(['decision' => ['required', 'in:accept,decline']])['decision'];
        $query = ProfessionalConsent::where('professional_profile_id', $professional->id);
        $original = (clone $query)->findOrFail($consent);

        DB::transaction(function () use ($query, $original, $decision, $professional): void {
            $profile = $this->lockConsentProfile($original->child_profile_id);
            $record = $query->findOrFail($original->id);
            abort_unless($record->status === 'pending', 409, 'Esta solicitud ya se resolvió.');
            if ($decision === 'accept') {
                $profile->professionals()->syncWithoutDetaching([$professional->id => $record->only(array_keys(ProfessionalConsent::SCOPES))]);
                $record->update(['status' => 'active', 'accepted_at' => now()]);
            } else {
                $record->update(['status' => 'declined', 'closed_at' => now()]);
            }
        });

        return redirect()->route('professional.invitations')->with('success', 'Solicitud actualizada.');
    }

    /**
     * Mostrar al profesional el progreso de un niño autorizado.
     */
    public function progress(
    Request $request,
    int $childProfile,
    ProgressInsights $progressInsights,
    EducationalTracking $tracking
): View {
    abort_unless(
        $request->user()->isProfessional(),
        403
    );

    $professional = $request->user()
        ->professionalProfile()
        ->firstOrFail();

    $profiles = $professional->childProfiles();
    ProfessionalConsent::restrict($profiles, 'allow_progress');
    $profile = $profiles->findOrFail($childProfile);

    $filters = $tracking->filters($request);
    $query = $tracking->results($profile, $filters);
    $results = (clone $query)->latest('id')->simplePaginate(20)->withQueryString();
    $progress = $progressInsights->for($profile, $query);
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
        'tracking' => $tracking->for($profile, $filters, $professional->id),
        'messageThread' => \App\Services\EducationalMessaging::available()
            ? \App\Services\EducationalMessaging::conversations($request->user())
                ->where('thread.child_profile_id', $profile->id)->orderByDesc('thread.id')->value('thread.id')
            : null,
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

    private function ownProfessional(Request $request): ProfessionalProfile
    {
        abort_unless($request->user()->isProfessional(), 403);

        return $request->user()->professionalProfile()->firstOrFail();
    }

    private function consents(ChildProfile $profile): \Illuminate\Database\Eloquent\Builder
    {
        return ProfessionalConsent::where('child_profile_id', $profile->id);
    }

    private function lockConsentProfile(int $id): ChildProfile
    {
        $query = ChildProfile::query();
        // Serialize consent changes while allowing foreign-key references to the profile.
        $lock = $query->getModel()->getConnection()->getDriverName() === 'pgsql' ? 'for no key update' : true;
        return $query->lock($lock)->findOrFail($id);
    }
}
