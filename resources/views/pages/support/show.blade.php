@extends('layouts.app')

@php
    $heading = ['uz' => 'Sozlash va yordam', 'ru' => 'Настройка и поддержка', 'en' => 'Setup & support'][app()->getLocale()] ?? 'Setup & support';
    $download = ['uz' => 'Qo\'llanmani yuklab olish (PDF)', 'ru' => 'Скачать инструкцию (PDF)', 'en' => 'Download the manual (PDF)'][app()->getLocale()] ?? 'PDF';
    $codesTitle = ['uz' => 'Sozlash kodlari', 'ru' => 'Настроечные коды', 'en' => 'Setting codes'][app()->getLocale()] ?? 'Setting codes';
    $codesHint = [
        'uz' => 'Kerakli kodni skaner bilan ekrandan yoki chop etilgan varaqdan o\'qing. Faqat bitta kod skaner nuri ostida bo\'lsin.',
        'ru' => 'Считайте нужный код сканером с экрана или с распечатки. В луче сканера должен быть только один код.',
        'en' => 'Scan the code you need with the scanner, from the screen or a printout. Keep only one code under the scanner beam.',
    ][app()->getLocale()] ?? '';
    $more = ['uz' => 'Boshqa mavzular', 'ru' => 'Другие темы', 'en' => 'Other topics'][app()->getLocale()] ?? '';
@endphp

@section('title', $article->title . ' | Henex Uzbekistan')

@section('meta')
    <meta name="description" content="{{ Str::limit(trim(html_entity_decode(strip_tags($article->answer))), 155) }}">
    <link rel="canonical" href="{{ request()->url() }}">
@endsection

@section('schema')
<script type="application/ld+json">
{!! json_encode([
    '@context'      => 'https://schema.org',
    '@type'         => 'TechArticle',
    'headline'      => $article->title,
    'description'   => Str::limit(trim(html_entity_decode(strip_tags($article->answer))), 300),
    'inLanguage'    => app()->getLocale(),
    'dateModified'  => $article->updated_at?->toIso8601String(),
    'mainEntityOfPage' => request()->url(),
    'about'         => ['@type' => 'Brand', 'name' => 'HENEX'],
    'publisher'     => ['@type' => 'Organization', 'name' => 'Henex Uzbekistan', 'url' => url('/')],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
</script>
@endsection

@section('content')
<section class="bg-neutral-950 py-12 text-white">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8">
        <x-site.breadcrumb :items="[[__('site.nav.home'), route('home')], [$heading, route('support.index')], [$article->title, null]]" dark />
        <h1 class="mt-4 max-w-3xl text-2xl font-extrabold leading-tight sm:text-4xl">{{ $article->title }}</h1>
    </div>
</section>

<section class="bg-white py-12">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-12 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <div class="rich-text break-words">{!! $article->answer !!}</div>

                @foreach($article->getMedia('manuals') as $pdf)
                    <a href="{{ $pdf->getUrl() }}" target="_blank" rel="noopener" class="btn btn-primary mt-8">
                        <x-site.icon name="download" class="h-4 w-4" />{{ $download }}
                    </a>
                @endforeach

                @if($article->hasMedia('barcodes'))
                    <h2 id="codes" class="mt-12 scroll-mt-24 text-2xl font-extrabold text-neutral-950">{{ $codesTitle }}</h2>
                    <p class="mt-2 text-sm text-gray-500">{{ $codesHint }}</p>

                    @php $groups = \App\Support\SetupCodes::grouped($article->getMedia('barcodes')); @endphp

                    @if(count($groups) > 1)
                        <nav class="mt-5 flex flex-wrap gap-2">
                            @foreach($groups as $key => $items)
                                <a href="#codes-{{ $key }}" class="rounded-full border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 transition hover:border-brand hover:text-brand">{{ \App\Support\SetupCodes::title($key) }}</a>
                            @endforeach
                        </nav>
                    @endif

                    @foreach($groups as $key => $items)
                        <section id="codes-{{ $key }}" class="mt-10 scroll-mt-24">
                            @if(count($groups) > 1)
                                <h3 class="mb-4 border-b border-gray-200 pb-2 text-lg font-bold text-neutral-950">{{ \App\Support\SetupCodes::title($key) }}</h3>
                            @endif
                            {{-- One code per row on phones, with space between rows, so the scanner reads only the code it is aimed at. --}}
                            <div class="grid grid-cols-1 gap-x-4 gap-y-10 sm:grid-cols-2">
                                @foreach($items as $img)
                                    <figure class="flex flex-col items-center rounded-2xl border border-gray-200 bg-white p-5 text-center">
                                        <img src="{{ $img->getUrl() }}" alt="{{ $img->getCustomProperty('caption') ?: $img->name }}" loading="lazy"
                                             class="h-auto max-h-56 w-auto max-w-full">
                                        <figcaption class="mt-3 text-sm font-semibold text-neutral-950">{{ $img->name }}</figcaption>
                                        @if($img->getCustomProperty('code'))
                                            <span class="mt-1 font-mono text-xs text-gray-500">{{ $img->getCustomProperty('code') }}</span>
                                        @endif
                                    </figure>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                @endif
            </div>

            <aside class="lg:col-span-1">
                <h2 class="mb-4 text-base font-bold uppercase tracking-wide text-neutral-950">{{ $more }}</h2>
                <div class="flex flex-col">
                    @foreach($others as $item)
                        <a href="{{ route('support.show', $item->slug) }}" class="border-b border-gray-200 py-2 text-sm text-gray-600 transition last:border-0 hover:text-brand">{{ $item->title }}</a>
                    @endforeach
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection
