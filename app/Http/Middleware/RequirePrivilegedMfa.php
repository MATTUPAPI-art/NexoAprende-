<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequirePrivilegedMfa
{
    public function handle(Request $request, Closure $next, string $scope = 'panel'): Response
    {
        $user = $request->user();
        if (! $user?->requiresTwoFactor()) {
            return $next($request);
        }

        $active = $user->hasEnabledTwoFactorAuthentication();
        if ($active) {
            if (hash_equals(self::proof($user), (string) $request->session()->get('auth.mfa_proof', ''))) {
                abort_if($request->routeIs('two-factor.disable'), 403, 'Tu rol requiere verificación en dos pasos.');

                return $next($request);
            }

            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Vuelve a iniciar sesión con verificación en dos pasos.'], 401)
                : redirect()->route('login')->withErrors(['email' => 'Vuelve a iniciar sesión con verificación en dos pasos.']);
        }

        if ($scope === 'setup' && $request->routeIs('account.two-factor', 'two-factor.*')) {
            abort_if($request->routeIs('two-factor.recovery-codes', 'two-factor.regenerate-recovery-codes'), 403);

            return $next($request);
        }

        abort_if($request->expectsJson(), 403, 'Configura la verificación en dos pasos para acceder al panel.');

        return redirect()->route('account.two-factor');
    }

    public static function proof(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->two_factor_secret, (string) config('app.key'));
    }
}
