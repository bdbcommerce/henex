<?php
namespace App\Livewire\Frontend;
use App\Models\Region;
use App\Models\Reseller;
use App\Support\YandexMaps;
use Livewire\Attributes\Url;
use Livewire\Component;
class ResellerFinder extends Component
{
    #[Url]
    public string $region = '';

    #[Url]
    public string $type = '';

    public function mount(?string $regionSlug = null): void
    {
        $this->region = $regionSlug ?? '';
    }

    public function render()
    {
        $regions = \App\Support\SiteData::regions();

        $query = Reseller::where('is_active', true)->with('region')->orderBy('sort_order');

        if ($this->region) {
            $query->whereHas('region', fn ($q) => $q->where('slug', $this->region));
        }
        if ($this->type) {
            $query->where(fn ($q) => $q->where('type', $this->type)->orWhere('type', 'both'));
        }

        $resellers = $query->get();

        $mapScript = YandexMaps::apiUrl(app()->getLocale());
        $pins = $mapScript ? $this->pins() : [];

        return view('livewire.frontend.reseller-finder', compact('regions', 'resellers', 'mapScript', 'pins'));
    }

    /** Every active reseller with coordinates; the browser applies the filters. Texts are HTML for the map balloon, so escaped here. */
    private function pins(): array
    {
        return Reseller::where('is_active', true)->whereNotNull('latitude')->whereNotNull('longitude')
            ->with('region')->orderBy('sort_order')->get()
            ->map(fn (Reseller $r) => [
                'point'  => [(float) $r->latitude, (float) $r->longitude],
                'region' => $r->region?->slug,
                'type'   => $r->type,
                'title'  => e($r->name),
                'body'   => implode('<br>', array_filter([
                    e(__('site.resellers.type.' . $r->type)),
                    e($r->getTranslation('address', app()->getLocale())),
                    $r->phone ? '<a href="tel:' . e($r->phone) . '">' . e($r->phone) . '</a>' : '',
                    '<a href="' . e($r->mapLink()) . '" target="_blank" rel="noopener">' . e(__('site.resellers.open_map')) . '</a>',
                ])),
            ])->all();
    }
}
