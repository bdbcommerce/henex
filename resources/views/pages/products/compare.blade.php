@extends('layouts.app')

@php $locale = app()->getLocale(); @endphp

@section('title', __('site.compare.title') . ' | Henex Uzbekistan')

@section('meta')
    <meta name="description" content="{{ __('site.compare.subtitle') }}">
    {{-- Every combination is a different URL: keep them out of the index --}}
    <meta name="robots" content="noindex, follow">
    <link rel="canonical" href="{{ route('compare') }}">
@endsection

@section('content')

<section class="bg-grid bg-ink text-white">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-14 lg:px-8">
        <x-site.breadcrumb :items="[
            [__('site.nav.home'), route('home')],
            [__('site.nav.products'), route('products.index')],
            [__('site.compare.title'), null],
        ]" dark />
        <h1 class="mt-6 text-3xl font-extrabold tracking-tight sm:text-4xl md:text-5xl">{{ __('site.compare.title') }}</h1>
        <p class="mt-3 text-base text-neutral-400 sm:text-lg">{{ __('site.compare.subtitle') }}</p>
    </div>
</section>

{{-- Keep the saved list in step with what this URL actually shows --}}
<section class="py-8 md:py-12"
         x-data="{
            onlyDiff: false,
            ids: @js($products->pluck('id')),
            init() { if (this.ids.length) this.$store.compare.set(this.ids) },
            remove(id) {
                const rest = this.ids.filter(i => i !== id);
                this.$store.compare.set(rest);
                window.location = @js(route('compare')) + (rest.length ? '?ids=' + rest.join(',') : '');
            },
         }">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        @if($products->isEmpty())
            <div class="rounded-3xl border border-dashed border-line px-6 py-16 text-center">
                <x-site.icon name="compare" class="mx-auto h-9 w-9 text-neutral-300" />
                <h2 class="mt-4 text-xl font-bold text-ink">{{ __('site.compare.empty_title') }}</h2>
                <p class="mx-auto mt-2 max-w-md text-neutral-600">{{ __('site.compare.empty_text') }}</p>
                <a href="{{ route('products.index') }}" class="btn btn-primary mt-6">{{ __('site.home.hero_cta') }}</a>
            </div>
        @else
            @if($products->count() > 1 && $rows->contains('same', true) && $rows->contains('same', false))
                <label class="mb-5 inline-flex cursor-pointer items-center gap-2.5 text-sm font-medium text-ink">
                    <input type="checkbox" x-model="onlyDiff" class="h-4 w-4 rounded border-neutral-300 text-ink focus:ring-ink">
                    {{ __('site.compare.only_diff') }}
                </label>
            @endif

            <div class="overflow-x-auto rounded-2xl border border-line">
                <table class="w-full border-collapse text-left text-sm" style="min-width: {{ 160 + $products->count() * 200 }}px">
                    <thead>
                        <tr class="align-top">
                            <th scope="col" class="sticky left-0 z-10 w-40 border-b border-line bg-white p-4 align-bottom">
                                <span class="eyebrow">{{ __('site.compare.spec') }}</span>
                            </th>
                            @foreach($products as $product)
                                @php $pName = $product->getTranslation('name', $locale); @endphp
                                <th scope="col" class="border-b border-l border-line bg-white p-4 font-normal">
                                    <a href="{{ route('products.show', $product->slug) }}" class="group block">
                                        <div class="viewfinder aspect-[4/3] overflow-hidden rounded-xl bg-surface">
                                            @if($img = $product->getFirstMediaUrl('gallery', 'thumb') ?: $product->getFirstMediaUrl('gallery'))
                                                <img src="{{ $img }}" alt="" width="400" height="400" class="h-full w-full object-contain p-4 mix-blend-multiply">
                                            @endif
                                        </div>
                                        <p class="mt-3 font-mono text-lg font-medium text-ink group-hover:text-brand-dark">{{ $pName }}</p>
                                    </a>
                                    <p class="mt-1 line-clamp-2 min-h-10 text-sm text-neutral-600">{{ $product->getTranslation('short_description', $locale) }}</p>
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <button type="button" @click="$dispatch('open-quote-modal', { productId: {{ $product->id }}, productName: @js($pName) })"
                                                class="btn btn-sm btn-primary">{{ __('site.cta.request_quote') }}</button>
                                        <button type="button" @click="remove({{ $product->id }})" class="btn btn-sm btn-outline">{{ __('site.compare.remove') }}</button>
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr @if($row['same']) x-show="!onlyDiff" @endif class="align-top">
                                <th scope="row" class="sticky left-0 z-10 border-b border-line bg-surface p-4 text-sm font-medium text-neutral-600">{{ $row['key'] }}</th>
                                @foreach($row['values'] as $value)
                                    <td class="border-b border-l border-line p-4 {{ $row['same'] ? 'text-neutral-600' : 'font-semibold text-ink' }} {{ $value === null ? 'text-neutral-300' : '' }}">
                                        {{ $value ?? '—' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <a href="{{ route('products.index') }}" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-ink hover:text-brand-dark">
                <x-site.icon name="arrow-right" class="h-4 w-4 rotate-180" /> {{ __('site.nav.all_products') }}
            </a>
        @endif
    </div>
</section>

@livewire('frontend.product-quote-form')

@endsection
