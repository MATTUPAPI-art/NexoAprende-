<?php

namespace App\Http\Controllers;

use App\Models\ChildProfile;
use App\Models\User;
use App\Services\DashboardPreferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardPreferencesController extends Controller
{
    public function show(Request $request): View
    {
        $user = $this->adult($request);
        return view('adult-profile', ['person' => $user, 'preferences' => DashboardPreferences::read($user)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->adult($request);
        abort_unless(DashboardPreferences::available($user), 503);
        $data = $request->validate([
            ...$this->backgroundRules(),
            'nickname' => ['nullable', 'string', 'max:32'],
            'avatar' => ['nullable', Rule::in(DashboardPreferences::AVATARS)],
            'description' => ['nullable', 'string', 'max:500'],
            'link' => ['nullable', 'string', 'max:255', 'url:https'],
            'share_presentation' => ['sometimes', 'boolean'],
        ]);
        $data['share_presentation'] = $user->isProfessional() && $request->boolean('share_presentation');
        $user->forceFill(['dashboard_preferences' => json_encode($data, JSON_THROW_ON_ERROR)])->save();

        return redirect()->route('adult-profile.show')->with('success', 'Perfil guardado.');
    }

    public function student(Request $request, ?int $childProfile = null): RedirectResponse
    {
        abort_unless($request->user()->isTutor(), 403);
        $profile = $childProfile === null ? $request->attributes->get('supervised_profile')
            : $request->user()->childProfiles()->whereNotNull('autonomous_at')->findOrFail($childProfile);
        abort_unless($profile instanceof ChildProfile, 404);
        abort_unless(DashboardPreferences::available($profile), 503);
        $data = $request->validate($this->backgroundRules());
        DB::transaction(function () use ($profile, $data): void {
            $locked = ChildProfile::lockOwned($profile->id, $profile->user_id);
            abort_unless((bool) $locked->autonomous_at === (bool) $profile->autonomous_at, 404);
            $locked->forceFill(['dashboard_preferences' => json_encode($data + DashboardPreferences::read($locked), JSON_THROW_ON_ERROR)])->save();
        });

        return ($childProfile === null ? redirect()->route('student.supervised') : redirect()->route('student.own', $profile))
            ->with('background_saved', true);
    }

    private function adult(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->isTutor() || $user->isProfessional(), 403);
        return $user;
    }

    private function backgroundRules(): array
    {
        return ['background' => ['present', 'nullable', Rule::in(array_keys(DashboardPreferences::COLORS))],
            'intensity' => ['required', 'integer', 'between:0,100']];
    }
}
