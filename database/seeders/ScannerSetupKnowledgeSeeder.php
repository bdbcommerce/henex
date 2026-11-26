<?php

namespace Database\Seeders;

use App\Models\KnowledgeArticle;
use Database\Seeders\Concerns\AttachesSeedMedia;
use Illuminate\Database\Seeder;

/**
 * Three scanner setup guides for the knowledge base (Telegram bot / site), one per
 * manufacturer manual in database/seeders/media/manuals/. Each guide lists the most used
 * settings with the setting-code text and page exactly as printed in its manual, and has
 * the PDF attached (collection "manuals") so the bot can send it.
 *
 * Which guide belongs to which product is decided later; the guides tell the families
 * apart by how the setting codes look ("RBB…", "$>:S…<$", "%%SpecCode…").
 *
 * Existing slugs are never overwritten, so admin edits survive re-seeding.
 * Run alone: php artisan db:seed --class=ScannerSetupKnowledgeSeeder
 */
class ScannerSetupKnowledgeSeeder extends Seeder
{
    use AttachesSeedMedia;

    public function run(): void
    {
        $created = 0;
        $codes = 0;
        $allCodes = require database_path('seeders/data/scanner_setup_codes.php');
        $base = (int) KnowledgeArticle::max('sort_order');

        foreach ($this->guides() as $i => $g) {
            $article = KnowledgeArticle::firstOrCreate(['slug' => $g['slug']], [
                'title'      => $g['title'],
                'keywords'   => $g['keywords'],
                'answer'     => array_map(fn (string $html) => trim(preg_replace('/>\s+</', '><', $html)), $g['answer']),
                'is_active'  => true,
                'sort_order' => $base + 1 + $i,
            ]);
            $created += (int) $article->wasRecentlyCreated;
            $this->attachSeedMedia($article, 'manuals', 'manuals', $g['manual']);
            $codes += $this->attachSetupCodes($article, $allCodes[$g['slug']] ?? []);
        }

        $this->command?->info("Scanner setup guides: {$created} created, " . (count($this->guides()) - $created) . " already existed; {$codes} setting codes attached.");
    }

    /**
     * Setting barcodes cut from the manual, attached once (skipped when the article already has barcodes).
     * File names are unique ("setup-<manual>-<code>.png") because media is stored in one flat folder.
     *
     * @param  array<int, array{0: string, 1: string, 2: string, 3: string, 4: int}>  $codes
     */
    private function attachSetupCodes(KnowledgeArticle $article, array $codes): int
    {
        if ($article->getMedia('barcodes')->isNotEmpty()) {
            return 0;
        }

        $attached = 0;
        foreach ($codes as [$file, $group, $code, $caption, $page]) {
            $path = $this->mediaPath("setup-codes/{$file}");
            if (! is_file($path)) {
                $this->command?->warn("  Missing setting code image: media/setup-codes/{$file}");
                continue;
            }
            $article->addMedia($path)
                ->preservingOriginal()
                ->usingName($caption)
                ->usingFileName($file)
                ->withCustomProperties(['group' => $group, 'code' => $code, 'caption' => "{$caption} — {$code}", 'page' => $page])
                ->toMediaCollection('barcodes');
            $attached++;
        }

        return $attached;
    }

    private function guides(): array
    {
        return [
            // ───────────────────────── H1X manual (codes "RBB…" / digits) ─────────────────────────
            [
                'slug'   => 'setup-guide-h1x',
                'manual' => 'henex-h1x-user-manual.pdf',
                'title'  => [
                    'uz' => "H1X seriyasi skanerini sozlash (kodlar RBBB… ko'rinishida)",
                    'ru' => 'Настройка сканера серии H1X (коды вида RBBB…)',
                    'en' => 'H1X series scanner setup guide (setting codes like RBBB…)',
                ],
                'keywords' => [
                    'uz' => "h1x, sozlash, qo'llanma, instruksiya, zavod sozlamalari, reset, usb klaviatura, com port, rs232, enter, klaviatura tili, avto skanerlash, datamatrix, gs, prefiks, suffiks, ovoz, pasport, ocr, rbbbbba",
                    'ru' => 'h1x, настройка, инструкция, руководство, заводские настройки, сброс, usb клавиатура, com порт, rs232, enter, раскладка, язык клавиатуры, автосканирование, datamatrix, gs, префикс, суффикс, звук, паспорт, ocr, rbbbbba',
                    'en' => 'h1x, setup, settings, manual, guide, factory reset, usb keyboard, com port, rs232, enter, keyboard language, auto scan, sensing, datamatrix, gs, prefix, suffix, beep, passport, ocr, rbbbbba',
                ],
                'answer' => [
                    'en' => <<<'HTML'
<p><b>Applies to:</b> 2D scanners supplied with the “H1X User Manual” (USB, virtual COM, RS-232/TTL). You can recognise it by the setting codes: they are labelled like RBBBBBA or 722931, and factory defaults are marked with *.</p>
<p><b>How it works:</b> scan one setting code from the PDF manual and it applies at once. Only prefix/suffix and data-format editing need “Enter/Exit Programming Mode” (RBBBBBB) before and after.</p>
<ul>
<li><b>Factory reset:</b> “Factory Settings” RBBBBBA (p. 11). Do this first if the scanner behaves oddly.</li>
<li><b>Connection (p. 18–25):</b> USB Keyboard RBB7BBA (default); USB COM RBB7BB9 (driver needed); USB POS RBB7BB8; RS-232/TTL RBB7BBB — 9600 baud, 8 data bits, no parity, 1 stop bit.</li>
<li><b>Enter after each scan (p. 42):</b> add carriage return 388531 (default), cancel 388530; add line feed 388431, cancel 388430.</li>
<li><b>Keyboard language (p. 50):</b> America 6252A6 (default), Russian 6252A24. Wrong or Cyrillic characters: enable ALT+numeric keypad output 626231 (p. 118) or switch the PC layout to EN.</li>
<li><b>Letter case (p. 46):</b> all upper 624242, all lower 624241, default 624240; ignore Caps Lock 5B8431.</li>
<li><b>Scan mode (p. 27–35):</b> manual trigger 3A5662 (default); sensing (hands-free) 3A5668; automatic continuous 3A5660. Same-barcode re-read delay 3AB29x, default 750 ms.</li>
<li><b>Sound and light (p. 13–15):</b> beep on 722931 / off 722930; illumination on 722431 / off 722430; aiming on 722331 / off 722330.</li>
<li><b>Marking codes, DataMatrix (p. 90, 100, 114):</b> DataMatrix is on by default (227531); DPM codes on metal 227231. GS separator conversion on 685631 / off 685630, then choose the replacement on p. 114–115. GS1-AI for all code types 52B2A15, off 52B2A0.</li>
<li><b>Code types (p. 54–55):</b> enable all RBBBAB9, all 1D RBBBAB7, all 2D RBBBAB5. Disabling unused types makes reading faster.</li>
<li><b>Prefix/suffix, up to 10 characters (p. 106–112):</b> RBBBBBB → “Configuration Prefix First Byte” 2572B0 (suffix: 2672B0) → three digits of the character’s decimal ASCII code from the appendix → RBBBBBB. Clear all prefixes RBBBBA7, suffixes RBBBBA6.</li>
<li><b>Trim data (p. 43):</b> remove x characters from the start 7242Ax, from the end 7272Ax.</li>
<li><b>Save your own defaults (p. 11):</b> save RBBB237, restore RBBB236.</li>
<li><b>Info (p. 12):</b> firmware version RBBBB26, serial number RBBB249.</li>
<li><b>Passport / ID text (OCR, p. 104–105):</b> enable 649931, then scan the template code for the document type.</li>
</ul>
<p>The setting barcodes themselves are in the attached PDF manual — open the page given above and scan the code from the screen or a printout.</p>
HTML,
                    'ru' => <<<'HTML'
<p><b>Для каких моделей:</b> 2D-сканеры с руководством «H1X User Manual» (USB, виртуальный COM, RS-232/TTL). Признак: настроечные коды подписаны как RBBBBBA или 722931, заводские значения отмечены звёздочкой *.</p>
<p><b>Как настраивать:</b> отсканируйте нужный код из PDF-руководства — он применяется сразу. Только для префикса/суффикса и формата данных нужен код «Enter/Exit Programming Mode» (RBBBBBB) до и после.</p>
<ul>
<li><b>Сброс к заводским:</b> «Factory Settings» RBBBBBA (стр. 11). Начните с него, если сканер ведёт себя странно.</li>
<li><b>Подключение (стр. 18–25):</b> USB-клавиатура RBB7BBA (по умолчанию); USB COM RBB7BB9 (нужен драйвер); USB POS RBB7BB8; RS-232/TTL RBB7BBB — 9600 бод, 8 бит, без чётности, 1 стоп-бит.</li>
<li><b>Enter после кода (стр. 42):</b> добавить возврат каретки 388531 (по умолчанию), убрать 388530; добавить перевод строки 388431, убрать 388430.</li>
<li><b>Язык клавиатуры (стр. 50):</b> America 6252A6 (по умолчанию), Russian 6252A24. Неверные или русские символы: включите вывод через ALT+цифровую клавиатуру 626231 (стр. 118) или переключите раскладку ПК на EN.</li>
<li><b>Регистр букв (стр. 46):</b> все заглавные 624242, все строчные 624241, по умолчанию 624240; не зависеть от Caps Lock 5B8431.</li>
<li><b>Режим сканирования (стр. 27–35):</b> по кнопке 3A5662 (по умолчанию); сенсорный (с подставки, без нажатия) 3A5668; автоматический непрерывный 3A5660. Задержка повторного чтения того же кода 3AB29x, по умолчанию 750 мс.</li>
<li><b>Звук и подсветка (стр. 13–15):</b> сигнал вкл 722931 / выкл 722930; подсветка вкл 722431 / выкл 722430; прицел вкл 722331 / выкл 722330.</li>
<li><b>Маркировка, DataMatrix (стр. 90, 100, 114):</b> DataMatrix включён по умолчанию (227531); DPM-коды на металле 227231. Преобразование символа GS вкл 685631 / выкл 685630, затем выберите замену на стр. 114–115. GS1-AI для всех типов 52B2A15, выкл 52B2A0.</li>
<li><b>Типы кодов (стр. 54–55):</b> включить все RBBBAB9, все 1D RBBBAB7, все 2D RBBBAB5. Отключение ненужных типов ускоряет чтение.</li>
<li><b>Префикс/суффикс, до 10 символов (стр. 106–112):</b> RBBBBBB → «Configuration Prefix First Byte» 2572B0 (суффикс: 2672B0) → три цифры десятичного ASCII-кода символа из приложения → RBBBBBB. Удалить все префиксы RBBBBA7, суффиксы RBBBBA6.</li>
<li><b>Обрезка данных (стр. 43):</b> убрать x символов с начала 7242Ax, с конца 7272Ax.</li>
<li><b>Свои настройки по умолчанию (стр. 11):</b> сохранить RBBB237, восстановить RBBB236.</li>
<li><b>Сведения (стр. 12):</b> версия прошивки RBBBB26, серийный номер RBBB249.</li>
<li><b>Паспорт / ID (OCR, стр. 104–105):</b> включить 649931, затем код шаблона для нужного документа.</li>
</ul>
<p>Сами настроечные штрих-коды — в приложенном PDF-руководстве: откройте указанную страницу и отсканируйте код с экрана или распечатки.</p>
HTML,
                    'uz' => <<<'HTML'
<p><b>Qaysi modellar uchun:</b> «H1X User Manual» qo'llanmasi bilan keladigan 2D skanerlar (USB, virtual COM, RS-232/TTL). Belgisi: sozlash kodlari RBBBBBA yoki 722931 ko'rinishida yozilgan, zavod qiymatlari * bilan belgilangan.</p>
<p><b>Qanday sozlanadi:</b> PDF qo'llanmadagi kerakli kodni skanerlang — u darhol qo'llanadi. Faqat prefiks/suffiks va ma'lumot formati uchun oldin va keyin «Enter/Exit Programming Mode» (RBBBBBB) kodi kerak.</p>
<ul>
<li><b>Zavod sozlamalariga qaytarish:</b> «Factory Settings» RBBBBBA (11-bet). Skaner g'alati ishlasa, shundan boshlang.</li>
<li><b>Ulanish (18–25-bet):</b> USB klaviatura RBB7BBA (standart); USB COM RBB7BB9 (drayver kerak); USB POS RBB7BB8; RS-232/TTL RBB7BBB — 9600 bod, 8 bit, juftliksiz, 1 stop-bit.</li>
<li><b>Koddan keyin Enter (42-bet):</b> karetka qaytarishni qo'shish 388531 (standart), olib tashlash 388530; yangi qator qo'shish 388431, olib tashlash 388430.</li>
<li><b>Klaviatura tili (50-bet):</b> America 6252A6 (standart), Russian 6252A24. Noto'g'ri yoki kirill belgilar chiqsa: ALT+raqamli klaviatura orqali chiqarishni yoqing 626231 (118-bet) yoki kompyuter tilini EN ga o'tkazing.</li>
<li><b>Harflar registri (46-bet):</b> hammasi katta 624242, hammasi kichik 624241, standart 624240; Caps Lock'ka bog'liq bo'lmaslik 5B8431.</li>
<li><b>Skanerlash rejimi (27–35-bet):</b> tugma bilan 3A5662 (standart); sensorli (taglikda, tugmasiz) 3A5668; avtomatik uzluksiz 3A5660. Bir xil kodni qayta o'qish kechikishi 3AB29x, standart 750 ms.</li>
<li><b>Ovoz va yorug'lik (13–15-bet):</b> signal yoq. 722931 / o'ch. 722930; yoritish yoq. 722431 / o'ch. 722430; nishon yoq. 722331 / o'ch. 722330.</li>
<li><b>Markirovka, DataMatrix (90, 100, 114-bet):</b> DataMatrix standart holatda yoqilgan (227531); metalldagi DPM kodlar 227231. GS belgisini almashtirish yoq. 685631 / o'ch. 685630, so'ng almashtirish belgisini 114–115-betdan tanlang. Barcha turlar uchun GS1-AI 52B2A15, o'ch. 52B2A0.</li>
<li><b>Kod turlari (54–55-bet):</b> hammasini yoqish RBBBAB9, barcha 1D RBBBAB7, barcha 2D RBBBAB5. Keraksiz turlarni o'chirish o'qishni tezlashtiradi.</li>
<li><b>Prefiks/suffiks, 10 tagacha belgi (106–112-bet):</b> RBBBBBB → «Configuration Prefix First Byte» 2572B0 (suffiks: 2672B0) → ilovadagi jadvaldan belgining o'nlik ASCII kodining uch raqami → RBBBBBB. Barcha prefikslarni o'chirish RBBBBA7, suffikslarni RBBBBA6.</li>
<li><b>Ma'lumotni qirqish (43-bet):</b> boshidan x ta belgini olib tashlash 7242Ax, oxiridan 7272Ax.</li>
<li><b>O'z standart sozlamalaringiz (11-bet):</b> saqlash RBBB237, tiklash RBBB236.</li>
<li><b>Ma'lumot (12-bet):</b> proshivka versiyasi RBBBB26, seriya raqami RBBB249.</li>
<li><b>Pasport / ID (OCR, 104–105-bet):</b> yoqish 649931, so'ng hujjat turiga mos shablon kodini skanerlang.</li>
</ul>
<p>Sozlash shtrix-kodlarining o'zi ilova qilingan PDF qo'llanmada: ko'rsatilgan betni oching va kodni ekrandan yoki chop etilgan varaqdan skanerlang.</p>
HTML,
                ],
            ],

            // ───────────────────── 2D scanner manual V3.6 (codes "$>:S……<$") ─────────────────────
            [
                'slug'   => 'setup-guide-2d-v36',
                'manual' => 'henex-2d-scanner-user-manual-v3-6.pdf',
                'title'  => [
                    'uz' => "2D skanerni sozlash — V3.6 qo'llanmasi (kodlar \$>:S…<\$ ko'rinishida)",
                    'ru' => 'Настройка 2D-сканера — руководство V3.6 (коды вида $>:S…<$)',
                    'en' => '2D scanner setup guide — manual V3.6 (setting codes like $>:S…<$)',
                ],
                'keywords' => [
                    'uz' => "v3.6, 2d skaner, sozlash, qo'llanma, instruksiya, enter setup, exit setup, zavod sozlamalari, reset, usb hid, virtual com, rs232, enter, tab, suffiks, prefiks, klaviatura tili, alt num, avto skanerlash, uyqu, ovoz, yoritish, datamatrix, gs, batch",
                    'ru' => 'v3.6, 2d сканер, настройка, инструкция, руководство, enter setup, exit setup, заводские настройки, сброс, usb hid, виртуальный com, rs232, enter, tab, суффикс, префикс, раскладка, язык клавиатуры, alt num, автосканирование, сон, звук, подсветка, datamatrix, gs, пакетная настройка',
                    'en' => 'v3.6, 2d scanner, setup, settings, manual, guide, enter setup, exit setup, factory reset, usb hid, virtual com, rs232, enter, tab, suffix, prefix, keyboard language, alt num, auto scan, sleep, beep, illumination, datamatrix, gs, batch',
                ],
                'answer' => [
                    'en' => <<<'HTML'
<p><b>Applies to:</b> 2D scanners supplied with the “2D Barcode Scanner User’s Manual V3.6” (USB HID, virtual COM, RS-232). You can recognise it by the setting codes: they look like $&gt;:S010186.&lt;$, and every manual page has “Enter setup” and “Exit setup” codes in its corners.</p>
<p><b>How it works:</b> scan “Enter setup” ($&gt;:S01010F.&lt;$) → the setting code(s) → “Exit setup” ($&gt;:S01000F.&lt;$). For a value (prefix, delay, time): Enter setup → the “Set …” code → hex digits from the Data code table (p. 156) → “Save” → Exit setup.</p>
<ul>
<li><b>Factory reset (p. 9):</b> “Restore All Factory Defaults” $&gt;:S010186.&lt;$ — returns to USB keyboard mode.</li>
<li><b>Connection (p. 10–16):</b> USB HID-KBW keyboard $&gt;:S0F0116.&lt;$ (default); USB Virtual Com $&gt;:S0F0216.&lt;$; USB HID POS $&gt;:S0F0516.&lt;$; RS-232 $&gt;:S0F0016.&lt;$ (9600 baud by default).</li>
<li><b>Enter / Tab after each scan (p. 53–54):</b> enable suffix $&gt;:S10104E.&lt;$, then Enter (0x0D) $&gt;:DEFXXC3.&lt;$, Enter+LF $&gt;:DEFXXC4.&lt;$ or Tab $&gt;:DEFXXC5.&lt;$. Disable suffix $&gt;:S10004E.&lt;$.</li>
<li><b>Keyboard language (p. 17–20):</b> U.S.A $&gt;:S1F001D.&lt;$ (default), Russia $&gt;:S1F131D.&lt;$, Turkey_Q $&gt;:S1F1A1D.&lt;$, Germany $&gt;:S1F081D.&lt;$.</li>
<li><b>Wrong or Cyrillic characters (p. 25):</b> virtual keyboard ALT+NUM mode $&gt;:S030337.&lt;$; back to standard keyboard $&gt;:S030037.&lt;$.</li>
<li><b>Letter case (p. 25–27):</b> upper $&gt;:S382037.&lt;$, lower $&gt;:S383037.&lt;$, no conversion $&gt;:S380037.&lt;$.</li>
<li><b>Scan mode (p. 29–34):</b> manual $&gt;:S03001A.&lt;$ (default); automatic, auto-sensing $&gt;:S03011A.&lt;$; continuous $&gt;:S03021A.&lt;$.</li>
<li><b>Sound (p. 36–40):</b> beep on $&gt;:S040429.&lt;$ / off $&gt;:S040029.&lt;$; volume low $&gt;:S030018.&lt;$, medium $&gt;:S030118.&lt;$, loud $&gt;:S030218.&lt;$.</li>
<li><b>Light (p. 44–45):</b> illumination off $&gt;:S0C0000.&lt;$, while reading $&gt;:S0C0400.&lt;$ (default), always on $&gt;:S0C0800.&lt;$; aiming off $&gt;:S300000.&lt;$, while reading $&gt;:S301000.&lt;$.</li>
<li><b>Sleep (p. 35):</b> disable automatic sleep $&gt;:S200017.&lt;$, enable $&gt;:S202017.&lt;$.</li>
<li><b>Marking codes, DataMatrix (p. 56–57, 123–125):</b> DataMatrix on $&gt;:S010197.&lt;$; GS1 DataMatrix output $&gt;:S202097.&lt;$; GS character conversion on $&gt;:S010181.&lt;$ / off $&gt;:S010081.&lt;$, ready-made replacements ([GS], (GS), &lt;GS&gt;, |) on p. 57.</li>
<li><b>Code types (p. 60–61):</b> enable all $&gt;:S010187.&lt;$, all 1D $&gt;:S020287.&lt;$, all 2D $&gt;:S040487.&lt;$; inverted (white on black) 1D $&gt;:S080887.&lt;$, 2D $&gt;:S101087.&lt;$.</li>
<li><b>Custom prefix / suffix (p. 47–52):</b> allow all $&gt;:S80804E.&lt;$; prefix: “Set custom prefix” $&gt;:R000505.&lt;$ + hex + Save, then $&gt;:S04044E.&lt;$; suffix (max 5 characters): $&gt;:R0005B5.&lt;$ + hex + Save, then $&gt;:S08084E.&lt;$.</li>
<li><b>Own defaults (p. 9):</b> save $&gt;:SVDEF02.&lt;$, restore $&gt;:S020286.&lt;$.</li>
</ul>
<p>The setting barcodes are in the attached PDF manual — open the page given above. Several settings can be combined into one QR code (batch, p. 138); ask a manager to prepare it.</p>
HTML,
                    'ru' => <<<'HTML'
<p><b>Для каких моделей:</b> 2D-сканеры с руководством «2D Barcode Scanner User’s Manual V3.6» (USB HID, виртуальный COM, RS-232). Признак: настроечные коды выглядят как $&gt;:S010186.&lt;$, а в углах каждой страницы есть коды «Enter setup» и «Exit setup».</p>
<p><b>Как настраивать:</b> «Enter setup» ($&gt;:S01010F.&lt;$) → нужный код(ы) → «Exit setup» ($&gt;:S01000F.&lt;$). Для значения (префикс, задержка, время): Enter setup → код «Set …» → hex-цифры из таблицы Data code (стр. 156) → «Save» → Exit setup.</p>
<ul>
<li><b>Сброс к заводским (стр. 9):</b> «Restore All Factory Defaults» $&gt;:S010186.&lt;$ — возвращает режим USB-клавиатуры.</li>
<li><b>Подключение (стр. 10–16):</b> USB HID-KBW клавиатура $&gt;:S0F0116.&lt;$ (по умолчанию); USB Virtual Com $&gt;:S0F0216.&lt;$; USB HID POS $&gt;:S0F0516.&lt;$; RS-232 $&gt;:S0F0016.&lt;$ (по умолчанию 9600 бод).</li>
<li><b>Enter / Tab после кода (стр. 53–54):</b> включить суффикс $&gt;:S10104E.&lt;$, затем Enter (0x0D) $&gt;:DEFXXC3.&lt;$, Enter+LF $&gt;:DEFXXC4.&lt;$ или Tab $&gt;:DEFXXC5.&lt;$. Выключить суффикс $&gt;:S10004E.&lt;$.</li>
<li><b>Язык клавиатуры (стр. 17–20):</b> U.S.A $&gt;:S1F001D.&lt;$ (по умолчанию), Russia $&gt;:S1F131D.&lt;$, Turkey_Q $&gt;:S1F1A1D.&lt;$, Germany $&gt;:S1F081D.&lt;$.</li>
<li><b>Неверные или русские символы (стр. 25):</b> режим виртуальной клавиатуры ALT+NUM $&gt;:S030337.&lt;$; обратно на стандартную $&gt;:S030037.&lt;$.</li>
<li><b>Регистр букв (стр. 25–27):</b> заглавные $&gt;:S382037.&lt;$, строчные $&gt;:S383037.&lt;$, без преобразования $&gt;:S380037.&lt;$.</li>
<li><b>Режим сканирования (стр. 29–34):</b> по кнопке $&gt;:S03001A.&lt;$ (по умолчанию); автоматический, с датчиком $&gt;:S03011A.&lt;$; непрерывный $&gt;:S03021A.&lt;$.</li>
<li><b>Звук (стр. 36–40):</b> сигнал вкл $&gt;:S040429.&lt;$ / выкл $&gt;:S040029.&lt;$; громкость низкая $&gt;:S030018.&lt;$, средняя $&gt;:S030118.&lt;$, высокая $&gt;:S030218.&lt;$.</li>
<li><b>Подсветка (стр. 44–45):</b> выкл $&gt;:S0C0000.&lt;$, при чтении $&gt;:S0C0400.&lt;$ (по умолчанию), всегда $&gt;:S0C0800.&lt;$; прицел выкл $&gt;:S300000.&lt;$, при чтении $&gt;:S301000.&lt;$.</li>
<li><b>Сон (стр. 35):</b> отключить автосон $&gt;:S200017.&lt;$, включить $&gt;:S202017.&lt;$.</li>
<li><b>Маркировка, DataMatrix (стр. 56–57, 123–125):</b> DataMatrix вкл $&gt;:S010197.&lt;$; вывод GS1 DataMatrix $&gt;:S202097.&lt;$; преобразование символа GS вкл $&gt;:S010181.&lt;$ / выкл $&gt;:S010081.&lt;$, готовые замены ([GS], (GS), &lt;GS&gt;, |) на стр. 57.</li>
<li><b>Типы кодов (стр. 60–61):</b> включить все $&gt;:S010187.&lt;$, все 1D $&gt;:S020287.&lt;$, все 2D $&gt;:S040487.&lt;$; инверсные (белые на чёрном) 1D $&gt;:S080887.&lt;$, 2D $&gt;:S101087.&lt;$.</li>
<li><b>Свой префикс / суффикс (стр. 47–52):</b> разрешить все $&gt;:S80804E.&lt;$; префикс: «Set custom prefix» $&gt;:R000505.&lt;$ + hex + Save, затем $&gt;:S04044E.&lt;$; суффикс (до 5 символов): $&gt;:R0005B5.&lt;$ + hex + Save, затем $&gt;:S08084E.&lt;$.</li>
<li><b>Свои настройки по умолчанию (стр. 9):</b> сохранить $&gt;:SVDEF02.&lt;$, восстановить $&gt;:S020286.&lt;$.</li>
</ul>
<p>Настроечные штрих-коды — в приложенном PDF-руководстве на указанных страницах. Несколько настроек можно объединить в один QR-код (batch, стр. 138) — попросите менеджера подготовить.</p>
HTML,
                    'uz' => <<<'HTML'
<p><b>Qaysi modellar uchun:</b> «2D Barcode Scanner User’s Manual V3.6» qo'llanmasi bilan keladigan 2D skanerlar (USB HID, virtual COM, RS-232). Belgisi: sozlash kodlari $&gt;:S010186.&lt;$ ko'rinishida, har bir betning burchaklarida «Enter setup» va «Exit setup» kodlari bor.</p>
<p><b>Qanday sozlanadi:</b> «Enter setup» ($&gt;:S01010F.&lt;$) → kerakli kod(lar) → «Exit setup» ($&gt;:S01000F.&lt;$). Qiymat kiritish uchun (prefiks, kechikish, vaqt): Enter setup → «Set …» kodi → Data code jadvalidan hex raqamlar (156-bet) → «Save» → Exit setup.</p>
<ul>
<li><b>Zavod sozlamalariga qaytarish (9-bet):</b> «Restore All Factory Defaults» $&gt;:S010186.&lt;$ — USB klaviatura rejimiga qaytaradi.</li>
<li><b>Ulanish (10–16-bet):</b> USB HID-KBW klaviatura $&gt;:S0F0116.&lt;$ (standart); USB Virtual Com $&gt;:S0F0216.&lt;$; USB HID POS $&gt;:S0F0516.&lt;$; RS-232 $&gt;:S0F0016.&lt;$ (standart 9600 bod).</li>
<li><b>Koddan keyin Enter / Tab (53–54-bet):</b> suffiksni yoqish $&gt;:S10104E.&lt;$, so'ng Enter (0x0D) $&gt;:DEFXXC3.&lt;$, Enter+LF $&gt;:DEFXXC4.&lt;$ yoki Tab $&gt;:DEFXXC5.&lt;$. Suffiksni o'chirish $&gt;:S10004E.&lt;$.</li>
<li><b>Klaviatura tili (17–20-bet):</b> U.S.A $&gt;:S1F001D.&lt;$ (standart), Russia $&gt;:S1F131D.&lt;$, Turkey_Q $&gt;:S1F1A1D.&lt;$, Germany $&gt;:S1F081D.&lt;$.</li>
<li><b>Noto'g'ri yoki kirill belgilar (25-bet):</b> virtual klaviatura ALT+NUM rejimi $&gt;:S030337.&lt;$; standart klaviaturaga qaytish $&gt;:S030037.&lt;$.</li>
<li><b>Harflar registri (25–27-bet):</b> katta $&gt;:S382037.&lt;$, kichik $&gt;:S383037.&lt;$, o'zgartirmaslik $&gt;:S380037.&lt;$.</li>
<li><b>Skanerlash rejimi (29–34-bet):</b> tugma bilan $&gt;:S03001A.&lt;$ (standart); avtomatik, sensorli $&gt;:S03011A.&lt;$; uzluksiz $&gt;:S03021A.&lt;$.</li>
<li><b>Ovoz (36–40-bet):</b> signal yoq. $&gt;:S040429.&lt;$ / o'ch. $&gt;:S040029.&lt;$; balandlik past $&gt;:S030018.&lt;$, o'rta $&gt;:S030118.&lt;$, baland $&gt;:S030218.&lt;$.</li>
<li><b>Yoritish (44–45-bet):</b> o'ch. $&gt;:S0C0000.&lt;$, o'qish paytida $&gt;:S0C0400.&lt;$ (standart), doim $&gt;:S0C0800.&lt;$; nishon o'ch. $&gt;:S300000.&lt;$, o'qish paytida $&gt;:S301000.&lt;$.</li>
<li><b>Uyqu rejimi (35-bet):</b> avtomatik uyquni o'chirish $&gt;:S200017.&lt;$, yoqish $&gt;:S202017.&lt;$.</li>
<li><b>Markirovka, DataMatrix (56–57, 123–125-bet):</b> DataMatrix yoq. $&gt;:S010197.&lt;$; GS1 DataMatrix chiqishi $&gt;:S202097.&lt;$; GS belgisini almashtirish yoq. $&gt;:S010181.&lt;$ / o'ch. $&gt;:S010081.&lt;$, tayyor almashtirishlar ([GS], (GS), &lt;GS&gt;, |) 57-betda.</li>
<li><b>Kod turlari (60–61-bet):</b> hammasini yoqish $&gt;:S010187.&lt;$, barcha 1D $&gt;:S020287.&lt;$, barcha 2D $&gt;:S040487.&lt;$; teskari (qorada oq) 1D $&gt;:S080887.&lt;$, 2D $&gt;:S101087.&lt;$.</li>
<li><b>O'z prefiks / suffiksingiz (47–52-bet):</b> hammasiga ruxsat $&gt;:S80804E.&lt;$; prefiks: «Set custom prefix» $&gt;:R000505.&lt;$ + hex + Save, so'ng $&gt;:S04044E.&lt;$; suffiks (5 tagacha belgi): $&gt;:R0005B5.&lt;$ + hex + Save, so'ng $&gt;:S08084E.&lt;$.</li>
<li><b>O'z standart sozlamalaringiz (9-bet):</b> saqlash $&gt;:SVDEF02.&lt;$, tiklash $&gt;:S020286.&lt;$.</li>
</ul>
<p>Sozlash shtrix-kodlari ilova qilingan PDF qo'llanmada, ko'rsatilgan betlarda. Bir nechta sozlamani bitta QR-kodga birlashtirish mumkin (batch, 138-bet) — menejerdan tayyorlab berishni so'rang.</p>
HTML,
                ],
            ],

            // ─────────────── 2D wireless scanner manual V3.0 (codes "%%SpecCode…") ───────────────
            [
                'slug'   => 'setup-guide-2d-wireless',
                'manual' => 'henex-2d-wireless-scanner-user-manual.pdf',
                'title'  => [
                    'uz' => "Simsiz 2D skanerni sozlash: Bluetooth va 2.4G (kodlar %%SpecCode…)",
                    'ru' => 'Настройка беспроводного 2D-сканера: Bluetooth и 2.4G (коды %%SpecCode…)',
                    'en' => '2D wireless scanner setup guide: Bluetooth and 2.4G (setting codes %%SpecCode…)',
                ],
                'keywords' => [
                    'uz' => "simsiz skaner, sozlash, qo'llanma, instruksiya, bluetooth, hid, ble, spp, juftlash, 2.4g, dongle, adapter, zavod sozlamalari, reset, enter, tab, klaviatura tili, inventarizatsiya, xotira, ma'lumot yuklash, uyqu, batareya, ovoz, tebranish, iphone klaviatura, speccode",
                    'ru' => 'беспроводной сканер, настройка, инструкция, руководство, bluetooth, блютуз, hid, ble, spp, сопряжение, 2.4g, донгл, адаптер, заводские настройки, сброс, enter, tab, раскладка, язык клавиатуры, инвентаризация, память, выгрузка данных, сон, батарея, звук, вибрация, клавиатура iphone, speccode',
                    'en' => 'wireless scanner, setup, settings, manual, guide, bluetooth, hid, ble, spp, pairing, 2.4g, dongle, receiver, factory reset, enter, tab, keyboard language, inventory mode, memory, upload data, sleep, battery, volume, vibration, iphone keyboard, speccode',
                ],
                'answer' => [
                    'en' => <<<'HTML'
<p><b>Applies to:</b> wireless 2D scanners supplied with the “2D Wireless Barcode Scanner Manual V3.0” (Bluetooth + 2.4G USB dongle + USB cable). You can recognise it by the setting codes: they are labelled %%SpecCode93, %%SpecCodeAA and so on.</p>
<p><b>How it works:</b> scan one setting code from the PDF manual and it applies at once. With the USB cable connected the scanner works as a wired one; without it, wirelessly.</p>
<ul>
<li><b>Factory reset (p. 4):</b> “Factory Default” %%SpecCode93 — returns to keyboard (HID) mode.</li>
<li><b>Pair with the 2.4G dongle (p. 12):</b> scan “2.4G Receiver Mode” %%SpecCodeA8, then “Pairing Setting” %%SpecCode99 (green light flashes), then plug the dongle into the computer. A beep and steady blue+green light mean it is paired. Pairing times out after about 1 minute.</li>
<li><b>Bluetooth to a phone, tablet or PC (p. 6):</b> scan “Bluetooth HID” %%SpecCodeAA, then “Pairing Setting” %%SpecCode99 (blue and green flash). In the device’s Bluetooth list choose “Barcode Scanner HID”. A beep and steady light mean it is connected.</li>
<li><b>Other Bluetooth modes (p. 7):</b> BLE %%SpecCodeAC (“Barcode Scanner BLE”); SPP for apps that connect themselves %%SpecCodeAB (“Barcode Scanner SPP”).</li>
<li><b>iPhone / iPad on-screen keyboard disappears (p. 9):</b> double-click the scan button to show or hide it; this function on %%SpecCode7B / off %%SpecCode7A.</li>
<li><b>Enter after each scan (p. 29):</b> Enter %%SpecCode9C, Line Feed %%SpecCode9D, Enter+LF %%SpecCode9E, TAB %%SpecCodeA2, none %%SpecCode9F.</li>
<li><b>Keyboard language (p. 19–25):</b> America %%SpecCode40 (default), Russian %%SpecCode4C, Turkey Q %%SpecCode4F, International Universal Keyboard %%SpecCode46.</li>
<li><b>Modes (p. 10, 14):</b> Immediate %%SpecCode10 (default; three short beeps = not sent, data lost); Offline Inventory %%SpecCode11 (scans are stored in the scanner); Mixed %%SpecCode12 (2.4G only: sends in range, stores out of range).</li>
<li><b>Stored data (p. 11):</b> upload %%SpecCode16, count %%SpecCode17, delete all %%SpecCode18 — deletion cannot be undone.</li>
<li><b>Characters get lost (p. 11):</b> lower the upload speed — Medium %%SpecCodeB1, Low %%SpecCodeB2.</li>
<li><b>Virtual COM port mode (p. 13):</b> %%SpecCodeAE (driver needed; 9600, 8, N, 1).</li>
<li><b>Sleep time (p. 17):</b> 30 s %%SpecCode30, 2 min %%SpecCode32 (default), 10 min %%SpecCode34, 30 min %%SpecCode35, never %%SpecCode36.</li>
<li><b>Power button (p. 16):</b> hold 10 s to power off (%%SpecCodeBA1500, default) or to start a Bluetooth HID search (%%SpecCodeBA1501).</li>
<li><b>Sound and vibration (p. 27–28):</b> high %%SpecCode97 (default), medium %%SpecCode96, low %%SpecCode95, mute %%SpecCode94; vibration on %%SpecCode77 / off %%SpecCode76.</li>
<li><b>Battery and version (p. 5):</b> battery level %%SpecCode15 (accurate to about 10%), firmware version %%SpecCode39.</li>
<li><b>Prefix / suffix, GS (p. 31–32):</b> “Set Prefix” %%SpecCode9A or “Set Suffix” %%SpecCode9B, then the characters from the table at the end of the manual (up to 32). GS character conversion: %%SpecCodeEF then the character; off %%SpecCodeEE.</li>
</ul>
<p>The setting barcodes are in the attached PDF manual — open the page given above and scan the code from the screen or a printout.</p>
HTML,
                    'ru' => <<<'HTML'
<p><b>Для каких моделей:</b> беспроводные 2D-сканеры с руководством «2D Wireless Barcode Scanner Manual V3.0» (Bluetooth + USB-адаптер 2.4G + кабель USB). Признак: настроечные коды подписаны %%SpecCode93, %%SpecCodeAA и т. п.</p>
<p><b>Как настраивать:</b> отсканируйте нужный код из PDF-руководства — он применяется сразу. С подключённым USB-кабелем сканер работает как проводной, без кабеля — по радиоканалу.</p>
<ul>
<li><b>Сброс к заводским (стр. 4):</b> «Factory Default» %%SpecCode93 — возвращает режим клавиатуры (HID).</li>
<li><b>Сопряжение с адаптером 2.4G (стр. 12):</b> отсканируйте «2.4G Receiver Mode» %%SpecCodeA8, затем «Pairing Setting» %%SpecCode99 (мигает зелёный), затем вставьте адаптер в компьютер. Сигнал и постоянный сине-зелёный свет — сопряжение выполнено. Время ожидания около 1 минуты.</li>
<li><b>Bluetooth к телефону, планшету или ПК (стр. 6):</b> отсканируйте «Bluetooth HID» %%SpecCodeAA, затем «Pairing Setting» %%SpecCode99 (мигают синий и зелёный). В списке Bluetooth устройства выберите «Barcode Scanner HID». Сигнал и постоянный свет — подключено.</li>
<li><b>Другие режимы Bluetooth (стр. 7):</b> BLE %%SpecCodeAC («Barcode Scanner BLE»); SPP для приложений, которые подключаются сами, %%SpecCodeAB («Barcode Scanner SPP»).</li>
<li><b>На iPhone / iPad пропала экранная клавиатура (стр. 9):</b> дважды нажмите кнопку сканирования, чтобы показать или скрыть её; функция вкл %%SpecCode7B / выкл %%SpecCode7A.</li>
<li><b>Enter после кода (стр. 29):</b> Enter %%SpecCode9C, Line Feed %%SpecCode9D, Enter+LF %%SpecCode9E, TAB %%SpecCodeA2, без окончания %%SpecCode9F.</li>
<li><b>Язык клавиатуры (стр. 19–25):</b> America %%SpecCode40 (по умолчанию), Russian %%SpecCode4C, Turkey Q %%SpecCode4F, International Universal Keyboard %%SpecCode46.</li>
<li><b>Режимы (стр. 10, 14):</b> Immediate %%SpecCode10 (по умолчанию; три коротких сигнала = не отправлено, данные потеряны); Offline Inventory %%SpecCode11 (коды сохраняются в сканере); Mixed %%SpecCode12 (только 2.4G: в зоне связи отправляет, вне зоны сохраняет).</li>
<li><b>Сохранённые данные (стр. 11):</b> выгрузить %%SpecCode16, количество %%SpecCode17, удалить всё %%SpecCode18 — удаление необратимо.</li>
<li><b>Теряются символы (стр. 11):</b> снизьте скорость передачи — Medium %%SpecCodeB1, Low %%SpecCodeB2.</li>
<li><b>Режим виртуального COM-порта (стр. 13):</b> %%SpecCodeAE (нужен драйвер; 9600, 8, N, 1).</li>
<li><b>Время до сна (стр. 17):</b> 30 с %%SpecCode30, 2 мин %%SpecCode32 (по умолчанию), 10 мин %%SpecCode34, 30 мин %%SpecCode35, никогда %%SpecCode36.</li>
<li><b>Кнопка (стр. 16):</b> удержание 10 с — выключение (%%SpecCodeBA1500, по умолчанию) или поиск Bluetooth HID (%%SpecCodeBA1501).</li>
<li><b>Звук и вибрация (стр. 27–28):</b> громко %%SpecCode97 (по умолчанию), средне %%SpecCode96, тихо %%SpecCode95, без звука %%SpecCode94; вибрация вкл %%SpecCode77 / выкл %%SpecCode76.</li>
<li><b>Батарея и версия (стр. 5):</b> заряд %%SpecCode15 (точность около 10%), версия прошивки %%SpecCode39.</li>
<li><b>Префикс / суффикс, GS (стр. 31–32):</b> «Set Prefix» %%SpecCode9A или «Set Suffix» %%SpecCode9B, затем символы из таблицы в конце руководства (до 32). Преобразование символа GS: %%SpecCodeEF, затем символ; выкл %%SpecCodeEE.</li>
</ul>
<p>Настроечные штрих-коды — в приложенном PDF-руководстве: откройте указанную страницу и отсканируйте код с экрана или распечатки.</p>
HTML,
                    'uz' => <<<'HTML'
<p><b>Qaysi modellar uchun:</b> «2D Wireless Barcode Scanner Manual V3.0» qo'llanmasi bilan keladigan simsiz 2D skanerlar (Bluetooth + 2.4G USB adapter + USB kabel). Belgisi: sozlash kodlari %%SpecCode93, %%SpecCodeAA kabi yozilgan.</p>
<p><b>Qanday sozlanadi:</b> PDF qo'llanmadagi kerakli kodni skanerlang — u darhol qo'llanadi. USB kabel ulangan bo'lsa, skaner simli rejimda, kabelsiz — simsiz ishlaydi.</p>
<ul>
<li><b>Zavod sozlamalariga qaytarish (4-bet):</b> «Factory Default» %%SpecCode93 — klaviatura (HID) rejimiga qaytaradi.</li>
<li><b>2.4G adapter bilan juftlash (12-bet):</b> «2.4G Receiver Mode» %%SpecCodeA8, so'ng «Pairing Setting» %%SpecCode99 ni skanerlang (yashil chiroq miltillaydi), keyin adapterni kompyuterga ulang. Signal va doimiy ko'k-yashil chiroq — juftlash bajarildi. Kutish vaqti taxminan 1 daqiqa.</li>
<li><b>Bluetooth orqali telefon, planshet yoki kompyuterga (6-bet):</b> «Bluetooth HID» %%SpecCodeAA, so'ng «Pairing Setting» %%SpecCode99 ni skanerlang (ko'k va yashil miltillaydi). Qurilmaning Bluetooth ro'yxatidan «Barcode Scanner HID» ni tanlang. Signal va doimiy chiroq — ulandi.</li>
<li><b>Boshqa Bluetooth rejimlari (7-bet):</b> BLE %%SpecCodeAC («Barcode Scanner BLE»); o'zi ulanadigan ilovalar uchun SPP %%SpecCodeAB («Barcode Scanner SPP»).</li>
<li><b>iPhone / iPad'da ekran klaviaturasi yo'qoldi (9-bet):</b> uni ko'rsatish yoki yashirish uchun skanerlash tugmasini ikki marta bosing; funksiya yoq. %%SpecCode7B / o'ch. %%SpecCode7A.</li>
<li><b>Koddan keyin Enter (29-bet):</b> Enter %%SpecCode9C, Line Feed %%SpecCode9D, Enter+LF %%SpecCode9E, TAB %%SpecCodeA2, hech narsa %%SpecCode9F.</li>
<li><b>Klaviatura tili (19–25-bet):</b> America %%SpecCode40 (standart), Russian %%SpecCode4C, Turkey Q %%SpecCode4F, International Universal Keyboard %%SpecCode46.</li>
<li><b>Rejimlar (10, 14-bet):</b> Immediate %%SpecCode10 (standart; uchta qisqa signal = yuborilmadi, ma'lumot yo'qoldi); Offline Inventory %%SpecCode11 (kodlar skaner xotirasida saqlanadi); Mixed %%SpecCode12 (faqat 2.4G: aloqa zonasida yuboradi, tashqarida saqlaydi).</li>
<li><b>Saqlangan ma'lumot (11-bet):</b> yuklash %%SpecCode16, soni %%SpecCode17, hammasini o'chirish %%SpecCode18 — o'chirilgani tiklanmaydi.</li>
<li><b>Belgilar yo'qolsa (11-bet):</b> uzatish tezligini pasaytiring — Medium %%SpecCodeB1, Low %%SpecCodeB2.</li>
<li><b>Virtual COM port rejimi (13-bet):</b> %%SpecCodeAE (drayver kerak; 9600, 8, N, 1).</li>
<li><b>Uyquga o'tish vaqti (17-bet):</b> 30 s %%SpecCode30, 2 daq. %%SpecCode32 (standart), 10 daq. %%SpecCode34, 30 daq. %%SpecCode35, hech qachon %%SpecCode36.</li>
<li><b>Tugma (16-bet):</b> 10 soniya bosib turish — o'chirish (%%SpecCodeBA1500, standart) yoki Bluetooth HID qidiruvi (%%SpecCodeBA1501).</li>
<li><b>Ovoz va tebranish (27–28-bet):</b> baland %%SpecCode97 (standart), o'rta %%SpecCode96, past %%SpecCode95, ovozsiz %%SpecCode94; tebranish yoq. %%SpecCode77 / o'ch. %%SpecCode76.</li>
<li><b>Batareya va versiya (5-bet):</b> zaryad %%SpecCode15 (aniqligi taxminan 10%), proshivka versiyasi %%SpecCode39.</li>
<li><b>Prefiks / suffiks, GS (31–32-bet):</b> «Set Prefix» %%SpecCode9A yoki «Set Suffix» %%SpecCode9B, so'ng qo'llanma oxiridagi jadvaldan belgilar (32 tagacha). GS belgisini almashtirish: %%SpecCodeEF, so'ng belgi; o'ch. %%SpecCodeEE.</li>
</ul>
<p>Sozlash shtrix-kodlari ilova qilingan PDF qo'llanmada: ko'rsatilgan betni oching va kodni ekrandan yoki chop etilgan varaqdan skanerlang.</p>
HTML,
                ],
            ],
        ];
    }
}
