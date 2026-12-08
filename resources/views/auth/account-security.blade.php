@extends('auth.layout')

@section('title', 'Seguridad de la cuenta')

@section('content')
<style>
    body.lumina-auth { display: block; padding: 0; min-height: 100vh; background: #F7F6F0; }
    .security-layout { margin: 0 auto; padding: 0 1rem 4rem; }
    .security-layout > header {
        position: sticky; top: 0; z-index: 10;
        background: rgba(247,246,240,.96); border-bottom: 1px solid #D7DED4;
        backdrop-filter: blur(14px); padding: .85rem 0 .95rem; margin-bottom: 1.75rem;
    }
    .security-layout > header h1 { font-size: 1.5rem; margin: .15rem 0 .2rem; letter-spacing: -.03em; }
    .security-layout > header > p:not(.status):not(.errors) { margin: 0; color: #53635b; font-size: .88rem; }
    .status { display: block; margin-top: .5rem; padding: 8px 12px; background: #e6f4ef; border-radius: 8px; border: 1px solid #c8dbd4; color: #105446; font-size: .85rem; font-weight: 600; }
    .security-grid { display: grid; grid-template-columns: repeat(auto-fill,minmax(min(100%,20rem),1fr)); gap: 14px; }
    .card { padding: 20px 22px; }
    .card h2 { margin-top: 0; font-size: 1.05rem; }
    .card > p, .card .email { font-size: .88rem; color: #53635b; margin: 4px 0 10px; line-height: 1.55; }
    .card .email { font-weight: 600; color: #25342F; }
    .verified-label { display: inline-block; padding: 3px 10px; background: #e6f4ef; color: #105446; border-radius: 999px; font-size: .78rem; font-weight: 700; margin: 2px 0 10px; }
    .field { margin-bottom: 14px; }
    .field label { display: block; margin-bottom: 5px; font-size: .88rem; font-weight: 700; color: #25342F; }
    .field input[type=password] { width: 100%; padding: 9px 12px; border: 1px solid #D7DED4; border-radius: 9px; font: inherit; font-size: .9rem; color: #25342F; background: #fff; outline: none; }
    .field input[type=password]:focus { border-color: #176B5B; box-shadow: 0 0 0 3px rgba(23,107,91,.12); }
    .field-error { display: block; margin-top: 5px; color: #b42318; font-size: .82rem; }
    .security-setup { padding: 24px 26px; }
    .security-setup h2 { margin-top: 0; }
    .security-setup ol { padding-left: 1.4rem; color: #53635b; font-size: .9rem; line-height: 1.65; }
    .security-setup .setup-qr { margin: 1rem 0; }
    .security-setup .setup-qr svg { max-width: 180px; display: block; border-radius: 10px; overflow: hidden; }
    .security-setup .setup-key { background: #f0f0f0; border-radius: 8px; padding: 10px 14px; font-size: .82rem; overflow-wrap: break-word; }
    .otp-field { width: 100%; max-width: 160px; padding: 10px 12px; border: 1.5px solid #D7DED4; border-radius: 9px; font: inherit; font-size: 1.3rem; font-weight: 700; letter-spacing: .2em; text-align: center; color: #25342F; outline: none; }
    .otp-field:focus { border-color: #176B5B; box-shadow: 0 0 0 3px rgba(23,107,91,.12); }
    .recovery-codes { list-style: none; padding: 0; display: grid; grid-template-columns: repeat(auto-fill,minmax(10rem,1fr)); gap: 6px; margin: .75rem 0; }
    .recovery-codes li code { display: block; padding: 7px 10px; background: #f4f8f6; border-radius: 7px; font-family: monospace; font-size: .9rem; color: #25342F; }
    .security-setup > a { display: inline-block; margin-bottom: 1rem; font-size: .88rem; color: #176B5B; font-weight: 600; }
</style>
    @php
        $account = auth()->user();
        $available = \App\Models\User::supportsTwoFactor();
        $active = $available && $account->hasEnabledTwoFactorAuthentication();
        $pending = $available && $account->two_factor_secret && !$active;
    @endphp
    <main class="security-layout">
        <header>
            <a class="brand" href="{{ route('dashboard') }}">Lúmina · Volver al panel</a>
            <h1>Seguridad de la cuenta</h1>
            <p>Gestiona el acceso a tu cuenta y el cierre de otras sesiones.</p>
            @if (session('status') && !str_starts_with(session('status'), 'two-factor-') && session('status') !== 'recovery-codes-generated')
                <p class="status" role="status">{{ session('status') }}</p>
            @endif
            @switch(session('status'))
                @case('two-factor-authentication-enabled')
                    <p class="status" role="status">Se generó una clave. Confírmala con tu aplicación.</p>
                    @break
                @case('two-factor-authentication-confirmed')
                    <p class="status" role="status">Verificación activada. Guarda tus códigos de recuperación.</p>
                    @break
                @case('two-factor-authentication-disabled')
                    <p class="status" role="status">La clave y los códigos anteriores se eliminaron.</p>
                    @break
                @case('recovery-codes-generated')
                    <p class="status" role="status">Se generaron nuevos códigos de recuperación.</p>
                    @break
            @endswitch
            @error('google') <p class="errors" role="alert">{{ $message }}</p> @enderror
        </header>

        @unless ($showFactors)
            <div class="security-grid">
                <section class="card">
                    <h2>Cuenta y acceso con Google</h2>
                    <p class="email">{{ $account->email }}</p>
                    @if ($account->google_id)
                        <p class="verified-label">Google vinculado</p>
                    @else
                        <p>Vincula una cuenta de Google con el mismo correo verificado. Te pediremos confirmar tu contraseña de Lúmina.</p>
                        <a class="button button-secondary" href="{{ route('account.google.link') }}">Vincular Google</a>
                    @endif
                </section>
                <section class="card">
                    <h2>Contraseña</h2>
                    <p>Tu contraseña de Lúmina sirve para acceder con correo y confirmar cambios de seguridad.</p>
                    <p>Para crear una nueva, cierra sesión y usa «¿Olvidaste tu contraseña?» en la pantalla de inicio de sesión.</p>
                </section>
                <section class="card">
                    <h2>Verificación en dos pasos</h2>
                    <p class="verified-label">{{ !$available ? 'No disponible' : ($active ? 'Activada' : ($pending ? 'Configuración pendiente' : 'Sin activar')) }}</p>
                    @if ($available)
                        <a class="button button-secondary" href="{{ route('account.two-factor') }}">Gestionar verificación</a>
                    @endif
                </section>
                <section class="card">
                    <h2>Sesiones y dispositivos</h2>
                    <p>Confirma tu contraseña para cerrar las demás sesiones y conservar esta.</p>
                    <form method="POST" action="{{ route('account.sessions.close') }}">
                        @csrf
                        <div class="field">
                            <label for="other-sessions-password">Contraseña actual</label>
                            <input type="password" id="other-sessions-password" name="password" autocomplete="current-password" required
                                @if ($errors->has('password')) aria-invalid="true" aria-describedby="other-sessions-error" @endif>
                            @error('password') <p class="field-error" role="alert" id="other-sessions-error">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="button-secondary">Cerrar otras sesiones</button>
                    </form>
                </section>
                <section class="card">
                    <h2>Códigos de recuperación</h2>
                    @if ($active)
                        <p>Úsalos si pierdes acceso a tu aplicación. Cada código sirve una sola vez.</p>
                        <a class="button button-secondary" href="{{ route('account.two-factor') }}#codigos">Gestionar códigos</a>
                    @else
                        <p>Estarán disponibles al confirmar la verificación en dos pasos.</p>
                    @endif
                </section>
            </div>
        @else
            <a href="{{ route('account.security') }}">Volver a Seguridad</a>
            <section class="card security-setup">
                <h2>Verificación en dos pasos</h2>
                @if ($account->requiresTwoFactor() && !$active)
                    <p class="field-help">Tu rol requiere completar esta configuración antes de entrar al panel.</p>
                @endif
                @if (!$available)
                    <p>La verificación en dos pasos no está disponible en este entorno.</p>
                @elseif (!$active)
                    <ol>
                        <li>Descarga una aplicación de autenticación, como Google Authenticator.</li>
                        <li>Abre la aplicación.</li>
                        <li>Elige la opción para agregar una cuenta.</li>
                        <li>Escanea el código QR de Lúmina.</li>
                        <li>Introduce el código temporal de seis dígitos.</li>
                        <li>Guarda los códigos de recuperación en un lugar privado.</li>
                    </ol>
                    @if (!$pending)
                        <form action="{{ route('two-factor.enable') }}" method="POST">
                            @csrf
                            <button type="submit">Generar código QR</button>
                        </form>
                    @else
                        <div class="setup-qr" aria-hidden="true">{!! $account->twoFactorQrCodeSvg() !!}</div>
                        <details>
                            <summary>Mostrar clave de configuración manual</summary>
                            <p class="setup-key"><code>{{ \Laravel\Fortify\Fortify::currentEncrypter()->decrypt($account->two_factor_secret) }}</code></p>
                        </details>
                        <form action="{{ route('two-factor.confirm') }}" method="POST">
                            @csrf
                            <label for="setup-code">Código de seis dígitos</label>
                            <input class="otp-field" id="setup-code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code"
                                pattern="[0-9]{6}" maxlength="6" required
                                @if ($errors->has('code')) aria-invalid="true" aria-describedby="setup-code-error" @endif>
                            @error('code') <p class="field-error" role="alert" id="setup-code-error">{{ $message }}</p> @enderror
                            <button type="submit">Confirmar activación</button>
                        </form>
                    @endif
                @else
                    <p class="verified-label">Activada</p>
                    <p>Al iniciar sesión, Lúmina te pedirá un código temporal después de validar tu contraseña o tu cuenta de Google.</p>
                @endif
                @if ($pending || ($active && !$account->requiresTwoFactor()))
                    <form action="{{ route('two-factor.disable') }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button-secondary">{{ $active ? 'Desactivar verificación' : 'Cancelar configuración' }}</button>
                    </form>
                @elseif ($active && $account->requiresTwoFactor())
                    <p>Tu rol requiere mantener activa la verificación en dos pasos.</p>
                @endif
            </section>
            @if ($active)
                <section id="codigos" class="card security-setup">
                    <h2>Códigos de recuperación</h2>
                    <p>Guárdalos en un lugar privado. Generar nuevos códigos invalida los anteriores.</p>
                    <details @if (in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true)) open @endif>
                        <summary>Ver códigos de recuperación</summary>
                        <ul class="recovery-codes">
                            @foreach ($account->recoveryCodes() as $code)
                                <li><code>{{ $code }}</code></li>
                            @endforeach
                        </ul>
                    </details>
                    <form action="{{ route('two-factor.regenerate-recovery-codes') }}" method="POST">
                        @csrf
                        <button type="submit" class="button-secondary">Generar nuevos códigos</button>
                    </form>
                </section>
            @endif
        @endunless
    </main>
@endsection
