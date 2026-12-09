<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    @include('partials.color-mode')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva contraseña | Lúmina</title>
    @vite(['resources/css/auth-controls.css', 'resources/js/password-visibility.js'])
</head>

<body class="lumina-auth">
    <main class="card">
        <a class="brand" href="{{ route('inicio') }}">
            Lúmina
        </a>

        <h1>Crea una nueva contraseña</h1>

        <p class="description">
            Utiliza una contraseña segura que no estés usando en
            otras aplicaciones.
        </p>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <input
                name="token"
                type="hidden"
                value="{{ $request->route('token') }}"
            >

            <div class="field">
                <label for="email">Correo electrónico</label>

                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $request->email) }}"
                    autocomplete="email"
                    required
                    readonly
                >

                @error('email')
                    <span class="error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="password">Nueva contraseña</label>

                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    required
                >

                @error('password')
                    <span class="error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">
                    Confirmar nueva contraseña
                </label>

                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                >
            </div>

            <p class="help">
                Utiliza al menos 8 caracteres y evita datos fáciles
                de adivinar.
            </p>

            <button type="submit">
                Guardar nueva contraseña
            </button>
        </form>
    </main>
</body>
</html>
