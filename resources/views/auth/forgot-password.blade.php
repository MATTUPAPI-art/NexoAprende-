<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    @include('partials.color-mode')

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Recuperar contraseña | Lúmina</title>

    @vite(['resources/css/auth-controls.css', 'resources/js/password-visibility.js'])
</head>

<body class="lumina-auth">
    <main class="card">
        <a class="brand" href="{{ route('inicio') }}">
            Lúmina
        </a>

        <h1>Recupera tu contraseña</h1>

        <p class="description">
            Escribe el correo asociado a tu cuenta. Te enviaremos
            un enlace seguro para crear una contraseña nueva.
        </p>

        @if (session('status'))
            <div class="status" role="status">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <div class="field">
                <label for="email">Correo electrónico</label>

                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    required
                    autofocus
                >

                @error('email')
                    <span class="error">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit">
                Enviar enlace de recuperación
            </button>
        </form>

        <a class="back-link" href="{{ route('login') }}">
            Volver a iniciar sesión
        </a>
    </main>
</body>
</html>
