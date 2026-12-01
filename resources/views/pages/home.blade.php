@extends('layouts.app')

@php
    $locale      = app()->getLocale();
    $metaTitle   = 'HENEX Uzbekistan — ' . __('site.official_distributor');
    $metaDesc    = __('site.about.meta_description');
    $heroProduct = $featuredProducts->first();
    $heroImage   = $heroProduct?->getFirstMediaUrl('gallery', 'medium') ?: $heroProduct?->getFirstMediaUrl('gallery');
    $sitePhone   = settings('site_phone');
@endphp

@section('title', $metaTitle)

@section('meta')
    <meta name="description" content="{{ $metaDesc }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:image" content="{{ asset('images/henex-og.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="HENEX Uzbekistan">
    <meta property="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ url()->current() }}">
@endsection

@section('content')

{{-- ===== HERO ===== --}}
@if($hasSlides)
    @livewire('frontend.hero-slider')
@else
<section class="bg-grid relative overflow-hidden bg-ink text-white">
    <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 md:py-20 lg:grid-cols-12 lg:gap-12 lg:px-8 lg:py-24">

        <div class="lg:col-span-7">
            <p class="eyebrow eyebrow-light">{{ __('site.home.hero_eyebrow') }}</p>
            <h1 class="mt-5 max-w-2xl text-4xl font-extrabold leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl">
                {{ __('site.home.hero_title') }}
            </h1>
            <p class="mt-6 max-w-xl text-base leading-relaxed text-neutral-300 sm:text-lg">
                {{ __('site.home.hero_subtitle') }}
            </p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('products.index') }}" class="btn btn-lg btn-primary">
                    {{ __('site.home.hero_cta') }} <x-site.icon name="arrow-right" class="h-4 w-4" />
                </a>
                <a href="{{ route('resellers') }}" class="btn btn-lg btn-ghost-light">
                    <x-site.icon name="pin" class="h-4 w-4" /> {{ __('site.nav.where_to_buy') }}
                </a>
            </div>

            <dl class="mt-12 grid max-w-xl grid-cols-3 gap-6 border-t border-ink-line pt-6">
                <div>
                    <dd class="font-mono text-3xl font-medium tracking-tight text-white sm:text-4xl">{{ $productCount }}</dd>
                    <dt class="mt-1 text-xs leading-snug text-neutral-400 sm:text-sm">{{ __('site.home.stat_models') }}</dt>
                </div>
                <div>
                    <dd class="font-mono text-3xl font-medium tracking-tight text-white sm:text-4xl">{{ $regionCount }}</dd>
                    <dt class="mt-1 text-xs leading-snug text-neutral-400 sm:text-sm">{{ __('site.home.stat_regions') }}</dt>
                </div>
                <div>
                    <dd class="font-mono text-3xl font-medium tracking-tight text-white sm:text-4xl">1–2</dd>
                    <dt class="mt-1 text-xs leading-snug text-neutral-400 sm:text-sm">{{ __('site.home.stat_warranty') }}</dt>
                </div>
            </dl>
        </div>

        {{-- Scan stage: the featured model under the aiming brackets --}}
        @if($heroProduct && $heroImage)
        <div class="lg:col-span-5">
            <a href="{{ route('products.show', $heroProduct->slug) }}" class="group block">
                <div class="viewfinder viewfinder-on relative aspect-square overflow-hidden rounded-3xl bg-white">
                    <span class="scanline" aria-hidden="true"></span>
                    <img src="{{ $heroImage }}" alt="{{ $heroProduct->getTranslation('name', $locale) }}"
                         width="800" height="800" fetchpriority="high"
                         class="h-full w-full object-contain p-10 transition-transform duration-700 group-hover:scale-[1.03]">
                </div>
                <div class="mt-4 flex items-center justify-between gap-4 rounded-2xl border border-ink-line bg-ink-soft px-5 py-4">
                    <div class="min-w-0">
                        <p class="font-mono text-lg font-medium text-white">{{ $heroProduct->getTranslation('name', $locale) }}</p>
                        <p class="truncate text-sm text-neutral-400">{{ $heroProduct->getTranslation('short_description', $locale) }}</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand text-ink transition-transform group-hover:translate-x-1">
                        <x-site.icon name="arrow-right" class="h-4 w-4" />
                    </span>
                </div>
            </a>
        </div>
        @endif
    </div>
</section>
@endif

{{-- ===== TRUST PILLARS ===== --}}
<section class="border-b border-line bg-white">
    <div class="mx-auto grid max-w-7xl grid-cols-1 divide-y divide-line px-4 sm:grid-cols-2 sm:divide-y-0 sm:px-6 lg:grid-cols-4 lg:divide-x lg:px-8">
        @foreach([
            ['shield',   'official'],
            ['warranty', 'warranty'],
            ['support',  'support'],
            ['truck',    'delivery'],
        ] as [$icon, $key])
            <div class="flex gap-4 py-6 sm:py-8 lg:px-6 lg:first:pl-0 lg:last:pr-0">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-surface text-ink">
                    <x-site.icon :name="$icon" class="h-6 w-6" />
                </span>
                <div>
                    <h2 class="text-sm font-bold text-ink">{{ __("site.why.{$key}_title") }}</h2>
                    <p class="mt-1 text-sm leading-snug text-neutral-600">{{ __("site.why.{$key}_desc") }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- ===== CATEGORIES ===== --}}
<section class="bg-white py-14 md:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-end justify-between gap-6 md:mb-10">
            <div>
                <p class="eyebrow">{{ __('site.products.categories') }}</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl md:text-4xl">{{ __('site.home.categories_title') }}</h2>
                <p class="mt-2 text-neutral-600">{{ __('site.home.categories_subtitle') }}</p>
            </div>
            <a href="{{ route('products.index') }}" class="hidden shrink-0 items-center gap-1.5 text-sm font-semibold text-ink hover:text-brand-dark sm:inline-flex">
                {{ __('site.home.view_all') }} <x-site.icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach($categories->where('products_count', '>', 0) as $category)
                @php $cover = $categoryCovers->get($category->id); @endphp
                <a href="{{ route('products.category', $category->slug) }}"
                   class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-white transition hover:border-ink">
                    <div class="viewfinder relative aspect-[16/9] overflow-hidden bg-surface">
                        @if($categoryImage = $category->getFirstMediaUrl('image'))
                            <img src="{{ $categoryImage }}" alt="" width="800" height="450" loading="lazy" decoding="async"
                                 class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]">
                        @elseif($coverUrl = $cover?->getFirstMediaUrl('gallery', 'thumb') ?: $cover?->getFirstMediaUrl('gallery'))
                            <img src="{{ $coverUrl }}" alt="" width="400" height="400" loading="lazy" decoding="async"
                                 class="absolute inset-0 h-full w-full object-contain p-3 mix-blend-multiply transition-transform duration-500 group-hover:scale-[1.04]">
                        @else
                            <span class="flex h-full items-center justify-center text-neutral-300"><x-site.icon :name="$category->slug" class="h-10 w-10" /></span>
                        @endif
                    </div>
                    <div class="flex flex-1 items-start justify-between gap-3 p-4">
                        <h3 class="text-sm font-bold leading-snug text-ink sm:text-base">{{ $category->getTranslation('name', $locale) }}</h3>
                        <span class="mt-0.5 font-mono text-xs text-neutral-400">{{ str_pad((string) $category->products_count, 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== FEATURED PRODUCTS ===== --}}
@if($featuredProducts->isNotEmpty())
<section class="bg-surface py-14 md:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-end justify-between gap-6 md:mb-10">
            <div>
                <p class="eyebrow">HENEX</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl md:text-4xl">{{ __('site.home.featured_title') }}</h2>
                <p class="mt-2 text-neutral-600">{{ __('site.home.featured_subtitle') }}</p>
            </div>
            <a href="{{ route('products.index') }}" class="hidden shrink-0 items-center gap-1.5 text-sm font-semibold text-ink hover:text-brand-dark sm:inline-flex">
                {{ __('site.home.view_all') }} <x-site.icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>

        {{-- Horizontal snap-scroll on phones, grid from sm up --}}
        <div class="-mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-4">
            @foreach($featuredProducts as $product)
                <div class="w-[78%] shrink-0 snap-start sm:w-auto [&>article]:h-full">
                    <x-site.product-card :product="$product" />
                </div>
            @endforeach
        </div>

        <a href="{{ route('products.index') }}" class="btn btn-outline mt-6 w-full sm:hidden">{{ __('site.home.view_all') }}</a>
    </div>
</section>
@endif

{{-- ===== START FROM A REQUIREMENT ===== --}}
@if($specAttributes->isNotEmpty())
<section class="bg-white py-14 md:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-8 md:mb-10">
            <p class="eyebrow">{{ __('site.catalog.filters') }}</p>
            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl md:text-4xl">{{ __('site.home.spec_title') }}</h2>
            <p class="mt-2 text-neutral-600">{{ __('site.home.spec_subtitle') }}</p>
        </div>

        <div class="grid gap-px overflow-hidden rounded-2xl border border-line bg-line md:grid-cols-3">
            @foreach($specAttributes as $attribute)
                <div class="bg-white p-6">
                    <h3 class="eyebrow">{{ $attribute->getTranslation('name', $locale) }}</h3>
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach($attribute->values as $value)
                            <li>
                                <a href="{{ route('products.index', ['f' => [$attribute->id => [$value->id]]]) }}"
                                   class="inline-block rounded-lg border border-line px-3 py-2 text-sm font-medium text-ink transition hover:border-ink hover:bg-ink hover:text-white">
                                    {{ $value->getTranslation('value', $locale) }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== INDUSTRIES ===== --}}
@if($industries->isNotEmpty())
<section class="bg-grid bg-ink py-14 text-white md:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-8 md:mb-10">
            <p class="eyebrow eyebrow-light">{{ __('site.nav.industries') }}</p>
            <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl md:text-4xl">{{ __('site.home.industries_title') }}</h2>
            <p class="mt-2 text-neutral-400">{{ __('site.home.industries_subtitle') }}</p>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
            @foreach($industries as $industry)
                <a href="{{ route('products.index', ['industry' => $industry->slug]) }}"
                   class="group flex flex-col rounded-2xl border border-ink-line bg-ink-soft p-5 transition hover:border-brand sm:p-6">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/5 text-brand transition group-hover:bg-brand group-hover:text-ink">
                        <x-site.icon :name="$industry->slug" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-5 text-base font-bold leading-snug sm:text-lg">{{ $industry->getTranslation('name', $locale) }}</h3>
                    <span class="mt-3 inline-flex items-center gap-1.5 text-sm text-neutral-400 transition group-hover:text-white">
                        {{ __('site.home.industry_link') }} <x-site.icon name="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== LATEST NEWS (only when something is published) ===== --}}
@if($latestArticles->isNotEmpty())
<section class="bg-white py-14 md:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-end justify-between gap-6 md:mb-10">
            <div>
                <p class="eyebrow">{{ __('site.nav.news') }}</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl md:text-4xl">{{ __('site.home.news_title') }}</h2>
            </div>
            <a href="{{ route('news.index') }}" class="shrink-0 items-center gap-1.5 text-sm font-semibold text-ink hover:text-brand-dark inline-flex">
                {{ __('site.home.all_news') }} <x-site.icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            @foreach($latestArticles as $article)
                <a href="{{ route('news.show', $article->slug) }}" class="group flex flex-col overflow-hidden rounded-2xl border border-line transition hover:border-ink">
                    @if($article->cover_image)
                        <div class="aspect-video overflow-hidden bg-surface">
                            <img src="{{ Storage::url($article->cover_image) }}" alt="" loading="lazy" decoding="async"
                                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                        </div>
                    @endif
                    <div class="flex flex-1 flex-col p-5">
                        <p class="eyebrow">{{ __('site.news.type.' . $article->type) }}</p>
                        <h3 class="mt-2 line-clamp-2 text-lg font-bold leading-snug text-ink group-hover:text-brand-dark">{{ $article->getTranslation('title', $locale) }}</h3>
                        <p class="mt-2 line-clamp-2 text-sm text-neutral-600">
                            {{ $article->getTranslation('excerpt', $locale) ?: Str::limit(strip_tags((string) $article->getTranslation('content', $locale)), 120) }}
                        </p>
                        <time datetime="{{ $article->published_at?->toDateString() }}" class="mt-auto pt-4 font-mono text-xs text-neutral-500">
                            {{ $article->published_at?->format('d.m.Y') }}
                        </time>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== WHERE TO BUY + QUOTE ===== --}}
<section class="bg-white pb-14 md:pb-20 {{ $latestArticles->isEmpty() ? 'pt-14 md:pt-20' : '' }}">
    <div class="mx-auto grid max-w-7xl gap-4 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
        <div class="flex flex-col items-start rounded-3xl bg-surface p-8 md:p-10">
            <x-site.icon name="pin" class="h-7 w-7 text-brand-dark" />
            <h2 class="mt-5 text-2xl font-extrabold tracking-tight text-ink md:text-3xl">{{ __('site.home.reseller_title') }}</h2>
            <p class="mt-3 max-w-md text-neutral-600">{{ __('site.home.reseller_text') }}</p>
            <a href="{{ route('resellers') }}" class="btn btn-dark mt-8">{{ __('site.cta.find_reseller') }} <x-site.icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
        <div class="flex flex-col items-start rounded-3xl bg-brand p-8 text-ink md:p-10">
            <x-site.icon name="mail" class="h-7 w-7" />
            <h2 class="mt-5 text-2xl font-extrabold tracking-tight md:text-3xl">{{ __('site.home.quote_title') }}</h2>
            <p class="mt-3 max-w-md text-ink/80">{{ __('site.home.quote_text') }}</p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('contact') }}" class="btn btn-dark">{{ __('site.cta.request_quote') }}</a>
                @if($sitePhone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $sitePhone) }}" class="inline-flex items-center gap-2 font-mono text-base font-medium">
                        <x-site.icon name="phone" class="h-4 w-4" />{{ $sitePhone }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>

@endsection
