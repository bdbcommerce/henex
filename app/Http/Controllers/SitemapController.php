<?php

namespace App\Http\Controllers;

use App\Support\SeoFiles;

/**
 * Fallback for the crawler files (sitemap.xml, robots.txt, llms.txt, llms-full.txt).
 * Normally Apache serves the generated copies in public/ and these routes are never hit;
 * they answer only while a file has not been generated or could not be written.
 */
class SitemapController extends Controller
{
    public function __invoke(SeoFiles $files, string $file)
    {
        abort_unless(in_array($file, SeoFiles::FILES, true), 404);

        return response($files->content($file), 200, [
            'Content-Type'  => str_ends_with($file, '.xml') ? 'application/xml; charset=utf-8' : 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
