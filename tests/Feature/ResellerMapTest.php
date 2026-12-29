<?php

namespace Tests\Feature;

use App\Livewire\Admin\Resellers\ResellerForm;
use App\Livewire\Frontend\ResellerFinder;
use App\Models\Region;
use App\Models\Reseller;
use App\Support\YandexMaps;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResellerMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.yandex_maps.key' => 'test-key']);
    }

    private function reseller(array $attributes = []): Reseller
    {
        $region = Region::firstOrCreate(['slug' => 'test-region'], ['name' => ['uz' => 'T', 'ru' => 'T', 'en' => 'T']]);

        return Reseller::create($attributes + ['region_id' => $region->id, 'name' => 'Shop', 'type' => 'reseller', 'address' => ['uz' => 'A']])->fresh();
    }

    public function test_only_active_resellers_with_coordinates_are_pins_whatever_the_filter(): void
    {
        $this->reseller(['name' => 'Pinned', 'latitude' => 41.3, 'longitude' => 69.2]);
        $this->reseller(['name' => 'Hidden', 'latitude' => 41.4, 'longitude' => 69.3, 'is_active' => false]);
        $this->reseller(['name' => 'Short link', 'map_url' => 'https://yandex.uz/maps/-/CDabc123']);

        Livewire::test(ResellerFinder::class)->set('region', 'elsewhere')->assertViewHas('pins', fn ($pins) => count($pins) === 1
            && $pins[0]['title'] === 'Pinned' && $pins[0]['point'] === [41.3, 69.2] && $pins[0]['region'] === 'test-region');
    }

    public function test_balloon_text_is_escaped(): void
    {
        $this->reseller(['name' => '<img src=x onerror=alert(1)>', 'phone' => '"><script>', 'latitude' => 41.3, 'longitude' => 69.2]);

        Livewire::test(ResellerFinder::class)->assertViewHas('pins', fn ($pins) => ! str_contains($pins[0]['title'], '<') && ! str_contains($pins[0]['body'], '<script'));
    }

    public function test_no_map_without_a_key_or_pins(): void
    {
        Livewire::test(ResellerFinder::class)->assertDontSee('resellerMap', false);

        $this->reseller(['latitude' => 41.3, 'longitude' => 69.2]);
        Livewire::test(ResellerFinder::class)->assertSee('resellerMap', false);

        config(['services.yandex_maps.key' => '']);
        Livewire::test(ResellerFinder::class)->assertDontSee('resellerMap', false);
    }

    public function test_typed_coordinates_give_a_short_link_a_pin(): void
    {
        $reseller = $this->reseller();
        Livewire::test(ResellerForm::class, ['reseller' => $reseller])
            ->set('form.map_url', 'https://yandex.uz/maps/-/CDabc123')->set('form.coordinates', '41.311081, 69.240562')
            ->call('save')->assertHasNoErrors();

        $reseller->refresh();
        $this->assertSame('https://yandex.uz/maps/-/CDabc123', $reseller->map_url);
        $this->assertEqualsWithDelta(41.311081, (float) $reseller->latitude, 0.000001);

        // Saving again without changes keeps the pin.
        Livewire::test(ResellerForm::class, ['reseller' => $reseller])->assertSet('form.coordinates', '41.311081, 69.240562')->call('save')->assertHasNoErrors();
        $this->assertEqualsWithDelta(69.240562, (float) $reseller->refresh()->longitude, 0.000001);
    }

    public function test_moving_the_pin_moves_a_link_built_from_it(): void
    {
        $reseller = $this->reseller(['latitude' => 41.3, 'longitude' => 69.2, 'map_url' => YandexMaps::pointUrl(41.3, 69.2)]);
        Livewire::test(ResellerForm::class, ['reseller' => $reseller])->set('form.coordinates', '39.65, 66.96')->call('save')->assertHasNoErrors();

        $this->assertStringContainsString('66.96', $reseller->refresh()->mapLink());
        $this->assertStringNotContainsString('69.2', $reseller->mapLink());
    }

    public function test_swapped_or_broken_coordinates_are_rejected(): void
    {
        foreach (['69.240562, 41.311081', '41.31', 'Tashkent', '55.75, 37.61'] as $text) {
            Livewire::test(ResellerForm::class, ['reseller' => $this->reseller()])->set('form.coordinates', $text)->call('save')->assertHasErrors('form.coordinates');
        }
    }
}
