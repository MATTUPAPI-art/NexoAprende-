<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\RequireLoginTurnstile;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Middleware\AccountProtection;
use App\Http\Middleware\RequirePrivilegedMfa;
use App\Http\Responses\NeutralPasswordRecovery;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable;
use Laravel\Fortify\Features;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, NeutralPasswordRecovery::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, NeutralPasswordRecovery::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(
            ResetUserPassword::class
        );

        Fortify::registerView(function () {
            return view('auth.register');
        });

        Fortify::loginView(fn (Request $request) => view('auth.login', [
            'requiresChallenge' => RequireLoginTurnstile::required($request, $request->old(Fortify::username())),
        ]));
        Fortify::authenticateThrough(fn () => [
            config('fortify.limiters.login') ? null : EnsureLoginIsNotThrottled::class,
            config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
            RequireLoginTurnstile::class,
            Features::enabled(Features::twoFactorAuthentication()) ? RedirectsIfTwoFactorAuthenticatable::class : null,
            AttemptToAuthenticate::class,
            PrepareAuthenticatedSession::class,
        ]);
        Fortify::authenticateUsing(function (Request $request) {
            $provider = Auth::guard(config('fortify.guard'))->getProvider();
            $credentials = $request->only(Fortify::username(), 'password');

            return (new Timebox)->call(function (Timebox $timebox) use ($provider, $credentials) {
                $user = $provider->retrieveByCredentials($credentials);
                if (!$user || !$provider->validateCredentials($user, $credentials) || $user->isSuspended()) {
                    return null;
                }
                $provider->rehashPasswordIfRequired($user, $credentials);
                $timebox->returnEarly();

                return $user;
            }, 200000);
        });
        Event::listen(Failed::class, function (): void {
            if (request()->routeIs('login.store')) {
                RequireLoginTurnstile::recordFailure(request());
            }
        });

        Fortify::requestPasswordResetLinkView(function () {
            return view('auth.forgot-password');
        });

        Fortify::resetPasswordView(function (Request $request) {
            return view('auth.reset-password', [
                'request' => $request,
            ]);
        });
        Fortify::verifyEmailView(function () {
    return view('auth.verify-email');
});

        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));

        Event::listen(Login::class, function (Login $event): void {
            $guard = Auth::guard($event->guard);
            $request = request();
            if ($guard instanceof SessionGuard && $request->hasSession()) {
                if ($request->routeIs('login.store')) {
                    RequireLoginTurnstile::clearIdentity($request);
                }
                $request->session()->forget(['login', 'google_registration', 'google_account_type', 'google_link', 'state']);
                $request->session()->forget('auth.mfa_proof');
                $request->session()->put('auth.access_revision', (int) $event->user->access_revision);
                if ($request->attributes->get('mfa_verified_user') === $event->user->getAuthIdentifier()) {
                    $request->session()->put('auth.mfa_proof', RequirePrivilegedMfa::proof($event->user));
                }
                $request->session()->put(
                    'password_hash_'.$event->guard,
                    $guard->hashPasswordForCookie($event->user->getAuthPassword()),
                );
            }
        });

        Event::listen(ValidTwoFactorAuthenticationCodeProvided::class, function ($event): void {
            if (request()->routeIs('two-factor.login.store')) {
                request()->attributes->set('mfa_verified_user', $event->user->getAuthIdentifier());
            }
        });
        Event::listen(TwoFactorAuthenticationConfirmed::class, function ($event): void {
            if (request()->routeIs('two-factor.confirm') && request()->user()?->is($event->user)) {
                request()->session()->regenerate(true);
                request()->session()->put('auth.mfa_proof', RequirePrivilegedMfa::proof($event->user));
            }
        });

        Event::listen(TwoFactorAuthenticationChallenged::class, function ($event): void {
            if (request()->routeIs('login.store')) {
                RequireLoginTurnstile::clearIdentity(request());
            }
            request()->session()->regenerate(true);
            request()->session()->forget(['google_registration', 'google_account_type', 'google_link', 'state']);
            request()->session()->put([
                'login.started_at' => now()->timestamp,
                'login.revision' => AccountProtection::challengeRevision($event->user),
            ]);
        });
        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $event->user->getAuthIdentifier())->delete();
            }
        });

        RateLimiter::for('login', function (Request $request) {
            $input = $request->input(Fortify::username());
            $email = is_string($input) ? Str::lower(trim($input)) : '';
            return [
                Limit::perMinute(5)->by('identity:'.hash('sha256', $email.'|'.$request->ip())),
                Limit::perMinute(30)->by('address:'.$request->ip()),
            ];
        });
        RateLimiter::for('two-factor', fn (Request $request) => [
            Limit::perMinute(5)->by('challenge:'.$request->session()->get('login.id').'|'.$request->ip()),
            Limit::perMinute(20)->by('challenge-address:'.$request->ip()),
        ]);
    }
}
