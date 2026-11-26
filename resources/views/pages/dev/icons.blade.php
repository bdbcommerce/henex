@extends('layouts.app')

@section('title', 'Icon set | Henex')
@section('meta')<meta name="robots" content="noindex, nofollow">@endsection

@php
    $groups = [
        'Interface' => ['search', 'zoom', 'menu', 'close', 'check', 'plus', 'minus', 'arrow-right', 'arrow-left', 'chevron-down', 'chevron-up', 'chevron-right', 'chevron-left', 'external', 'filter', 'grid', 'list', 'compare', 'download', 'info', 'alert'],
        'Contact & content' => ['phone', 'mail', 'clock', 'pin', 'calendar', 'user', 'building', 'document', 'news', 'globe'],
        'Social' => ['telegram', 'whatsapp', 'instagram', 'youtube', 'facebook'],
        'Trust' => ['shield', 'warranty', 'support', 'truck'],
        'Scanning technology' => ['scan', 'barcode', 'qr', 'laser', 'bluetooth', 'wifi', 'radio', 'usb', 'battery', 'cradle', 'screen', 'rugged', 'drop'],
        'Product categories' => ['desktop-barcode-scanners', 'wired-barcode-scanners', 'wireless-barcode-scanners', 'wearable-barcode-scanners', 'industrial-barcode-scanners', 'barcode-scanner-modules', 'data-collectors', 'pos-terminals'],
        'Industries' => ['retail', 'pharmacy', 'horeca', 'production', 'logistics', 'healthcare', 'other'],
    ];
@endphp

@section('content')
<section class="bg-grid bg-ink text-white">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-14 lg:px-8">
        <p class="eyebrow-light">Design system</p>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">HENEX icon set</h1>
        <p class="mt-3 max-w-2xl text-neutral-400">
            {{ collect($groups)->flatten()->count() }} icons on a 24px grid, 1.6 stroke, round joins. One colour: they take the text colour.
            Use: <code class="font-mono text-brand">&lt;x-site.icon name="scan" /&gt;</code>
        </p>
    </div>
</section>

<section class="py-10 md:py-14">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        {{-- Brand mark --}}
        <p class="eyebrow mb-4">Brand mark &amp; site icons</p>
        <div class="mb-12 flex flex-wrap items-end gap-6 rounded-2xl border border-line p-6">
            <x-site.logo class="h-10 w-auto" />
            <span class="rounded-xl bg-ink p-4"><x-site.logo class="h-6 w-auto" /></span>
            <img src="{{ asset('favicon-32.png') }}" alt="favicon 32" width="32" height="32">
            <img src="{{ asset('favicon-32.png') }}" alt="favicon 16" width="16" height="16">
            <img src="{{ asset('apple-touch-icon.png') }}" alt="apple touch icon" width="60" height="60" class="rounded-[14px]">
            <img src="{{ asset('icon-maskable-512.png') }}" alt="maskable icon" width="60" height="60" class="rounded-full">
            <img src="{{ asset('images/henex-og.jpg') }}" alt="share image" width="240" height="126" class="rounded-lg">
        </div>

        @foreach($groups as $title => $names)
            <p class="eyebrow mb-4">{{ $title }}</p>
            <div class="mb-12 grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8">
                @foreach($names as $name)
                    <div class="flex flex-col items-center gap-3 rounded-xl border border-line px-2 py-5 text-ink">
                        <span class="flex items-end gap-3">
                            <x-site.icon :name="$name" class="h-8 w-8" />
                            <x-site.icon :name="$name" class="h-5 w-5" />
                        </span>
                        <span class="break-all text-center font-mono text-[10px] leading-tight text-neutral-500">{{ $name }}</span>
                    </div>
                @endforeach
            </div>
        @endforeach

        {{-- On dark --}}
        <p class="eyebrow mb-4">On dark</p>
        <div class="flex flex-wrap gap-3 rounded-2xl bg-ink p-6 text-white">
            @foreach(['scan', 'barcode', 'qr', 'wireless-barcode-scanners', 'wearable-barcode-scanners', 'data-collectors', 'shield', 'warranty', 'logistics', 'healthcare', 'telegram', 'pin'] as $name)
                <span class="flex h-14 w-14 items-center justify-center rounded-xl bg-white/5"><x-site.icon :name="$name" class="h-7 w-7" /></span>
            @endforeach
        </div>
    </div>
</section>
@endsection
