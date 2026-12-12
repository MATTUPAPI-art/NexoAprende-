@php [$dashboardColor, $dashboardIntensity] = \App\Services\DashboardPreferences::backdrop($backgroundOwner); @endphp
@if ($dashboardColor)
    @php $dashboardMid = (int) round($dashboardIntensity / 2); @endphp
    <style>
        [data-color-mode="light"] body {
            background: radial-gradient(ellipse at 50% 30%, #fff 12%, color-mix(in srgb, {{ $dashboardColor }} {{ $dashboardMid }}%, #fff) 55%, color-mix(in srgb, {{ $dashboardColor }} {{ $dashboardIntensity }}%, #fff) 100%) fixed;
        }
    </style>
@endif
