<?php

namespace App\Http\Middleware;

use App\Models\QuestionnaireAssignment;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SupervisedStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $supervision = $request->session()->get('student.supervision');
        if (!$supervision) {
            return $next($request);
        }

        $user = $request->user();
        abort_unless($user?->isTutor() && $user->id === $supervision['tutor'], 403);
        if ($request->routeIs('dashboard')) {
            return redirect()->route('student.supervised');
        }
        $profile = $user->childProfiles()->find($supervision['profile']);
        if ($request->routeIs('student.supervised', 'student.leave', 'logout')) {
            $request->attributes->set('supervised_profile', $profile);
            return $next($request);
        }
        abort_unless($profile && !$profile->autonomous_at, 404);

        $allowed = match (true) {
            $request->routeIs('private-consent.state', 'student.preferences') => true,
            $request->routeIs('student.games.*', 'child-profiles.progress', 'child-profiles.activities.*', 'assigned-questionnaires.index', 'activity-assignments.index') =>
                (string) $request->route('childProfile') === (string) $profile->id,
            $request->routeIs('activity-results.store') =>
                is_scalar($request->input('child_profile_id')) && (string) $request->input('child_profile_id') === (string) $profile->id,
            $request->routeIs('assigned-questionnaires.show', 'assigned-questionnaires.store', 'assigned-questionnaires.image') =>
                QuestionnaireAssignment::query()->where('child_profile_id', $profile->id)->whereKey($request->route('assignment'))->exists(),
            default => false,
        };
        abort_unless($allowed, 403, 'El modo supervisado solo permite usar las actividades y tareas del perfil seleccionado.');
        $request->attributes->set('supervised_profile', $profile);

        return $next($request);
    }
}
