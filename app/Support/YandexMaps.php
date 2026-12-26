<?php

namespace App\Support;

/** Yandex Maps links for reseller locations. */
class YandexMaps
{
    /** Full links, short "Share" links (yandex.uz/maps/-/...) and maps.yandex.* links. */
    public const URL_PATTERN = '~^https://(?:(?:www\.)?yandex\.(?:uz|ru|com|com\.tr|kz|by|eu)/(?:maps|navi)|maps\.yandex\.(?:uz|ru|com|com\.tr|kz|by|eu))(?:[/?#]\S*)?$~i';

    public static function pointUrl(float|string $latitude, float|string $longitude): string
    {
        return "https://yandex.uz/maps/?pt={$longitude},{$latitude}&z=16&l=map";
    }

    /**
     * Exact pin position in a link, or null (short links carry none). The "ll"
     * parameter is ignored on purpose: it is the map centre, not the pin.
     *
     * @return array{latitude: string, longitude: string}|null
     */
    public static function coordinates(string $url): ?array
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        foreach ([$query['pt'] ?? null, $query['whatshere']['point'] ?? null, $query['poi']['point'] ?? null] as $point) {
            // Yandex writes longitude first.
            if (is_string($point)
                && preg_match('/^(-?\d{1,3}(?:\.\d+)?),(-?\d{1,2}(?:\.\d+)?)(?![\d.])/', $point, $m)
                && abs((float) $m[1]) <= 180 && abs((float) $m[2]) <= 90) {
                return ['latitude' => $m[2], 'longitude' => $m[1]];
            }
        }

        return null;
    }
}
