<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Rules\ValidTurnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirectLink(Request $request): SymfonyRedirectResponse
    {
        abort_unless(!$request->user()->google_id, 409, 'Tu cuenta ya tiene un acceso vinculado.');
        return $this->redirectForAccountType($request, $request->user()->role, $request->user()->id);
    }
    /**
     * Enviar al tutor al consentimiento oficial de Google.
     */
    public function redirect(Request $request): SymfonyRedirectResponse
    {
        return $this->redirectForAccountType($request, 'tutor');
    }

    /**
     * Enviar al profesional al consentimiento oficial de Google.
     */
    public function redirectProfessional(
        Request $request
    ): SymfonyRedirectResponse {
        return $this->redirectForAccountType(
            $request,
            'professional'
        );
    }

    /**
     * Procesar la respuesta enviada por Google.
     */
    public function callback(Request $request): RedirectResponse
    {
        $accountType = $this->requestedAccountType($request);
        $errorRoute = $request->user() ? 'account.security' : ($accountType === 'professional' ? 'professional.register' : 'login');
        $expectedState = $request->session()->get('state');
        $returnedState = $request->query('state');
        // A late callback must not consume the state for a newer selection.
        if (is_string($expectedState) && (!is_string($returnedState) || !hash_equals($expectedState, $returnedState))) {
            return $this->googleError($errorRoute);
        }

        $link = $request->session()->pull('google_link');
        $request->session()->forget('google_account_type');
        if ($request->user() && (!$link || $link['user'] !== $request->user()->id || $link['expires'] < now()->timestamp
            || $request->session()->get('auth.password_confirmed_at', 0) < now()->timestamp - config('auth.password_timeout'))) {
            return $this->googleError($errorRoute);
        }
        if ($link && !$request->user()) return $this->googleError($errorRoute);

        if ($request->query('error') !== null) {
            $request->session()->forget('state');
            return $this->googleError($errorRoute, 'Se canceló el acceso con Google. Puedes volver a elegir una cuenta.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return $this->googleError($errorRoute);
        }

        $googleId = trim((string) $googleUser->getId());
        $email = Str::lower(
            trim((string) $googleUser->getEmail())
        );
        $name = trim((string) $googleUser->getName());

        $verifiedEmail = (
            data_get($googleUser->user, 'verified_email')
            ?? data_get($googleUser->user, 'email_verified')
            ?? false
        );

        if (
            $googleId === ''
            || $email === ''
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($googleId) > 255
            || strlen($email) > 255
            || $verifiedEmail !== true
        ) {
            return redirect()
                ->route($errorRoute)
                ->withErrors([
                    'google' => 'Google no proporcionó un correo electrónico verificado.',
                ]);
        }

        if ($link) return $this->link($request, $googleId, $email);

        $user = User::query()->where('google_id', $googleId)->first();

        if ($user !== null) {
            return $this->login($request, $user);
        }
        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return $this->googleError($errorRoute, 'Para vincular Google con una cuenta existente, inicia sesión con tu contraseña y abre Seguridad de la cuenta.');
        }

        $defaultName = $accountType === 'professional'
            ? 'Profesional de Lúmina'
            : 'Tutor de Lúmina';
        $hostedDomain = data_get($googleUser->user, 'hd');
        $domain = str($email)->afterLast('@')->toString();

        $request->session()->regenerate(true);
        $request->session()->put('google_registration', [
            'google_id' => $googleId,
            'name' => $name !== '' ? $name : $defaultName,
            'email' => $email,
            'avatar_url' => $this->safeAvatarUrl(
                $googleUser->getAvatar()
            ),
            'account_type' => $accountType,
            'expires' => now()->timestamp + 600,
            'authoritative_email' => $domain === 'gmail.com' || (is_string($hostedDomain) && strtolower($hostedDomain) === $domain),
        ]);

        $request->session()->forget('google_account_type');

        return redirect()->route('auth.google.complete');
    }

    /**
     * Mostrar el formulario adicional de NexoAprende.
     */
    public function showCompletion(
        Request $request
    ): RedirectResponse|View {
        $googleRegistration = $this->pendingRegistration($request);

        if (! is_array($googleRegistration)) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => 'La solicitud de registro con Google expiró.',
                ]);
        }

        return view('auth.complete-google-registration', [
            'googleRegistration' => $googleRegistration,
            'isProfessional' => (
                ($googleRegistration['account_type'] ?? 'tutor')
                === 'professional'
            ),
        ]);
    }

    /**
     * Crear la cuenta local vinculada con Google.
     */
    public function storeCompletion(
        Request $request
    ): RedirectResponse {
        $googleRegistration = $this->pendingRegistration($request);

        if (! is_array($googleRegistration)) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => 'La solicitud de registro con Google expiró.',
                ]);
        }

        $accountType = (
            ($googleRegistration['account_type'] ?? 'tutor')
            === 'professional'
        )
            ? 'professional'
            : 'tutor';

        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'password' => [
                'required',
                'confirmed',
                Password::defaults(),
            ],
            'terms' => [
                'accepted',
            ],
            'cf-turnstile-response' => ['required', new ValidTurnstile('signup_google')],
        ];

        if ($accountType === 'professional') {
            $rules = array_merge($rules, [
                'specialty' => [
                    'required',
                    'string',
                    'max:100',
                ],
                'license_number' => [
                    'required',
                    'string',
                    'max:80',
                    Rule::unique(
                        'professional_profiles',
                        'license_number'
                    ),
                ],
                'years_experience' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:60',
                ],
                'biography' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],
            ]);
        }

        $validated = $request->validate($rules);

        if (User::query()->where('google_id', $googleRegistration['google_id'])->orWhereRaw('LOWER(email) = ?', [$googleRegistration['email']])->exists()) {
            $request->session()->forget('google_registration');
            return $this->googleError('login');
        }
        try {
        $user = DB::transaction(function () use (
            $validated,
            $googleRegistration,
            $accountType
        ): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $googleRegistration['email'],
                'password' => $validated['password'],
                'role' => $accountType,
                'google_id' => $googleRegistration['google_id'],
                'avatar_url' => (
                    $googleRegistration['avatar_url'] ?? null
                ),
            ]);

            $user->forceFill([
                'email_verified_at' => !empty($googleRegistration['authoritative_email']) ? now() : null,
            ])->save();

            if ($accountType === 'professional') {
                $user->professionalProfile()->create([
                    'specialty' => $validated['specialty'],
                    'license_number' => (
                        $validated['license_number']
                    ),
                    'years_experience' => (
                        $validated['years_experience']
                    ),
                    'biography' => (
                        $validated['biography'] ?? null
                    ),
                ]);
            }

            return $user;
        });
        } catch (UniqueConstraintViolationException) {
            $request->session()->forget('google_registration');
            return $this->googleError('login');
        }

        $request->session()->forget('google_registration');
        if (!$user->hasVerifiedEmail()) event(new Registered($user));
        return $this->login($request, $user);
    }

    private function pendingRegistration(Request $request): ?array
    {
        $pending = $request->session()->get('google_registration');
        if (!is_array($pending) || ($pending['expires'] ?? 0) < now()->timestamp) {
            $request->session()->forget('google_registration');
            return null;
        }
        return $pending;
    }

    private function login(Request $request, User $user): RedirectResponse
    {
        $request->session()->forget(['google_registration', 'login']);
        if ($user->isSuspended()) {
            return $this->googleError('login');
        }
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->id, 'login.remember' => false]);
            TwoFactorAuthenticationChallenged::dispatch($user);
            return redirect()->route('two-factor.login');
        }
        Auth::login($user);
        $request->session()->regenerate();
        if (!$user->hasVerifiedEmail()) return redirect()->route('verification.notice');
        return redirect()->intended(route($user->isProfessional() ? 'professional.dashboard' : 'dashboard'));
    }

    private function link(Request $request, string $googleId, string $email): RedirectResponse
    {
        try {
            $linked = DB::transaction(function () use ($request, $googleId, $email): bool {
                $local = User::query()->lockForUpdate()->findOrFail($request->user()->id);
                if (!$local->hasVerifiedEmail() || $local->google_id || strtolower($local->email) !== $email
                    || User::query()->where('google_id', $googleId)->exists()) return false;
                $local->forceFill(['google_id' => $googleId])->save();
                return true;
            });
        } catch (UniqueConstraintViolationException) {
            $linked = false;
        }
        return $linked ? redirect()->route('account.security')->with('status', 'Cuenta de Google vinculada.')
            : $this->googleError('account.security');
    }

    private function googleError(string $route, string $message = 'No fue posible completar el acceso con Google. Inténtalo nuevamente.'): RedirectResponse
    {
        return redirect()->route($route)->withErrors(['google' => $message]);
    }

    /**
     * Guardar el tipo de cuenta antes de salir hacia Google.
     */
    private function redirectForAccountType(
        Request $request,
        string $accountType,
        ?int $linkUser = null,
    ): SymfonyRedirectResponse {
        $request->session()->forget(['google_registration', 'google_link', 'state', 'login']);
        $request->session()->put(
            'google_account_type',
            $accountType
        );
        if ($linkUser !== null) $request->session()->put('google_link', ['user' => $linkUser, 'expires' => now()->timestamp + 300]);

        try {
            return Socialite::driver('google')->scopes(['openid', 'profile', 'email'])
                ->with(['prompt' => 'select_account'])->redirect();
        } catch (Throwable) {
            $request->session()->forget(['google_link', 'google_account_type', 'state']);
            return $this->googleError($linkUser ? 'account.security' : 'login');
        }
    }

    /**
     * Recuperar únicamente tipos de cuenta permitidos.
     */
    private function requestedAccountType(
        Request $request
    ): string {
        $accountType = $request->session()
            ->get('google_account_type', 'tutor');

        return $accountType === 'professional'
            ? 'professional'
            : 'tutor';
    }

    /**
     * Admitir únicamente fotografías remotas mediante HTTPS.
     */
    private function safeAvatarUrl(
        ?string $avatarUrl
    ): ?string {
        if (
            $avatarUrl === null
            || filter_var(
                $avatarUrl,
                FILTER_VALIDATE_URL
            ) === false
            || parse_url(
                $avatarUrl,
                PHP_URL_SCHEME
            ) !== 'https'
        ) {
            return null;
        }

        return Str::limit($avatarUrl, 2048, '');
    }
}
