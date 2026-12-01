@extends('layouts.app')

@php
    $locale    = app()->getLocale();
    $name      = $product->getTranslation('name', $locale);
    $short     = $product->getTranslation('short_description', $locale);
    $desc      = $product->getTranslation('description', $locale);
    $category  = $product->categories->first();
    $metaTitle = $product->getTranslation('meta_title', $locale) ?: trim($name . ' — ' . $short, ' —') . ' | Henex Uzbekistan';
    $metaDesc  = $product->getTranslation('meta_description', $locale) ?: ($short ?: Str::limit(strip_tags((string) $desc), 160));

    $gallery = $product->getMedia('gallery')->map(fn ($m) => [
        'full'  => $m->getUrl(),
        'main'  => $m->hasGeneratedConversion('medium') ? $m->getUrl('medium') : $m->getUrl(),
        'thumb' => $m->hasGeneratedConversion('thumb') ? $m->getUrl('thumb') : $m->getUrl(),
    ])->values();
    $documents = $product->getMedia('documents');

    $price       = $product->formattedPrice();
    $sitePhone   = settings('site_phone');
    $telHref     = $sitePhone ? 'tel:' . preg_replace('/[^\d+]/', '', $sitePhone) : null;
    $telegramUrl = settings('social_telegram');
    $quoteClick  = "\$dispatch('open-quote-modal', { productId: {$product->id}, productName: " . \Illuminate\Support\Js::from($name) . ' })';
@endphp

@section('title', $metaTitle)

@section('meta')
    <meta name="description" content="{{ $metaDesc }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:image" content="{{ $product->getFirstMediaUrl('gallery') }}">
    <meta property="og:url" content="{{ route('products.show', $product->slug) }}">
    <meta property="og:type" content="product">
    <meta property="og:site_name" content="HENEX Uzbekistan">
    {{-- No hreflang: locale is cookie-based, so every language shares this one URL. --}}
    <link rel="canonical" href="{{ route('products.show', $product->slug) }}">
@endsection

@section('schema')
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@context'    => 'https://schema.org',
    '@type'       => 'Product',
    'name'        => $name,
    'image'       => $gallery->pluck('full')->all(),
    'description' => $metaDesc,
    'sku'         => $product->sku,
    'category'    => $category?->getTranslation('name', $locale),
    'brand'       => ['@type' => 'Brand', 'name' => 'HENEX'],
    'additionalProperty' => $specs->map(fn ($s) => ['@type' => 'PropertyValue', 'name' => $s['key'], 'value' => $s['value']])->all(),
    'offers'      => array_filter([
        '@type'        => 'Offer',
        'price'        => $product->recommended_price,
        'priceCurrency' => $product->recommended_price ? 'UZS' : null,
        'availability' => 'https://schema.org/InStoreOnly',
        'url'          => route('products.show', $product->slug),
        'seller'       => ['@type' => 'Organization', 'name' => 'Henex Uzbekistan'],
    ]),
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
</script>
@endsection

@section('content')

<div class="border-b border-line bg-white">
    <div class="mx-auto max-w-7xl px-4 py-3 sm:px-6 lg:px-8">
        <x-site.breadcrumb :items="array_filter([
            [__('site.nav.home'), route('home')],
            [__('site.nav.products'), route('products.index')],
            $category ? [$category->getTranslation('name', $locale), route('products.category', $category->slug)] : null,
            [$name, null],
        ])" />
    </div>
</div>

{{-- ===== PRODUCT ===== --}}
<section class="bg-white py-8 md:py-12">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8">

        {{-- Gallery --}}
        <div class="lg:col-span-7"
             x-data="{
                images: @js($gallery),
                i: 0,
                zoom: false,
                go(step) { this.i = (this.i + step + this.images.length) % this.images.length },
             }"
             @keydown.escape.window="zoom = false"
             @keydown.arrow-left.window="zoom && go(-1)"
             @keydown.arrow-right.window="zoom && go(1)">

            <div class="lg:sticky lg:top-24">
                <div class="group relative">
                    <button type="button" @click="images.length && (zoom = true)" aria-label="{{ __('site.pdp.zoom') }}"
                            class="viewfinder block aspect-square w-full cursor-zoom-in overflow-hidden rounded-3xl bg-surface sm:aspect-[4/3]">
                        @if($gallery->isNotEmpty())
                            <img :src="images[i].main" src="{{ $gallery[0]['main'] }}" alt="{{ $name }}"
                                 width="800" height="800" fetchpriority="high"
                                 class="h-full w-full object-contain p-6 mix-blend-multiply sm:p-10">
                        @else
                            <span class="flex h-full items-center justify-center text-neutral-300"><x-site.icon name="logistics" class="h-16 w-16" /></span>
                        @endif
                    </button>

                    @if($gallery->count() > 1)
                        <button type="button" @click="go(-1)" aria-label="{{ __('site.pdp.prev') }}"
                                class="absolute left-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-line bg-white text-ink shadow-sm transition hover:border-ink">
                            <x-site.icon name="arrow-right" class="h-4 w-4 rotate-180" />
                        </button>
                        <button type="button" @click="go(1)" aria-label="{{ __('site.pdp.next') }}"
                                class="absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-line bg-white text-ink shadow-sm transition hover:border-ink">
                            <x-site.icon name="arrow-right" class="h-4 w-4" />
                        </button>
                        <span class="absolute bottom-3 right-4 rounded-full bg-white/90 px-2.5 py-1 font-mono text-[11px] text-neutral-600">
                            <span x-text="i + 1">1</span>/{{ $gallery->count() }}
                        </span>
                    @endif
                </div>

                @if($gallery->count() > 1)
                    <div class="mt-3 flex gap-2 overflow-x-auto pb-1">
                        @foreach($gallery as $index => $image)
                            <button type="button" @click="i = {{ $index }}" aria-label="{{ $name }} — {{ $index + 1 }}"
                                    :class="i === {{ $index }} ? 'border-ink' : 'border-line hover:border-neutral-400'"
                                    class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border-2 bg-surface transition sm:h-20 sm:w-20">
                                <img src="{{ $image['thumb'] }}" alt="" width="80" height="80" loading="lazy" decoding="async"
                                     class="h-full w-full object-contain p-1.5 mix-blend-multiply">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Lightbox --}}
            @if($gallery->isNotEmpty())
            <template x-teleport="body">
                <div x-show="zoom" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-label="{{ $name }}"
                     class="fixed inset-0 z-[90] flex items-center justify-center bg-ink/95 p-4" @click.self="zoom = false">
                    <img :src="images[i].full" alt="{{ $name }}" class="max-h-full max-w-full rounded-2xl bg-white object-contain">
                    <button type="button" @click="zoom = false" aria-label="{{ __('site.ui.close') }}"
                            class="absolute right-4 top-4 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20">
                        <x-site.icon name="close" />
                    </button>
                    @if($gallery->count() > 1)
                        <button type="button" @click="go(-1)" aria-label="{{ __('site.pdp.prev') }}"
                                class="absolute left-4 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20">
                            <x-site.icon name="arrow-right" class="rotate-180" />
                        </button>
                        <button type="button" @click="go(1)" aria-label="{{ __('site.pdp.next') }}"
                                class="absolute right-4 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20">
                            <x-site.icon name="arrow-right" />
                        </button>
                    @endif
                </div>
            </template>
            @endif
        </div>

        {{-- Summary + actions --}}
        <div class="lg:col-span-5">
            @if($product->categories->isNotEmpty())
                <p class="eyebrow flex flex-wrap gap-x-3 gap-y-1">
                    @foreach($product->categories as $cat)
                        <a href="{{ route('products.category', $cat->slug) }}" class="hover:text-ink">{{ $cat->getTranslation('name', $locale) }}</a>
                    @endforeach
                </p>
            @endif

            <h1 class="mt-3 font-mono text-4xl font-medium tracking-tight text-ink sm:text-5xl">{{ $name }}</h1>

            @if($short)
                <p class="mt-4 text-lg leading-relaxed text-neutral-600">{{ $short }}</p>
            @endif

            {{-- Key specs --}}
            @if($specs->isNotEmpty())
                <dl class="mt-7 grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-line bg-line">
                    @foreach($specs->take(4) as $spec)
                        <div class="bg-white p-4">
                            <dt class="eyebrow !text-neutral-500">{{ $spec['key'] }}</dt>
                            <dd class="mt-1.5 text-sm font-semibold leading-snug text-ink">{{ $spec['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if($specs->count() > 4)
                    <a href="#specifications" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-dark hover:text-ink">
                        {{ __('site.product.view_all_specs') }} <x-site.icon name="arrow-right" class="h-4 w-4 rotate-90" />
                    </a>
                @endif
            @endif

            @if($price)
                <div class="mt-7">
                    <p class="eyebrow !text-neutral-500">{{ __('site.product.recommended_price') }}</p>
                    <p class="mt-1 font-mono text-3xl font-medium tracking-tight text-ink">{{ $price }}</p>
                    <p class="mt-1 text-sm text-neutral-500">{{ __('site.product.price_note') }}</p>
                </div>
            @endif

            {{-- Actions --}}
            <div class="mt-7 grid gap-3 sm:grid-cols-2" x-data>
                <button type="button" @click="{!! $quoteClick !!}" class="btn btn-lg btn-primary sm:col-span-2">
                    {{ __('site.cta.request_quote') }}
                </button>
                <a href="{{ route('resellers') }}" class="btn btn-outline">
                    <x-site.icon name="pin" class="h-4 w-4" /> {{ __('site.cta.find_reseller') }}
                </a>
                <button type="button" @click="$store.compare.toggle({{ $product->id }})" :aria-pressed="$store.compare.has({{ $product->id }})"
                        :class="$store.compare.has({{ $product->id }}) ? 'btn-dark' : 'btn-outline'" class="btn">
                    <x-site.icon name="compare" class="h-4 w-4" />
                    <span x-text="$store.compare.has({{ $product->id }}) ? @js(__('site.compare.added')) : @js(__('site.compare.add'))">{{ __('site.compare.add') }}</span>
                </button>
            </div>

            @if($sitePhone || $telegramUrl)
                <div class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                    @if($sitePhone)
                        <a href="{{ $telHref }}" class="inline-flex items-center gap-2 font-mono font-medium text-ink hover:text-brand-dark">
                            <x-site.icon name="phone" class="h-4 w-4 text-brand-dark" />{{ $sitePhone }}
                        </a>
                    @endif
                    @if($telegramUrl)
                        <a href="{{ $telegramUrl }}" target="_blank" rel="noopener" class="font-medium text-ink underline-offset-2 hover:underline">{{ __('site.ui.telegram') }}</a>
                    @endif
                </div>
            @endif

            {{-- Assurances --}}
            <ul class="mt-7 space-y-3 border-t border-line pt-6 text-sm text-neutral-700">
                <li class="flex items-center gap-3"><x-site.icon name="shield" class="text-brand-dark" />{{ __('site.trust.official') }}</li>
                <li class="flex items-center gap-3"><x-site.icon name="warranty" class="text-brand-dark" />{{ __('site.trust.warranty') }}</li>
                <li class="flex items-center gap-3"><x-site.icon name="truck" class="text-brand-dark" />{{ __('site.trust.fast_delivery') }}</li>
            </ul>

            {{-- Documents --}}
            @if($documents->isNotEmpty())
                <div class="mt-7 border-t border-line pt-6">
                    <h2 class="eyebrow mb-3">{{ __('site.product.documents') }}</h2>
                    <ul class="space-y-2">
                        @foreach($documents as $doc)
                            <li>
                                <a href="{{ $doc->getUrl() }}" target="_blank" rel="noopener"
                                   class="flex items-center justify-between gap-3 rounded-xl border border-line px-4 py-3 text-sm font-medium text-ink transition hover:border-ink">
                                    <span class="truncate">{{ $doc->name ?: __('site.product.datasheet') }}</span>
                                    <span class="flex shrink-0 items-center gap-2 font-mono text-xs uppercase text-neutral-500">
                                        {{ strtoupper(pathinfo($doc->file_name, PATHINFO_EXTENSION)) }} · {{ $doc->human_readable_size }}
                                        <x-site.icon name="download" class="h-4 w-4 text-ink" />
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- ===== OVERVIEW + SPECIFICATIONS ===== --}}
@if($desc || $specs->isNotEmpty())
<section class="border-t border-line bg-surface py-12 md:py-16">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8">
        @if($desc)
            <div class="{{ $specs->isNotEmpty() ? 'lg:col-span-6' : 'lg:col-span-8' }}">
                <p class="eyebrow">{{ __('site.pdp.overview') }}</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-ink md:text-3xl">{{ __('site.product.description') }}</h2>
                <div class="rich-text mt-6">{!! $desc !!}</div>
            </div>
        @endif

        @if($specs->isNotEmpty())
            <div id="specifications" class="scroll-mt-24 {{ $desc ? 'lg:col-span-6' : 'lg:col-span-8' }}">
                <p class="eyebrow">{{ __('site.pdp.model') }} {{ $name }}</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-ink md:text-3xl">{{ __('site.product.specifications') }}</h2>
                <dl class="mt-6 overflow-hidden rounded-2xl border border-line bg-white">
                    @foreach($specs as $spec)
                        <div class="grid grid-cols-5 gap-4 border-b border-line px-5 py-3.5 text-sm last:border-b-0">
                            <dt class="col-span-2 text-neutral-500">{{ $spec['key'] }}</dt>
                            <dd class="col-span-3 font-medium text-ink">{{ $spec['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endif
    </div>
</section>
@endif

{{-- ===== RELATED ===== --}}
@if($relatedProducts->isNotEmpty())
<section class="bg-white py-12 md:py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 class="mb-8 text-2xl font-extrabold tracking-tight text-ink md:text-3xl">{{ __('site.product.related') }}</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($relatedProducts as $related)
                <x-site.product-card :product="$related" />
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== HELP STRIP ===== --}}
<section class="bg-grid bg-ink py-14 text-white">
    <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-6 px-4 sm:px-6 md:flex-row md:items-center lg:px-8">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ __('site.cta.need_help') }}</h2>
            <p class="mt-2 max-w-xl text-neutral-400">{{ __('site.cta.help_subtitle') }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            @if($sitePhone)
                <a href="{{ $telHref }}" class="btn btn-lg btn-primary font-mono"><x-site.icon name="phone" class="h-4 w-4" />{{ $sitePhone }}</a>
            @endif
            <a href="{{ route('contact') }}" class="btn btn-lg btn-ghost-light">{{ __('site.nav.contact') }}</a>
        </div>
    </div>
</section>

@livewire('frontend.product-quote-form')

@endsection

{{-- Phone-only action bar: the quote button stays within thumb reach --}}
@section('bottom_bar')
<div class="fixed inset-x-0 bottom-0 z-40 flex gap-3 border-t border-line bg-white/95 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur lg:hidden" x-data>
    @if($sitePhone)
        <a href="{{ $telHref }}" aria-label="{{ __('site.ui.call') }}" class="btn btn-outline px-4"><x-site.icon name="phone" /></a>
    @endif
    <button type="button" @click="{!! $quoteClick !!}" class="btn btn-primary flex-1">{{ __('site.cta.request_quote') }}</button>
</div>
@endsection
