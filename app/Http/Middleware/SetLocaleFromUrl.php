<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the page language.
 *
 * Visitors choose it with the switcher (stored in the "locale" cookie). Crawlers and AI
 * assistants send no cookies, so every page can also be asked for in a given language
 * with ?lang=uz|ru|en. To let them find those versions, each public HTML page gets
 * hreflang links, and a page opened with ?lang= keeps that parameter in its canonical URL.
 */
class SetLocaleFromUrl
{
    public function handle(Request $request, Closure $next)
    {
        $supported = array_keys(config('laravellocalization.supportedLocales', ['uz' => [], 'ru' => [], 'en' => []]));
        $default = config('app.locale', 'uz');

        $asked = $request->query('lang');
        $explicit = is_string($asked) && in_array($asked, $supported, true) ? $asked : null;

        $cookie = $request->cookie('locale');
        $locale = $explicit ?? (is_string($cookie) && in_array($cookie, $supported, true) ? $cookie : $default);

        app()->setLocale($locale);

        if ($explicit && $explicit !== $cookie) {
            cookie()->queue(cookie('locale', $explicit, 60 * 24 * 365));   // a person following such a link stays in that language
        }

        $response = $next($request);

        return $this->isPublicPage($request, $response)
            ? $this->addLanguageLinks($request, $response, $supported, $default, $explicit)
            : $response;
    }

    private function isPublicPage(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->is('admin*', 'login', 'livewire*', 'tg*', 'telegram*', 'compare')
            && is_string($response->getContent());
    }

    private function addLanguageLinks(Request $request, Response $response, array $supported, string $default, ?string $explicit): Response
    {
        $html = $response->getContent();
        if (! str_contains($html, '</head>') || str_contains($html, 'hreflang=')) {
            return $response;
        }

        // The page's own canonical URL (without ?lang) is the base of every language version.
        $base = preg_match('/<link rel="canonical" href="([^"]+)"/', $html, $m)
            ? html_entity_decode($m[1])
            : $request->url();
        $base = preg_replace('/([?&])lang=[a-z]{2}(&|$)/', '$1', $base);
        $base = rtrim($base, '?&');
        $with = fn (string $locale) => $base . (str_contains($base, '?') ? '&' : '?') . 'lang=' . $locale;

        // Opened in an explicit non-default language: that URL is its own canonical.
        if ($explicit && $explicit !== $default) {
            $self = e($with($explicit));
            $html = preg_replace('/<link rel="canonical" href="[^"]+"/', '<link rel="canonical" href="' . $self . '"', $html, 1);
            $html = preg_replace('/<meta property="og:url" content="[^"]+"/', '<meta property="og:url" content="' . $self . '"', $html, 1);
        }

        $links = '';
        foreach ($supported as $locale) {
            $links .= '    <link rel="alternate" hreflang="' . $locale . '" href="' . e($locale === $default ? $base : $with($locale)) . "\">\n";
        }
        $links .= '    <link rel="alternate" hreflang="x-default" href="' . e($base) . "\">\n";

        $response->setContent(preg_replace('/<\/head>/', $links . '</head>', $html, 1));

        return $response;
    }
}
