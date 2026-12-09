<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    @include('partials.color-mode')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro profesional | Lúmina</title>
    <link rel="preconnect" href="https://challenges.cloudflare.com">
    @vite(['resources/css/auth-controls.css', 'resources/js/password-visibility.js'])
</head>

<body class="lumina-auth">
    <main class="page">
        <section class="presentation">
            <div class="presentation-content">
                @php $luminaLogo = \App\Services\LuminaAssets::path('lumina-logo', 'full'); @endphp
                <a class="brand" href="{{ route('inicio') }}" style="display:inline-flex;align-items:center;gap:.5rem">
                    @if($luminaLogo)<img src="{{ asset($luminaLogo) }}" alt="" width="32" height="32" style="border-radius:6px;object-fit:contain;flex-shrink:0" aria-hidden="true">@endif
                    Lúmina
                </a>

                <h1>Espacio para profesionales</h1>

                <p>
                    Registra tu perfil para participar en el acompañamiento
                    educativo de las familias.
                </p>

                <div class="notice">
                    La cuenta profesional no realiza diagnósticos clínicos.
                    Su función será orientar y consultar únicamente la
                    información que las familias autoricen.
                </div>
            </div>
        </section>

        <section class="form-section">
            <div class="form-container">
                <a class="back-link" href="{{ route('register') }}">
                    ← Volver al registro de tutor
                </a>

                <header class="form-header">
                    <h2>Crear cuenta profesional</h2>

                    <p>
                        Completa tus datos personales y profesionales.
                    </p>
                </header>

                <div class="google-access">
    <a
        class="google-button"
        href="{{ route('auth.google.professional.redirect') }}"
    >
        <svg
            class="google-icon"
            viewBox="0 0 24 24"
            aria-hidden="true"
        >
            <path
                fill="#4285F4"
                d="M21.6 12.23c0-.71-.06-1.4-.18-2.07H12v3.92h5.38a4.6 4.6 0 0 1-2 3.02v2.54h3.24c1.9-1.75 2.98-4.33 2.98-7.41Z"
            />
            <path
                fill="#34A853"
                d="M12 22c2.7 0 4.97-.9 6.62-2.43l-3.24-2.54c-.9.6-2.05.96-3.38.96-2.6 0-4.8-1.76-5.59-4.12H3.07v2.62A10 10 0 0 0 12 22Z"
            />
            <path
                fill="#FBBC05"
                d="M6.41 13.87A6 6 0 0 1 6.1 12c0-.65.11-1.28.31-1.87V7.51H3.07A10 10 0 0 0 2 12c0 1.61.38 3.13 1.07 4.49l3.34-2.62Z"
            />
            <path
                fill="#EA4335"
                d="M12 6.01c1.47 0 2.79.51 3.83 1.5l2.87-2.88A9.64 9.64 0 0 0 12 2a10 10 0 0 0-8.93 5.51l3.34 2.62C7.2 7.77 9.4 6.01 12 6.01Z"
            />
        </svg>

        Registrarme como profesional con Google
    </a>

    <div class="form-divider">
        o completa el formulario
    </div>
</div>

                @if ($errors->any())
                    <div class="error-summary" role="alert">
                        <strong>Revisa los datos ingresados:</strong>

                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form
                    method="POST"
                    action="{{ route('professional.register.store') }}"
                >
                    @csrf

                    <div class="form-grid">
                        <div class="field field-full">
                            <label for="name">Nombre completo</label>

                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                maxlength="255"
                                autocomplete="name"
                                required
                                autofocus
                            >

                            @error('name')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field field-full">
                            <label for="email">Correo electrónico</label>

                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                maxlength="255"
                                autocomplete="email"
                                required
                            >

                            @error('email')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="specialty">Especialidad</label>

                            <input
                                id="specialty"
                                name="specialty"
                                type="text"
                                value="{{ old('specialty') }}"
                                maxlength="100"
                                placeholder="Ej.: Psicopedagogía"
                                required
                            >

                            @error('specialty')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="license_number">
                                Número de matrícula
                            </label>

                            <input
                                id="license_number"
                                name="license_number"
                                type="text"
                                value="{{ old('license_number') }}"
                                maxlength="80"
                                required
                            >

                            @error('license_number')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field field-full">
                            <label for="years_experience">
                                Años de experiencia
                            </label>

                            <input
                                id="years_experience"
                                name="years_experience"
                                type="number"
                                value="{{ old('years_experience', 0) }}"
                                min="0"
                                max="60"
                                required
                            >

                            @error('years_experience')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field field-full">
                            <label for="biography">
                                Presentación profesional
                            </label>

                            <textarea
                                id="biography"
                                name="biography"
                                maxlength="1000"
                                placeholder="Describe brevemente tu experiencia y área de trabajo."
                            >{{ old('biography') }}</textarea>

                            <span class="field-hint">
                                Campo opcional. Máximo 1000 caracteres.
                            </span>

                            @error('biography')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="password">Contraseña</label>

                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="new-password"
                                required
                            >

                            <span class="field-hint">
                                Utiliza al menos 8 caracteres.
                            </span>

                            @error('password')
                                <span class="field-error">{{ $message }}</span>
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
                                       </div>

                @include('auth.partials.turnstile', ['action' => 'signup_professional'])

                    <button class="submit-button" type="submit">
                        Crear cuenta profesional
                    </button>
                </form>

                <p class="login-text">
                    ¿Ya tienes una cuenta?

                    <a href="{{ route('login') }}">
                        Iniciar sesión
                    </a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>
