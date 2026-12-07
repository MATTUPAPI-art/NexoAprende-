<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Symfony\Component\HttpFoundation\Response;

class AccountProtection
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('es');
        $challenge = $request->routeIs('two-factor.login', 'two-factor.login.store');
        if ($request->routeIs('two-factor.*')) {
            abort_unless(User::supportsTwoFactor(), 404);
            if (!$challenge && $request->user() && !$request->user()->hasVerifiedEmail()) return redirect()->route('verification.notice');
        }
        $limit = match ($request->route()?->getName()) {
            'register.store', 'password.email' => [5, 300],
            'password.update', 'password.confirm.store', 'two-factor.confirm' => [10, 300],
            default => null,
        };
        if ($limit) {
            $key = $request->route()->getName().'|'.$request->ip();
            if (RateLimiter::tooManyAttempts($key, $limit[0])) {
                abort(429, 'Demasiados intentos. Espera unos minutos y vuelve a intentarlo.');
            }
            RateLimiter::hit($key, $limit[1]);
        }
        if ($request->routeIs('login.store', 'register.store', 'password.email', 'password.update') && $request->has('email')) {
            $request->validate(['email' => ['bail', 'required', 'string', 'email', 'max:255']]);
        }
        if ($request->routeIs('password.update')) $request->validate(['token' => ['required', 'string', 'max:255'], 'email' => ['required', 'string', 'email']]);
        if ($request->routeIs('two-factor.login.store', 'two-factor.confirm')) {
            $request->validate(['code' => ['nullable', 'string', 'regex:/^\d{6}$/D'], 'recovery_code' => ['nullable', 'string', 'max:128']]);
        }
        $dispatch = fn () => match (true) {
            $challenge => $this->validateChallenge($request, $next),
            $request->routeIs('two-factor.*') => $this->manageFactor($request, $next),
            default => $next($request),
        };
        $key = match (true) {
            $request->routeIs('password.update') => 'reset:'.hash('sha256', strtolower($request->input('email'))),
            $request->routeIs('two-factor.login.store') => 'challenge:'.$request->session()->get('login.id', 'guest'),
            $request->routeIs('two-factor.*') && ! $challenge && $request->user()?->requiresTwoFactor()
                => 'challenge:'.$request->user()->id,
            default => null,
        };
        try {
            $response = $key ? Cache::lock($key, 15)->block(3, $dispatch) : $dispatch();
        } catch (LockTimeoutException) {
            abort(429, 'Hay otra comprobación en curso. Espera unos segundos y vuelve a intentarlo.');
        }
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        return $response;
    }

    private function manageFactor(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->requiresTwoFactor()) {
            $user->refresh();
        }

        return app(RequirePrivilegedMfa::class)->handle($request, $next, 'setup');
    }

    private function validateChallenge(Request $request, Closure $next): Response
    {
        $user = User::find($request->session()->get('login.id'));
        $started = $request->session()->get('login.started_at');
        $expected = $request->session()->get('login.revision');
        if (!$user?->hasEnabledTwoFactorAuthentication() || $user->isSuspended() || !is_int($started) || $started < now()->timestamp - 300
            || !is_string($expected) || !hash_equals(self::challengeRevision($user), $expected)) {
            $request->session()->forget('login');
            return $request->expectsJson() ? response()->json(['message' => 'El inicio de sesión expiró.'], 401)
                : redirect()->route('login')->withErrors(['email' => 'El inicio de sesión expiró. Inténtalo de nuevo.']);
        }
        return $next($request);
    }

    public static function challengeRevision(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->getAuthPassword().'|'.$user->two_factor_secret.'|'.(int) $user->access_revision, (string) config('app.key'));
    }
}
