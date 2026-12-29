{{-- Yandex map with a pin per reseller. Follows the region/type filters of ResellerFinder without a reload. --}}
<div wire:ignore>
    <div x-data="resellerMap(@js($pins), @js($mapScript))" x-show="! failed"
         x-intersect.once="load()" x-effect="show($wire.region, $wire.type)"
         class="mb-8 rounded-2xl overflow-hidden border border-gray-200 bg-gray-100"
         style="isolation: isolate">
        <div x-ref="map" role="region" aria-label="{{ __('site.resellers.map_label') }}" style="height: 420px"></div>
    </div>
    <script>
        window.resellerMap = (pins, src) => {
            let map, clusterer;   // kept out of Alpine's reactive data: its proxies break ymaps objects

            return {
                failed: false,
                ready: false,

                load() {
                    const script = document.createElement('script');
                    script.src = src;
                    script.onerror = () => this.failed = true;   // e.g. key rejected or API blocked: the list below still works
                    script.onload = () => window.ymaps ? ymaps.ready(() => this.start(), () => this.failed = true) : this.failed = true;
                    document.head.append(script);
                },

                start() {
                    map = new ymaps.Map(this.$refs.map, { center: [41.3, 64.5], zoom: 6, controls: ['zoomControl', 'fullscreenControl', 'geolocationControl'] });
                    // Do not trap page scrolling: wheel never zooms, and one finger scrolls the page (two move the map).
                    map.behaviors.disable('scrollZoom');
                    if (matchMedia('(pointer: coarse)').matches) map.behaviors.disable('drag');

                    clusterer = new ymaps.Clusterer({ preset: 'islands#orangeClusterIcons', groupByCoordinates: false });
                    map.geoObjects.add(clusterer);
                    this.ready = true;
                },

                show(region, type) {
                    if (! this.ready) return;

                    const visible = pins.filter(p => (! region || p.region === region) && (! type || p.type === type || p.type === 'both'));
                    clusterer.removeAll();
                    clusterer.add(visible.map(p => new ymaps.Placemark(p.point, {
                        hintContent: p.title, clusterCaption: p.title, balloonContentHeader: p.title, balloonContentBody: p.body,
                    }, { preset: 'islands#orangeDotIcon' })));

                    if (visible.length === 1) {
                        map.setCenter(visible[0].point, 14);
                    } else if (visible.length) {
                        map.setBounds(clusterer.getBounds(), { checkZoomRange: true, zoomMargin: 40 });
                    } else {
                        map.setCenter([41.3, 64.5], 6);
                    }
                },
            };
        };
    </script>
</div>
