{{--
    Wide image banners under the hero (Admin → Slides, kind "image"): the henex.cn banners
    plus any staff add. Pictures are 16:5. Only the first is loaded with the page; each of the
    others is fetched when its turn comes, because the henex.cn ones are 1.5–2 MB animations.
    Variables: $imageBanners.
--}}
@php
    $banners = $imageBanners->filter(fn ($slide) => $slide->imageUrl())->values();
    $count = $banners->count();
@endphp

@if($count)
<section class="bg-ink" aria-roledescription="carousel"
         x-data="{
             i: 0, n: {{ $count }}, timer: null, seen: { 0: true },
             show(k) { this.i = (k + this.n) % this.n; this.seen[this.i] = true },
             go(k) { this.show(k); this.play() },
             play() { this.stop(); if (this.n > 1) this.timer = setInterval(() => this.show(this.i + 1), 8000) },
             stop() { clearInterval(this.timer) },
         }"
         x-init="if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) play()"
         @mouseenter="stop()" @mouseleave="play()">
    <div class="relative mx-auto max-w-[1920px]">
        <div class="relative aspect-[16/5] overflow-hidden">
            @foreach($banners as $slide)
                @php
                    $label = $slide->getTranslation('title', $locale);
                    $href = \App\Models\Slide::href($slide->link);
                    $tag = $href ? 'a' : 'div';
                @endphp
                <{{ $tag }} @if($href) href="{{ $href }}" @endif
                    class="absolute inset-0 block transition-opacity duration-700 {{ $loop->first ? '' : 'pointer-events-none opacity-0' }}"
                    :class="{ 'pointer-events-none opacity-0': i !== {{ $loop->index }} }"
                    :inert="i !== {{ $loop->index }}"
                    role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $count }}">
                    @if($loop->first)
                        <img src="{{ $slide->imageUrl() }}" alt="{{ $label }}" width="1920" height="600" loading="lazy" decoding="async"
                             class="h-full w-full object-cover">
                    @else
                        <img :src="seen[{{ $loop->index }}] ? @js($slide->imageUrl()) : null" alt="{{ $label }}" width="1920" height="600" decoding="async"
                             class="h-full w-full object-cover">
                    @endif
                </{{ $tag }}>
            @endforeach
        </div>

        @if($count > 1)
            <button type="button" @click="go(i - 1)" aria-label="{{ __('site.home.prev_slide') }}"
                    class="absolute left-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-ink/60 text-white backdrop-blur transition hover:bg-ink sm:left-5 sm:h-11 sm:w-11">
                <x-site.icon name="arrow-right" class="h-4 w-4 rotate-180" />
            </button>
            <button type="button" @click="go(i + 1)" aria-label="{{ __('site.home.next_slide') }}"
                    class="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-ink/60 text-white backdrop-blur transition hover:bg-ink sm:right-5 sm:h-11 sm:w-11">
                <x-site.icon name="arrow-right" class="h-4 w-4" />
            </button>
            <div class="absolute inset-x-0 bottom-2 flex justify-center gap-2 sm:bottom-4">
                @foreach($banners as $slide)
                    <button type="button" @click="go({{ $loop->index }})" aria-label="{{ $loop->iteration }} / {{ $count }}"
                            class="h-1.5 rounded-full shadow transition-all {{ $loop->first ? 'w-8 bg-brand' : 'w-4 bg-neutral-400' }}"
                            :class="{ 'w-8 bg-brand': i === {{ $loop->index }}, 'w-4 bg-neutral-400': i !== {{ $loop->index }} }"></button>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif
