<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | Lúmina</title>
    @vite(['resources/css/auth-controls.css', 'resources/js/password-visibility.js'])
</head>

<body class="lumina-auth">
    <main class="auth-shell">
        <section class="presentation">
            <a class="brand" href="{{ route('inicio') }}">
                Lúmina
            </a>

            <div>
                <h1>Volvamos a aprender juntos.</h1>

                <p>
                    Ingresa para acompañar el desarrollo de habilidades,
                    revisar avances y continuar las actividades educativas.
                </p>
            </div>

            <div class="support-note">
                Lúmina ofrece acompañamiento educativo y seguimiento
                descriptivo. No reemplaza una evaluación ni un diagnóstico
                realizado por profesionales.
            </div>
        </section>

        <section class="form-section">
            <div class="form-container">
                <header class="form-header">
                    <h2>Iniciar sesión</h2>

                    <p>
                        Accede con Google o utiliza tu correo y contraseña.
                    </p>
                </header>

                @if (session('status'))
                    <div class="status-message" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="errors" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="google-access">
                    <a
                        class="google-button"
                        href="{{ route('auth.google.redirect') }}"
                    >
                        <svg
                            class="google-icon"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
                            <path
                                fill="#4285F4"
                                d="M21.6 12.23c0-.71-.06-1.4-.18-2.06H12v3.9h5.38a4.6 4.6 0 0 1-2 3.02v2.53h3.24c1.9-1.75 2.98-4.33 2.98-7.39Z"
                            />
                            <path
                                fill="#34A853"
                                d="M12 22c2.7 0 4.98-.9 6.64-2.42l-3.24-2.53c-.9.6-2.05.96-3.4.96-2.61 0-4.82-1.76-5.61-4.13H3.04v2.6A10 10 0 0 0 12 22Z"
                            />
                            <path
                                fill="#FBBC05"
                                d="M6.39 13.88A6 6 0 0 1 6.08 12c0-.65.11-1.28.31-1.88v-2.6H3.04A10 10 0 0 0 2 12c0 1.61.38 3.13 1.04 4.48l3.35-2.6Z"
                            />
                            <path
                                fill="#EA4335"
                                d="M12 5.99c1.47 0 2.79.5 3.83 1.49l2.88-2.88A9.65 9.65 0 0 0 12 2a10 10 0 0 0-8.96 5.52l3.35 2.6C7.18 7.75 9.39 5.99 12 5.99Z"
                            />
                        </svg>

                        Continuar con Google
                    </a>

                    <div class="form-divider">
                        o ingresa con tu correo
                    </div>
                </div>

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf

                    <div class="field">
                        <label for="email">
                            Correo electrónico
                        </label>

                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            maxlength="255"
                            autocomplete="email"
                            required
                            autofocus
                            aria-invalid="{{ $errors->has('email')
                                ? 'true'
                                : 'false' }}"
                        >

                        @error('email')
                            <span class="field-error">
                                {{ $message }}
                            </span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password">
                            Contraseña
                        </label>

                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            aria-invalid="{{ $errors->has('password')
                                ? 'true'
                                : 'false' }}"
                        >

                        @error('password')
                            <span class="field-error">
                                {{ $message }}
                            </span>
                        @enderror
                    </div>

                    <div class="form-options">
                        <label
                            class="remember-option"
                            for="remember"
                        >
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                            >

                            <span>Recordar mi sesión</span>
                        </label>

                        <a
                            class="recovery-link"
                            href="{{ route('password.request') }}"
                        >
                            ¿Olvidaste tu contraseña?
                        </a>
                    </div>

                    @if ($requiresChallenge)
                        @include('auth.partials.turnstile', ['action' => 'signin_password'])
                    @endif

                    <button class="submit-button" type="submit">
                        Ingresar a Lúmina
                    </button>
                </form>

                <div class="register-options">
                    ¿Todavía no tienes una cuenta?

                    <br>

                    <a href="{{ route('register') }}">
                        Crear cuenta de padre o tutor
                    </a>

                    ·

                    <a href="{{ route('professional.register') }}">
                        Registrarme como profesional
                    </a>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
