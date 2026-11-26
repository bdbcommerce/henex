@extends('layouts.app')

@section('title', __('site.nav.contact') . ' | Henex Uzbekistan')

@section('meta')
    <meta name="description" content="{{ __('site.contact.meta_description') }}">
@endsection

@section('content')

{{-- Page Hero --}}
<section class="bg-neutral-950 text-white py-12">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8">
        <x-site.breadcrumb :items="[
            [__('site.nav.home'), route('home')],
            [__('site.nav.contact'), null],
        ]" dark />
        <h1 class="text-3xl sm:text-4xl font-extrabold mt-4 mb-2">
            {{ __('site.contact.title') }}
        </h1>
        <p class="text-gray-400 text-lg max-w-xl">{{ __('site.contact.subtitle') }}</p>
    </div>
</section>

{{-- Contact Content --}}
<section class="py-14 bg-gray-50">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">

            {{-- Contact Info --}}
            <div class="lg:col-span-1 flex flex-col gap-6">

                {{-- Phone --}}
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-200">
                    <div class="w-12 h-12 bg-brand/10 rounded-xl flex items-center justify-center mb-4">
                        <x-site.icon name="phone" class="w-6 h-6 text-brand" />
                    </div>
                    <h3 class="font-bold text-neutral-950 mb-1">{{ __('site.contact.phone') }}</h3>
                    <a href="tel:{{ settings('site_phone') }}"
                       class="text-brand font-semibold text-lg hover:underline block">
                        {{ settings('site_phone') }}
                    </a>
                    @if(settings('site_phone2'))
                    <a href="tel:{{ settings('site_phone2') }}"
                       class="text-gray-500 hover:text-brand text-sm block mt-1">
                        {{ settings('site_phone2') }}
                    </a>
                    @endif
                    <p class="text-gray-400 text-sm mt-2">{{ settings('working_hours', __('site.contact.working_hours_default')) }}</p>
                </div>

                {{-- Email --}}
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-200">
                    <div class="w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center mb-4">
                        <x-site.icon name="mail" class="w-6 h-6 text-blue-600" />
                    </div>
                    <h3 class="font-bold text-neutral-950 mb-1">{{ __('site.contact.email') }}</h3>
                    <a href="mailto:{{ settings('site_email') }}"
                       class="text-blue-600 font-semibold hover:underline break-all">
                        {{ settings('site_email') }}
                    </a>
                </div>

                {{-- Address --}}
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-200">
                    <div class="w-12 h-12 bg-green-50 rounded-xl flex items-center justify-center mb-4">
                        <x-site.icon name="pin" class="w-6 h-6 text-green-600" />
                    </div>
                    <h3 class="font-bold text-neutral-950 mb-1">{{ __('site.contact.address') }}</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">{{ settings('address_' . app()->getLocale(), settings('address_ru')) }}</p>
                </div>

                {{-- Social Links --}}
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-200">
                    <h3 class="font-bold text-neutral-950 mb-4">{{ __('site.contact.follow_us') }}</h3>
                    <div class="flex gap-3">
                        @if(settings('social_telegram'))
                        <a href="{{ settings('social_telegram') }}" target="_blank" rel="noopener"
                           class="w-10 h-10 bg-[#229ED9] text-white rounded-xl flex items-center justify-center hover:opacity-90 transition">
                            <x-site.icon name="telegram" class="w-5 h-5" />
                        </a>
                        @endif
                        @if(settings('social_instagram'))
                        <a href="{{ settings('social_instagram') }}" target="_blank" rel="noopener"
                           class="w-10 h-10 bg-gradient-to-br from-purple-600 to-pink-500 text-white rounded-xl flex items-center justify-center hover:opacity-90 transition">
                            <x-site.icon name="instagram" class="w-5 h-5" />
                        </a>
                        @endif
                        @if(settings('social_youtube'))
                        <a href="{{ settings('social_youtube') }}" target="_blank" rel="noopener"
                           class="w-10 h-10 bg-red-600 text-white rounded-xl flex items-center justify-center hover:opacity-90 transition">
                            <x-site.icon name="youtube" class="w-5 h-5" />
                        </a>
                        @endif
                    </div>
                </div>

            </div>

            {{-- Contact Form --}}
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-8">
                    <h2 class="text-2xl font-bold text-neutral-950 mb-2">{{ __('site.contact.form_title') }}</h2>
                    <p class="text-gray-500 mb-8">{{ __('site.contact.form_subtitle') }}</p>
                    @livewire('frontend.contact-form')
                </div>
            </div>

        </div>
    </div>
</section>

{{-- Map (Yandex Maps iframe) --}}
@if(settings('yandex_map_embed'))
<section class="bg-white border-t border-gray-200">
    <div class="h-[400px] w-full">
        {!! settings('yandex_map_embed') !!}
    </div>
</section>
@endif

@endsection
