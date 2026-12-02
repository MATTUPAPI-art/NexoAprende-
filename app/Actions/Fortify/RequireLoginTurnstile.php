<?php

namespace App\Actions\Fortify;

use App\Rules\ValidTurnstile;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class RequireLoginTurnstile
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (self::required($request, $request->input(Fortify::username()))) {
            $request->validate(['cf-turnstile-response' => ['bail', 'required', new ValidTurnstile('signin_password')]]);
        }

        return $next($request);
    }

    public static function required(Request $request, mixed $username): bool
    {
        return RateLimiter::tooManyAttempts(self::identityKey($request, $username), 3)
            || RateLimiter::tooManyAttempts(self::addressKey($request), 10);
    }

    public static function recordFailure(Request $request): void
    {
        RateLimiter::hit(self::identityKey($request, $request->input(Fortify::username())), 300);
        RateLimiter::hit(self::addressKey($request), 300);
    }

    public static function clearIdentity(Request $request): void
    {
        RateLimiter::clear(self::identityKey($request, $request->input(Fortify::username())));
    }

    private static function identityKey(Request $request, mixed $username): string
    {
        $email = is_string($username) ? Str::lower(trim($username)) : '';

        return 'turnstile:password:identity:'.hash('sha256', $email.'|'.$request->ip());
    }

    private static function addressKey(Request $request): string
    {
        return 'turnstile:password:address:'.hash('sha256', (string) $request->ip());
    }
}
