<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Category;
use App\Models\Industry;
use App\Models\KnowledgeArticle;
use App\Models\Product;
use App\Models\Reseller;
use Illuminate\Console\Command;

/**
 * Writes the generated chatbot fact sheet into every record's "AI prompt" field.
 * Hand-written prompts are kept unless --force is given.
 */
class FillAiPrompts extends Command
{
    public const MODELS = [Product::class, Category::class, Industry::class, Reseller::class, Article::class, KnowledgeArticle::class];

    protected $signature = 'ai:fill-prompts {--force : Replace prompts that were edited by hand as well}';

    protected $description = 'Fill the AI prompt field of products, categories, industries, resellers, articles and support guides';

    public function handle(): int
    {
        foreach (self::MODELS as $model) {
            $filled = 0;
            $model::query()->chunkById(100, function ($records) use (&$filled) {
                foreach ($records as $record) {
                    $filled += (int) $record->fillAiPrompt((bool) $this->option('force'));
                }
            });
            $this->line(class_basename($model) . ": {$filled} filled");
        }

        cache()->forget('bot_catalog_context');
        cache()->forget('bot_site_context');

        return self::SUCCESS;
    }
}
