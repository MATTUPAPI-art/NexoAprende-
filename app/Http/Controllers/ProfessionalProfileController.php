<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\Registered;
use App\Models\ProfessionalProfile;
use App\Models\ActivityAssignment;
use App\Models\User;
use App\Services\DashboardPreferences;
use App\Services\DashboardSearch;
use App\Services\EducationalMessaging;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use App\Rules\ValidTurnstile;

class ProfessionalProfileController extends Controller
{
    public function create(): View
    {
        return view('auth.register-professional');
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) $request->merge(['email' => strtolower(trim($request->input('email')))]);
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
            'specialty' => [
                'required',
                'string',
                'max:100',
            ],
            'license_number' => [
                'required',
                'string',
                'max:80',
                Rule::unique(ProfessionalProfile::class),
            ],
            'years_experience' => [
                'required',
                'integer',
                'min:0',
                'max:60',
            ],
            'biography' => [
                'nullable',
                'string',
                'max:1000',
            ],
                        'cf-turnstile-response' => [
                'required',
                new ValidTurnstile('signup_professional'),
            ],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'professional',
            ]);

            $user->professionalProfile()->create([
                'specialty' => $validated['specialty'],
                'license_number' => $validated['license_number'],
                'years_experience' => $validated['years_experience'],
                'biography' => $validated['biography'] ?? null,
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('verification.notice')
            ->with(
                'success',
                'Cuenta creada. Verifica tu correo para continuar.'
            );
    }


    public function dashboard(Request $request): View
    {
        abort_unless(
            $request->user()->isProfessional(),
            403
        );

        $professional = $request->user()
            ->professionalProfile()
            ->firstOrFail();

        $professional->load([
            'childProfiles' => function ($query) {
                \App\Models\ProfessionalConsent::restrict($query, 'allow_progress');
                $query
                    ->with('user:id,name')
                    ->orderBy('name');
            },
        ]);

        $filters = DashboardSearch::filters($request, professional: true);
        $profiles = DashboardSearch::apply($professional->childProfiles, $filters);
        $avatars = DashboardPreferences::studentAvatarOverrides($profiles->modelKeys());
        $threads = EducationalMessaging::available()
            ? EducationalMessaging::conversations($request->user())->whereIn('thread.child_profile_id', $profiles->modelKeys())
                ->orderBy('thread.id')->pluck('thread.id', 'thread.child_profile_id')
            : collect();
        $hasPhoto = ProfessionalPhotoController::hasPhoto($professional);
        $pendingActivities = ActivityAssignment::available()
            ? ActivityAssignment::query()->where('professional_profile_id', $professional->id)->consented()
                ->whereNull('completed_at')->whereNull('withdrawn_at')->count()
            : null;
        $consentsAvailable = \App\Models\ProfessionalConsent::available();

        return view(
            'professional-dashboard',
            compact('professional', 'profiles', 'filters', 'avatars', 'threads', 'hasPhoto', 'pendingActivities', 'consentsAvailable')
        );
    }

    public function edit(Request $request): View
    {
        $professional = $this->editableProfile($request);
        $hasPhoto = \Illuminate\Support\Facades\Storage::disk('local')->exists(ProfessionalPhotoController::path($professional));
        return view('professional-profile', compact('professional', 'hasPhoto'));
    }

    public function update(Request $request): RedirectResponse
    {
        $professional = $this->editableProfile($request);
        $fields = $request->validate([
            'specialty' => ['required', 'string', 'max:100'],
            'license_number' => ['required', 'string', 'max:80', Rule::unique(ProfessionalProfile::class)->ignore($professional)],
            'years_experience' => ['required', 'integer', 'min:0', 'max:60'],
            'biography' => ['nullable', 'string', 'max:1000'],
            'public_id' => ['prohibited'],
            'verified' => ['prohibited'],
        ]);
        DB::transaction(function () use ($professional, $fields): void {
            $locked = ProfessionalProfile::query()->lockForUpdate()->findOrFail($professional->id);
            $locked->fill($fields);
            if ($locked->isDirty(['specialty', 'license_number'])) {
                $locked->forceFill(['verified' => false, 'verification_requested_at' => null, 'verification_reviewed_at' => null]);
            }
            $locked->save();
        });
        return redirect()->route('professional.profile.edit')->with('success', 'Perfil actualizado.');
    }

    public function requestVerification(Request $request): RedirectResponse
    {
        $professional = $this->editableProfile($request);
        DB::transaction(function () use ($professional): void {
            $locked = ProfessionalProfile::query()->lockForUpdate()->findOrFail($professional->id);
            if (!$locked->verified && !$locked->verification_requested_at) {
                $locked->forceFill(['verification_requested_at' => now()])->save();
            }
        });
        return redirect()->route('professional.profile.edit')->with('success', 'Estado de verificación actualizado.');
    }

    private function editableProfile(Request $request): ProfessionalProfile
    {
        abort_unless($request->user()->isProfessional(), 403);
        abort_unless(ProfessionalProfile::identityAvailable(), 404);
        return $request->user()->professionalProfile()->firstOrFail();
    }
}
