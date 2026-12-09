<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    @include('partials.color-mode')

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Verifica tu correo | Lúmina</title>

    @vite(['resources/css/auth-controls.css', 'resources/js/password-visibility.js'])
</head>

<body class="lumina-auth">
    <main class="card">
        <a class="brand" href="{{ route('inicio') }}">
            Lúmina
        </a>

        <div class="icon" aria-hidden="true">
            ✉
        </div>

        <h1>Verifica tu correo electrónico</h1>

        <p class="description">
            Enviamos un enlace de verificación a:

            <span class="email">
                {{ auth()->user()->email }}
            </span>

            <br>

            Abre el mensaje y pulsa el enlace para confirmar que
            el correo te pertenece.
        </p>

        @if (session('status') === 'verification-link-sent')
            <div class="status" role="status">
                Se envió un nuevo enlace de verificación a tu correo.
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <button class="primary-button" type="submit">
                Reenviar correo de verificación
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button class="logout-button" type="submit">
                Cerrar sesión
            </button>
        </form>

        <p class="help">
            Si no encuentras el mensaje, revisa la carpeta de correo
            no deseado o espera unos minutos antes de reenviarlo.
        </p>
    </main>
</body>
</html>
