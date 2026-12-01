@props(['slug'])
{{--
    Category icon. The five categories HENEX has on henex.cn use its own orange line icons
    (public/images/categories/{slug}.png, 50 × 50). Any other category falls back to the
    site icon set in the same brand colour.
--}}
@php
    $file = 'images/categories/' . $slug . '.png';
    $hasBrandIcon = preg_match('/^[a-z0-9-]+$/', (string) $slug) && is_file(public_path($file));
@endphp

@if($hasBrandIcon)
    <img src="{{ asset($file) }}" alt="" width="50" height="50" loading="lazy" decoding="async"
         {{ $attributes->merge(['class' => 'shrink-0 object-contain']) }}>
@else
    <x-site.icon :name="$slug" {{ $attributes->merge(['class' => 'shrink-0 text-brand']) }} />
@endif
