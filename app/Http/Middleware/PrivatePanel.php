<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class PrivatePanel
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs(
            'dashboard', 'child-profiles.professionals', 'child-profiles.activities.*',
            'professional.dashboard', 'professional.child-profiles.progress', 'professional.questionnaires.edit',
            'professional.questionnaires.results.show', 'assigned-questionnaires.index', 'assigned-questionnaires.show',
            'assigned-questionnaires.store', 'activity-assignments.index'
        )) {
            $request->attributes->set('consentState', self::consentState($request->user()));
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        if ($request->attributes->has('consentState')) {
            $response->headers->set('X-Lumina-Consent', $request->attributes->get('consentState'));
        }
        return $response;
    }

    public static function consentState(User $user): string
    {
        $links = DB::table('child_profile_professional');
        if ($user->isProfessional()) {
            $links->whereIn('professional_profile_id', $user->professionalProfile()->select('id')->getQuery());
        } elseif ($user->isTutor()) {
            $links->whereIn('child_profile_id', $user->childProfiles()->select('id')->getQuery());
        } else {
            abort(403);
        }
        $links = $links->orderBy('child_profile_id')->orderBy('professional_profile_id')
            ->get(['child_profile_id', 'professional_profile_id']);

        return hash_hmac('sha256', json_encode([$user->id, $user->role, $links], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }
}
