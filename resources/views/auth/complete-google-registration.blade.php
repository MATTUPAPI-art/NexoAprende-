<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    @include('partials.color-mode')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Completar registro | Lúmina</title>
    @vite(['resources/css/auth-controls.css', 'resources/js/password-visibility.js'])
</head>

<body class="lumina-auth">
    <main class="registration-shell">
        <section class="welcome-panel">
            <p class="brand">Lúmina</p>

            <div>
                <h1>
                    {{ $isProfessional
                        ? 'Completa tu perfil profesional.'
                        : 'Un último paso para comenzar.' }}
                </h1>

                <p>
                    @if ($isProfessional)
                        Confirma tus datos y completa la información de tu
                        experiencia profesional para comenzar.
                    @else
                        Confirma tus datos y crea una contraseña para que
                        también puedas ingresar con tu correo desde cualquier
                        dispositivo.
                    @endif
                </p>
            </div>

            <div class="security-note">
                @if ($isProfessional)
                    La cuenta será creada como profesional. Tu perfil quedará
                    pendiente de revisión y solo podrás consultar información
                    que una familia autorice expresamente.
                @else
                    La cuenta será creada como padre o tutor. Los perfiles de
                    menores solo podrán ser gestionados desde esta cuenta.
                @endif
            </div>
        </section>

        <section class="form-panel">
            <h2>
                {{ $isProfessional
                    ? 'Completa tu registro profesional'
                    : 'Completa tu registro' }}
            </h2>

            <p class="form-description">
                Google confirmó esta cuenta. Crea una contraseña propia de Lúmina.
                @unless ($googleRegistration['authoritative_email'] ?? false)
                    Después te enviaremos un enlace para verificar el correo en Lúmina.
                @endunless
            </p>

            <div class="google-account">
                @if (! empty($googleRegistration['avatar_url']))
                    <img
                        class="account-avatar"
                        src="{{ $googleRegistration['avatar_url'] }}"
                        alt=""
                        referrerpolicy="no-referrer"
                    >
                @else
                    <div
                        class="account-placeholder"
                        aria-hidden="true"
                    >
                        {{ mb_strtoupper(
                            mb_substr(
                                $googleRegistration['name'],
                                0,
                                1
                            )
                        ) }}
                    </div>
                @endif

                <div class="account-information">
                    <strong>
                        {{ $googleRegistration['name'] }}
                    </strong>

                    <span>
                        {{ $googleRegistration['email'] }}
                    </span>
                </div>

                <span class="verified-label">
                    Cuenta de Google
                </span>
            </div>

            @if ($errors->any())
                <div class="errors" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('auth.google.complete.store') }}"
            >
                @csrf

                <div class="form-grid">
                    <div class="field field-full">
                        <label for="name">
                            {{ $isProfessional
                                ? 'Nombre completo del profesional'
                                : 'Nombre completo del padre o tutor' }}
                        </label>

                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old(
                                'name',
                                $googleRegistration['name']
                            ) }}"
                            maxlength="255"
                            autocomplete="name"
                            required
                            autofocus
                        >
                    </div>

                    <div class="field field-full">
                        <label for="email">
                            Correo verificado
                        </label>

                        <input
                            id="email"
                            type="email"
                            value="{{ $googleRegistration['email'] }}"
                            readonly
                        >
                    </div>

                    @if ($isProfessional)
                        <div class="field">
                            <label for="specialty">
                                Especialidad
                            </label>

                            <input
                                id="specialty"
                                name="specialty"
                                type="text"
                                value="{{ old('specialty') }}"
                                maxlength="100"
                                required
                            >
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
                        </div>

                        <div class="field field-full">
                            <label for="biography">
                                Presentación profesional
                            </label>

                            <textarea
                                id="biography"
                                name="biography"
                                maxlength="1000"
                            >{{ old('biography') }}</textarea>

                            <p class="field-help">
                                Campo opcional. Máximo 1000 caracteres.
                            </p>
                        </div>
                    @endif

                    <div class="field">
                        <label for="password">
                            Crea una contraseña para Lúmina
                        </label>

                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            required
                        >

                        <p class="field-help">
                            Utiliza una contraseña segura que no uses en otros
                            servicios.
                        </p>
                    </div>

                    <div class="field">
                        <label for="password_confirmation">
                            Confirma tu contraseña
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

                <label class="terms" for="terms">
                    <input
                        id="terms"
                        name="terms"
                        type="checkbox"
                        value="1"
                        @checked(old('terms'))
                        required
                    >

                    <span>
                        @if ($isProfessional)
                            Confirmo que los datos profesionales proporcionados
                            son correctos. Comprendo que Lúmina es una
                            herramienta educativa y no sustituye evaluaciones
                            o diagnósticos clínicos.
                        @else
                            Confirmo que soy padre, madre o tutor responsable y
                            acepto el uso educativo de la plataforma. Comprendo
                            que Lúmina no realiza diagnósticos clínicos.
                        @endif
                    </span>
                </label>

                @include('auth.partials.turnstile', ['action' => 'signup_google'])
                <button class="submit-button" type="submit">
                    {{ $isProfessional
                        ? 'Crear mi cuenta profesional'
                        : 'Crear mi cuenta de tutor' }}
                </button>
            </form>

            <p class="login-link">
                ¿Deseas usar otra cuenta?

                <a href="{{ route($isProfessional ? 'auth.google.professional.redirect' : 'auth.google.redirect') }}">
                    Elegir otra cuenta de Google
                </a>
            </p>
        </section>
    </main>
</body>
</html>
