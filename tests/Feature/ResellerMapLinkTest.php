<?php

namespace Tests\Feature;

use App\Livewire\Admin\Resellers\ResellerForm;
use App\Livewire\Frontend\ResellerFinder;
use App\Models\Region;
use App\Models\Reseller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResellerMapLinkTest extends TestCase
{
    use RefreshDatabase;

    private function reseller(array $attributes = []): Reseller
    {
        $region = Region::firstOrCreate(['slug' => 'test-region'], ['name' => ['uz' => 'T', 'ru' => 'T', 'en' => 'T']]);

        return Reseller::create($attributes + ['region_id' => $region->id, 'name' => 'Shop', 'type' => 'reseller', 'address' => ['uz' => 'A']])->fresh();
    }

    public function test_short_link_is_saved_shown_and_clears_old_coordinates(): void
    {
        $reseller = $this->reseller(['latitude' => 41.3, 'longitude' => 69.2]);

        Livewire::test(ResellerForm::class, ['reseller' => $reseller])
            ->set('form.map_url', ' https://yandex.uz/maps/-/CDabc123 ')
            ->call('save')->assertHasNoErrors();

        $reseller->refresh();
        $this->assertSame('https://yandex.uz/maps/-/CDabc123', $reseller->map_url);
        $this->assertNull($reseller->latitude);
        Livewire::test(ResellerFinder::class)->assertSee('https://yandex.uz/maps/-/CDabc123');
    }

    public function test_pin_coordinates_are_read_from_a_full_link(): void
    {
        $reseller = $this->reseller();

        Livewire::test(ResellerForm::class, ['reseller' => $reseller])
            ->set('form.map_url', 'https://yandex.uz/maps/10335/tashkent/?ll=60.1%2C40.1&whatshere%5Bpoint%5D=69.240562%2C41.311081&z=16')
            ->call('save')->assertHasNoErrors();

        $this->assertEqualsWithDelta(41.311081, (float) $reseller->refresh()->latitude, 0.000001);
        $this->assertEqualsWithDelta(69.240562, (float) $reseller->longitude, 0.000001);
    }

    public function test_existing_coordinates_still_give_a_link_and_survive_a_save(): void
    {
        $reseller = $this->reseller(['latitude' => 41.311081, 'longitude' => 69.240562]);
        Livewire::test(ResellerFinder::class)->assertSee('yandex.uz/maps/?pt=69.240562');

        Livewire::test(ResellerForm::class, ['reseller' => $reseller->fresh()])->call('save')->assertHasNoErrors();

        $this->assertEqualsWithDelta(41.311081, (float) $reseller->refresh()->latitude, 0.000001);
    }

    public function test_empty_link_removes_the_location(): void
    {
        $reseller = $this->reseller(['latitude' => 41.3, 'longitude' => 69.2]);
        Livewire::test(ResellerForm::class, ['reseller' => $reseller])
            ->set('form.map_url', '')->call('save')->assertHasNoErrors();

        $this->assertNull($reseller->refresh()->mapLink());
    }

    public function test_other_links_are_rejected(): void
    {
        foreach (['https://maps.google.com/?q=1,2', 'https://yandex.uz.evil.com/maps/', 'javascript:alert(1)'] as $url) {
            Livewire::test(ResellerForm::class, ['reseller' => $this->reseller()])
                ->set('form.map_url', $url)->call('save')->assertHasErrors('form.map_url');
        }
    }
}
