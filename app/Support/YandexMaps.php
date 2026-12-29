<?php

namespace App\Support;

/** Yandex Maps links for reseller locations. */
class YandexMaps
{
    /** Full links, short "Share" links (yandex.uz/maps/-/...) and maps.yandex.* links. */
    public const URL_PATTERN = '~^https://(?:(?:www\.)?yandex\.(?:uz|ru|com|com\.tr|kz|by|eu)/(?:maps|navi)|maps\.yandex\.(?:uz|ru|com|com\.tr|kz|by|eu))(?:[/?#]\S*)?$~i';

    public const POINT_URL = 'https://yandex.uz/maps/?pt=';

    /** JavaScript API address, or null while YANDEX_MAPS_KEY is empty (the key is public: restrict it by domain). */
    public static function apiUrl(string $locale): ?string
    {
        $key = config('services.yandex_maps.key');

        return $key ? 'https://api-maps.yandex.ru/2.1/?' . http_build_query([
            'apikey' => $key,
            'lang'   => ['uz' => 'uz_UZ', 'en' => 'en_US'][$locale] ?? 'ru_RU',
        ]) : null;
    }

    /**
     * "41.311081, 69.240562" (latitude first, as Yandex Maps shows it), or null when it is
     * not a point in or around Uzbekistan, which also catches swapped numbers.
     *
     * @return array{latitude: string, longitude: string}|null
     */
    public static function parsePoint(string $text): ?array
    {
        return preg_match('/^\s*(\d{2}(?:\.\d+)?)\s*[,;\s]\s*(\d{2}(?:\.\d+)?)\s*$/', $text, $m)
            && $m[1] >= 36 && $m[1] <= 47 && $m[2] >= 54 && $m[2] <= 75
            ? ['latitude' => $m[1], 'longitude' => $m[2]]
            : null;
    }

    public static function pointUrl(float|string $latitude, float|string $longitude): string
    {
        return self::POINT_URL . "{$longitude},{$latitude}&z=16&l=map";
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
