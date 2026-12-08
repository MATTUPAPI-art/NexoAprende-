<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Eliminar perfil | Lúmina</title>

    <style>
        :root {
            --danger: #b42318;
            --danger-dark: #8a1711;
            --danger-soft: #fff1f0;
            --background: #F7F6F0;
            --surface: #ffffff;
            --text: #25342F;
            --muted: #53635b;
            --border: #D7DED4;
            --primary: #176B5B;
        }

        [data-color-mode=dark] {
            --background: #111c19;
            --surface: #1a2b25;
            --text: #e8f0ec;
            --muted: #9ab5aa;
            --border: #263d34;
            --danger: #e05c52;
            --danger-dark: #c43e34;
            --danger-soft: #2d1a19;
        }

        [data-color-mode=dark] .card {
            border-color: #5c2b28;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Inter, system-ui, -apple-system, sans-serif;
        }

        .topbar {
            border-bottom: 1px solid var(--border);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
        }

        [data-color-mode=dark] .topbar { background: rgba(26, 43, 37, 0.96); }

        .nav {
            display: flex;
            width: min(1000px, calc(100% - 32px));
            min-height: 68px;
            margin: 0 auto;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .brand {
            color: var(--primary);
            font-size: 1.25rem;
            font-weight: 900;
            text-decoration: none;
        }

        .back-link {
            display: inline-flex;
            min-height: 40px;
            padding: 8px 14px;
            align-items: center;
            gap: 6px;
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-size: .9rem;
            font-weight: 700;
            text-decoration: none;
            transition: all .15s;
        }

        .back-link:hover { border-color: var(--primary); color: var(--primary); background: #e6f4ef; }

        .nav-end {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-theme {
            padding: 7px 11px;
            border-radius: 9px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--muted);
            font: inherit;
            font-size: .82rem;
            cursor: pointer;
            transition: all .15s;
            white-space: nowrap;
        }

        .btn-theme:hover { background: #e6f4ef; color: var(--primary); border-color: var(--primary); }

        .container {
            width: min(620px, calc(100% - 32px));
            margin: 0 auto;
            padding: 48px 0;
        }

        .card {
            padding: 32px;
            border: 1px solid #f2b8b5;
            border-radius: 22px;
            background: var(--surface);
            box-shadow:
                0 18px 45px rgba(31, 45, 78, 0.09);
        }

        .warning {
            display: grid;
            width: 58px;
            height: 58px;
            margin-bottom: 20px;
            place-items: center;
            border-radius: 17px;
            background: var(--danger-soft);
            font-size: 1.8rem;
        }

        h1 {
            margin: 0 0 10px;
            color: var(--danger);
        }

        .description {
            margin: 0 0 20px;
            color: var(--muted);
            line-height: 1.6;
        }

        .consequences {
            margin-bottom: 24px;
            padding: 16px;
            border-radius: 14px;
            background: var(--danger-soft);
            color: var(--danger-dark);
            line-height: 1.6;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 800;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid var(--border);
            border-radius: 12px;
            font: inherit;
        }

        input:focus {
            border-color: var(--danger);
            outline: 0;
            box-shadow:
                0 0 0 4px var(--danger-soft);
        }

        .error {
            display: block;
            margin-top: 7px;
            color: var(--danger);
            font-size: 0.85rem;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
        }

        .button {
            display: inline-flex;
            min-height: 48px;
            flex: 1;
            align-items: center;
            justify-content: center;
            padding: 12px 18px;
            border-radius: 12px;
            font: inherit;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
        }

        .button-secondary {
            border: 1px solid var(--border);
            color: var(--muted);
            background: var(--surface);
        }

        .button-danger {
            border: 0;
            color: #ffffff;
            background: var(--danger);
        }

        .button-danger:hover {
            background: var(--danger-dark);
        }

        @media (max-width: 520px) {
            .card {
                padding: 24px 20px;
            }

            .actions {
                flex-direction: column;
            }
        }
    </style>
    <script>(function(){var m=localStorage.getItem('lumina.colorMode')||'system';document.documentElement.dataset.colorMode=m==='night'?'dark':m==='day'?'light':window.matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';})();</script>
</head>

<body>
    <header class="topbar">
        <nav class="nav" aria-label="Navegación">
            <a class="brand" href="{{ route('dashboard') }}">Lúmina</a>
            <div class="nav-end">
                <a class="back-link" href="{{ route('dashboard') }}">← Volver al panel</a>
                <button type="button" id="theme-btn" class="btn-theme" aria-label="Cambiar tema de color">◑</button>
            </div>
        </nav>
    </header>
    <main class="container">
        <section class="card">
            <div class="warning" aria-hidden="true">
                ⚠️
            </div>

            <h1>
                Eliminar perfil de {{ $childProfile->name }}
            </h1>

            <p class="description">
                Esta acción requiere la contraseña del tutor
                propietario del perfil.
            </p>

            <div class="consequences">
                Se eliminarán el perfil, sus resultados de
                actividades y sus autorizaciones profesionales.
                Esta acción no se puede deshacer.
            </div>

            <form
                method="POST"
                action="{{ route(
                    'child-profiles.destroy',
                    $childProfile
                ) }}"
            >
                @csrf
                @method('DELETE')

                <label for="password">
                    Contraseña del tutor
                </label>

                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                    autofocus
                >

                @error('password')
                    <span class="error">
                        {{ $message }}
                    </span>
                @enderror

                <div class="actions">
                    <a
                        class="button button-secondary"
                        href="{{ route('dashboard') }}"
                    >
                        Cancelar
                    </a>

                    <button
                        class="button button-danger"
                        type="submit"
                    >
                        Eliminar definitivamente
                    </button>
                </div>
            </form>
        </section>
    </main>
    <script>
        (function(){
            var KEY='lumina.colorMode',M=['system','day','night'],L={system:'◑ Auto',day:'☀ Claro',night:'☾ Oscuro'};
            function ap(m){document.documentElement.dataset.colorMode=m==='night'?'dark':m==='day'?'light':window.matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';}
            var s=localStorage.getItem(KEY)||'system';
            var b=document.getElementById('theme-btn');
            if(b){b.textContent=L[s];b.addEventListener('click',function(){var i=(M.indexOf(s)+1)%M.length;s=M[i];localStorage.setItem(KEY,s);ap(s);b.textContent=L[s];});}
        })();
    </script>
    @include('partials.foxy-widget')
</body>
</html>
