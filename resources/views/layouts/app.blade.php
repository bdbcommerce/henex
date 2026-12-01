<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'HENEX Uzbekistan — ' . __('site.official_distributor'))</title>

    {{-- Page-specific meta (OG, description, canonical) --}}
    @hasSection('meta')
        @yield('meta')
    @else
        <meta name="description" content="{{ __('site.about.meta_description') }}">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:title" content="HENEX Uzbekistan — {{ __('site.official_distributor') }}">
        <meta property="og:description" content="{{ __('site.about.meta_description') }}">
        <meta property="og:image" content="{{ asset('images/henex-og.jpg') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:site_name" content="HENEX Uzbekistan">
        <meta property="twitter:card" content="summary_large_image">
        <link rel="canonical" href="{{ url()->current() }}">
    @endif

    {{-- Page-specific structured data (Product, Article, etc.) --}}
    @yield('schema')

    @include('partials.seo-meta')
    @include('partials.favicons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

@php
    $locale      = app()->getLocale();
    $sitePhone   = settings('site_phone');
    $siteEmail   = settings('site_email');
    $telegramUrl = settings('social_telegram');
    $telHref     = $sitePhone ? 'tel:' . preg_replace('/[^\d+]/', '', $sitePhone) : null;
    $hasBottomBar = View::hasSection('bottom_bar');
    $socials = array_filter([
        'Telegram'  => $telegramUrl,
        'WhatsApp'  => settings('social_whatsapp'),
        'Instagram' => settings('social_instagram'),
        'YouTube'   => settings('social_youtube'),
    ]);
    $navLink = fn (bool $active) => 'px-3 py-2 text-sm font-medium rounded-md transition ' . ($active ? 'text-brand-dark' : 'text-neutral-700 hover:text-ink');
@endphp

<body class="bg-white font-sans text-ink antialiased"
      x-data="{ mobileOpen: false, searchOpen: false, megaOpen: null }"
      @keydown.escape.window="searchOpen = false; megaOpen = null; mobileOpen = false"
      :class="(mobileOpen || searchOpen) && 'overflow-hidden lg:overflow-auto'">

<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2 focus:text-white">
    {{ __('site.ui.skip') }}
</a>

{{-- ─── UTILITY BAR ─────────────────────────────────────────────────────── --}}
<div class="bg-ink text-neutral-300 text-xs">
    <div class="mx-auto flex h-9 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-5">
            @if($sitePhone)
                <a href="{{ $telHref }}" class="flex items-center gap-1.5 font-mono tracking-tight hover:text-white transition">
                    <x-site.icon name="phone" class="h-3.5 w-3.5 text-brand" />{{ $sitePhone }}
                </a>
            @endif
            @if($siteEmail)
                <a href="mailto:{{ $siteEmail }}" class="hidden items-center gap-1.5 hover:text-white transition sm:flex">
                    <x-site.icon name="mail" class="h-3.5 w-3.5 text-brand" />{{ $siteEmail }}
                </a>
            @endif
            <span class="hidden items-center gap-1.5 text-neutral-400 md:flex">
                <x-site.icon name="clock" class="h-3.5 w-3.5" />{{ settings('working_hours', __('site.contact.working_hours_default')) }}
            </span>
        </div>

        {{-- Locale switcher --}}
        <div class="flex shrink-0 items-center" role="group" aria-label="{{ __('site.ui.language') }}">
            @foreach(['uz' => "O'z", 'ru' => 'Рус', 'en' => 'Eng'] as $code => $label)
                <form action="{{ route('locale.set', $code) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" @if($locale === $code) aria-current="true" @endif
                            class="cursor-pointer rounded px-2 py-1 font-semibold transition {{ $locale === $code ? 'bg-white/10 text-white' : 'text-neutral-400 hover:text-white' }}">
                        {{ $label }}
                    </button>
                </form>
            @endforeach
        </div>
    </div>
</div>

{{-- ─── HEADER ───────────────────────────────────────────────────────────── --}}
<header class="sticky top-0 z-50 border-b border-line bg-white/95 backdrop-blur" @mouseleave="megaOpen = null">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">

        {{-- Logo --}}
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="HENEX Uzbekistan">
            <x-site.logo class="h-[22px] w-auto" />
            <span class="hidden border-l border-line pl-2.5 font-mono text-[10px] uppercase leading-tight tracking-widest text-neutral-500 sm:block">Uzbekistan</span>
        </a>

        {{-- Desktop nav --}}
        <nav class="hidden items-center lg:flex" aria-label="{{ __('site.ui.menu') }}">
            <button type="button" @mouseenter="megaOpen = 'products'" @click="megaOpen = megaOpen === 'products' ? null : 'products'"
                    :aria-expanded="megaOpen === 'products'"
                    class="{{ $navLink(request()->routeIs('products.*')) }} flex items-center gap-1">
                {{ __('site.nav.products') }}
                <x-site.icon name="chevron-down" class="h-3.5 w-3.5 transition" ::class="megaOpen === 'products' && 'rotate-180'" />
            </button>
            <button type="button" @mouseenter="megaOpen = 'industries'" @click="megaOpen = megaOpen === 'industries' ? null : 'industries'"
                    :aria-expanded="megaOpen === 'industries'"
                    class="{{ $navLink(false) }} flex items-center gap-1">
                {{ __('site.nav.industries') }}
                <x-site.icon name="chevron-down" class="h-3.5 w-3.5 transition" ::class="megaOpen === 'industries' && 'rotate-180'" />
            </button>
            <a href="{{ route('resellers') }}" @mouseenter="megaOpen = null" class="{{ $navLink(request()->routeIs('resellers')) }}">{{ __('site.nav.where_to_buy') }}</a>
            <a href="{{ route('news.index') }}" @mouseenter="megaOpen = null" class="{{ $navLink(request()->routeIs('news.*')) }}">{{ __('site.nav.news') }}</a>
            <a href="{{ route('about') }}" @mouseenter="megaOpen = null" class="{{ $navLink(request()->routeIs('about')) }}">{{ __('site.nav.about') }}</a>
            <a href="{{ route('contact') }}" @mouseenter="megaOpen = null" class="{{ $navLink(request()->routeIs('contact')) }}">{{ __('site.nav.contact') }}</a>
        </nav>

        {{-- Actions --}}
        <div class="flex items-center gap-1 sm:gap-2">
            <button type="button" @click="searchOpen = true; megaOpen = null; $nextTick(() => $refs.searchInput.focus())"
                    aria-label="{{ __('site.ui.search') }}"
                    class="rounded-lg p-2.5 text-neutral-700 transition hover:bg-surface hover:text-ink">
                <x-site.icon name="search" />
            </button>

            <a :href="$store.compare.url" x-show="$store.compare.ids.length" x-cloak
               aria-label="{{ __('site.compare.title') }}"
               class="relative rounded-lg p-2.5 text-neutral-700 transition hover:bg-surface hover:text-ink">
                <x-site.icon name="compare" />
                <span class="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand px-1 font-mono text-[10px] font-medium text-ink"
                      x-text="$store.compare.ids.length"></span>
            </a>

            <a href="{{ route('contact') }}" class="btn btn-primary ml-1 hidden sm:inline-flex">
                {{ __('site.cta.request_quote') }}
            </a>

            <button type="button" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen" aria-label="{{ __('site.ui.menu') }}"
                    class="rounded-lg p-2.5 text-neutral-700 transition hover:bg-surface hover:text-ink lg:hidden">
                <x-site.icon name="menu" class="h-6 w-6" x-show="!mobileOpen" />
                <x-site.icon name="close" class="h-6 w-6" x-show="mobileOpen" x-cloak />
            </button>
        </div>
    </div>

    {{-- Mega menu: products --}}
    <div x-show="megaOpen === 'products'" x-cloak
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         class="absolute inset-x-0 top-full hidden border-b border-line bg-white shadow-[0_30px_60px_-30px_rgb(11_14_19/0.3)] lg:block">
        <div class="mx-auto grid max-w-7xl grid-cols-12 gap-8 px-8 py-8">
            <div class="col-span-8">
                <p class="eyebrow mb-4">{{ __('site.ui.by_category') }}</p>
                <div class="grid grid-cols-2 gap-x-8">
                    @foreach($categories ?? [] as $category)
                        <a href="{{ route('products.category', $category->slug) }}"
                           class="group flex items-center justify-between gap-4 border-b border-line py-3 text-sm font-medium text-ink transition hover:border-ink">
                            <span class="flex items-center gap-3 group-hover:text-brand-dark"><x-site.icon :name="$category->slug" class="h-5 w-5 text-neutral-500 group-hover:text-brand-dark" />{{ $category->getTranslation('name', $locale) }}</span>
                            <span class="font-mono text-xs text-neutral-400">{{ str_pad((string) ($category->products_count ?? 0), 2, '0', STR_PAD_LEFT) }}</span>
                        </a>
                    @endforeach
                </div>
                <a href="{{ route('products.index') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-dark hover:text-ink">
                    {{ __('site.nav.all_products') }} <x-site.icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
            <div class="col-span-4">
                <div class="bg-grid flex h-full flex-col rounded-2xl bg-ink p-6 text-white">
                    <p class="text-lg font-bold leading-snug">{{ __('site.ui.help_title') }}</p>
                    <p class="mt-2 text-sm text-neutral-400">{{ __('site.ui.help_text') }}</p>
                    <a href="{{ route('contact') }}" class="btn btn-primary mt-auto self-start">{{ __('site.cta.request_quote') }}</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Mega menu: industries --}}
    <div x-show="megaOpen === 'industries'" x-cloak
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         class="absolute inset-x-0 top-full hidden border-b border-line bg-white shadow-[0_30px_60px_-30px_rgb(11_14_19/0.3)] lg:block">
        <div class="mx-auto max-w-7xl px-8 py-8">
            <p class="eyebrow mb-4">{{ __('site.ui.by_industry') }}</p>
            <div class="grid grid-cols-3 gap-3">
                @foreach($industries ?? [] as $industry)
                    <a href="{{ route('products.index', ['industry' => $industry->slug]) }}"
                       class="group flex items-center gap-3 rounded-xl border border-line p-4 text-sm font-medium text-ink transition hover:border-ink">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-surface text-ink transition group-hover:bg-brand">
                            <x-site.icon :name="$industry->slug" />
                        </span>
                        {{ $industry->getTranslation('name', $locale) }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Search overlay --}}
    <div x-show="searchOpen" x-cloak x-transition.opacity
         class="absolute inset-x-0 top-0 border-b border-line bg-white shadow-xl">
        <form action="{{ route('products.index') }}" method="GET" role="search"
              class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
            <x-site.icon name="search" class="h-5 w-5 text-neutral-400" />
            <input x-ref="searchInput" type="search" name="q" autocomplete="off" enterkeyhint="search"
                   placeholder="{{ __('site.ui.search_placeholder') }}" aria-label="{{ __('site.ui.search') }}"
                   class="h-full flex-1 border-0 bg-transparent p-0 text-base text-ink placeholder:text-neutral-400 focus:ring-0">
            <button type="submit" class="btn btn-dark btn-sm">{{ __('site.ui.search') }}</button>
            <button type="button" @click="searchOpen = false" aria-label="{{ __('site.ui.close') }}"
                    class="rounded-lg p-2.5 text-neutral-500 hover:bg-surface hover:text-ink">
                <x-site.icon name="close" />
            </button>
        </form>
    </div>

    {{-- Mobile menu --}}
    <div x-show="mobileOpen" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
         class="absolute inset-x-0 top-full max-h-[calc(100dvh-6.25rem)] overflow-y-auto overscroll-contain border-b border-line bg-white lg:hidden">
        <div class="flex flex-col px-4 py-3" x-data="{ section: null }">
            @php $mobileRow = 'flex w-full items-center justify-between border-b border-line px-1 py-3.5 text-base font-medium text-ink'; @endphp

            <button type="button" @click="section = section === 'cat' ? null : 'cat'" :aria-expanded="section === 'cat'" class="{{ $mobileRow }}">
                {{ __('site.nav.products') }}
                <x-site.icon name="chevron-down" class="h-4 w-4 transition" ::class="section === 'cat' && 'rotate-180'" />
            </button>
            <div x-show="section === 'cat'" x-cloak class="border-b border-line bg-surface px-3 py-2">
                <a href="{{ route('products.index') }}" class="block py-2.5 text-sm font-semibold text-brand-dark">{{ __('site.nav.all_products') }}</a>
                @foreach($categories ?? [] as $category)
                    <a href="{{ route('products.category', $category->slug) }}" class="flex items-baseline justify-between py-2.5 text-sm text-neutral-700">
                        {{ $category->getTranslation('name', $locale) }}
                        <span class="font-mono text-xs text-neutral-400">{{ $category->products_count ?? 0 }}</span>
                    </a>
                @endforeach
            </div>

            <button type="button" @click="section = section === 'ind' ? null : 'ind'" :aria-expanded="section === 'ind'" class="{{ $mobileRow }}">
                {{ __('site.nav.industries') }}
                <x-site.icon name="chevron-down" class="h-4 w-4 transition" ::class="section === 'ind' && 'rotate-180'" />
            </button>
            <div x-show="section === 'ind'" x-cloak class="border-b border-line bg-surface px-3 py-2">
                @foreach($industries ?? [] as $industry)
                    <a href="{{ route('products.index', ['industry' => $industry->slug]) }}" class="block py-2.5 text-sm text-neutral-700">
                        {{ $industry->getTranslation('name', $locale) }}
                    </a>
                @endforeach
            </div>

            <a href="{{ route('resellers') }}" class="{{ $mobileRow }}">{{ __('site.nav.where_to_buy') }}</a>
            <a href="{{ route('news.index') }}" class="{{ $mobileRow }}">{{ __('site.nav.news') }}</a>
            <a href="{{ route('about') }}" class="{{ $mobileRow }}">{{ __('site.nav.about') }}</a>
            <a href="{{ route('contact') }}" class="{{ $mobileRow }}">{{ __('site.nav.contact') }}</a>

            <div class="grid grid-cols-2 gap-3 py-4">
                <a href="{{ route('contact') }}" class="btn btn-primary {{ $sitePhone ? '' : 'col-span-2' }}">{{ __('site.cta.request_quote') }}</a>
                @if($sitePhone)
                    <a href="{{ $telHref }}" class="btn btn-outline"><x-site.icon name="phone" class="h-4 w-4" />{{ __('site.ui.call') }}</a>
                @endif
            </div>
        </div>
    </div>
</header>

{{-- ─── MAIN CONTENT ─────────────────────────────────────────────────────── --}}
<main id="main" class="min-h-[60vh]">
    @yield('content')
</main>

{{-- ─── FOOTER ───────────────────────────────────────────────────────────── --}}
<footer class="bg-ink text-neutral-400 {{ $hasBottomBar ? 'pb-20 lg:pb-0' : '' }}">
    <div class="barcode-rule text-ink-line" aria-hidden="true"></div>
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 gap-x-8 gap-y-10 lg:grid-cols-12">

            <div class="col-span-2 lg:col-span-4">
                <div class="flex items-center gap-2.5">
                    <x-site.logo class="h-[22px] w-auto" />
                </div>
                <p class="mt-4 max-w-xs text-sm leading-relaxed">{{ __('site.about.subtitle') }}</p>
                <p class="mt-3 font-mono text-[11px] uppercase tracking-wider text-neutral-500">HENEX (Guangzhou) Technology Co., Ltd</p>

                @if($socials)
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach($socials as $label => $href)
                            <a href="{{ $href }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1.5 rounded-lg border border-ink-line px-3 py-1.5 text-xs font-medium text-neutral-300 transition hover:border-white hover:text-white">
                                <x-site.icon :name="strtolower($label)" class="h-4 w-4" />{{ $label }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lg:col-span-3">
                <h2 class="eyebrow eyebrow-light mb-4">{{ __('site.nav.products') }}</h2>
                <ul class="space-y-2.5 text-sm">
                    @foreach($categories ?? [] as $category)
                        <li><a href="{{ route('products.category', $category->slug) }}" class="transition hover:text-white">{{ $category->getTranslation('name', $locale) }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div class="lg:col-span-2">
                <h2 class="eyebrow eyebrow-light mb-4">{{ __('site.nav.industries') }}</h2>
                <ul class="space-y-2.5 text-sm">
                    @foreach($industries ?? [] as $industry)
                        <li><a href="{{ route('products.index', ['industry' => $industry->slug]) }}" class="transition hover:text-white">{{ $industry->getTranslation('name', $locale) }}</a></li>
                    @endforeach
                </ul>
                <ul class="mt-6 space-y-2.5 border-t border-ink-line pt-6 text-sm">
                    <li><a href="{{ route('resellers') }}" class="transition hover:text-white">{{ __('site.nav.where_to_buy') }}</a></li>
                    <li><a href="{{ route('news.index') }}" class="transition hover:text-white">{{ __('site.nav.news') }}</a></li>
                    <li><a href="{{ route('about') }}" class="transition hover:text-white">{{ __('site.nav.about') }}</a></li>
                </ul>
            </div>

            <div class="col-span-2 lg:col-span-3">
                <h2 class="eyebrow eyebrow-light mb-4">{{ __('site.nav.contact') }}</h2>
                <ul class="space-y-3 text-sm">
                    @if($sitePhone)
                        <li><a href="{{ $telHref }}" class="flex items-center gap-2.5 font-mono text-base text-white transition hover:text-brand"><x-site.icon name="phone" class="h-4 w-4 text-brand" />{{ $sitePhone }}</a></li>
                    @endif
                    @if($phone2 = settings('site_phone2'))
                        <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone2) }}" class="flex items-center gap-2.5 font-mono text-white transition hover:text-brand"><x-site.icon name="phone" class="h-4 w-4 text-brand" />{{ $phone2 }}</a></li>
                    @endif
                    @if($siteEmail)
                        <li><a href="mailto:{{ $siteEmail }}" class="flex items-center gap-2.5 transition hover:text-white"><x-site.icon name="mail" class="h-4 w-4 text-brand" />{{ $siteEmail }}</a></li>
                    @endif
                    @if($address = settings('address_' . $locale))
                        <li class="flex gap-2.5"><x-site.icon name="pin" class="mt-0.5 h-4 w-4 text-brand" /><span>{{ $address }}</span></li>
                    @endif
                    <li class="flex items-center gap-2.5"><x-site.icon name="clock" class="h-4 w-4 text-brand" />{{ settings('working_hours', __('site.contact.working_hours_default')) }}</li>
                </ul>
                <a href="{{ route('contact') }}" class="btn btn-primary mt-6">{{ __('site.cta.request_quote') }}</a>
            </div>
        </div>

        <div class="mt-12 flex flex-col items-start justify-between gap-3 border-t border-ink-line pt-6 text-xs text-neutral-500 sm:flex-row sm:items-center">
            <p>&copy; {{ date('Y') }} HENEX Uzbekistan. {{ __('site.all_rights_reserved') }}</p>
            <p class="font-mono uppercase tracking-wider">{{ __('site.official_distributor') }}</p>
        </div>
    </div>
</footer>

{{-- Compare tray (not on the compare page itself) --}}
@unless(request()->routeIs('compare'))
<div x-data x-show="$store.compare.ids.length" x-cloak x-transition.opacity
     class="fixed inset-x-0 z-40 flex justify-center px-4 pointer-events-none {{ $hasBottomBar ? 'bottom-20 lg:bottom-5' : 'bottom-5' }}">
    <div class="pointer-events-auto flex items-center gap-3 rounded-full bg-ink py-2 pl-5 pr-2 text-sm text-white shadow-2xl ring-1 ring-white/10">
        <span class="hidden sm:inline">{{ __('site.compare.selected') }}</span>
        <span class="font-mono text-brand"><span x-text="$store.compare.ids.length"></span>/4</span>
        <span x-show="$store.compare.full" x-cloak class="text-xs text-brand-light">{{ __('site.compare.limit') }}</span>
        <button type="button" @click="$store.compare.clear()" class="text-xs text-neutral-400 underline-offset-2 hover:text-white hover:underline">{{ __('site.compare.clear') }}</button>
        <a :href="$store.compare.url" class="btn btn-primary btn-sm rounded-full">{{ __('site.compare.open') }}</a>
    </div>
</div>

@endunless

{{-- Telegram floating button --}}
@if($telegramUrl)
<a href="{{ $telegramUrl }}" target="_blank" rel="noopener" aria-label="{{ __('site.ui.telegram') }}"
   class="fixed right-5 z-40 flex h-13 w-13 items-center justify-center rounded-full bg-[#229ED9] text-white shadow-lg transition hover:scale-105 {{ $hasBottomBar ? 'bottom-36 lg:bottom-5' : 'bottom-20 sm:bottom-5' }}">
    <x-site.icon name="telegram" class="h-6 w-6" />
</a>
@endif

{{-- AI chat assistant (Admin → Settings → Integrations) --}}
@if(\App\Support\Integrations::siteChatEnabled())
    @livewire('frontend.chat-widget', ['position' => $telegramUrl
        ? ($hasBottomBar ? 'bottom-52 lg:bottom-[5.25rem]' : 'bottom-36 sm:bottom-[5.25rem]')
        : ($hasBottomBar ? 'bottom-36 lg:bottom-5' : 'bottom-20 sm:bottom-5')])
@endif

@yield('bottom_bar')

<script>
    // Comparison list: kept in localStorage so it survives page loads (max 4 models).
    document.addEventListener('alpine:init', () => {
        Alpine.store('compare', {
            ids: [],
            max: 4,
            full: false,
            init() {
                try {
                    const saved = JSON.parse(localStorage.getItem('henex_compare') || '[]');
                    this.ids = Array.isArray(saved) ? saved.filter(Number.isInteger).slice(0, this.max) : [];
                } catch (e) { this.ids = []; }
            },
            has(id) { return this.ids.includes(id); },
            toggle(id) {
                if (this.has(id)) {
                    this.ids = this.ids.filter(i => i !== id);
                } else if (this.ids.length < this.max) {
                    this.ids = [...this.ids, id];
                } else {
                    this.full = true;
                    setTimeout(() => this.full = false, 2500);
                }
                this.save();
            },
            set(ids) { this.ids = ids.slice(0, this.max); this.save(); },
            clear() { this.ids = []; this.save(); },
            save() { try { localStorage.setItem('henex_compare', JSON.stringify(this.ids)); } catch (e) {} },
            get url() { return @js(route('compare')) + '?ids=' + this.ids.join(','); },
        });
    });
</script>
@livewireScripts
</body>
</html>
