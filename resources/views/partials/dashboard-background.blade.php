@php [$dashboardColor, $dashboardIntensity] = \App\Services\DashboardPreferences::backdrop($backgroundOwner); @endphp
@if ($dashboardColor)
    <style>
        [data-color-mode="light"] body { background: radial-gradient(ellipse at 50% 30%, #fff 15%, color-mix(in srgb, {{ $dashboardColor }} {{ $dashboardIntensity }}%, #fff) 100%) fixed; }
    </style>
@endif
