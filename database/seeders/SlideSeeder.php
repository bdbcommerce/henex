<?php

namespace Database\Seeders;

use App\Models\Slide;
use Illuminate\Database\Seeder;

class SlideSeeder extends Seeder
{
    /**
     * Homepage hero. The only seeded slide is the base slide (the homepage banner): it is
     * normally created by the slides migration, and this seeder puts it back if it is missing.
     * It has no image of its own, so it shows the first featured product. Further slides are
     * made in Admin → Slides by copying it.
     */
    public function run(): void
    {
        if (Slide::where('is_base', true)->exists()) {
            $this->command?->info('  Base slide already exists.');

            return;
        }

        $text = fn (string $key) => collect(['uz', 'ru', 'en'])->mapWithKeys(fn ($locale) => [$locale => trans($key, [], $locale)])->all();

        $slide = new Slide([
            'eyebrow'      => $text('site.home.hero_eyebrow'),
            'title'        => $text('site.home.hero_title'),
            'subtitle'     => $text('site.home.hero_subtitle'),
            'button_text'  => $text('site.home.hero_cta'),
            'link'         => '/products',
            'button2_text' => $text('site.nav.where_to_buy'),
            'link2'        => '/where-to-buy',
            'sort_order'   => (int) Slide::min('sort_order') - 1,
            'is_active'    => true,
        ]);
        $slide->is_base = true;   // not mass-assignable
        $slide->save();

        $this->command?->info('  Base slide created.');
    }
}
