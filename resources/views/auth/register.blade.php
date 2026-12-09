<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    @include('partials.color-mode')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de tutor | Lúmina</title>
    <link rel="preconnect" href="https://challenges.cloudflare.com">
    @vite(['resources/css/auth-controls.css', 'resources/js/password-visibility.js'])
</head>

<body class="lumina-auth">
    <main class="auth-shell">
        <section class="presentation">
            @php $luminaLogo = \App\Services\LuminaAssets::path('lumina-logo', 'full'); @endphp
            <a class="brand" href="{{ route('inicio') }}" style="display:inline-flex;align-items:center;gap:.5rem">
                @if($luminaLogo)<img src="{{ asset($luminaLogo) }}" alt="" width="32" height="32" style="border-radius:6px;object-fit:contain;flex-shrink:0" aria-hidden="true">@endif
                Lúmina
            </a>

            <div>
                <h1>Acompaña su aprendizaje paso a paso.</h1>

                <p>
                    Crea una cuenta de padre o tutor para gestionar perfiles,
                    acceder a actividades educativas y consultar avances.
                </p>

                <ul class="feature-list">
                    <li>
                        Perfiles protegidos bajo la responsabilidad del tutor.
                    </li>

                    <li>
                        Actividades adaptadas a la edad del estudiante.
                    </li>

                    <li>
                        Seguimiento descriptivo de sesiones y resultados.
                    </li>

                    <li>
                        Autorización expresa para compartir información con
                        profesionales.
                    </li>
                </ul>
            </div>

            <div class="privacy-note">
                El niño o adolescente no crea una cuenta independiente.
                Su perfil será administrado por un padre o tutor responsable.
            </div>
        </section>

        <section class="form-section">
            <div class="form-container">
                <header class="form-header">
                    <h2>Crear cuenta de tutor</h2>

                    <p>
                        Regístrate con Google o completa tus datos.
                    </p>
                </header>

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

                        Registrarme como tutor con Google
                    </a>

                    <div class="form-divider">
                        o completa el formulario
                    </div>
                </div>

                <form method="POST" action="{{ route('register.store') }}">
                    @csrf

                    <div class="field">
                        <label for="name">
                            Nombre completo del padre o tutor
                        </label>

                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            maxlength="255"
                            autocomplete="name"
                            required
                            autofocus
                            aria-invalid="{{ $errors->has('name')
                                ? 'true'
                                : 'false' }}"
                        >

                        @error('name')
                            <span class="field-error">
                                {{ $message }}
                            </span>
                        @enderror
                    </div>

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
                            autocomplete="new-password"
                            required
                            aria-invalid="{{ $errors->has('password')
                                ? 'true'
                                : 'false' }}"
                        >

                        <p class="field-help">
                            Utiliza una contraseña segura que no emplees en
                            otros servicios.
                        </p>

                        @error('password')
                            <span class="field-error">
                                {{ $message }}
                            </span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password_confirmation">
                            Confirmar contraseña
                        </label>

                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <button class="submit-button" type="submit">
                        Crear mi cuenta de tutor
                    </button>

                @include('auth.partials.turnstile', ['action' => 'signup_tutor'])
                    <p class="legal-note">
                        Al registrarte confirmas que eres padre, madre o tutor
                        responsable. Lúmina es una herramienta educativa
                        y no realiza diagnósticos clínicos.
                    </p>
                </form>

                <div class="account-options">
                    ¿Ya tienes una cuenta?

                    <a href="{{ route('login') }}">
                        Iniciar sesión
                    </a>

                    <br>

                    ¿Eres especialista?

                    <a href="{{ route('professional.register') }}">
                        Crear cuenta profesional
                    </a>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
