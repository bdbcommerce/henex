<?php

use App\Models\Category;
use App\Models\Industry;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Same five product categories as henex.cn, in its order: Wireless, Wired, Desktop,
 * Scanner Modules, Data Collectors. Wearable, Industrial and POS Terminals are removed;
 * their products stay in (or move to) the henex.cn category they belong to, and the old
 * category addresses redirect there.
 */
return new class extends Migration
{
    /** henex.cn order. */
    private array $order = [
        'wireless-barcode-scanners',
        'wired-barcode-scanners',
        'desktop-barcode-scanners',
        'barcode-scanner-modules',
        'data-collectors',
    ];

    /** Removed category => the category that takes over its products and its old address. */
    private array $removed = [
        'wearable-barcode-scanners'   => 'wireless-barcode-scanners',   // henex.cn lists the wearable scanner under Wireless
        'industrial-barcode-scanners' => 'wired-barcode-scanners',      // "Industrial Hand-Held Scanner" is a Wired sub-group there
        'pos-terminals'               => null,                          // never had products
    ];

    public function up(): void
    {
        // Chatbot fact sheets that are still the generated text get regenerated afterwards.
        $generated = [];
        foreach ([Product::class, Category::class, Industry::class] as $model) {
            $generated[$model] = $model::all()->filter(fn ($m) => trim((string) $m->ai_prompt) === '' || $m->ai_prompt === $m->defaultAiPrompt())->modelKeys();
        }

        foreach ($this->removed as $slug => $targetSlug) {
            $category = Category::where('slug', $slug)->first();
            if (! $category) {
                continue;
            }
            $target = $targetSlug ? Category::where('slug', $targetSlug)->first() : null;

            if ($target) {
                // A product left with no other category moves to the target one.
                $orphans = $category->products()->has('categories', '=', 1)->pluck('products.id');
                $target->products()->syncWithoutDetaching($orphans);

                foreach ($category->industries()->pluck('industries.id') as $industryId) {
                    DB::table('category_industry')->updateOrInsert(['category_id' => $target->id, 'industry_id' => $industryId]);
                }
            }

            $category->products()->detach();
            $category->industries()->detach();
            Category::where('parent_id', $category->id)->update(['parent_id' => $target?->id]);
            $category->delete();   // also removes its image and its own slug redirects

            if ($target) {
                DB::table('slug_redirects')->updateOrInsert(
                    ['model_type' => $target->getMorphClass(), 'old_slug' => $slug],
                    ['model_id' => $target->id, 'created_at' => now(), 'updated_at' => now()],
                );
            }
        }

        foreach ($this->order as $position => $slug) {
            Category::where('slug', $slug)->update(['sort_order' => $position + 1]);
        }

        foreach ($generated as $model => $ids) {
            $model::whereKey($ids)->get()->each->fillAiPrompt(overwrite: true);
        }

        foreach (['nav_categories', 'featured_categories', 'bot_catalog_context', 'bot_catalog_context_skus'] as $key) {
            cache()->forget($key);
        }
    }

    public function down(): void
    {
        // The removed categories are not restored: re-create them in Admin → Categories if needed.
    }
};
