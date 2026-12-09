<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Lúmina</title>
    @include('partials.color-mode')
    @vite(['resources/css/auth-controls.css', 'resources/js/password-visibility.js'])
</head>
<body class="lumina-auth">
    @yield('content')
    @include('partials.foxy-widget')
</body>
</html>
