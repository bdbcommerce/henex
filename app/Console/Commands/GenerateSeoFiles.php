<?php

namespace App\Console\Commands;

use App\Support\SeoFiles;
use Illuminate\Console\Command;

/** Rebuilds sitemap.xml, robots.txt, llms.txt and llms-full.txt in public/ (scheduled daily). */
class GenerateSeoFiles extends Command
{
    protected $signature = 'seo:generate';

    protected $description = 'Regenerate sitemap.xml, robots.txt, llms.txt and llms-full.txt';

    public function handle(SeoFiles $files): int
    {
        $failed = false;
        foreach ($files->generate() as $file => $result) {
            if ($result['written']) {
                $this->info("{$file}: " . number_format($result['bytes']) . ' bytes');
            } else {
                $failed = true;
                $this->error("{$file}: not written ({$result['error']}). It is still served by the site, just not as a static file.");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
