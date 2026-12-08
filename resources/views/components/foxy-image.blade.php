@props(['size' => 44, 'variant' => 'book'])
@php
    $foxyImages = $variant === 'chat'
        ? ['foxy/foxy-chat.png', 'foxy/oficial.png']
        : ['foxy/foxy-book.png', 'foxy/oficial.png'];
    $image = null;
    foreach ($foxyImages as $p) {
        $resolved = \App\Services\StudentExperience::publicAsset($p);
        if ($resolved) { $image = $resolved; break; }
    }
@endphp
@if ($image)
    <img src="{{ asset($image) }}" alt="" width="{{ $size }}" height="{{ $size }}" style="object-fit:contain;vertical-align:middle">
@else
    <x-student-avatar type="fox" :size="$size" />
@endif
