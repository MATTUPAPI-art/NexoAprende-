<?php

namespace App\Http\Controllers;

use App\Models\ActivityAssignment;
use App\Models\ChildProfile;
use App\Models\EducationalGameAttempt;
use App\Models\ProfessionalConsent;
use App\Models\QuestionnaireAssignment;
use App\Services\ActivityCatalog;
use App\Services\LearningRewards;
use App\Services\StudentExperience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupervisedStudentController extends Controller
{
    public function start(Request $request, int $childProfile): RedirectResponse
    {
        abort_unless($request->user()->isTutor(), 403);
        $profile = $request->user()->childProfiles()->findOrFail($childProfile);
        abort_if($profile->autonomous_at, 403);
        $request->session()->forget(['auth.password_confirmed_at', 'url.intended', 'google_link', 'state', 'foxy.conversation', 'foxy.profile_conversations', 'foxy.redirects']);
        $request->session()->regenerate(true);
        $request->session()->put('student.supervision', ['tutor' => $request->user()->id, 'profile' => $profile->id]);
        Cookie::queue(Cookie::forget(Auth::guard('web')->getRecallerName()));

        return redirect()->route('student.supervised');
    }

    public function show(Request $request): View
    {
        $profile = $request->attributes->get('supervised_profile');
        abort_unless($request->session()->has('student.supervision'), 404);
        return $this->panel($profile, supervised: true);
    }

    private function panel(?ChildProfile $profile, bool $supervised): View
    {
        $activitiesAvailable = ActivityAssignment::available();
        $questionnairesAvailable = QuestionnaireAssignment::responsesAvailable();
        $preferencesAvailable = ChildProfile::supportsStudentPreferences();
        $catalog = ActivityCatalog::ITEMS;
        $history = $profile?->activityResults()->latest('id')->simplePaginate(12);
        $openAdventure = null;
        $lastAdventure = null;
        if ($profile && EducationalGameAttempt::available()) {
            $openAdventure = EducationalGameAttempt::openFreeRuns($profile->id)->whereIn('game', array_keys($catalog))
                ->first(['id', 'game', 'level', 'created_at']);
            if (!$openAdventure) {
                $lastAdventure = $profile->activityResults()->whereIn('activity_code', array_keys($catalog))->latest('id')->first();
            }
        }
        $completed = $profile?->activityResults()->where('completed', true)
            ->selectRaw('count(*) as total, count(distinct activity_code) as variety')->first();
        $weekly = $profile ? StudentExperience::completedRoutine($profile) : 0;
        $pendingActivities = $profile && $activitiesAvailable ? ActivityAssignment::consented()
            ->where('child_profile_id', $profile->id)->whereNull('completed_at')->whereNull('withdrawn_at')->count() : 0;
        $pendingQuestionnaires = $profile && $questionnairesAvailable ? $profile->questionnaireAssignments()
            ->whereNotNull('questionnaire_version_id')->whereNull('completed_at')
            ->whereExists(function ($pivot) {
                $pivot->selectRaw('1')->from('child_profile_professional')
                    ->join('questionnaires', 'questionnaires.professional_profile_id', '=', 'child_profile_professional.professional_profile_id')
                    ->whereColumn('child_profile_professional.child_profile_id', 'questionnaire_assignments.child_profile_id')
                    ->whereColumn('questionnaires.id', 'questionnaire_assignments.questionnaire_id');
                ProfessionalConsent::restrict($pivot, 'allow_questionnaires');
            })->count() : 0;
        $achievements = StudentExperience::achievements((int) ($completed->total ?? 0), (int) ($completed->variety ?? 0),
            $profile?->routine_weekly_target && $weekly >= $profile->routine_weekly_target);

        $rewards = $profile ? LearningRewards::summary($profile->id) : null;
        $linkedProfessionals = $supervised && $profile ? $profile->professionals()->whereHas('user', fn ($user) => $user
            ->whereNull('suspended_at')->whereNotNull('email_verified_at')->where('role', 'professional'))
            ->with('user:id,name')->get() : collect();

        return view('child-profiles.supervised', compact('profile', 'supervised', 'activitiesAvailable', 'questionnairesAvailable',
            'preferencesAvailable', 'catalog', 'history', 'openAdventure', 'lastAdventure', 'completed', 'weekly', 'pendingActivities', 'pendingQuestionnaires', 'achievements', 'rewards', 'linkedProfessionals'));
    }

    public function own(Request $request, int $childProfile): View
    {
        return $this->panel($this->ownProfile($request, $childProfile), supervised: false);
    }

    private function ownProfile(Request $request, int $childProfile): ChildProfile
    {
        abort_unless($request->user()->isTutor() && \App\Services\StudentAutonomy::available(), 404);

        return $request->user()->childProfiles()->whereNotNull('autonomous_at')->findOrFail($childProfile);
    }

    public function preferences(Request $request, ?int $childProfile = null): RedirectResponse
    {
        $profile = $childProfile === null ? $request->attributes->get('supervised_profile') : $this->ownProfile($request, $childProfile);
        abort_unless($profile && ChildProfile::supportsStudentPreferences(), 404);
        $input = $request->validate([
            'student_avatar' => ['required', 'string', Rule::in(array_keys(StudentExperience::AVATARS))],
            'student_display' => ['required', 'string', Rule::in(array_keys(StudentExperience::DISPLAYS))],
            'student_display_name' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:/^[\p{L}\p{M}\p{N}]+(?:[ .\x{2019}\x{27}-][\p{L}\p{M}\p{N}]+)*$/uD'],
        ]);
        DB::transaction(function () use ($profile, $request, $input): void {
            $locked = ChildProfile::lockOwned($profile->id, $request->user()->id);
            $locked->forceFill(['student_avatar' => $input['student_avatar'], 'student_display' => $input['student_display']])->save();
            if (array_key_exists('student_display_name', $input)) {
                abort_unless(LearningRewards::available(), 404);
                LearningRewards::updateDisplayName($locked->id, $input['student_display_name']);
            }
        });

        return ($childProfile === null ? redirect()->route('student.supervised') : redirect()->route('student.own', $profile))
            ->with(['success' => 'Preferencias guardadas.', 'student_modal' => 'sp-profile-modal']);
    }

    public function exitForm(Request $request): View
    {
        abort_unless($request->session()->has('student.supervision'), 404);

        return view('child-profiles.supervision-exit');
    }

    public function leave(Request $request): RedirectResponse
    {
        abort_unless($request->session()->has('student.supervision'), 404);
        $request->validate(['password' => ['required', 'string', 'current_password']]);
        $request->session()->forget(['student.supervision', 'auth.password_confirmed_at']);
        $request->session()->regenerate(true);

        return redirect()->route('dashboard');
    }

    public function rewards(Request $request, ?int $childProfile = null): RedirectResponse
    {
        $profile = $childProfile === null ? $request->attributes->get('supervised_profile') : $this->ownProfile($request, $childProfile);
        abort_unless($profile && LearningRewards::available(), 404);
        $input = $request->validate(['theme' => ['sometimes', 'required', Rule::in(array_keys(LearningRewards::THEMES))],
            'reward' => ['nullable', Rule::in([...array_keys(LearningRewards::REWARDS), LearningRewards::REMOVE_OUTFIT])]]);
        LearningRewards::customize($profile, $input['theme'] ?? null, $input['reward'] ?? null);

        return ($childProfile === null ? redirect()->route('student.supervised') : redirect()->route('student.own', $profile))
            ->with(['success' => 'Personalización guardada.', 'student_modal' => 'sp-rewards-modal']);
    }
}
