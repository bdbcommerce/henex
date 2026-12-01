{{--
    Homepage hero carousel (Admin → Slides). Banner-layout slides come first (the base slide leads),
    then the wide image banners (the henex.cn ones by default).
    Banner-layout slides are stacked in one grid cell, so the box keeps the height of the tallest;
    an image banner covers that box, centred on its own edge colour. Image banners are shown from
    tablet width up (on a phone a 16:5 picture is a thin strip) and each is fetched only when its
    turn comes, because the henex.cn ones are 1.5–2 MB animations.
    Variables: $slides, $heroProduct, $heroImage, $productCount, $regionCount, $locale.
--}}
@php
    $slideCount = $slides->count();
    $isImage = $slides->map(fn ($slide) => $slide->isImage())->values();
    $layoutCount = $isImage->reject(fn ($image) => $image)->count();
@endphp

<section class="bg-grid relative overflow-hidden bg-ink text-white"
         @if($slideCount > 1)
         x-data="{
             i: 0, n: {{ $slideCount }}, timer: null, img: @js($isImage), seen: { 0: true },
             wide: window.matchMedia('(min-width: 768px)'),
             usable(k) { return ! this.img[k] || this.wide.matches },
             show(k) { this.i = k; this.seen[k] = true },
             step(d) {
                 let k = this.i;
                 for (let t = 0; t < this.n; t++) { k = (k + d + this.n) % this.n; if (this.usable(k)) return this.show(k) }
             },
             go(k) { if (this.usable(k)) this.show(k); this.play() },
             play() { this.stop(); this.timer = setInterval(() => this.step(1), 7000) },
             stop() { clearInterval(this.timer) },
         }"
         x-init="wide.addEventListener('change', () => { if (! usable(i)) show(0) });
                 if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) play()"
         @mouseenter="stop()" @mouseleave="play()" @focusin="stop()" @focusout="play()"
         aria-roledescription="carousel"
         @endif>
    <div class="mx-auto grid max-w-7xl px-4 py-14 sm:px-6 md:py-20 lg:px-8 lg:py-24">
        @foreach($slides as $slide)
            @continue($slide->isImage())
            @php
                $eyebrow   = $slide->getTranslation('eyebrow', $locale);
                $title     = $slide->getTranslation('title', $locale);
                $subtitle  = $slide->getTranslation('subtitle', $locale);
                $button    = $slide->getTranslation('button_text', $locale);
                $button2   = $slide->getTranslation('button2_text', $locale);
                $href      = \App\Models\Slide::href($slide->link);
                $href2     = \App\Models\Slide::href($slide->link2);
                $ownImage  = $slide->imageUrl();
                $heading   = $loop->first ? 'h1' : 'h2';
            @endphp
            <div class="col-start-1 row-start-1 grid items-center gap-10 transition-opacity duration-700 lg:grid-cols-12 lg:gap-12 {{ $loop->first ? '' : 'pointer-events-none opacity-0' }}"
                 @if($slideCount > 1)
                 :class="{ 'pointer-events-none opacity-0': i !== {{ $loop->index }} }"
                 :inert="i !== {{ $loop->index }}"
                 role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $slideCount }}"
                 @endif>

                <div class="lg:col-span-7">
                    @if($eyebrow)
                        <p class="eyebrow eyebrow-light">{{ $eyebrow }}</p>
                    @endif
                    <{{ $heading }} class="mt-5 max-w-2xl text-4xl font-extrabold leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl">
                        {{ $title }}
                    </{{ $heading }}>
                    @if($subtitle)
                        <p class="mt-6 max-w-xl text-base leading-relaxed text-neutral-300 sm:text-lg">{{ $subtitle }}</p>
                    @endif

                    @if(($button && $href) || ($button2 && $href2))
                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            @if($button && $href)
                                <a href="{{ $href }}" class="btn btn-lg btn-primary">
                                    {{ $button }} <x-site.icon name="arrow-right" class="h-4 w-4" />
                                </a>
                            @endif
                            @if($button2 && $href2)
                                <a href="{{ $href2 }}" class="btn btn-lg btn-ghost-light">{{ $button2 }}</a>
                            @endif
                        </div>
                    @endif

                    <dl class="mt-12 grid max-w-xl grid-cols-3 gap-6 border-t border-ink-line pt-6">
                        <div>
                            <dd class="font-mono text-3xl font-medium tracking-tight text-white sm:text-4xl">{{ $productCount }}</dd>
                            <dt class="mt-1 text-xs leading-snug text-neutral-400 sm:text-sm">{{ __('site.home.stat_models') }}</dt>
                        </div>
                        <div>
                            <dd class="font-mono text-3xl font-medium tracking-tight text-white sm:text-4xl">{{ $regionCount }}</dd>
                            <dt class="mt-1 text-xs leading-snug text-neutral-400 sm:text-sm">{{ __('site.home.stat_regions') }}</dt>
                        </div>
                        <div>
                            <dd class="font-mono text-3xl font-medium tracking-tight text-white sm:text-4xl">1–2</dd>
                            <dt class="mt-1 text-xs leading-snug text-neutral-400 sm:text-sm">{{ __('site.home.stat_warranty') }}</dt>
                        </div>
                    </dl>
                </div>

                {{-- Scan stage: the slide's own image, or the featured model under the aiming brackets --}}
                @if($ownImage)
                    <div class="lg:col-span-5">
                        @if($href)<a href="{{ $href }}" class="group block" tabindex="-1" aria-hidden="true">@endif
                            <div class="viewfinder viewfinder-on relative aspect-square overflow-hidden rounded-3xl bg-white">
                                <span class="scanline" aria-hidden="true"></span>
                                <img src="{{ $ownImage }}" alt="{{ $title }}" width="800" height="800"
                                     {!! $loop->first ? 'fetchpriority="high"' : 'loading="lazy"' !!}
                                     class="h-full w-full object-contain p-6 transition-transform duration-700 group-hover:scale-[1.03]">
                            </div>
                        @if($href)</a>@endif
                    </div>
                @elseif($heroProduct && $heroImage)
                    <div class="lg:col-span-5">
                        <a href="{{ route('products.show', $heroProduct->slug) }}" class="group block">
                            <div class="viewfinder viewfinder-on relative aspect-square overflow-hidden rounded-3xl bg-white">
                                <span class="scanline" aria-hidden="true"></span>
                                <img src="{{ $heroImage }}" alt="{{ $heroProduct->getTranslation('name', $locale) }}"
                                     width="800" height="800" {!! $loop->first ? 'fetchpriority="high"' : 'loading="lazy"' !!}
                                     class="h-full w-full object-contain p-10 transition-transform duration-700 group-hover:scale-[1.03]">
                            </div>
                            <div class="mt-4 flex items-center justify-between gap-4 rounded-2xl border border-ink-line bg-ink-soft px-5 py-4">
                                <div class="min-w-0">
                                    <p class="font-mono text-lg font-medium text-white">{{ $heroProduct->getTranslation('name', $locale) }}</p>
                                    <p class="truncate text-sm text-neutral-400">{{ $heroProduct->getTranslation('short_description', $locale) }}</p>
                                </div>
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand text-ink transition-transform group-hover:translate-x-1">
                                    <x-site.icon name="arrow-right" class="h-4 w-4" />
                                </span>
                            </div>
                        </a>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Wide image banners: cover the whole hero box --}}
    @foreach($slides as $slide)
        @continue(! $slide->isImage())
        @php
            $href = \App\Models\Slide::href($slide->link);
            $tag = $href ? 'a' : 'div';
        @endphp
        <{{ $tag }} @if($href) href="{{ $href }}" @endif
            class="pointer-events-none absolute inset-0 hidden items-center justify-center opacity-0 transition-opacity duration-700 md:flex"
            style="background-color: {{ $slide->edgeColor() }}"
            :class="{ 'pointer-events-none opacity-0': i !== {{ $loop->index }} }"
            :inert="i !== {{ $loop->index }}"
            role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $slideCount }}">
            <img :src="seen[{{ $loop->index }}] ? @js($slide->imageUrl()) : null" alt="{{ $slide->getTranslation('title', $locale) }}"
                 width="1920" height="600" decoding="async" class="max-h-full w-full max-w-[1920px] object-contain">
        </{{ $tag }}>
    @endforeach

    @if($slideCount > 1)
        <div class="relative z-10 mx-auto max-w-7xl items-center gap-3 px-4 pb-8 sm:px-6 lg:px-8 {{ $layoutCount > 1 ? 'flex' : 'hidden md:flex' }}">
            <button type="button" @click="step(-1); play()" aria-label="{{ __('site.home.prev_slide') }}"
                    class="flex h-9 w-9 items-center justify-center rounded-full border border-ink-line bg-ink/70 text-white backdrop-blur transition hover:border-white">
                <x-site.icon name="arrow-right" class="h-4 w-4 rotate-180" />
            </button>
            <button type="button" @click="step(1); play()" aria-label="{{ __('site.home.next_slide') }}"
                    class="flex h-9 w-9 items-center justify-center rounded-full border border-ink-line bg-ink/70 text-white backdrop-blur transition hover:border-white">
                <x-site.icon name="arrow-right" class="h-4 w-4" />
            </button>
            <div class="ml-2 flex items-center gap-2 rounded-full bg-ink/70 px-3 py-2 backdrop-blur">
                @foreach($slides as $slide)
                    <button type="button" @click="go({{ $loop->index }})" aria-label="{{ $loop->iteration }} / {{ $slideCount }}"
                            class="h-1.5 rounded-full transition-all {{ $slide->isImage() ? 'hidden md:block' : '' }} {{ $loop->first ? 'w-8 bg-brand' : 'w-4 bg-neutral-500' }}"
                            :class="{ 'w-8 bg-brand': i === {{ $loop->index }}, 'w-4 bg-neutral-500': i !== {{ $loop->index }} }"></button>
                @endforeach
            </div>
        </div>
    @endif
</section>
