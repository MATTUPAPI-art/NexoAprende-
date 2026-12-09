<?php

namespace App\Http\Middleware;

use App\Models\ProfessionalConsent;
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
            'dashboard', 'child-profiles.professionals', 'child-profiles.progress', 'child-profiles.activities.*',
            'professional.dashboard', 'professional.child-profiles.progress', 'professional.questionnaires.edit',
            'professional.questionnaires.results.show', 'professional.questionnaires.responses.index',
            'assigned-questionnaires.index', 'assigned-questionnaires.show',
            'assigned-questionnaires.store', 'activity-assignments.index'
        )) {
            $request->attributes->set('consentState', self::consentState($request->user(), $request->attributes->get('supervised_profile')?->id));
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        if ($request->attributes->has('consentState')) {
            $response->headers->set('X-Lumina-Consent', $request->attributes->get('consentState'));
        }
        return $response;
    }

    public static function consentState(User $user, ?int $supervisedProfile = null): string
    {
        $links = DB::table('child_profile_professional');
        if ($user->isProfessional()) {
            $links->whereIn('professional_profile_id', $user->professionalProfile()->select('id')->getQuery());
        } elseif ($user->isTutor()) {
            $links->whereIn('child_profile_id', $user->childProfiles()->select('id')->getQuery());
            if ($supervisedProfile !== null) {
                $links->where('child_profile_id', $supervisedProfile);
            }
        } elseif ($user->isAdministrator()) {
            return hash_hmac('sha256', 'admin:'.$user->id, (string) config('app.key'));
        } else {
            abort(403);
        }
        $columns = ['id', 'child_profile_id', 'professional_profile_id'];
        if (ProfessionalConsent::available()) {
            $columns = array_merge($columns, array_keys(ProfessionalConsent::SCOPES));
        }
        $links = $links->orderBy('child_profile_id')->orderBy('professional_profile_id')->get($columns);

        return hash_hmac('sha256', json_encode([$user->id, $user->role, $supervisedProfile, $links], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }
}
