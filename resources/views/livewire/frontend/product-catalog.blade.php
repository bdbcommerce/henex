@php $locale = app()->getLocale(); @endphp

<div x-data="{
        view: 'grid',
        filtersOpen: false,
        init() { try { this.view = localStorage.getItem('henex_view') === 'list' ? 'list' : 'grid' } catch (e) {} },
        setView(v) { this.view = v; try { localStorage.setItem('henex_view', v) } catch (e) {} },
     }"
     @keydown.escape.window="filtersOpen = false">

    <div class="flex flex-col gap-8 lg:flex-row">

        {{-- ── Sidebar: a drawer on phones, a column from lg up ─────────────── --}}
        <div x-show="filtersOpen" x-cloak x-transition.opacity @click="filtersOpen = false"
             class="fixed inset-0 z-[60] bg-ink/60 lg:hidden"></div>

        <aside :class="filtersOpen ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-[70] flex w-[86%] max-w-sm flex-col bg-white transition-transform duration-200
                      lg:static lg:z-auto lg:w-64 lg:max-w-none lg:shrink-0 lg:translate-x-0 lg:bg-transparent lg:transition-none">

            <div class="flex items-center justify-between border-b border-line px-5 py-4 lg:hidden">
                <p class="text-base font-bold text-ink">{{ __('site.catalog.filters') }}</p>
                <button type="button" @click="filtersOpen = false" aria-label="{{ __('site.ui.close') }}" class="rounded-lg p-2 text-neutral-500 hover:bg-surface">
                    <x-site.icon name="close" />
                </button>
            </div>

            <div class="flex-1 space-y-8 overflow-y-auto overscroll-contain px-5 py-5 lg:overflow-visible lg:p-0">

                {{-- Categories (real links: each category is its own indexable page) --}}
                <nav aria-label="{{ __('site.products.categories') }}">
                    <h2 class="eyebrow mb-3">{{ __('site.products.categories') }}</h2>
                    <ul class="space-y-0.5 text-sm">
                        <li>
                            <a href="{{ route('products.index') }}" @if($category === '') aria-current="page" @endif
                               class="flex items-center justify-between rounded-lg px-3 py-2 transition {{ $category === '' ? 'bg-ink font-semibold text-white' : 'text-neutral-700 hover:bg-surface' }}">
                                {{ __('site.products.all_categories') }}
                            </a>
                        </li>
                        @foreach($categories as $cat)
                            <li>
                                <a href="{{ route('products.category', $cat->slug) }}" @if($category === $cat->slug) aria-current="page" @endif
                                   class="flex items-center justify-between gap-3 rounded-lg px-3 py-2 transition {{ $category === $cat->slug ? 'bg-ink font-semibold text-white' : 'text-neutral-700 hover:bg-surface' }}">
                                    <span class="flex min-w-0 items-center gap-2.5"><x-site.category-icon :slug="$cat->slug" class="h-6 w-6" /><span>{{ $cat->getTranslation('name', $locale) }}</span></span>
                                    <span class="font-mono text-xs {{ $category === $cat->slug ? 'text-neutral-400' : 'text-neutral-400' }}">{{ $cat->products_count }}</span>
                                </a>
                                @foreach($cat->children as $child)
                                    <a href="{{ route('products.category', $child->slug) }}"
                                       class="block rounded-lg py-1.5 pl-7 pr-3 text-[13px] transition {{ $category === $child->slug ? 'font-semibold text-brand-dark' : 'text-neutral-500 hover:bg-surface' }}">
                                        {{ $child->getTranslation('name', $locale) }}
                                    </a>
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                </nav>

                {{-- Industry --}}
                @if($industries->isNotEmpty())
                <div>
                    <label for="catalog-industry" class="eyebrow mb-3 block">{{ __('site.catalog.industry') }}</label>
                    <select id="catalog-industry" wire:model.live="industry"
                            class="w-full rounded-lg border-line py-2.5 text-base text-ink focus:border-ink focus:ring-ink sm:text-sm">
                        <option value="">{{ __('site.catalog.all_industries') }}</option>
                        @foreach($industries as $ind)
                            <option value="{{ $ind->slug }}">{{ $ind->getTranslation('name', $locale) }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                {{-- Spec facets --}}
                @foreach($facets as $attribute)
                    <fieldset wire:key="facet-{{ $attribute->id }}">
                        <legend class="eyebrow mb-3">{{ $attribute->getTranslation('name', $locale) }}</legend>
                        <div class="space-y-1">
                            @foreach($attribute->values as $value)
                                @php $isOn = in_array($value->id, $selected[$attribute->id] ?? [], true); @endphp
                                <label wire:key="facet-{{ $attribute->id }}-{{ $value->id }}"
                                       class="flex cursor-pointer items-start gap-2.5 rounded-lg px-3 py-2 text-sm transition hover:bg-surface {{ $isOn ? 'bg-surface font-medium text-ink' : 'text-neutral-700' }}">
                                    <input type="checkbox" @checked($isOn)
                                           wire:click="toggleFilter({{ $attribute->id }}, {{ $value->id }})"
                                           class="mt-0.5 h-4 w-4 rounded border-neutral-300 text-ink focus:ring-ink">
                                    <span class="flex-1 leading-snug">{{ $value->getTranslation('value', $locale) }}</span>
                                    <span class="font-mono text-xs text-neutral-400">{{ $counts[$value->id] ?? 0 }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>

            <div class="flex gap-3 border-t border-line p-4 lg:hidden">
                @if($activeCount || $search !== '')
                    <button type="button" wire:click="clearFilters" class="btn btn-outline">{{ __('site.catalog.clear_all') }}</button>
                @endif
                <button type="button" @click="filtersOpen = false" class="btn btn-dark flex-1">
                    {{ __('site.catalog.show_results', ['count' => $products->total()]) }}
                </button>
            </div>
        </aside>

        {{-- ── Results ───────────────────────────────────────────────────── --}}
        <div class="min-w-0 flex-1">

            {{-- Toolbar --}}
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <div class="relative min-w-0 flex-1 basis-full sm:basis-0">
                    <x-site.icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" />
                    <input wire:model.live.debounce.300ms="search" type="search" enterkeyhint="search"
                           placeholder="{{ __('site.products.search_placeholder') }}" aria-label="{{ __('site.ui.search') }}"
                           class="w-full rounded-lg border-line py-2.5 pl-10 pr-4 text-base text-ink placeholder:text-neutral-400 focus:border-ink focus:ring-ink sm:text-sm">
                </div>

                <button type="button" @click="filtersOpen = true" class="btn btn-outline flex-1 lg:hidden">
                    <x-site.icon name="filter" class="h-4 w-4" /> {{ __('site.catalog.filters') }}
                    @if($activeCount)<span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1 font-mono text-[11px] text-ink">{{ $activeCount }}</span>@endif
                </button>

                <select wire:model.live="sort" aria-label="{{ __('site.products.sort_default') }}"
                        class="flex-1 rounded-lg border-line py-2.5 text-base text-ink focus:border-ink focus:ring-ink sm:flex-none sm:text-sm">
                    <option value="sort_order">{{ __('site.products.sort_default') }}</option>
                    <option value="newest">{{ __('site.products.sort_newest') }}</option>
                    <option value="name_asc">{{ __('site.products.sort_name_asc') }}</option>
                    <option value="name_desc">{{ __('site.products.sort_name_desc') }}</option>
                </select>

                <div class="hidden overflow-hidden rounded-lg border border-line sm:flex" role="group">
                    <button type="button" @click="setView('grid')" :aria-pressed="view === 'grid'" aria-label="{{ __('site.catalog.grid') }}"
                            :class="view === 'grid' ? 'bg-ink text-white' : 'bg-white text-neutral-500 hover:text-ink'" class="p-2.5 transition">
                        <x-site.icon name="grid" class="h-4 w-4" />
                    </button>
                    <button type="button" @click="setView('list')" :aria-pressed="view === 'list'" aria-label="{{ __('site.catalog.list') }}"
                            :class="view === 'list' ? 'bg-ink text-white' : 'bg-white text-neutral-500 hover:text-ink'" class="p-2.5 transition">
                        <x-site.icon name="list" class="h-4 w-4" />
                    </button>
                </div>
            </div>

            {{-- Count + active filter chips --}}
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <p class="mr-2 font-mono text-xs uppercase tracking-wider text-neutral-500" aria-live="polite">
                    {{ __('site.products.showing', ['count' => $products->total()]) }}
                </p>

                @if($industry !== '' && ($activeIndustry = $industries->firstWhere('slug', $industry)))
                    <button type="button" wire:click="$set('industry', '')"
                            class="inline-flex items-center gap-1.5 rounded-full bg-ink py-1 pl-3 pr-2 text-xs font-medium text-white hover:bg-ink-line">
                        {{ $activeIndustry->getTranslation('name', $locale) }} <x-site.icon name="close" class="h-3 w-3" />
                    </button>
                @endif

                @foreach($facets as $attribute)
                    @foreach($attribute->values as $value)
                        @if(in_array($value->id, $selected[$attribute->id] ?? [], true))
                            <button type="button" wire:key="chip-{{ $value->id }}" wire:click="toggleFilter({{ $attribute->id }}, {{ $value->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-ink py-1 pl-3 pr-2 text-xs font-medium text-white hover:bg-ink-line">
                                {{ $value->getTranslation('value', $locale) }} <x-site.icon name="close" class="h-3 w-3" />
                            </button>
                        @endif
                    @endforeach
                @endforeach

                @if($activeCount)
                    <button type="button" wire:click="clearFilters" class="text-xs font-semibold text-brand-dark underline-offset-2 hover:underline">
                        {{ __('site.catalog.clear_all') }}
                    </button>
                @endif
            </div>

            {{-- Products --}}
            <div class="group/catalog mt-5 grid gap-4 transition-opacity grid-cols-1 sm:data-[view=grid]:grid-cols-2 xl:data-[view=grid]:grid-cols-3"
                 :data-view="view" data-view="grid"
                 wire:loading.class="opacity-50" wire:target="search, sort, industry, toggleFilter, clearFilters, gotoPage, nextPage, previousPage">
                @forelse($products as $product)
                    <x-site.product-card :product="$product" :quote="true" :lazy="$loop->index > 2" wire:key="product-{{ $product->id }}" />
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-line px-6 py-16 text-center">
                        <x-site.icon name="search" class="mx-auto h-8 w-8 text-neutral-300" />
                        <p class="mt-4 text-base font-medium text-ink">{{ __('site.products.no_results') }}</p>
                        <button type="button" wire:click="clearFilters" class="btn btn-outline mt-5">{{ __('site.catalog.reset_search') }}</button>
                    </div>
                @endforelse
            </div>

            @if($products->hasPages())
                <div class="mt-10">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</div>
