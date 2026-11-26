@extends('layouts.app')

@php
    $heading = ['uz' => 'Sozlash va yordam', 'ru' => 'Настройка и поддержка', 'en' => 'Setup & support'][app()->getLocale()] ?? 'Setup & support';
    $lead = [
        'uz' => 'HENEX skanerlarini sozlash bo\'yicha qo\'llanmalar va ko\'p beriladigan savollarga javoblar.',
        'ru' => 'Инструкции по настройке сканеров HENEX и ответы на частые вопросы.',
        'en' => 'Setup guides for HENEX scanners and answers to common questions.',
    ][app()->getLocale()] ?? '';
@endphp

@section('title', $heading . ' | Henex Uzbekistan')

@section('meta')
    <meta name="description" content="{{ $lead }}">
    <link rel="canonical" href="{{ request()->url() }}">
@endsection

@section('content')
<section class="bg-neutral-950 py-12 text-white">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8">
        <x-site.breadcrumb :items="[[__('site.nav.home'), route('home')], [$heading, null]]" dark />
        <h1 class="mt-4 mb-2 text-3xl font-extrabold sm:text-4xl">{{ $heading }}</h1>
        <p class="text-lg text-gray-400">{{ $lead }}</p>
    </div>
</section>

<section class="min-h-[50vh] bg-gray-50 py-12">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($articles as $item)
                <a href="{{ route('support.show', $item->slug) }}"
                   class="group flex items-start gap-3 rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-brand hover:shadow-md">
                    <x-site.icon name="{{ $item->hasMedia('manuals') ? 'document' : 'info' }}" class="mt-0.5 h-5 w-5 shrink-0 text-brand" />
                    <span class="flex-1 font-semibold leading-snug text-neutral-950 group-hover:text-brand">{{ $item->title }}</span>
                    <x-site.icon name="chevron-right" class="mt-1 h-4 w-4 shrink-0 text-gray-400" />
                </a>
            @endforeach
        </div>
    </div>
</section>
@endsection
