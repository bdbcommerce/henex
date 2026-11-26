@extends('layouts.app')

@php
    $locale       = app()->getLocale();
    $category     = $category ?? null;
    $industry     = $industries->firstWhere('slug', request('industry'));
    $heading      = $category?->getTranslation('name', $locale) ?: __('site.products.title');
    $intro        = $category?->getTranslation('description', $locale) ?: __('site.products.subtitle');
    $metaTitle    = ($category?->getTranslation('meta_title', $locale) ?: $heading) . ' | Henex Uzbekistan';
    $metaDesc     = $category?->getTranslation('meta_description', $locale) ?: Str::limit(strip_tags((string) $intro), 160);
    $canonical    = $category ? route('products.category', $category->slug) : route('products.index');
@endphp

@section('title', $metaTitle)

@section('meta')
    <meta name="description" content="{{ $metaDesc }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:site_name" content="HENEX Uzbekistan">
    {{-- Filtered / searched states all point at the clean category URL --}}
    <link rel="canonical" href="{{ $canonical }}">
@endsection

@section('content')

<section class="bg-grid bg-ink text-white">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-14 lg:px-8">
        <x-site.breadcrumb :items="array_filter([
            [__('site.nav.home'), route('home')],
            [__('site.nav.products'), $category ? route('products.index') : null],
            $category ? [$heading, null] : null,
        ])" dark />

        <p class="eyebrow eyebrow-light mt-6">{{ $industry ? $industry->getTranslation('name', $locale) : 'HENEX' }}</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl md:text-5xl">{{ $heading }}</h1>
        <p class="mt-3 max-w-2xl text-base text-neutral-400 sm:text-lg">{{ strip_tags((string) $intro) }}</p>
    </div>
</section>

<section class="py-8 md:py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        @livewire('frontend.product-catalog', ['categorySlug' => $category?->slug ?? ''])
    </div>
</section>

{{-- Listener for the cards' "Request a Quote" buttons --}}
@livewire('frontend.product-quote-form')

@endsection
