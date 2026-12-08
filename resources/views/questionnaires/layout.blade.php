<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        @yield('title', 'Cuestionarios') | Lúmina
    </title>

    <style>
        :root {
            --primary: #176B5B;
            --primary-dark: #105446;
            --primary-soft: #e6f4ef;
            --accent: #D99A45;
            --accent-soft: #FFF3D9;
            --danger: #b42318;
            --danger-soft: #fff1f0;
            --background: #F7F6F0;
            --surface: #ffffff;
            --text: #25342F;
            --muted: #53635b;
            --border: #D7DED4;
            --shadow: 0 15px 45px rgba(23, 37, 34, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            color: var(--text);
            background:
                radial-gradient(
                    circle at top right,
                    #d4ede5 0,
                    transparent 32%
                ),
                var(--background);
            font-family:
                Inter, system-ui, -apple-system, BlinkMacSystemFont,
                "Segoe UI", sans-serif;
        }

        button,
        input,
        textarea {
            font: inherit;
        }

        .topbar {
            border-bottom: 1px solid var(--border);
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
        }

        .navigation,
        .container {
            width: min(1100px, calc(100% - 32px));
            margin: 0 auto;
        }

        .navigation {
            display: flex;
            min-height: 74px;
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

        .navigation-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .container {
            padding: 44px 0 70px;
        }

        .page-header {
            display: flex;
            margin-bottom: 28px;
            align-items: flex-end;
            justify-content: space-between;
            gap: 24px;
        }

        .eyebrow {
            display: inline-flex;
            margin: 0 0 10px;
            padding: 7px 11px;
            border-radius: 999px;
            color: var(--primary-dark);
            background: var(--primary-soft);
            font-size: 0.75rem;
            font-weight: 900;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        h1,
        h2,
        h3,
        p {
            margin-top: 0;
        }

        h1 {
            margin-bottom: 10px;
            font-size: clamp(2rem, 5vw, 3rem);
            letter-spacing: -0.035em;
        }

        .page-description {
            max-width: 680px;
            margin-bottom: 0;
            color: var(--muted);
            line-height: 1.65;
        }

        .button {
            display: inline-flex;
            min-height: 44px;
            padding: 10px 16px;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            cursor: pointer;
            font-weight: 800;
            text-decoration: none;
            transition:
                transform 0.2s ease,
                background 0.2s ease;
        }

        .button:hover {
            transform: translateY(-1px);
        }

        .button-primary {
            border: 1px solid var(--primary);
            color: #ffffff;
            background: var(--primary);
        }

        .button-primary:hover {
            background: var(--primary-dark);
        }

        .button-secondary {
            border: 1px solid var(--border);
            color: var(--text);
            background: #ffffff;
        }

        .button-secondary:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: var(--primary-soft);
        }

        .button-danger {
            border: 1px solid #f1aaa5;
            color: var(--danger);
            background: var(--danger-soft);
        }

        .button-danger:hover {
            color: #ffffff;
            background: var(--danger);
        }

        .success-message {
            margin-bottom: 24px;
            padding: 15px 17px;
            border: 1px solid #a7dec5;
            border-radius: 13px;
            color: #116149;
            background: var(--accent-soft);
            font-weight: 700;
        }

        .card {
            border: 1px solid var(--border);
            border-radius: 18px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }

        .empty-state {
            padding: 55px 25px;
            color: var(--muted);
            text-align: center;
        }

        .empty-icon {
            display: grid;
            width: 64px;
            height: 64px;
            margin: 0 auto 20px;
            place-items: center;
            border-radius: 20px;
            color: var(--primary);
            background: var(--primary-soft);
            font-size: 1.7rem;
        }

        .empty-state h2 {
            margin-bottom: 10px;
            color: var(--text);
        }

        .empty-state p {
            max-width: 540px;
            margin: 0 auto 22px;
            line-height: 1.6;
        }

        .form-card {
            max-width: 820px;
            margin: 0 auto;
            padding: 34px;
        }

        .field {
            margin-bottom: 22px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.9rem;
            font-weight: 800;
        }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--border);
            border-radius: 12px;
            outline: none;
            color: var(--text);
            background: #ffffff;
        }

        input[type="text"] {
            min-height: 50px;
        }

        textarea {
            min-height: 115px;
            resize: vertical;
            line-height: 1.55;
        }

        input:focus,
        textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(23, 107, 91, 0.12);
        }

        .checkbox-field {
            display: flex;
            padding: 15px;
            align-items: flex-start;
            gap: 11px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: #f4f8f6;
        }

        .checkbox-field input {
            width: 18px;
            height: 18px;
            margin-top: 2px;
            accent-color: var(--primary);
        }

        .checkbox-field label {
            margin: 0;
        }

        .field-help {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 0.8rem;
            font-weight: 400;
            line-height: 1.5;
        }

        .error-message {
            margin: 7px 0 0;
            color: var(--danger);
            font-size: 0.82rem;
            font-weight: 700;
        }

        .form-actions {
            display: flex;
            margin-top: 28px;
            justify-content: flex-end;
            gap: 12px;
            flex-wrap: wrap;
        }

        [data-color-mode=dark] {
            --background: #111c19;
            --surface: #1a2b25;
            --text: #e8f0ec;
            --muted: #9ab5aa;
            --border: #263d34;
            --primary: #2a9d84;
            --primary-dark: #1e7a66;
            --primary-soft: #132d26;
            --accent: #c8872e;
            --accent-soft: #2a1f10;
            --shadow: 0 15px 45px rgba(0,0,0,.28);
        }

        [data-color-mode=dark] body { background: var(--background); }

        [data-color-mode=dark] .topbar {
            background: rgba(17,28,25,.96);
            border-bottom-color: var(--border);
        }

        [data-color-mode=dark] input[type="text"],
        [data-color-mode=dark] textarea {
            background: var(--surface);
            color: var(--text);
            border-color: var(--border);
        }

        [data-color-mode=dark] .card { background: var(--surface); border-color: var(--border); }

        [data-color-mode=dark] .button-secondary {
            background: var(--surface);
            color: var(--text);
            border-color: var(--border);
        }

        [data-color-mode=dark] .success-message {
            background: var(--accent-soft);
            color: #c8872e;
            border-color: rgba(200,135,46,.3);
        }

        .btn-theme {
            padding: 7px 11px;
            border-radius: 9px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--muted);
            font: inherit;
            font-size: .82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all .15s;
            white-space: nowrap;
        }

        .btn-theme:hover { background: var(--primary-soft); color: var(--primary); border-color: var(--primary); }

        @media (max-width: 700px) {
            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .navigation {
                padding: 12px 0;
                align-items: flex-start;
                flex-direction: column;
            }

            .navigation-actions {
                width: 100%;
            }

            .form-card {
                padding: 24px 20px;
            }
        }

        @media (max-width: 480px) {
            .form-actions {
                display: grid;
                grid-template-columns: 1fr;
            }

            .form-actions .button {
                width: 100%;
            }
        }

        @stack('styles')
    </style>
    <script>(function(){var m=localStorage.getItem('lumina.colorMode')||'system';document.documentElement.dataset.colorMode=m==='night'?'dark':m==='day'?'light':window.matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';})();</script>
</head>

<body>
    <header class="topbar">
        <nav class="navigation" aria-label="Navegación principal">
            <a class="brand" href="{{ route(request()->attributes->has('supervised_profile') ? 'student.supervised' : 'inicio') }}">
                Lúmina
            </a>

            <div class="navigation-actions">
                <a
                    class="button button-secondary"
                    href="{{ route(auth()->check() ? (auth()->user()->isTutor() ? 'dashboard' : 'professional.dashboard') : 'login') }}"
                >
                    Volver al panel
                </a>
                <button type="button" id="q-theme-btn" class="btn-theme" aria-label="Cambiar tema de color">◑</button>
            </div>
        </nav>
    </header>

    <main class="container">
        @include('partials.consent-guard')
        @if (session('success'))
            <div class="success-message" role="status">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')
    </main>
    @include('partials.foxy-widget')
    <script>
        (function(){
            var KEY='lumina.colorMode',M=['system','day','night'],L={system:'◑ Auto',day:'☀ Claro',night:'☾ Oscuro'};
            function ap(m){document.documentElement.dataset.colorMode=m==='night'?'dark':m==='day'?'light':window.matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';}
            var s=localStorage.getItem(KEY)||'system';
            var b=document.getElementById('q-theme-btn');
            if(b){b.textContent=L[s];b.addEventListener('click',function(){var i=(M.indexOf(s)+1)%M.length;s=M[i];localStorage.setItem(KEY,s);ap(s);b.textContent=L[s];});}
        })();
    </script>
</body>
</html>
