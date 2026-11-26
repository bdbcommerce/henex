<div>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">

{{-- Promo slides managed in Admin → Slides. Rendered only when at least one active slide exists. --}}
<section wire:ignore class="banner relative overflow-hidden bg-ink">
    <div class="swiper-container swiper-banner">
        <div class="swiper-wrapper">
            @foreach($slides as $slide)
                @if(!($slide instanceof \App\Models\Slide) || !$slide->getFirstMediaUrl('slide')) @continue @endif
                <div class="swiper-slide">
                    @if($slide->link)<a href="{{ $slide->link }}">@endif
                        <div class="aspect-[21/9] w-full overflow-hidden">
                            <img src="{{ $slide->getFirstMediaUrl('slide') }}"
                                 alt="{{ $slide->getTranslation('title', app()->getLocale()) }}"
                                 class="block h-full w-full object-cover"
                                 {!! $loop->first ? 'fetchpriority="high"' : 'loading="lazy"' !!}>
                        </div>
                    @if($slide->link)</a>@endif
                </div>
            @endforeach
        </div>

        <div class="swiper-pagination"></div>
        <div class="swiper-button-prev"></div>
        <div class="swiper-button-next"></div>
    </div>
</section>

<style>
    .swiper-banner { --swiper-theme-color: #FF8C42; --swiper-navigation-size: 28px; }
</style>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    new Swiper('.swiper-banner', {
        loop: true,
        speed: 600,
        autoplay: { delay: 5000, disableOnInteraction: false, pauseOnMouseEnter: true },
        pagination: { el: '.swiper-pagination', clickable: true },
        navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
    });
});
</script>
</div>
