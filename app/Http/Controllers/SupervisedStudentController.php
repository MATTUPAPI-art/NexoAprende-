<?php

namespace App\Http\Controllers;

use App\Models\ActivityAssignment;
use App\Models\QuestionnaireAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class SupervisedStudentController extends Controller
{
    public function start(Request $request, int $childProfile): RedirectResponse
    {
        abort_unless($request->user()->isTutor(), 403);
        $profile = $request->user()->childProfiles()->findOrFail($childProfile);
        $request->session()->forget(['auth.password_confirmed_at', 'url.intended', 'google_link', 'state']);
        $request->session()->regenerate(true);
        $request->session()->put('student.supervision', ['tutor' => $request->user()->id, 'profile' => $profile->id]);
        Cookie::queue(Cookie::forget(Auth::guard('web')->getRecallerName()));

        return redirect()->route('student.supervised');
    }

    public function show(Request $request): View
    {
        $profile = $request->attributes->get('supervised_profile');
        abort_unless($request->session()->has('student.supervision'), 404);
        $activitiesAvailable = ActivityAssignment::available();
        $questionnairesAvailable = QuestionnaireAssignment::responsesAvailable();

        return view('child-profiles.supervised', compact('profile', 'activitiesAvailable', 'questionnairesAvailable'));
    }

    public function leave(Request $request): RedirectResponse
    {
        abort_unless($request->session()->has('student.supervision'), 404);
        $request->validate(['password' => ['required', 'string', 'current_password']]);
        $request->session()->forget(['student.supervision', 'auth.password_confirmed_at']);
        $request->session()->regenerate(true);

        return redirect()->route('dashboard');
    }
}
