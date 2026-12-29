<?php
namespace App\Livewire\Admin\Settings;
use App\Models\Setting;
use Livewire\Component;
class SettingsForm extends Component
{
    use ManagesIntegrations;

    public array $settings = [];
    protected array $keys = self::KEYS;

    public const KEYS = [
        // Contacts
        'site_phone', 'site_phone2', 'site_email', 'working_hours',
        'address_uz', 'address_ru', 'address_en',
        // Social / messaging
        'social_telegram', 'social_whatsapp', 'social_instagram', 'social_youtube',
        // Integrations
        'yandex_map_embed',
    ];
    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole('super_admin'), 403);
    }

    public function mount(): void
    {
        foreach ($this->keys as $key) {
            $this->settings[$key] = Setting::find($key)?->value ?? '';
        }
    }
    public function save(): void
    {
        foreach ($this->keys as $key) {
            Setting::updateOrCreate(['key' => $key], ['value' => $this->settings[$key] ?? '']);
            cache()->forget("setting_{$key}");
        }
        $this->dispatch('toast', message: 'Settings saved.', type: 'success');
    }

    /** Rebuild Laravel's config/route/event/view caches — for hosting without SSH. */
    public function rebuildCaches(): void
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('optimize:clear');
            \Illuminate\Support\Facades\Artisan::call('optimize');
            $this->dispatch('toast', message: 'Caches rebuilt.', type: 'success');
        } catch (\Throwable $e) {
            report($e);
            \Illuminate\Support\Facades\Artisan::call('optimize:clear');
            $this->dispatch('toast', message: 'Rebuild failed, caches cleared: ' . $e->getMessage(), type: 'error');
        }
    }

    /** Settings known to slow down shared hosting, with the recommended value. */
    private function performanceChecks(): array
    {
        return [
            ['APP_DEBUG',       config('app.debug') ? 'true' : 'false',          'false',  ! config('app.debug')],
            ['APP_ENV',         app()->environment(),                            'production', app()->isProduction()],
            ['CACHE_STORE',     config('cache.default'),                         'file',   config('cache.default') !== 'database'],
            ['SESSION_DRIVER',  config('session.driver'),                        'file',   config('session.driver') !== 'database'],
            ['LOG_LEVEL',       config('logging.channels.single.level', 'debug'), 'error', config('logging.channels.single.level') !== 'debug'],
            ['Config cached',   app()->configurationIsCached() ? 'yes' : 'no',  'yes',    app()->configurationIsCached()],
            ['Routes cached',   app()->routesAreCached() ? 'yes' : 'no',        'yes',    app()->routesAreCached()],
            ['OPcache',         function_exists('opcache_get_status') && @opcache_get_status(false) ? 'on' : 'off', 'on',
                                function_exists('opcache_get_status') && (bool) @opcache_get_status(false)],
        ];
    }

    /** SEO keys come from .env (config/seo.php); the page only shows which are set. */
    private function seoKeys(): array
    {
        return [
            'GOOGLE_ANALYTICS_ID'      => config('seo.google_analytics_id'),
            'YANDEX_METRICA_ID'        => config('seo.yandex_metrica_id'),
            'GOOGLE_SITE_VERIFICATION' => config('seo.google_verification'),
            'YANDEX_VERIFICATION'      => config('seo.yandex_verification'),
            'BING_VERIFICATION'        => config('seo.bing_verification'),
        ];
    }

    public function render()
    {
        return view('livewire.admin.settings.form', ['checks' => $this->performanceChecks(), 'integration' => $this->integrationStatus(), 'seoKeys' => $this->seoKeys()])->layout('layouts.admin');
    }
}
