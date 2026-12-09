@props(['size' => 44, 'variant' => 'book', 'outfit' => null])
@php
    $image = ($outfit ? \App\Services\LuminaAssets::path($outfit) : null)
        ?? \App\Services\LuminaAssets::path('foxy', $variant)
        ?? \App\Services\LuminaAssets::path('foxy', 'book');
@endphp
@if ($image)
    <img src="{{ asset($image) }}" alt="" width="{{ $size }}" height="{{ $size }}" {{ $attributes->merge(['style' => 'object-fit:contain;vertical-align:middle']) }}>
@else
    <x-student-avatar type="fox" :size="$size" />
@endif
