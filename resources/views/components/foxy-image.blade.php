@props(['size' => 44, 'variant' => 'book'])
@php $image = \App\Services\LuminaAssets::path('foxy', $variant) ?? \App\Services\LuminaAssets::path('foxy', 'book'); @endphp
@if ($image)
    <img src="{{ asset($image) }}" alt="" width="{{ $size }}" height="{{ $size }}" style="object-fit:contain;vertical-align:middle">
@else
    <x-student-avatar type="fox" :size="$size" />
@endif
