<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    @include('partials.color-mode')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Lúmina</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:opsz,wght@6..12,400;6..12,700;6..12,800;6..12,900&display=swap" rel="stylesheet">
    <style>
        :root {
            --pine: #176B5B; --pine-dark: #105446; --pine-light: #e6f4ef;
            --forest: #172522; --cream: #F7F6F0; --amber: #D99A45;
            --ink: #25342F; --muted: #53635b; --white: #fff;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            font-family: 'Nunito Sans', system-ui, sans-serif;
            background: var(--forest); color: #fff;
            padding: 2rem 1.5rem;
        }
        .err-wrap {
            max-width: 540px; width: 100%; text-align: center;
        }
        .err-code {
            font-size: clamp(5rem, 20vw, 9rem);
            font-weight: 900; line-height: 1;
            letter-spacing: -.06em;
            color: var(--amber);
            margin: 0 0 .5rem;
        }
        .err-title {
            font-size: clamp(1.3rem, 4vw, 2rem);
            font-weight: 800; margin: 0 0 1rem;
            color: #fff;
        }
        .err-desc {
            color: rgba(255,255,255,.65);
            font-size: 1rem; line-height: 1.65;
            margin: 0 0 2.5rem;
        }
        .err-actions {
            display: flex; flex-wrap: wrap; gap: .75rem; justify-content: center;
        }
        .err-btn {
            display: inline-flex; align-items: center; gap: .5rem;
            padding: .75rem 1.5rem; border-radius: 2rem;
            font-family: inherit; font-size: .95rem; font-weight: 700;
            cursor: pointer; text-decoration: none; border: none;
            transition: all .18s;
        }
        .err-btn--primary {
            background: var(--amber); color: var(--forest);
        }
        .err-btn--primary:hover { background: #c88a35; transform: translateY(-2px); }
        .err-btn--outline {
            background: transparent; color: rgba(255,255,255,.8);
            border: 1.5px solid rgba(255,255,255,.25);
        }
        .err-btn--outline:hover { background: rgba(255,255,255,.1); color: #fff; }
        .err-foxy {
            display: block; margin: 0 auto 1.5rem;
            opacity: .9;
        }
        @media (prefers-reduced-motion: reduce) { .err-btn { transition: none; } }
    </style>
</head>
<body>
<div class="err-wrap" role="main">
    @php $foxyImg = \App\Services\LuminaAssets::path('foxy', 'book'); @endphp
    @if ($foxyImg)
        <img class="err-foxy" src="{{ asset($foxyImg) }}" alt="" width="96" height="120">
    @endif
    @yield('body')
</div>
</body>
</html>
