<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Groups of scanner setting barcodes attached to a knowledge article ("barcodes" media
 * with a "group" custom property). Used by the public guide page (headings, order) and
 * by the Telegram bot (which codes to send for a question).
 */
class SetupCodes
{
    /** Display order = array order. "kw" are lower-case word beginnings in uz / ru / en. */
    public const GROUPS = [
        'setup' => [
            'title' => ['uz' => 'Sozlash rejimi (har bir sozlamadan oldin va keyin)', 'ru' => 'Режим настройки (до и после каждой настройки)', 'en' => 'Setup mode (before and after every setting)'],
            'kw' => [],
        ],
        'reset' => [
            'title' => ['uz' => 'Zavod sozlamalariga qaytarish', 'ru' => 'Сброс к заводским настройкам', 'en' => 'Factory reset'],
            'kw' => ['reset', 'factory', 'сброс', 'сбрось', 'заводск', 'zavod', 'tikla', 'sbros'],
        ],
        'pairing' => [
            'title' => ['uz' => '2.4G qabul qilgichga ulash', 'ru' => 'Подключение к приёмнику 2.4G', 'en' => '2.4G dongle pairing'],
            'kw' => ['2.4', 'dongle', 'receiver', 'донгл', 'приемник', 'приёмник', 'адаптер', 'pair', 'сопряж', 'спар', 'juftla', 'qabul qilgich', 'bluetooth', 'блютуз', 'блютус'],
        ],
        'bluetooth' => [
            'title' => ['uz' => 'Bluetooth', 'ru' => 'Bluetooth', 'en' => 'Bluetooth'],
            'kw' => ['bluetooth', 'блютуз', 'блютус', 'телефон', 'смартфон', 'phone', 'telefon', 'android', 'андроид', 'iphone', 'айфон', 'ipad', 'планшет', 'planshet', 'tablet'],
        ],
        'connection' => [
            'title' => ['uz' => 'Ulanish rejimi', 'ru' => 'Режим подключения', 'en' => 'Connection mode'],
            'kw' => ['usb', 'com-порт', 'com порт', 'com port', 'rs232', 'rs-232', 'hid', 'virtual', 'виртуал', 'драйвер', 'driver', 'drayver'],
        ],
        'enter' => [
            'title' => ['uz' => 'Skanerdan keyin Enter yoki Tab', 'ru' => 'Enter или Tab после сканирования', 'en' => 'Enter or Tab after a scan'],
            'kw' => ['enter', 'энтер', 'tab', 'таб', 'перенос', 'новую строк', 'новая строк', 'terminator', 'yangi qator', 'keyingi qator', 'line feed'],
        ],
        'keyboard' => [
            'title' => ['uz' => 'Klaviatura tili va belgilar', 'ru' => 'Язык клавиатуры и символы', 'en' => 'Keyboard language and characters'],
            'kw' => ['keyboard', 'клавиат', 'раскладк', 'язык', 'language', 'klaviatura', 'tili', 'кирилл', 'cyril', 'kirill', 'иероглиф', 'символ', 'belgi', 'русск', 'rus tili', 'wrong char'],
        ],
        'case' => [
            'title' => ['uz' => 'Harflar registri', 'ru' => 'Регистр букв', 'en' => 'Letter case'],
            'kw' => ['caps', 'регистр', 'заглавн', 'строчн', 'upper', 'lower', 'katta harf', 'kichik harf'],
        ],
        'scanmode' => [
            'title' => ['uz' => 'Skanerlash rejimi', 'ru' => 'Режим сканирования', 'en' => 'Scan mode'],
            'kw' => ['auto', 'авто', 'avto', 'continuous', 'непрерыв', 'trigger', 'кнопк', 'подставк', 'stand', 'sensing', 'hands-free', 'tugma', 'uzluksiz'],
        ],
        'modes' => [
            'title' => ['uz' => 'Ish rejimlari va xotira', 'ru' => 'Режимы работы и память', 'en' => 'Work modes and stored data'],
            'kw' => ['inventory', 'инвентар', 'inventar', 'offline', 'офлайн', 'оффлайн', 'память', 'memory', 'xotira', 'upload', 'выгруз', 'теря', 'пропада'],
        ],
        'sound' => [
            'title' => ['uz' => 'Ovoz va tebranish', 'ru' => 'Звук и вибрация', 'en' => 'Sound and vibration'],
            'kw' => ['beep', 'sound', 'звук', 'громк', 'volume', 'ovoz', 'тихо', 'mute', 'вибр', 'vibr', 'пищ', 'сигнал'],
        ],
        'light' => [
            'title' => ['uz' => 'Yoritish va nishon', 'ru' => 'Подсветка и прицел', 'en' => 'Illumination and aiming'],
            'kw' => ['light', 'подсвет', 'прицел', 'aim', 'yorit', 'nishon', 'свет', 'лазер'],
        ],
        'sleep' => [
            'title' => ['uz' => 'Uyqu rejimi va quvvat', 'ru' => 'Спящий режим и питание', 'en' => 'Sleep and power'],
            'kw' => ['sleep', 'спящ', 'засыпа', 'сон', 'выключа', 'отключа', 'power off', 'uyqu', "o'chib", 'ochib qol'],
        ],
        'datamatrix' => [
            'title' => ['uz' => 'DataMatrix va GS ajratgich (markirovka)', 'ru' => 'DataMatrix и разделитель GS (маркировка)', 'en' => 'DataMatrix and the GS separator (marking codes)'],
            'kw' => ['datamatrix', 'data matrix', 'дата матрикс', 'датаматрикс', 'маркиров', 'markirov', 'gs', 'честн', 'asl belgi', 'marking'],
        ],
        'codetypes' => [
            'title' => ['uz' => 'Kod turlari', 'ru' => 'Типы кодов', 'en' => 'Code types'],
            'kw' => ['qr', 'ean', 'code128', 'code 128', 'code39', '1d', '2d', 'тип код', 'типы код', 'инверт', 'invert', 'kod tur'],
        ],
        'prefix' => [
            'title' => ['uz' => 'Prefiks va suffiks', 'ru' => 'Префикс и суффикс', 'en' => 'Prefix and suffix'],
            'kw' => ['prefix', 'suffix', 'префикс', 'суффикс', 'prefiks', 'suffiks'],
        ],
        'defaults' => [
            'title' => ['uz' => "O'z standart sozlamalaringiz", 'ru' => 'Свои настройки по умолчанию', 'en' => 'Your own defaults'],
            'kw' => ['save settings', 'сохранить настр', 'sozlamalarni saqla'],
        ],
        'info' => [
            'title' => ['uz' => "Qurilma haqida ma'lumot", 'ru' => 'Информация об устройстве', 'en' => 'Device info'],
            'kw' => ['version', 'версия', 'версию', 'versiya', 'firmware', 'прошив', 'serial', 'серийн', 'seriya', 'battery', 'заряд', 'батаре', 'batareya', 'zaryad'],
        ],
        'ocr' => [
            'title' => ['uz' => 'Pasport / ID matni (OCR)', 'ru' => 'Текст паспорта / ID (OCR)', 'en' => 'Passport / ID text (OCR)'],
            'kw' => ['passport', 'паспорт', 'pasport', 'ocr', 'id card', 'id-карт'],
        ],
    ];

    public static function title(string $group, ?string $locale = null): string
    {
        $titles = self::GROUPS[$group]['title'] ?? null;

        return $titles[$locale ?? app()->getLocale()] ?? $titles['en'] ?? ucfirst($group);
    }

    /** True when the media items carry setting-code groups (seeded from a manual). */
    public static function isGrouped(Collection $media): bool
    {
        return $media->contains(fn ($m) => (bool) $m->getCustomProperty('group'));
    }

    /**
     * Media grouped for display: [group key => Collection], in GROUPS order.
     *
     * @return array<string, Collection>
     */
    public static function grouped(Collection $media): array
    {
        $byGroup = $media->groupBy(fn ($m) => $m->getCustomProperty('group') ?: 'other');
        $out = [];
        foreach ([...array_keys(self::GROUPS), 'other'] as $key) {
            if ($byGroup->has($key)) {
                $out[$key] = $byGroup[$key];
            }
        }

        return $out;
    }

    /**
     * The setting codes that answer a question: the codes of the best-matching groups,
     * wrapped in "Enter setup" … "Exit setup" when the manual needs that. Empty when
     * nothing in the question points to a group.
     */
    public static function pick(Collection $media, ?string $question, int $limit = 8): Collection
    {
        $text = mb_strtolower((string) $question);
        if (trim($text) === '') {
            return collect();
        }

        $scores = [];
        foreach (self::GROUPS as $key => $group) {
            foreach ($group['kw'] as $kw) {
                if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($kw, '/') . '/u', $text)) {
                    $scores[$key] = ($scores[$key] ?? 0) + 1;
                }
            }
        }
        arsort($scores);

        $grouped = self::grouped($media);
        $picked = collect();
        foreach (array_keys($scores) as $key) {
            if (isset($grouped[$key]) && $picked->count() < $limit) {
                $picked = $picked->concat($grouped[$key]->take($limit - $picked->count()));
            }
        }
        if ($picked->isEmpty()) {
            return $picked;
        }

        // Manuals with a setup mode: Enter setup first, Exit setup last.
        if (isset($grouped['setup']) && $grouped['setup']->count() >= 2) {
            $picked = collect([$grouped['setup']->first()])->concat($picked)->push($grouped['setup']->last());
        }

        return $picked->values();
    }
}
