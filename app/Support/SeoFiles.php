<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Category;
use App\Models\KnowledgeArticle;
use App\Models\Product;
use App\Models\Reseller;
use App\Models\Setting;
use Illuminate\Support\Facades\File;

/**
 * The crawler-facing files: sitemap.xml, robots.txt, llms.txt and llms-full.txt.
 *
 * Each is built from the database and written into public/ so Apache serves it as a
 * static file. When public/ is not writable (some shared hosts) the same content is
 * served by the fallback routes in routes/web.php, so the URLs always work.
 */
class SeoFiles
{
    public const FILES = ['sitemap.xml', 'robots.txt', 'llms.txt', 'llms-full.txt'];

    /** Setting that holds a hand-edited robots.txt (empty = use the recommended one). */
    public const ROBOTS_SETTING = 'robots_txt';

    /** AI assistants and AI search crawlers that are explicitly welcomed in robots.txt. */
    public const AI_CRAWLERS = [
        'GPTBot', 'OAI-SearchBot', 'ChatGPT-User',
        'ClaudeBot', 'Claude-SearchBot', 'Claude-User',
        'PerplexityBot', 'Perplexity-User',
        'Google-Extended', 'Applebot-Extended', 'Amazonbot', 'CCBot', 'meta-externalagent', 'DuckAssistBot', 'YandexAdditional',
    ];

    public function base(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    /** Content of one of the files, freshly built. */
    public function content(string $file): string
    {
        return match ($file) {
            'sitemap.xml'   => $this->sitemap(),
            'robots.txt'    => $this->robots(),
            'llms.txt'      => $this->llms(false),
            'llms-full.txt' => $this->llms(true),
        };
    }

    /**
     * Build every file and write it to public/.
     *
     * @return array<string, array{written: bool, bytes: int, error: ?string}>
     */
    public function generate(): array
    {
        $result = [];
        foreach (self::FILES as $file) {
            $content = $this->content($file);
            $error = null;
            try {
                if (File::put(public_path($file), $content) === false) {
                    $error = 'could not write the file';
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
            $result[$file] = ['written' => $error === null, 'bytes' => strlen($content), 'error' => $error];
        }

        Setting::updateOrCreate(['key' => 'seo_files_generated_at'], ['value' => now()->toIso8601String()]);

        return $result;
    }

    /** @return array<string, array{exists: bool, modified: ?\Illuminate\Support\Carbon, bytes: int, url: string}> */
    public function status(): array
    {
        return collect(self::FILES)->mapWithKeys(function ($file) {
            $path = public_path($file);
            $exists = is_file($path);

            return [$file => [
                'exists'   => $exists,
                'modified' => $exists ? \Illuminate\Support\Carbon::createFromTimestamp(filemtime($path)) : null,
                'bytes'    => $exists ? filesize($path) : 0,
                'url'      => $this->base() . '/' . $file,
            ]];
        })->all();
    }

    // ── sitemap.xml ─────────────────────────────────────────────────────────

    /** @return array<int, array{loc: string, lastmod: ?string, priority: string, changefreq: string}> */
    public function sitemapUrls(): array
    {
        $url = fn (string $path, mixed $date, string $priority, string $freq) => [
            'loc'        => $this->base() . ($path === '/' ? '/' : $path),
            'lastmod'    => $date ? \Illuminate\Support\Carbon::parse($date)->toDateString() : null,
            'priority'   => $priority,
            'changefreq' => $freq,
        ];

        $latestProduct = Product::where('is_active', true)->max('updated_at');

        $urls = [
            $url('/', $latestProduct, '1.0', 'weekly'),
            $url(route('products.index', [], false), $latestProduct, '0.9', 'weekly'),
            $url(route('resellers', [], false), Reseller::where('is_active', true)->max('updated_at'), '0.8', 'monthly'),
            $url(route('support.index', [], false), KnowledgeArticle::active()->max('updated_at'), '0.7', 'monthly'),
            $url(route('news.index', [], false), Article::where('is_published', true)->max('updated_at'), '0.6', 'weekly'),
            $url(route('about', [], false), null, '0.5', 'yearly'),
            $url(route('contact', [], false), null, '0.5', 'yearly'),
        ];

        foreach (Category::where('is_active', true)->has('products')->orderBy('sort_order')->get() as $category) {
            $urls[] = $url(route('products.category', $category->slug, false), $category->updated_at, '0.8', 'weekly');
        }
        foreach (Product::where('is_active', true)->orderBy('sort_order')->get(['slug', 'updated_at']) as $product) {
            $urls[] = $url(route('products.show', $product->slug, false), $product->updated_at, '0.8', 'monthly');
        }
        foreach (KnowledgeArticle::active()->orderBy('sort_order')->get(['slug', 'updated_at']) as $guide) {
            $urls[] = $url(route('support.show', $guide->slug, false), $guide->updated_at, '0.6', 'monthly');
        }
        foreach (Article::where('is_published', true)->whereNotNull('published_at')->orderByDesc('published_at')->get(['slug', 'updated_at']) as $article) {
            $urls[] = $url(route('news.show', $article->slug, false), $article->updated_at, '0.5', 'monthly');
        }

        return $urls;
    }

    private function sitemap(): string
    {
        // Every page exists in each site language: the default at the plain URL, the others at ?lang=xx.
        $locales = array_keys(config('laravellocalization.supportedLocales', ['uz' => [], 'ru' => [], 'en' => []]));
        $default = config('app.locale', 'uz');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($this->sitemapUrls() as $u) {
            $alternates = '';
            foreach ($locales as $locale) {
                $href = $locale === $default ? $u['loc'] : rtrim($u['loc'], '/') . '?lang=' . $locale;
                $alternates .= '<xhtml:link rel="alternate" hreflang="' . $locale . '" href="' . htmlspecialchars($href, ENT_XML1) . '"/>';
            }
            $xml .= '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1) . '</loc>' . $alternates
                . ($u['lastmod'] ? "<lastmod>{$u['lastmod']}</lastmod>" : '')
                . "<changefreq>{$u['changefreq']}</changefreq><priority>{$u['priority']}</priority></url>\n";
        }

        return $xml . "</urlset>\n";
    }

    // ── robots.txt ──────────────────────────────────────────────────────────

    /** The saved robots.txt, or the recommended one when nothing was saved. */
    public function robots(): string
    {
        $custom = trim((string) (Setting::find(self::ROBOTS_SETTING)?->value ?? ''));

        return ($custom !== '' ? $custom : $this->recommendedRobots()) . "\n";
    }

    public function recommendedRobots(): string
    {
        $private = "Disallow: /admin\nDisallow: /login\nDisallow: /livewire\nDisallow: /telegram\nDisallow: /tg\nDisallow: /mcp\nDisallow: /compare";

        return implode("\n", [
            '# robots.txt for ' . $this->base(),
            '# Search engines and AI assistants are welcome to read every public page.',
            '',
            'User-agent: *',
            'Allow: /',
            $private,
            '',
            '# AI assistants and AI search (ChatGPT, Claude, Perplexity, Gemini and others)',
            ...array_map(fn ($bot) => "User-agent: {$bot}", self::AI_CRAWLERS),
            'Allow: /',
            $private,
            '',
            '# Yandex',
            'User-agent: Yandex',
            'Allow: /',
            $private,
            '',
            'Sitemap: ' . $this->base() . '/sitemap.xml',
            '',
            '# Plain-text summary of this site for AI assistants: ' . $this->base() . '/llms.txt',
        ]);
    }

    // ── llms.txt ────────────────────────────────────────────────────────────

    /**
     * Markdown description of the site for language models (https://llmstxt.org).
     * The short version lists pages; the full one adds each record's fact sheet.
     */
    private function llms(bool $full): string
    {
        $base = $this->base();
        $link = fn (string $title, string $path, string $note = '') => "- [{$title}]({$base}{$path})" . ($note !== '' ? ": {$note}" : '');
        $one = fn (?string $text, int $limit = 160) => mb_strimwidth(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text))), 0, $limit, '…');

        $phone = implode(', ', array_filter([settings('site_phone'), settings('site_phone2')]));

        $out = [
            '# Henex Uzbekistan',
            '',
            '> Official distributor of HENEX (Guangzhou) Technology barcode scanners in Uzbekistan: 1D and 2D handheld, wireless, wearable, desktop and industrial scanners, scan modules and data collectors, with official warranty and service. Products are sold through regional resellers; the site has no online checkout — customers request a quote or contact a reseller.',
            '',
            'Site languages: Uzbek, Russian, English. Add ?lang=uz, ?lang=ru or ?lang=en to any page address to read it in that language.',
            $phone !== '' ? "Phone: {$phone}" : null,
            settings('site_email') ? 'E-mail: ' . settings('site_email') : null,
            settings('address_en') ? 'Address: ' . settings('address_en') : null,
            settings('working_hours') ? 'Working hours: ' . settings('working_hours') : null,
            'Warranty: ' . trans('site.why.warranty_desc', [], 'en'),
            'Delivery: ' . trans('site.why.delivery_desc', [], 'en'),
            '',
            '## Main pages',
            $link('Product catalog', route('products.index', [], false), 'all scanner models with filters by category, industry and specification'),
            $link('Where to buy', route('resellers', [], false), 'resellers and service centers in each region of Uzbekistan'),
            $link('Support guides', route('support.index', [], false), 'connecting and configuring Henex scanners, with setting barcodes'),
            $link('News', route('news.index', [], false)),
            $link('About', route('about', [], false)),
            $link('Contact', route('contact', [], false), 'request a quote or ask a question'),
        ];

        $categories = Category::where('is_active', true)->has('products')->with('industries')->orderBy('sort_order')->get();
        $out[] = '';
        $out[] = '## Product categories';
        foreach ($categories as $category) {
            $out[] = $link($category->getTranslation('name', 'en'), route('products.category', $category->slug, false), $one($category->getTranslation('description', 'en')));
        }

        $products = Product::where('is_active', true)->with(['categories', 'attributeValues.attribute'])->orderBy('sort_order')->get();
        $out[] = '';
        $out[] = '## Products';
        foreach ($products as $product) {
            if ($full) {
                $out[] = '### ' . ($product->sku ?: $product->getTranslation('name', 'en'));
                $out[] = $base . route('products.show', $product->slug, false);
                $out[] = $product->aiContext();
                $out[] = '';
            } else {
                $price = $product->recommended_price ? ' Recommended price ' . number_format($product->recommended_price, 0, '.', ' ') . ' UZS.' : '';
                $out[] = $link($product->sku ?: $product->getTranslation('name', 'en'), route('products.show', $product->slug, false),
                    $one($product->getTranslation('short_description', 'en'), 120) . $price);
            }
        }

        $guides = KnowledgeArticle::active()->orderBy('sort_order')->get();
        if ($guides->isNotEmpty()) {
            $out[] = '';
            $out[] = '## Support guides';
            foreach ($guides as $guide) {
                if ($full) {
                    $out[] = '### ' . ($guide->getTranslation('title', 'en', true) ?: $guide->slug);
                    $out[] = $guide->aiContext();
                    $out[] = '';
                } else {
                    $out[] = $link($guide->getTranslation('title', 'en', true) ?: $guide->slug, route('support.show', $guide->slug, false));
                }
            }
        }

        $resellers = Reseller::where('is_active', true)->with('region')->orderBy('sort_order')->get();
        if ($full && $resellers->isNotEmpty()) {
            $out[] = '';
            $out[] = '## Resellers and service centers';
            foreach ($resellers as $reseller) {
                $out[] = $reseller->aiContext();
                $out[] = '';
            }
        }

        $articles = Article::where('is_published', true)->whereNotNull('published_at')->orderByDesc('published_at')->limit(20)->get();
        if ($articles->isNotEmpty()) {
            $out[] = '';
            $out[] = '## News';
            foreach ($articles as $article) {
                $out[] = $link($article->getTranslation('title', 'en', true) ?: $article->slug, route('news.show', $article->slug, false), $one($article->getTranslation('excerpt', 'en', true)));
            }
        }

        if (! $full) {
            $out[] = '';
            $out[] = '## More detail';
            $out[] = $link('llms-full.txt', '/llms-full.txt', 'the same list with full specifications of every product and the text of every support guide');
        }

        return implode("\n", array_values(array_filter($out, fn ($line) => $line !== null))) . "\n";
    }
}
