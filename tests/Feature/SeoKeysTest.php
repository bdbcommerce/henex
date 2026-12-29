<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\SettingsForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeoKeysTest extends TestCase
{
    use RefreshDatabase;

    private function setKeys(?string ...$values): void
    {
        config(['seo' => $values + array_fill_keys(['google_analytics_id', 'yandex_metrica_id', 'google_verification', 'yandex_verification', 'bing_verification'], null)]);
    }

    public function test_keys_from_config_are_printed(): void
    {
        $this->setKeys(google_analytics_id: 'G-TEST1234', yandex_metrica_id: '12345678', google_verification: 'goog', yandex_verification: 'yand', bing_verification: 'bing');

        $html = view('partials.seo-meta')->render();

        $this->assertStringContainsString('gtag/js?id=G-TEST1234', $html);
        $this->assertStringContainsString('ym(12345678, "init"', $html);
        $this->assertStringContainsString('name="google-site-verification" content="goog"', $html);
        $this->assertStringContainsString('name="yandex-verification" content="yand"', $html);
        $this->assertStringContainsString('name="msvalidate.01" content="bing"', $html);
    }

    public function test_empty_keys_print_nothing(): void
    {
        $this->setKeys();

        $html = view('partials.seo-meta')->render();

        foreach (['googletagmanager', 'mc.yandex.ru', 'google-site-verification', 'yandex-verification', 'msvalidate.01'] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }
    }

    public function test_admin_shows_keys_and_does_not_store_them(): void
    {
        $this->setKeys(google_analytics_id: 'G-TEST1234');
        Role::findOrCreate('super_admin');
        $this->actingAs(User::factory()->create()->assignRole('super_admin'));

        Livewire::test(SettingsForm::class)->assertSee('G-TEST1234')->call('save')->assertHasNoErrors();

        $this->assertDatabaseMissing('settings', ['key' => 'analytics_ga4_id']);
        $this->assertDatabaseHas('settings', ['key' => 'site_phone']);
    }
}
