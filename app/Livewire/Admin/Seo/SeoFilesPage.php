<?php

namespace App\Livewire\Admin\Seo;

use App\Models\Setting;
use App\Support\SeoFiles;
use Livewire\Component;

/** Admin → SEO files: generate sitemap.xml / llms.txt and edit robots.txt (super_admin only). */
class SeoFilesPage extends Component
{
    public string $robots = '';

    /** @var array<string, array{written: bool, bytes: int, error: ?string}> */
    public array $lastRun = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole('super_admin'), 403);
    }

    public function mount(SeoFiles $files): void
    {
        $this->robots = rtrim($files->robots());
    }

    /** Rebuild all four files now. */
    public function generate(SeoFiles $files): void
    {
        $this->lastRun = $files->generate();
        $failed = array_filter($this->lastRun, fn ($r) => ! $r['written']);

        $this->dispatch('toast',
            message: $failed ? 'Generated, but some files could not be written to the server. See below.' : 'sitemap.xml, robots.txt and llms.txt regenerated.',
            type: $failed ? 'error' : 'success');
    }

    /** Put the recommended robots.txt into the editor (not saved until "Save"). */
    public function useRecommendedRobots(SeoFiles $files): void
    {
        $this->robots = $files->recommendedRobots();
        $this->resetValidation('robots');
    }

    public function saveRobots(SeoFiles $files): void
    {
        $this->validate(['robots' => 'required|string|max:20000'], ['robots.required' => 'robots.txt cannot be empty.']);

        $text = trim(str_replace(["\r\n", "\r"], "\n", $this->robots));

        // Saving the recommended text as-is keeps it "automatic": it follows future changes.
        if ($text === trim($files->recommendedRobots())) {
            Setting::whereKey(SeoFiles::ROBOTS_SETTING)->delete();
        } else {
            Setting::updateOrCreate(['key' => SeoFiles::ROBOTS_SETTING], ['value' => $text]);
        }

        $this->lastRun = $files->generate();
        $written = $this->lastRun['robots.txt']['written'] ?? false;
        $this->dispatch('toast', message: $written ? 'robots.txt saved.' : 'robots.txt saved (served by the site; the static file could not be written).', type: 'success');
    }

    public function render(SeoFiles $files)
    {
        return view('livewire.admin.seo.files', [
            'status'      => $files->status(),
            'urlCount'    => count($files->sitemapUrls()),
            'generatedAt' => Setting::find('seo_files_generated_at')?->value,
            'isCustom'    => filled(Setting::find(SeoFiles::ROBOTS_SETTING)?->value),
        ])->layout('layouts.admin');
    }
}
