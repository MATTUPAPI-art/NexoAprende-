<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Lúmina</title>
    <script>!function(){var m=localStorage.getItem('lumina.colorMode')||'system';if(m==='night')document.documentElement.dataset.colorMode='dark';else if(m==='day')document.documentElement.dataset.colorMode='light';}();</script>
    @vite(['resources/css/auth-controls.css', 'resources/js/password-visibility.js'])
    <style>
        [data-color-mode=dark] { color-scheme: dark; }
        [data-color-mode=dark] body.lumina-auth {
            --ink: #e8f0ec; --muted: #9ab5aa; --cream: #111c19; --white: #1a2b25;
            --line: #263d34; --field-line: #3d6050;
            background: radial-gradient(ellipse at top left, #1e3528, transparent 60%), #111c19;
        }
        [data-color-mode=dark] .lumina-auth :is(input:not([type=checkbox],[type=radio],[type=hidden]),textarea,select) {
            background: #1a2b25; color: #e8f0ec; border-color: #3d6050;
        }
        [data-color-mode=dark] .lumina-auth :is(.auth-shell,.registration-shell,.page,.card) {
            background: #1a2b25; border-color: #263d34;
        }
        [data-color-mode=dark] .lumina-auth :is(.form-section,.form-panel) {
            background: #1a2b25;
        }
        [data-color-mode=dark] .lumina-auth :is(.presentation,.welcome-panel) {
            background: #0f1d1a;
        }
        [data-color-mode=dark] .lumina-auth label { color: #c0d4cd; }
        [data-color-mode=dark] .lumina-auth h1,
        [data-color-mode=dark] .lumina-auth h2 { color: #e8f0ec; }
        [data-color-mode=dark] .msg-compose textarea,
        [data-color-mode=dark] .msg-compose select { background: #1a2b25; color: #e8f0ec; border-color: #3d6050; }
        [data-color-mode=dark] .msg-bubble { background: #1a2b25; border-color: #263d34; }
        [data-color-mode=dark] .msg-bubble--mine { background: #132d26; border-color: #1e4a38; }
        [data-color-mode=dark] .msg-bubble-body { color: #e8f0ec; }
        [data-color-mode=dark] .msg-topbar { background: rgba(17,28,25,.96); border-color: #263d34; }
        [data-color-mode=dark] .msg-compose { background: rgba(17,28,25,.97); border-color: #263d34; }
        [data-color-mode=dark] .msg-revoke { background: #1f1510; border-color: #4a2020; }
    </style>
</head>
<body class="lumina-auth">
    @yield('content')
    @include('partials.foxy-widget')
</body>
</html>
