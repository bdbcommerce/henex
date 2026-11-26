@extends('layouts.app')

@section('title', $article->getTranslation('meta_title', app()->getLocale()) ?: $article->title . ' | Henex Uzbekistan')

@section('meta')
    <meta name="description" content="{{ $article->getTranslation('meta_description', app()->getLocale()) ?: $article->excerpt }}">
    <meta property="og:title" content="{{ $article->title }}">
    <meta property="og:description" content="{{ $article->excerpt }}">
    @if($article->cover_image)
    <meta property="og:image" content="{{ Storage::url($article->cover_image) }}">
    @endif
    <meta property="og:url" content="{{ request()->url() }}">
    <meta property="og:type" content="article">
    <meta property="article:published_time" content="{{ $article->published_at?->toIso8601String() }}">

    {{-- No hreflang: locale is cookie-based, so every language shares this one URL. --}}
    <link rel="canonical" href="{{ request()->url() }}">
@endsection

@section('content')

{{-- Hero / Cover --}}
@if($article->cover_image)
<div class="relative h-64 sm:h-80 lg:h-[420px] overflow-hidden bg-neutral-950">
    <img src="{{ Storage::url($article->cover_image) }}"
         alt="{{ $article->title }}"
         class="w-full h-full object-cover opacity-60">
    <div class="absolute inset-0 bg-gradient-to-t from-neutral-950/80 to-transparent"></div>
    <div class="absolute bottom-0 left-0 right-0 p-6 sm:p-10">
        <div class="container mx-auto px-4 sm:px-6 lg:px-8">
            <x-site.breadcrumb :items="[
                [__('site.nav.home'), route('home')],
                [__('site.nav.news'), route('news.index')],
                [$article->title, null],
            ]" dark />
            <h1 class="text-2xl sm:text-4xl font-extrabold text-white mt-3 leading-tight max-w-3xl">
                {{ $article->title }}
            </h1>
        </div>
    </div>
</div>
@else
<section class="bg-neutral-950 text-white py-12">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8">
        <x-site.breadcrumb :items="[
            [__('site.nav.home'), route('home')],
            [__('site.nav.news'), route('news.index')],
            [$article->title, null],
        ]" dark />
        <h1 class="text-2xl sm:text-4xl font-extrabold mt-4 leading-tight max-w-3xl">
            {{ $article->title }}
        </h1>
    </div>
</section>
@endif

{{-- Article Body --}}
<section class="py-12 bg-white">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">

            {{-- Main content --}}
            <div class="lg:col-span-2">

                {{-- Meta bar --}}
                <div class="flex flex-wrap items-center gap-4 mb-8 pb-6 border-b border-gray-200">
                    <span class="bg-brand/10 text-brand text-xs font-bold rounded-full px-3 py-1.5 uppercase tracking-wide">
                        {{ __('site.news.type.' . $article->type) }}
                    </span>
                    <span class="flex items-center gap-1.5 text-gray-500 text-sm">
                        <x-site.icon name="calendar" class="w-4 h-4" />
                        {{ $article->published_at?->format('d M Y') }}
                    </span>
                    @if($article->author)
                    <span class="flex items-center gap-1.5 text-gray-500 text-sm">
                        <x-site.icon name="user" class="w-4 h-4" />
                        {{ $article->author->name }}
                    </span>
                    @endif
                </div>

                {{-- Excerpt --}}
                @if($article->excerpt)
                <p class="text-xl text-gray-600 leading-relaxed mb-8 font-medium">
                    {{ $article->excerpt }}
                </p>
                @endif

                {{-- Full Content --}}
                <div class="prose prose-lg max-w-none text-gray-700
                            prose-headings:font-extrabold prose-headings:text-neutral-950
                            prose-a:text-brand prose-a:no-underline hover:prose-a:underline
                            prose-img:rounded-xl prose-img:shadow-md">
                    {!! $article->content !!}
                </div>

                {{-- Share --}}
                <div class="mt-10 pt-8 border-t border-gray-200">
                    <p class="text-sm font-semibold text-gray-500 mb-3">{{ __('site.news.share') }}</p>
                    <div class="flex gap-3">
                        <a href="https://t.me/share/url?url={{ urlencode(request()->url()) }}&text={{ urlencode($article->title) }}"
                           target="_blank" rel="noopener"
                           class="flex items-center gap-2 bg-[#229ED9] text-white text-sm font-semibold px-4 py-2 rounded-lg hover:opacity-90 transition">
                            <x-site.icon name="telegram" class="w-4 h-4" />
                            Telegram
                        </a>
                        <a href="https://wa.me/?text={{ urlencode($article->title . ' ' . request()->url()) }}"
                           target="_blank" rel="noopener"
                           class="flex items-center gap-2 bg-[#25D366] text-white text-sm font-semibold px-4 py-2 rounded-lg hover:opacity-90 transition">
                            <x-site.icon name="whatsapp" class="w-4 h-4" />
                            WhatsApp
                        </a>
                    </div>
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="lg:col-span-1">

                {{-- CTA Card --}}
                <div class="bg-neutral-950 text-white rounded-2xl p-6 mb-8">
                    <h3 class="font-bold text-lg mb-2">{{ __('site.sidebar.cta_title') }}</h3>
                    <p class="text-gray-400 text-sm mb-5">{{ __('site.sidebar.cta_subtitle') }}</p>
                    <a href="{{ route('contact') }}"
                       class="block text-center bg-brand hover:bg-brand-dark text-white font-bold py-3 px-5 rounded-xl transition text-sm">
                        {{ __('site.cta.request_quote') }}
                    </a>
                    <a href="tel:{{ settings('site_phone') }}"
                       class="block text-center text-gray-400 hover:text-white text-sm mt-3 transition">
                        {{ settings('site_phone') }}
                    </a>
                </div>

                {{-- Recent articles --}}
                @if($recentArticles->isNotEmpty())
                <div>
                    <h3 class="font-bold text-neutral-950 text-base mb-4 uppercase tracking-wide">
                        {{ __('site.news.recent') }}
                    </h3>
                    <div class="flex flex-col gap-4">
                        @foreach($recentArticles as $recent)
                        <a href="{{ route('news.show', $recent->slug) }}"
                           class="group flex gap-3 items-start">
                            <div class="w-16 h-14 flex-shrink-0 rounded-lg overflow-hidden bg-gray-100">
                                @if($recent->cover_image)
                                <img src="{{ Storage::url($recent->cover_image) }}"
                                     alt="{{ $recent->title }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                @else
                                <div class="w-full h-full bg-gradient-to-br from-gray-100 to-gray-50 flex items-center justify-center">
                                    <x-site.icon name="news" class="w-5 h-5 text-gray-300" />
                                </div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs text-gray-400 mb-1">{{ $recent->published_at?->format('d M Y') }}</p>
                                <h4 class="text-sm font-semibold text-neutral-950 group-hover:text-brand transition-colors line-clamp-2 leading-snug">
                                    {{ $recent->title }}
                                </h4>
                            </div>
                        </a>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Product categories --}}
                <div class="mt-8 bg-gray-50 rounded-2xl p-5">
                    <h3 class="font-bold text-neutral-950 text-base mb-4">{{ __('site.nav.products') }}</h3>
                    <div class="flex flex-col gap-1">
                        @foreach($categories ?? [] as $category)
                        <a href="{{ route('products.category', $category->slug) }}"
                           class="text-sm text-gray-600 hover:text-brand hover:font-medium transition py-1 border-b border-gray-200 last:border-0">
                            {{ $category->name }}
                        </a>
                        @endforeach
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

@endsection
