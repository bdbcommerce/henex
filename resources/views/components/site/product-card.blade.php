@props(['product', 'quote' => false, 'lazy' => true])

@php
    $locale = app()->getLocale();
    $name   = $product->getTranslation('name', $locale);
    $short  = $product->getTranslation('short_description', $locale);
    $url    = route('products.show', $product->slug);
    $image  = $product->getFirstMediaUrl('gallery', 'thumb') ?: $product->getFirstMediaUrl('gallery');
    $price  = $product->formattedPrice();

    // Up to three spec chips, one value per attribute, in attribute order (only when eager-loaded).
    $chips = $product->relationLoaded('attributeValues')
        ? $product->attributeValues
            ->filter(fn ($v) => $v->attribute?->is_active)
            ->sortBy(fn ($v) => [$v->attribute->sort_order, $v->sort_order])
            ->unique('attribute_id')
            ->take(3)
            ->map(fn ($v) => $v->getTranslation('value', $locale))
        : collect();
@endphp

{{-- In the catalog the parent sets data-view="list" and the card lays out as a row. --}}
<article class="group relative flex flex-col overflow-hidden rounded-2xl border border-line bg-white transition duration-200
                hover:border-neutral-300 hover:shadow-[0_18px_40px_-24px_rgb(11_14_19/0.35)]
                group-data-[view=list]/catalog:flex-row group-data-[view=list]/catalog:items-stretch">

    <a href="{{ $url }}" tabindex="-1" aria-hidden="true"
       class="viewfinder block aspect-[4/3] shrink-0 bg-surface
              group-data-[view=list]/catalog:aspect-square group-data-[view=list]/catalog:w-28 sm:group-data-[view=list]/catalog:w-44">
        @if($image)
            <img src="{{ $image }}" alt="" width="400" height="400" @if($lazy) loading="lazy" @endif decoding="async"
                 class="h-full w-full object-contain p-5 mix-blend-multiply transition-transform duration-500 group-hover:scale-[1.04]
                        group-data-[view=list]/catalog:p-3">
        @else
            <span class="flex h-full w-full items-center justify-center text-neutral-300">
                <x-site.icon name="logistics" class="h-12 w-12" />
            </span>
        @endif
    </a>

    {{-- Compare toggle --}}
    <button type="button" x-data
            @click="$store.compare.toggle({{ $product->id }})"
            :aria-pressed="$store.compare.has({{ $product->id }})"
            :class="$store.compare.has({{ $product->id }}) ? 'bg-ink text-white border-ink' : 'bg-white/90 text-neutral-600 border-line hover:border-ink hover:text-ink'"
            class="absolute left-3 top-3 z-10 inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold backdrop-blur transition
                   group-data-[view=list]/catalog:hidden sm:group-data-[view=list]/catalog:inline-flex">
        <x-site.icon name="compare" class="h-3.5 w-3.5" />
        <span x-text="$store.compare.has({{ $product->id }}) ? @js(__('site.compare.added')) : @js(__('site.compare.add'))">{{ __('site.compare.add') }}</span>
    </button>

    <div class="flex min-w-0 flex-1 flex-col p-5 group-data-[view=list]/catalog:p-4">
        <h3 class="font-mono text-base font-medium tracking-tight text-ink">
            <a href="{{ $url }}" class="outline-none after:absolute after:inset-0 after:content-[''] group-hover:text-brand-dark">
                {{ $name }}
            </a>
        </h3>

        @if($short)
            <p class="mt-1.5 line-clamp-2 text-sm leading-snug text-neutral-600">{{ $short }}</p>
        @endif

        @if($chips->isNotEmpty())
            <ul class="mt-3 flex flex-wrap gap-1.5">
                @foreach($chips as $chip)
                    <li class="rounded-md bg-surface px-2 py-1 text-[11px] font-medium leading-none text-neutral-700">{{ $chip }}</li>
                @endforeach
            </ul>
        @endif

        @if($price)
            <p class="mt-3">
                <span class="block text-[11px] font-medium uppercase tracking-wide text-neutral-500">{{ __('site.product.recommended_price') }}</span>
                <span class="font-mono text-base font-semibold text-ink">{{ $price }}</span>
            </p>
        @endif

        <div class="mt-auto flex items-center justify-between gap-3 pt-4">
            <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink">
                {{ __('site.cta.details') }}
                <x-site.icon name="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" />
            </span>
            @if($quote)
                <button type="button" x-data
                        @click="$dispatch('open-quote-modal', { productId: {{ $product->id }}, productName: @js($name) })"
                        class="btn btn-sm btn-outline relative z-10">
                    {{ __('site.cta.request_quote') }}
                </button>
            @endif
        </div>
    </div>
</article>
