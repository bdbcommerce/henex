<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\SettingsForm;
use App\Models\Setting;
use App\Models\User;
use App\Support\Integrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClaudeKeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_key_comes_from_env_config_only_and_is_never_shown_in_full(): void
    {
        Setting::create(['key' => 'ai_api_key', 'value' => Crypt::encryptString('sk-old-database-key')]);
        config(['services.anthropic.api_key' => null]);
        $this->assertNull(Integrations::aiKey());

        config(['services.anthropic.api_key' => 'sk-test-env-key-1234']);
        $this->assertSame('sk-test-env-key-1234', Integrations::aiKey());

        Role::findOrCreate('super_admin');
        $this->actingAs(User::factory()->create()->assignRole('super_admin'));

        Livewire::test(SettingsForm::class)
            ->assertSee('1234')->assertDontSee('sk-test-env-key-1234')->assertSee('An old key is still saved')
            ->call('saveIntegrationsOnly')->assertHasNoErrors()
            ->call('removeOldAiKey')->assertDontSee('An old key is still saved');

        $this->assertDatabaseMissing('settings', ['key' => 'ai_api_key']);
    }
}
