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
        if (!$user) {
            $request->session()->forget('student.supervision');

            return $next($request);
        }
        if ($request->routeIs('logout')) {
            return $next($request);
        }
        if (!$user->isTutor() || $user->id !== ($supervision['tutor'] ?? null)) {
            return $this->blocked($request, 403, false);
        }
        if ($request->routeIs('dashboard')) {
            return redirect()->route('student.supervised');
        }
        $profile = $user->childProfiles()->whereNull('autonomous_at')->find($supervision['profile'] ?? null);
        if ($request->routeIs('student.supervised', 'student.exit', 'student.leave')) {
            $request->attributes->set('supervised_profile', $profile);
            return $next($request);
        }
        if (!$profile) {
            return $this->blocked($request, 404, true);
        }

        $allowed = match (true) {
            $request->routeIs('private-consent.state', 'student.preferences', 'student.rewards', 'student.background', 'foxy.student') => true,
            $request->routeIs('student.games.*', 'child-profiles.progress', 'child-profiles.activities.*', 'assigned-questionnaires.index', 'activity-assignments.index',
                'child-profiles.professionals.presentation', 'child-profiles.professionals.photo') =>
                (string) $request->route('childProfile') === (string) $profile->id,
            $request->routeIs('activity-results.store') =>
                is_scalar($request->input('child_profile_id')) && (string) $request->input('child_profile_id') === (string) $profile->id,
            $request->routeIs('assigned-questionnaires.show', 'assigned-questionnaires.store', 'assigned-questionnaires.image') =>
                QuestionnaireAssignment::query()->where('child_profile_id', $profile->id)->whereKey($request->route('assignment'))->exists(),
            default => false,
        };
        if (!$allowed) {
            return $this->blocked($request, 403, true);
        }
        $request->attributes->set('supervised_profile', $profile);

        $response = $next($request);

        return $response->getStatusCode() === 403 && !$request->expectsJson()
            ? $this->blocked($request, 403, true) : $response;
    }

    private function blocked(Request $request, int $status, bool $canExit): Response
    {
        $message = $status === 404 ? 'El perfil seleccionado ya no está disponible.'
            : 'Esta sección está restringida durante el modo supervisado.';
        abort_if($request->expectsJson(), $status, $message);

        return response()->view('child-profiles.supervision-blocked', compact('message', 'canExit'), $status)
            ->header('Cache-Control', 'private, no-store');
    }
}
