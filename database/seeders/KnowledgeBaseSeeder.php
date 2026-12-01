<?php

namespace Database\Seeders;

use App\Models\KnowledgeArticle;
use Illuminate\Database\Seeder;

/**
 * Support articles for the site (/support/{slug}) and the Telegram bot (uz/ru/en).
 *
 * Scanner behaviour is taken from the three manufacturer manuals in
 * database/seeders/media/manuals/ and nothing else:
 *   - "H1X User Manual"                               → "H1X series"   (wired; codes like RBBBBBA / 722931)
 *   - "2D Barcode Scanner User's Manual V3.6"         → "wired 2D V3.6" (codes like $>:S010186.<$)
 *   - "2D Wireless Barcode Scanner Manual V3.0"       → "wireless 2D"   (codes like %%SpecCode93)
 * Page numbers are the ones printed on the manual pages. Where the manuals differ, the
 * article says which series a step applies to; where a manual is silent, the article says so.
 *
 * The setting barcodes themselves are published by ScannerSetupKnowledgeSeeder (one setup
 * guide per manual, with barcode images and the PDF) — articles here only name the code
 * and the page, they never describe a barcode.
 *
 * Re-running this seeder REPLACES the title, keywords and answer of these articles with the
 * text below (that is how a corrected text reaches an existing database), so hand edits made
 * to them in the admin panel are lost. Articles with other slugs are never touched.
 */
class KnowledgeBaseSeeder extends Seeder
{
    public function run(): void
    {
        $created = 0;
        $updated = 0;

        foreach ($this->articles() as $i => [$slug, $title, $keywords, $answer]) {
            $article = KnowledgeArticle::firstOrNew(['slug' => $slug]);

            // The chatbot fact sheet follows the text unless staff wrote their own.
            $promptIsGenerated = ! $article->exists || trim((string) $article->ai_prompt) === '' || $article->ai_prompt === $article->defaultAiPrompt();

            $article->setTranslations('title', $title);
            $article->setTranslations('keywords', $keywords);
            $article->setTranslations('answer', array_map(fn (string $html) => trim(preg_replace('/>\s+</', '><', $html)), $answer));
            if (! $article->exists) {
                $article->is_active = true;
                $article->sort_order = $i;
            }

            $isNew = ! $article->exists;
            $changed = $article->isDirty();
            $article->save();

            if ($promptIsGenerated) {
                $article->fillAiPrompt(overwrite: true);
            }

            $created += (int) $isNew;
            $updated += (int) (! $isNew && $changed);
        }

        cache()->forget(\App\Services\BotBrain::CONTEXT_KEY);
        $this->command?->info("Knowledge base: {$created} article(s) created, {$updated} updated to the current text.");
    }

    private function articles(): array
    {
        // Closing line: where the reader finds the setting barcodes.
        $n = [
            'en' => '<p>The setting barcodes are in the setup guide for your series in this Support section and in the PDF manual, on the pages given above.</p>',
            'ru' => '<p>Сами настроечные штрих-коды — в руководстве по настройке вашей серии в этом разделе поддержки и в PDF-руководстве, на указанных выше страницах.</p>',
            'uz' => "<p>Sozlash shtrix-kodlarining o'zi — shu Yordam bo'limidagi seriyangizga mos sozlash qo'llanmasida va PDF qo'llanmada, yuqorida ko'rsatilgan betlarda.</p>",
        ];

        return [
            // ───────────────────────── Which manual / how setting codes work ─────────────────────────
            [
                'how-to-use-setting-codes',
                [
                    'uz' => "Skanerimga qaysi qo'llanma mos keladi va sozlash kodlari qanday skanerlanadi",
                    'ru' => 'Какое руководство подходит к моему сканеру и как сканировать настроечные коды',
                    'en' => 'Which manual fits my scanner and how to scan setting codes',
                ],
                [
                    'uz' => "sozlash kodi, sozlash, qo'llanma, instruksiya, qaysi qo'llanma, enter setup, exit setup, programming mode, h1x, v3.6, simsiz, speccode, rbbbbba, qanday sozlanadi",
                    'ru' => 'настроечный код, настройка, руководство, инструкция, какая инструкция, enter setup, exit setup, programming mode, h1x, v3.6, беспроводной, speccode, rbbbbba, как настроить',
                    'en' => 'setting code, setup, configuration barcode, manual, which manual, enter setup, exit setup, programming mode, h1x, v3.6, wireless, speccode, rbbbbba, how to configure',
                ],
                [
                    'en' => <<<'HTML'
<p>HENEX scanners are configured by scanning setting barcodes from the user manual. There are three manuals. They differ in how the setting codes are labelled and in how a code is applied.</p>
<ul>
<li><b>H1X series</b> (wired: USB keyboard, USB COM, USB POS, RS-232/TTL). Codes are labelled like RBBBBBA or 722931. Scan one code and it applies at once. Factory defaults are marked with * in the manual (p. 10). Only prefix/suffix and data-format editing need the “Enter/Exit Programming Mode” code before and after (p. 106).</li>
<li><b>Wired 2D, manual V3.6</b> (USB HID, USB virtual COM, RS-232). Codes are labelled like $&gt;:S010186.&lt;$. Scan “Enter setup”, then the setting code or codes, then “Exit setup” (p. 28). Setup mode also ends when you scan an ordinary barcode or restart the scanner. To enter a value (a time, a prefix, a length): “Enter setup” → the “Set …” code → hexadecimal digits from the “Data code” appendix (p. 156) → “Save” (p. 158) → “Exit setup”.</li>
<li><b>Wireless 2D, manual V3.0</b> (Bluetooth, 2.4G USB dongle, USB cable). Codes are labelled like %%SpecCode93. Scan one code and it applies at once.</li>
</ul>
<p>Use the codes from the manual that matches your scanner. Each of the three series has its own setup guide in this Support section, with the most used setting barcodes and the full PDF manual.</p>
HTML,
                    'ru' => <<<'HTML'
<p>Сканеры HENEX настраиваются сканированием настроечных штрих-кодов из руководства пользователя. Руководств три. Они отличаются тем, как подписаны коды и как код применяется.</p>
<ul>
<li><b>Серия H1X</b> (проводные: USB-клавиатура, USB COM, USB POS, RS-232/TTL). Коды подписаны как RBBBBBA или 722931. Отсканируйте один код — он применяется сразу. Заводские значения отмечены в руководстве звёздочкой * (стр. 10). Только для префикса/суффикса и формата данных нужен код «Enter/Exit Programming Mode» до и после (стр. 106).</li>
<li><b>Проводной 2D, руководство V3.6</b> (USB HID, виртуальный USB COM, RS-232). Коды подписаны как $&gt;:S010186.&lt;$. Отсканируйте «Enter setup», затем нужный код или коды, затем «Exit setup» (стр. 28). Режим настройки также завершается, если отсканировать обычный штрих-код или перезапустить сканер. Чтобы ввести значение (время, префикс, длину): «Enter setup» → код «Set …» → шестнадцатеричные цифры из приложения «Data code» (стр. 156) → «Save» (стр. 158) → «Exit setup».</li>
<li><b>Беспроводной 2D, руководство V3.0</b> (Bluetooth, USB-адаптер 2.4G, кабель USB). Коды подписаны как %%SpecCode93. Отсканируйте один код — он применяется сразу.</li>
</ul>
<p>Используйте коды из того руководства, которое соответствует вашему сканеру. Для каждой из трёх серий в этом разделе поддержки есть своё руководство по настройке с самыми нужными настроечными кодами и полным PDF.</p>
HTML,
                    'uz' => <<<'HTML'
<p>HENEX skanerlari foydalanuvchi qo'llanmasidagi sozlash shtrix-kodlarini skanerlash orqali sozlanadi. Qo'llanmalar uchta. Ular kodlarning yozilishi va kodning qanday qo'llanishi bilan farq qiladi.</p>
<ul>
<li><b>H1X seriyasi</b> (simli: USB klaviatura, USB COM, USB POS, RS-232/TTL). Kodlar RBBBBBA yoki 722931 ko'rinishida yozilgan. Bitta kodni skanerlang — u darhol qo'llanadi. Zavod qiymatlari qo'llanmada * bilan belgilangan (10-bet). Faqat prefiks/suffiks va ma'lumot formati uchun oldin va keyin «Enter/Exit Programming Mode» kodi kerak (106-bet).</li>
<li><b>Simli 2D, V3.6 qo'llanmasi</b> (USB HID, virtual USB COM, RS-232). Kodlar $&gt;:S010186.&lt;$ ko'rinishida yozilgan. «Enter setup» ni, so'ng kerakli kod yoki kodlarni, so'ng «Exit setup» ni skanerlang (28-bet). Oddiy shtrix-kod skanerlansa yoki skaner qayta ishga tushirilsa ham sozlash rejimi tugaydi. Qiymat kiritish uchun (vaqt, prefiks, uzunlik): «Enter setup» → «Set …» kodi → «Data code» ilovasidagi o'n oltilik raqamlar (156-bet) → «Save» (158-bet) → «Exit setup».</li>
<li><b>Simsiz 2D, V3.0 qo'llanmasi</b> (Bluetooth, 2.4G USB adapter, USB kabel). Kodlar %%SpecCode93 ko'rinishida yozilgan. Bitta kodni skanerlang — u darhol qo'llanadi.</li>
</ul>
<p>Skaneringizga mos qo'llanmadagi kodlardan foydalaning. Uchala seriyaning har biri uchun shu Yordam bo'limida alohida sozlash qo'llanmasi bor: eng ko'p ishlatiladigan sozlash kodlari va to'liq PDF bilan.</p>
HTML,
                ],
            ],

            // ───────────────────────────────── Enter / Tab after a scan ─────────────────────────────────
            [
                'add-enter-suffix',
                [
                    'uz' => "Skanerlangandan keyin Enter yoki Tab qo'shish (yoki olib tashlash)",
                    'ru' => 'Как добавить (или убрать) Enter или Tab после сканирования',
                    'en' => 'How to add (or remove) Enter or Tab after each scan',
                ],
                [
                    'uz' => "enter, tab, suffiks, terminator, yangi qator, cr, lf, keyingi qatorga o'tmaydi, keyingi maydon, enter kerak emas, enterni o'chirish",
                    'ru' => 'enter, энтер, tab, таб, суффикс, терминатор, перевод строки, cr, lf, не переходит на следующую строку, следующее поле, убрать enter',
                    'en' => 'enter, tab, suffix, terminator, carriage return, cr, lf, line feed, new line, next field, remove enter, no enter',
                ],
                [
                    'en' => <<<'HTML'
<p>What the scanner sends after the barcode data (Enter, line feed, Tab or nothing) is set by the terminator, also called the end suffix.</p>
<ul>
<li><b>H1X series (p. 42):</b> a carriage return (Enter) is added by default. “Add carriage return” 388531 / “Cancel carriage return” 388530. “Add line feed” 388431 / “Cancel line feed” 388430 (line feed is off by default). The manual has no ready Tab code: set Tab as a suffix character with decimal ASCII value 009 — see the article “Prefix, suffix and trimming data”.</li>
<li><b>Wired 2D, manual V3.6 (p. 53–54):</b> by default the end suffix is on and set to 0x0D, Enter (p. 141). Scan “Enter setup”, then one quick code — “Set suffix 0x0D” (Enter), “Set suffix 0x0D,0x0A” (Enter + line feed) or “Set suffix 0x09” (Tab) — then “Exit setup”. These quick codes also allow the suffix to be sent. To send nothing after the data: “Disable suffix”. Your own end suffix can be up to 5 characters.</li>
<li><b>Wireless 2D (p. 29):</b> scan one code: “Enter”, “Line Feed”, “Enter+LF”, “TAB” or “No Terminator”.</li>
</ul>
<p>Check the result in Notepad: scan any barcode and see where the cursor stops.</p>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Что сканер отправляет после данных штрих-кода (Enter, перевод строки, Tab или ничего), задаётся терминатором — завершающим суффиксом.</p>
<ul>
<li><b>Серия H1X (стр. 42):</b> возврат каретки (Enter) добавляется по умолчанию. «Add carriage return» 388531 / «Cancel carriage return» 388530. «Add line feed» 388431 / «Cancel line feed» 388430 (перевод строки по умолчанию выключен). Готового кода Tab в руководстве нет: задайте Tab как символ суффикса с десятичным ASCII-кодом 009 — см. статью «Префикс, суффикс и обрезка данных».</li>
<li><b>Проводной 2D, руководство V3.6 (стр. 53–54):</b> по умолчанию завершающий суффикс включён и равен 0x0D, Enter (стр. 141). Отсканируйте «Enter setup», затем один быстрый код — «Set suffix 0x0D» (Enter), «Set suffix 0x0D,0x0A» (Enter + перевод строки) или «Set suffix 0x09» (Tab) — затем «Exit setup». Эти быстрые коды заодно разрешают отправку суффикса. Чтобы после данных ничего не отправлялось: «Disable suffix». Свой завершающий суффикс — до 5 символов.</li>
<li><b>Беспроводной 2D (стр. 29):</b> отсканируйте один код: «Enter», «Line Feed», «Enter+LF», «TAB» или «No Terminator».</li>
</ul>
<p>Проверьте результат в Блокноте: отсканируйте любой штрих-код и посмотрите, где остановился курсор.</p>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Skaner shtrix-kod ma'lumotidan keyin nimani yuborishi (Enter, yangi qator, Tab yoki hech narsa) terminator — yakunlovchi suffiks bilan belgilanadi.</p>
<ul>
<li><b>H1X seriyasi (42-bet):</b> karetka qaytarish (Enter) standart holatda qo'shiladi. «Add carriage return» 388531 / «Cancel carriage return» 388530. «Add line feed» 388431 / «Cancel line feed» 388430 (yangi qator standart holatda o'chiq). Qo'llanmada tayyor Tab kodi yo'q: Tab ni o'nlik ASCII qiymati 009 bo'lgan suffiks belgisi sifatida o'rnating — «Prefiks, suffiks va ma'lumotni qirqish» maqolasiga qarang.</li>
<li><b>Simli 2D, V3.6 qo'llanmasi (53–54-bet):</b> standart holatda yakunlovchi suffiks yoqilgan va 0x0D, ya'ni Enter (141-bet). «Enter setup» ni, so'ng bitta tezkor kodni — «Set suffix 0x0D» (Enter), «Set suffix 0x0D,0x0A» (Enter + yangi qator) yoki «Set suffix 0x09» (Tab) — so'ng «Exit setup» ni skanerlang. Bu tezkor kodlar suffiksni yuborishga ham ruxsat beradi. Ma'lumotdan keyin hech narsa yuborilmasligi uchun: «Disable suffix». O'z yakunlovchi suffiksingiz 5 tagacha belgi bo'lishi mumkin.</li>
<li><b>Simsiz 2D (29-bet):</b> bitta kodni skanerlang: «Enter», «Line Feed», «Enter+LF», «TAB» yoki «No Terminator».</li>
</ul>
<p>Natijani Bloknotda tekshiring: istalgan shtrix-kodni skanerlang va kursor qayerda to'xtaganini ko'ring.</p>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────── Wrong characters / keyboard language ───────────────────────────
            [
                'wrong-characters-keyboard-layout',
                [
                    'uz' => "Skaner noto'g'ri belgilar yozadi (kirill harflar, belgilar almashgan, katta-kichik harflar)",
                    'ru' => 'Сканер вводит неправильные символы (русские буквы, перепутанные знаки, регистр букв)',
                    'en' => 'Scanner types wrong characters (Cyrillic letters, swapped symbols, wrong letter case)',
                ],
                [
                    'uz' => "noto'g'ri belgilar, kirill, ruscha harflar, klaviatura tili, raskladka, kod buzilgan, katta harf, kichik harf, caps lock, alt num, turk klaviatura, belgilar almashgan",
                    'ru' => 'неправильные символы, русские буквы, кракозябры, раскладка, язык клавиатуры, код искажён, заглавные, строчные, регистр, caps lock, alt num, турецкая клавиатура, не те символы',
                    'en' => 'wrong characters, cyrillic, russian letters, keyboard layout, keyboard language, garbled code, upper case, lower case, caps lock, alt numpad, turkish keyboard, swapped symbols',
                ],
                [
                    'en' => <<<'HTML'
<p>In USB keyboard mode and in Bluetooth HID mode the scanner sends key presses, so the result depends on the keyboard language. In all three manuals the scanner’s default keyboard language is US English. If the computer or phone uses another input language, letters and symbols come out wrong.</p>
<ol>
<li>Make the two sides match: either switch the input language of the computer or phone to English (US), or set the scanner to the keyboard language used on the computer.</li>
<li><b>H1X series (p. 50–53):</b> “America” 6252A6 (default), “Russian language (Russia)” 6252A24, “Turkey” and others.</li>
<li><b>Wired 2D, manual V3.6 (p. 17–20):</b> “Enter setup” → “U.S.A (English)” (default), “Russia”, “Turkey_Q”, “Turkey_F” or another country → “Exit setup”.</li>
<li><b>Wireless 2D (p. 19–25):</b> “America” (default), “Russian”, “Turkey Q”, “Turkey F”, “International Universal Keyboard” and others.</li>
<li><b>Output as ALT + numeric keypad codes</b> instead of ordinary key presses. H1X: “Enable ALT+Numeric Keypad Transmission” for standard characters 626231, off 626230 (p. 118). V3.6: “Virtual keyboard input mode ALT+NUM”; back with “Standard keyboard input mode” (p. 25). The wireless manual has no such code.</li>
<li><b>Upper and lower case come out wrong.</b> H1X (p. 46): “All uppercase” 624242, “All lowercase” 624241, “Restore default” 624240; “Keyboard Mode Caps Lock Lock — Enable” 5B8431 makes the output independent of the Caps Lock key (off by default, 5B8430). V3.6 (p. 26): “No Case Conversion”, “Convert All to Upper Case”, “Convert All to Lower Case”, “Letter case interchange”. Wireless (p. 26): “Upper case”, “Lower case”, “Upper&amp;lower case conversion” and its OFF code.</li>
<li><b>V3.6, digits:</b> with “Analog numeric keypad” the scanner checks Num Lock before sending and switches it on if needed (p. 25).</li>
</ol>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>В режиме USB-клавиатуры и в режиме Bluetooth HID сканер отправляет нажатия клавиш, поэтому результат зависит от языка клавиатуры. Во всех трёх руководствах язык клавиатуры сканера по умолчанию — английский (США). Если на компьютере или телефоне включён другой язык ввода, буквы и знаки приходят неверно.</p>
<ol>
<li>Сделайте язык одинаковым с обеих сторон: либо переключите язык ввода компьютера или телефона на английский (США), либо задайте в сканере тот язык клавиатуры, который используется на компьютере.</li>
<li><b>Серия H1X (стр. 50–53):</b> «America» 6252A6 (по умолчанию), «Russian language (Russia)» 6252A24, «Turkey» и другие.</li>
<li><b>Проводной 2D, руководство V3.6 (стр. 17–20):</b> «Enter setup» → «U.S.A (English)» (по умолчанию), «Russia», «Turkey_Q», «Turkey_F» или другая страна → «Exit setup».</li>
<li><b>Беспроводной 2D (стр. 19–25):</b> «America» (по умолчанию), «Russian», «Turkey Q», «Turkey F», «International Universal Keyboard» и другие.</li>
<li><b>Вывод кодами ALT + цифровая клавиатура</b> вместо обычных нажатий. H1X: «Enable ALT+Numeric Keypad Transmission» для стандартных символов 626231, выключить 626230 (стр. 118). V3.6: «Virtual keyboard input mode ALT+NUM»; обратно — «Standard keyboard input mode» (стр. 25). В руководстве беспроводного сканера такого кода нет.</li>
<li><b>Неверный регистр букв.</b> H1X (стр. 46): «All uppercase» 624242, «All lowercase» 624241, «Restore default» 624240; «Keyboard Mode Caps Lock Lock — Enable» 5B8431 делает вывод независимым от клавиши Caps Lock (по умолчанию выключено, 5B8430). V3.6 (стр. 26): «No Case Conversion», «Convert All to Upper Case», «Convert All to Lower Case», «Letter case interchange». Беспроводной (стр. 26): «Upper case», «Lower case», «Upper&amp;lower case conversion» и код его отключения.</li>
<li><b>V3.6, цифры:</b> с настройкой «Analog numeric keypad» сканер перед отправкой проверяет Num Lock и при необходимости включает его (стр. 25).</li>
</ol>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>USB klaviatura rejimida va Bluetooth HID rejimida skaner tugma bosishlarini yuboradi, shuning uchun natija klaviatura tiliga bog'liq. Uchala qo'llanmada ham skanerning standart klaviatura tili — ingliz (AQSH). Kompyuter yoki telefonda boshqa kiritish tili yoqilgan bo'lsa, harf va belgilar noto'g'ri chiqadi.</p>
<ol>
<li>Ikki tomonda tilni bir xil qiling: kompyuter yoki telefonning kiritish tilini ingliz (AQSH) tiliga o'tkazing yoki skanerda kompyuterda ishlatiladigan klaviatura tilini o'rnating.</li>
<li><b>H1X seriyasi (50–53-bet):</b> «America» 6252A6 (standart), «Russian language (Russia)» 6252A24, «Turkey» va boshqalar.</li>
<li><b>Simli 2D, V3.6 qo'llanmasi (17–20-bet):</b> «Enter setup» → «U.S.A (English)» (standart), «Russia», «Turkey_Q», «Turkey_F» yoki boshqa mamlakat → «Exit setup».</li>
<li><b>Simsiz 2D (19–25-bet):</b> «America» (standart), «Russian», «Turkey Q», «Turkey F», «International Universal Keyboard» va boshqalar.</li>
<li><b>Oddiy tugma bosishlari o'rniga ALT + raqamli klaviatura kodlari bilan chiqarish.</b> H1X: standart belgilar uchun «Enable ALT+Numeric Keypad Transmission» 626231, o'chirish 626230 (118-bet). V3.6: «Virtual keyboard input mode ALT+NUM»; qaytarish — «Standard keyboard input mode» (25-bet). Simsiz skaner qo'llanmasida bunday kod yo'q.</li>
<li><b>Katta va kichik harflar noto'g'ri chiqadi.</b> H1X (46-bet): «All uppercase» 624242, «All lowercase» 624241, «Restore default» 624240; «Keyboard Mode Caps Lock Lock — Enable» 5B8431 chiqishni Caps Lock tugmasiga bog'liq bo'lmaydigan qiladi (standart holatda o'chiq, 5B8430). V3.6 (26-bet): «No Case Conversion», «Convert All to Upper Case», «Convert All to Lower Case», «Letter case interchange». Simsiz (26-bet): «Upper case», «Lower case», «Upper&amp;lower case conversion» va uni o'chirish kodi.</li>
<li><b>V3.6, raqamlar:</b> «Analog numeric keypad» sozlamasi bilan skaner yuborishdan oldin Num Lock ni tekshiradi va kerak bo'lsa yoqadi (25-bet).</li>
</ol>
HTML . $n['uz'],
                ],
            ],

            // ───────────────────────────────────────── Bluetooth ─────────────────────────────────────────
            [
                'connect-bluetooth',
                [
                    'uz' => "Simsiz skanerni Bluetooth orqali ulash (telefon, planshet, kompyuter)",
                    'ru' => 'Подключение беспроводного сканера по Bluetooth (телефон, планшет, ПК)',
                    'en' => 'Connecting a wireless scanner via Bluetooth (phone, tablet, PC)',
                ],
                [
                    'uz' => "bluetooth, bt, ulash, juftlash, telefon, planshet, android, iphone, ipad, hid, ble, spp, barcode scanner hid, bluetooth nomi, ekran klaviaturasi yo'qoldi",
                    'ru' => 'bluetooth, блютуз, bt, подключить, сопряжение, телефон, планшет, android, iphone, ipad, hid, ble, spp, barcode scanner hid, имя bluetooth, пропала экранная клавиатура',
                    'en' => 'bluetooth, bt, pair, pairing, connect, phone, tablet, android, iphone, ipad, hid, ble, spp, barcode scanner hid, bluetooth name, on-screen keyboard disappeared',
                ],
                [
                    'en' => <<<'HTML'
<p>Applies to wireless 2D scanners (manual V3.0). The H1X and V3.6 manuals describe wired connections only.</p>
<p>Before you start, unplug the USB cable from the computer: when the cable is connected and recognised, the scanner works in wired mode (p. 3).</p>
<ol>
<li>Scan “Bluetooth HID” (p. 6), then “Pairing Setting” (p. 7). The blue and green lights flash — the search has started.</li>
<li>On the phone, tablet or computer switch Bluetooth on, search for devices and choose “Barcode Scanner HID”.</li>
<li>A beep and a light that stays on mean the pairing succeeded. The whole pairing takes about 1 minute; if time runs out, the scanner leaves pairing mode by itself — start again from step 1.</li>
</ol>
<ul>
<li><b>Pairing with the button:</b> scan “Hold to Search for Bluetooth HID” once (p. 16); after that, holding the button for 10 seconds starts the Bluetooth search. By default a 10-second hold switches the scanner off (“Hold to Power Off”).</li>
<li><b>Bluetooth BLE (p. 7):</b> scan “Bluetooth BLE” (blue and green flash alternately) and choose “Barcode Scanner BLE” on the device.</li>
<li><b>Bluetooth SPP (p. 7–8):</b> scan “Bluetooth SPP” (blue flashes), then search and select “Barcode Scanner SPP” inside the app that works with the scanner. A beep and a steady blue light mean it is connected.</li>
<li><b>iPhone / iPad on-screen keyboard (p. 9):</b> when Bluetooth HID is connected and the keyboard language is English, double-click the scanner button to show or hide the keyboard. This function is for iOS only; it is on by default and is switched with “Turn On / Turn Off Keyboard Double-click Function”.</li>
<li><b>Bluetooth name (p. 8–9):</b> make your own barcode with the new name followed by the protocol type, for example “Scanner HID” (the protocol part cannot be changed; at most 16 bytes are used). Scan “Set Bluetooth Name”, then your barcode. The “Read Bluetooth name” code is on p. 9.</li>
</ul>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Относится к беспроводным 2D-сканерам (руководство V3.0). В руководствах H1X и V3.6 описаны только проводные подключения.</p>
<p>Перед началом отключите кабель USB от компьютера: когда кабель подключён и распознан, сканер работает в проводном режиме (стр. 3).</p>
<ol>
<li>Отсканируйте «Bluetooth HID» (стр. 6), затем «Pairing Setting» (стр. 7). Мигают синий и зелёный индикаторы — поиск начался.</li>
<li>На телефоне, планшете или компьютере включите Bluetooth, выполните поиск и выберите «Barcode Scanner HID».</li>
<li>Звуковой сигнал и постоянно горящий индикатор означают, что сопряжение выполнено. Всё сопряжение занимает около 1 минуты; если время вышло, сканер сам выходит из режима сопряжения — начните с шага 1.</li>
</ol>
<ul>
<li><b>Сопряжение кнопкой:</b> один раз отсканируйте «Hold to Search for Bluetooth HID» (стр. 16); после этого удержание кнопки 10 секунд запускает поиск Bluetooth. По умолчанию удержание 10 секунд выключает сканер («Hold to Power Off»).</li>
<li><b>Bluetooth BLE (стр. 7):</b> отсканируйте «Bluetooth BLE» (синий и зелёный мигают поочерёдно) и выберите на устройстве «Barcode Scanner BLE».</li>
<li><b>Bluetooth SPP (стр. 7–8):</b> отсканируйте «Bluetooth SPP» (мигает синий), затем найдите и выберите «Barcode Scanner SPP» внутри приложения, которое работает со сканером. Сигнал и постоянный синий свет — подключено.</li>
<li><b>Экранная клавиатура iPhone / iPad (стр. 9):</b> когда Bluetooth HID подключён и язык клавиатуры английский, дважды нажмите кнопку сканера, чтобы показать или скрыть клавиатуру. Функция только для iOS; по умолчанию включена, переключается кодами «Turn On / Turn Off Keyboard Double-click Function».</li>
<li><b>Имя Bluetooth (стр. 8–9):</b> создайте свой штрих-код с новым именем и типом протокола после него, например «Scanner HID» (тип протокола изменить нельзя; используется не более 16 байт). Отсканируйте «Set Bluetooth Name», затем свой штрих-код. Код «Read Bluetooth name» — на стр. 9.</li>
</ul>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Simsiz 2D skanerlarga tegishli (V3.0 qo'llanmasi). H1X va V3.6 qo'llanmalarida faqat simli ulanishlar yozilgan.</p>
<p>Boshlashdan oldin USB kabelni kompyuterdan uzing: kabel ulangan va tanilgan bo'lsa, skaner simli rejimda ishlaydi (3-bet).</p>
<ol>
<li>«Bluetooth HID» ni (6-bet), so'ng «Pairing Setting» ni (7-bet) skanerlang. Ko'k va yashil chiroqlar miltillaydi — qidiruv boshlandi.</li>
<li>Telefon, planshet yoki kompyuterda Bluetooth ni yoqing, qurilmalarni qidiring va «Barcode Scanner HID» ni tanlang.</li>
<li>Signal va doimiy yonib turgan chiroq juftlash bajarilganini bildiradi. Juftlash taxminan 1 daqiqa davom etadi; vaqt tugasa, skaner juftlash rejimidan o'zi chiqadi — 1-qadamdan qayta boshlang.</li>
</ol>
<ul>
<li><b>Tugma bilan juftlash:</b> «Hold to Search for Bluetooth HID» ni bir marta skanerlang (16-bet); shundan keyin tugmani 10 soniya bosib turish Bluetooth qidiruvini boshlaydi. Standart holatda 10 soniya bosib turish skanerni o'chiradi («Hold to Power Off»).</li>
<li><b>Bluetooth BLE (7-bet):</b> «Bluetooth BLE» ni skanerlang (ko'k va yashil navbat bilan miltillaydi) va qurilmada «Barcode Scanner BLE» ni tanlang.</li>
<li><b>Bluetooth SPP (7–8-bet):</b> «Bluetooth SPP» ni skanerlang (ko'k miltillaydi), so'ng skaner bilan ishlaydigan ilova ichida «Barcode Scanner SPP» ni qidirib tanlang. Signal va doimiy ko'k chiroq — ulandi.</li>
<li><b>iPhone / iPad ekran klaviaturasi (9-bet):</b> Bluetooth HID ulangan va klaviatura tili ingliz bo'lsa, klaviaturani ko'rsatish yoki yashirish uchun skaner tugmasini ikki marta bosing. Funksiya faqat iOS uchun; standart holatda yoqilgan, «Turn On / Turn Off Keyboard Double-click Function» kodlari bilan almashtiriladi.</li>
<li><b>Bluetooth nomi (8–9-bet):</b> yangi nom va undan keyin protokol turi yozilgan o'z shtrix-kodingizni yarating, masalan «Scanner HID» (protokol turini o'zgartirib bo'lmaydi; ko'pi bilan 16 bayt olinadi). «Set Bluetooth Name» ni, so'ng o'z shtrix-kodingizni skanerlang. «Read Bluetooth name» kodi 9-betda.</li>
</ul>
HTML . $n['uz'],
                ],
            ],

            // ──────────────────────────────────────── 2.4G dongle ────────────────────────────────────────
            [
                'connect-24g-dongle',
                [
                    'uz' => "2.4G USB adapter (dongle) bilan juftlash",
                    'ru' => 'Сопряжение с USB-адаптером 2.4G (донглом)',
                    'en' => 'Pairing with the 2.4G USB dongle',
                ],
                [
                    'uz' => "2.4g, dongle, adapter, usb priyomnik, qabul qilgich, simsiz, juftlash, ulanmayapti, pairing setting, receiver mode, virtual com",
                    'ru' => '2.4g, донгл, адаптер, usb приёмник, приемник, радиоканал, беспроводной, сопряжение, не подключается, pairing setting, receiver mode, виртуальный com',
                    'en' => '2.4g, dongle, receiver, usb adapter, wireless, pairing, not connecting, pairing setting, receiver mode, virtual com',
                ],
                [
                    'en' => <<<'HTML'
<p>Applies to wireless 2D scanners (manual V3.0, p. 12–13).</p>
<ol>
<li>Scan “2.4G Receiver Mode”, then “Pairing Setting”. The green light flashes — the scanner is waiting for the dongle.</li>
<li>Plug the USB dongle into the computer.</li>
<li>A beep and blue and green lights that stay on mean the pairing succeeded. The whole pairing takes about 1 minute; if time runs out, the scanner leaves pairing mode by itself — repeat from step 1.</li>
</ol>
<ul>
<li><b>The program needs a COM port:</b> scan “USB Virtual Com” (p. 13). A driver must be installed; the port settings are 9600 baud, 8 data bits, no parity, 1 stop bit.</li>
<li><b>Work modes with the dongle (p. 13–15):</b> “Immediate Mode” (default), “Offline Inventory Mode” and “Mixed Mode” — see the article about inventory mode.</li>
<li><b>Three short beeps and three green flashes after a scan</b> mean the data was not delivered and is lost (Immediate Mode, p. 14). Check that the dongle is plugged in and pair again.</li>
</ul>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Относится к беспроводным 2D-сканерам (руководство V3.0, стр. 12–13).</p>
<ol>
<li>Отсканируйте «2.4G Receiver Mode», затем «Pairing Setting». Мигает зелёный индикатор — сканер ждёт адаптер.</li>
<li>Вставьте USB-адаптер в компьютер.</li>
<li>Звуковой сигнал и постоянно горящие синий и зелёный индикаторы означают, что сопряжение выполнено. Всё сопряжение занимает около 1 минуты; если время вышло, сканер сам выходит из режима сопряжения — повторите с шага 1.</li>
</ol>
<ul>
<li><b>Программе нужен COM-порт:</b> отсканируйте «USB Virtual Com» (стр. 13). Нужно установить драйвер; параметры порта — 9600 бод, 8 бит данных, без чётности, 1 стоп-бит.</li>
<li><b>Режимы работы с адаптером (стр. 13–15):</b> «Immediate Mode» (по умолчанию), «Offline Inventory Mode» и «Mixed Mode» — см. статью о режиме инвентаризации.</li>
<li><b>Три коротких сигнала и три вспышки зелёного после сканирования</b> означают, что данные не доставлены и потеряны (Immediate Mode, стр. 14). Проверьте, что адаптер вставлен, и выполните сопряжение заново.</li>
</ul>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Simsiz 2D skanerlarga tegishli (V3.0 qo'llanmasi, 12–13-bet).</p>
<ol>
<li>«2.4G Receiver Mode» ni, so'ng «Pairing Setting» ni skanerlang. Yashil chiroq miltillaydi — skaner adapterni kutmoqda.</li>
<li>USB adapterni kompyuterga ulang.</li>
<li>Signal va doimiy yonib turgan ko'k va yashil chiroqlar juftlash bajarilganini bildiradi. Juftlash taxminan 1 daqiqa davom etadi; vaqt tugasa, skaner juftlash rejimidan o'zi chiqadi — 1-qadamdan takrorlang.</li>
</ol>
<ul>
<li><b>Dasturga COM port kerak bo'lsa:</b> «USB Virtual Com» ni skanerlang (13-bet). Drayver o'rnatilishi kerak; port sozlamalari — 9600 bod, 8 ma'lumot biti, juftliksiz, 1 stop-bit.</li>
<li><b>Adapter bilan ish rejimlari (13–15-bet):</b> «Immediate Mode» (standart), «Offline Inventory Mode» va «Mixed Mode» — inventarizatsiya rejimi haqidagi maqolaga qarang.</li>
<li><b>Skanerlashdan keyin uchta qisqa signal va yashil chiroqning uch marta miltillashi</b> ma'lumot yetkazilmagani va yo'qolganini bildiradi (Immediate Mode, 14-bet). Adapter ulanganini tekshiring va qaytadan juftlang.</li>
</ul>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────────── Does not connect ───────────────────────────────────
            [
                'scanner-does-not-connect',
                [
                    'uz' => "Skaner ulanmayapti (Bluetooth, 2.4G adapter, USB)",
                    'ru' => 'Сканер не подключается (Bluetooth, адаптер 2.4G, USB)',
                    'en' => 'Scanner does not connect (Bluetooth, 2.4G dongle, USB)',
                ],
                [
                    'uz' => "ulanmayapti, ulanmaydi, bluetooth topilmayapti, ko'rinmayapti, juftlashmayapti, adapter ishlamayapti, aloqa yo'q, uzilib qoladi, usb tanimayapti, com port",
                    'ru' => 'не подключается, не соединяется, не видит bluetooth, не находит, не сопрягается, адаптер не работает, нет связи, отключается, usb не определяется, com порт',
                    'en' => 'not connecting, does not connect, bluetooth not found, not visible, will not pair, dongle not working, no link, disconnects, usb not recognised, com port',
                ],
                [
                    'en' => <<<'HTML'
<p><b>Wireless 2D scanners (manual V3.0)</b></p>
<ol>
<li>Unplug the USB cable from the computer. With the cable connected and recognised the scanner switches to wired mode and does not use Bluetooth or 2.4G (p. 3).</li>
<li>Choose the mode that matches the other side: “2.4G Receiver Mode” for the USB dongle (p. 12), “Bluetooth HID”, “Bluetooth BLE” or “Bluetooth SPP” for Bluetooth (p. 6–8). The name in the Bluetooth list shows the mode: “Barcode Scanner HID”, “Barcode Scanner BLE” or “Barcode Scanner SPP”.</li>
<li>Pairing has a time limit of about 1 minute. If it ran out, scan “Pairing Setting” again and finish within that time.</li>
<li>In SPP mode the scanner is selected inside the app that works with it, not in the phone’s Bluetooth settings (p. 7–8).</li>
<li>After “Factory Default” the transmission mode returns to HID-KBW (p. 4): select the wireless mode and pair again.</li>
<li>The scanner may be asleep or off: by default it sleeps after 2 minutes without use (p. 17), and holding the button for 10 seconds switches it off (p. 16).</li>
<li>Three short beeps after a scan mean the data did not reach the receiver (p. 10).</li>
</ol>
<p><b>Wired scanners (H1X series, wired 2D V3.6)</b></p>
<ol>
<li>The scanner may be set to another interface. USB COM, USB POS and RS-232 do not type into a text field. Return to USB keyboard: H1X — “USB Keyboard” RBB7BBA (p. 18); V3.6 — “Enter setup” → “USB HID-KBW” → “Exit setup” (p. 10).</li>
<li>H1X in USB COM mode needs a driver installed on the computer (p. 18).</li>
<li>RS-232: the port settings of the scanner and of the host must be the same (H1X p. 22, V3.6 p. 13).</li>
<li>If you do not know what was changed, restore factory defaults — see the article about factory reset.</li>
</ol>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p><b>Беспроводные 2D-сканеры (руководство V3.0)</b></p>
<ol>
<li>Отключите кабель USB от компьютера. Когда кабель подключён и распознан, сканер переходит в проводной режим и не использует Bluetooth или 2.4G (стр. 3).</li>
<li>Выберите режим, который соответствует второй стороне: «2.4G Receiver Mode» для USB-адаптера (стр. 12), «Bluetooth HID», «Bluetooth BLE» или «Bluetooth SPP» для Bluetooth (стр. 6–8). Имя в списке Bluetooth показывает режим: «Barcode Scanner HID», «Barcode Scanner BLE» или «Barcode Scanner SPP».</li>
<li>На сопряжение даётся около 1 минуты. Если время вышло, снова отсканируйте «Pairing Setting» и уложитесь в это время.</li>
<li>В режиме SPP сканер выбирают внутри приложения, которое с ним работает, а не в настройках Bluetooth телефона (стр. 7–8).</li>
<li>После «Factory Default» режим передачи возвращается к HID-KBW (стр. 4): выберите беспроводной режим и выполните сопряжение заново.</li>
<li>Сканер может спать или быть выключен: по умолчанию он засыпает через 2 минуты без работы (стр. 17), а удержание кнопки 10 секунд выключает его (стр. 16).</li>
<li>Три коротких сигнала после сканирования означают, что данные не дошли до приёмника (стр. 10).</li>
</ol>
<p><b>Проводные сканеры (серия H1X, проводной 2D V3.6)</b></p>
<ol>
<li>В сканере может быть выбран другой интерфейс. USB COM, USB POS и RS-232 не «печатают» в текстовое поле. Верните USB-клавиатуру: H1X — «USB Keyboard» RBB7BBA (стр. 18); V3.6 — «Enter setup» → «USB HID-KBW» → «Exit setup» (стр. 10).</li>
<li>Для H1X в режиме USB COM на компьютере нужен драйвер (стр. 18).</li>
<li>RS-232: параметры порта сканера и компьютера должны совпадать (H1X стр. 22, V3.6 стр. 13).</li>
<li>Если неизвестно, что было изменено, верните заводские настройки — см. статью о сбросе.</li>
</ol>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p><b>Simsiz 2D skanerlar (V3.0 qo'llanmasi)</b></p>
<ol>
<li>USB kabelni kompyuterdan uzing. Kabel ulangan va tanilgan bo'lsa, skaner simli rejimga o'tadi va Bluetooth yoki 2.4G dan foydalanmaydi (3-bet).</li>
<li>Ikkinchi tomonga mos rejimni tanlang: USB adapter uchun «2.4G Receiver Mode» (12-bet), Bluetooth uchun «Bluetooth HID», «Bluetooth BLE» yoki «Bluetooth SPP» (6–8-bet). Bluetooth ro'yxatidagi nom rejimni ko'rsatadi: «Barcode Scanner HID», «Barcode Scanner BLE» yoki «Barcode Scanner SPP».</li>
<li>Juftlash uchun taxminan 1 daqiqa beriladi. Vaqt tugagan bo'lsa, «Pairing Setting» ni qayta skanerlang va shu vaqt ichida ulgurib oling.</li>
<li>SPP rejimida skaner telefonning Bluetooth sozlamalarida emas, u bilan ishlaydigan ilova ichida tanlanadi (7–8-bet).</li>
<li>«Factory Default» dan keyin uzatish rejimi HID-KBW ga qaytadi (4-bet): simsiz rejimni tanlang va qaytadan juftlang.</li>
<li>Skaner uyquda yoki o'chirilgan bo'lishi mumkin: standart holatda u 2 daqiqa ishlatilmasa uyquga o'tadi (17-bet), tugmani 10 soniya bosib turish esa uni o'chiradi (16-bet).</li>
<li>Skanerlashdan keyin uchta qisqa signal ma'lumot qabul qilgichga yetib bormaganini bildiradi (10-bet).</li>
</ol>
<p><b>Simli skanerlar (H1X seriyasi, simli 2D V3.6)</b></p>
<ol>
<li>Skanerda boshqa interfeys tanlangan bo'lishi mumkin. USB COM, USB POS va RS-232 matn maydoniga yozmaydi. USB klaviaturaga qayting: H1X — «USB Keyboard» RBB7BBA (18-bet); V3.6 — «Enter setup» → «USB HID-KBW» → «Exit setup» (10-bet).</li>
<li>H1X uchun USB COM rejimida kompyuterga drayver o'rnatilishi kerak (18-bet).</li>
<li>RS-232: skaner va kompyuterning port sozlamalari bir xil bo'lishi kerak (H1X 22-bet, V3.6 13-bet).</li>
<li>Nima o'zgartirilgani noma'lum bo'lsa, zavod sozlamalarini tiklang — zavod sozlamalari haqidagi maqolaga qarang.</li>
</ol>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Interface: keyboard / COM / POS / RS-232 ───────────────────────────────
            [
                'usb-hid-vs-com',
                [
                    'uz' => "Ulanish rejimlari: USB klaviatura (HID), virtual COM port, USB POS, RS-232",
                    'ru' => 'Режимы подключения: USB-клавиатура (HID), виртуальный COM-порт, USB POS, RS-232',
                    'en' => 'Connection modes: USB keyboard (HID), virtual COM port, USB POS, RS-232',
                ],
                [
                    'uz' => "usb com, com port, virtual com, hid, hid kbw, usb pos, kassa dasturi, drayver, rs232, ttl, bod tezligi, 9600, rejim, interfeys",
                    'ru' => 'usb com, com порт, виртуальный com, hid, hid kbw, usb pos, кассовая программа, драйвер, rs232, ttl, скорость порта, 9600, режим, интерфейс',
                    'en' => 'usb com, com port, virtual com, vcp, hid, hid kbw, usb pos, pos software, driver, rs232, ttl, baud rate, 9600, mode, interface',
                ],
                [
                    'en' => <<<'HTML'
<ul>
<li><b>USB keyboard (HID-KBW)</b> — the default in all three manuals. The scanner behaves like a keyboard and types the code where the cursor is; no driver is needed (H1X p. 18, V3.6 p. 10).</li>
<li><b>USB virtual COM port</b> — the program receives the code through a serial port. H1X: a driver must be installed on the computer (p. 18, 21). V3.6: the computer needs a program that reads the serial port (p. 12). Wireless 2D: a driver is required; port settings 9600 baud, 8 data bits, no parity, 1 stop bit (p. 13).</li>
<li><b>USB POS (HID POS)</b> — for software that uses the HID POS protocol (H1X p. 21, V3.6 p. 10).</li>
<li><b>RS-232</b> — the port settings of the scanner and of the host must be identical. H1X “RS 232 (TTL 232)”: 9600 baud, 8 data bits, no parity, 1 stop bit by default, DB9 connector (p. 22–25). V3.6 “Rs232”: 9600 baud, no parity, 8 data bits, 1 stop bit by default; the manual marks several other parity, stop-bit, data-bit and flow-control values as not currently supported (p. 13–16).</li>
</ul>
<p><b>How to switch</b></p>
<ul>
<li><b>H1X:</b> “USB Keyboard” RBB7BBA, “USB COM” RBB7BB9, “USB POS” RBB7BB8, “RS 232 (TTL 232)” RBB7BBB.</li>
<li><b>V3.6:</b> “Enter setup” → “USB HID-KBW”, “USB Virtual Com”, “USB HID POS” or “Rs232” → “Exit setup”.</li>
<li><b>Wireless 2D:</b> “USB Virtual Com” (p. 13). “Factory Default” returns the scanner to HID-KBW (p. 4).</li>
</ul>
<p>In keyboard mode the delay between characters can be changed: H1X — 0 to 35 ms, default 0 (p. 19–20); V3.6 — no delay (default), 20 ms, 40 ms or your own value (p. 11).</p>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<ul>
<li><b>USB-клавиатура (HID-KBW)</b> — режим по умолчанию во всех трёх руководствах. Сканер ведёт себя как клавиатура и вводит код туда, где стоит курсор; драйвер не нужен (H1X стр. 18, V3.6 стр. 10).</li>
<li><b>Виртуальный COM-порт USB</b> — программа получает код через последовательный порт. H1X: на компьютере нужно установить драйвер (стр. 18, 21). V3.6: на компьютере нужна программа, которая читает последовательный порт (стр. 12). Беспроводной 2D: нужен драйвер; параметры порта 9600 бод, 8 бит данных, без чётности, 1 стоп-бит (стр. 13).</li>
<li><b>USB POS (HID POS)</b> — для программ, работающих по протоколу HID POS (H1X стр. 21, V3.6 стр. 10).</li>
<li><b>RS-232</b> — параметры порта сканера и компьютера должны полностью совпадать. H1X «RS 232 (TTL 232)»: по умолчанию 9600 бод, 8 бит данных, без чётности, 1 стоп-бит, разъём DB9 (стр. 22–25). V3.6 «Rs232»: по умолчанию 9600 бод, без чётности, 8 бит данных, 1 стоп-бит; ряд других значений чётности, стоп-битов, битов данных и управления потоком в руководстве помечен как пока не поддерживаемый (стр. 13–16).</li>
</ul>
<p><b>Как переключить</b></p>
<ul>
<li><b>H1X:</b> «USB Keyboard» RBB7BBA, «USB COM» RBB7BB9, «USB POS» RBB7BB8, «RS 232 (TTL 232)» RBB7BBB.</li>
<li><b>V3.6:</b> «Enter setup» → «USB HID-KBW», «USB Virtual Com», «USB HID POS» или «Rs232» → «Exit setup».</li>
<li><b>Беспроводной 2D:</b> «USB Virtual Com» (стр. 13). «Factory Default» возвращает сканер в режим HID-KBW (стр. 4).</li>
</ul>
<p>В режиме клавиатуры можно изменить задержку между символами: H1X — от 0 до 35 мс, по умолчанию 0 (стр. 19–20); V3.6 — без задержки (по умолчанию), 20 мс, 40 мс или своё значение (стр. 11).</p>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<ul>
<li><b>USB klaviatura (HID-KBW)</b> — uchala qo'llanmada ham standart rejim. Skaner klaviatura kabi ishlaydi va kodni kursor turgan joyga yozadi; drayver kerak emas (H1X 18-bet, V3.6 10-bet).</li>
<li><b>USB virtual COM port</b> — dastur kodni ketma-ket port orqali oladi. H1X: kompyuterga drayver o'rnatilishi kerak (18, 21-bet). V3.6: kompyuterda ketma-ket portni o'qiydigan dastur kerak (12-bet). Simsiz 2D: drayver kerak; port sozlamalari 9600 bod, 8 ma'lumot biti, juftliksiz, 1 stop-bit (13-bet).</li>
<li><b>USB POS (HID POS)</b> — HID POS protokoli bilan ishlaydigan dasturlar uchun (H1X 21-bet, V3.6 10-bet).</li>
<li><b>RS-232</b> — skaner va kompyuterning port sozlamalari to'liq bir xil bo'lishi kerak. H1X «RS 232 (TTL 232)»: standart holatda 9600 bod, 8 ma'lumot biti, juftliksiz, 1 stop-bit, DB9 ulagich (22–25-bet). V3.6 «Rs232»: standart holatda 9600 bod, juftliksiz, 8 ma'lumot biti, 1 stop-bit; juftlik, stop-bit, ma'lumot biti va oqim boshqaruvining boshqa bir qator qiymatlari qo'llanmada hozircha qo'llab-quvvatlanmaydi deb belgilangan (13–16-bet).</li>
</ul>
<p><b>Qanday almashtiriladi</b></p>
<ul>
<li><b>H1X:</b> «USB Keyboard» RBB7BBA, «USB COM» RBB7BB9, «USB POS» RBB7BB8, «RS 232 (TTL 232)» RBB7BBB.</li>
<li><b>V3.6:</b> «Enter setup» → «USB HID-KBW», «USB Virtual Com», «USB HID POS» yoki «Rs232» → «Exit setup».</li>
<li><b>Simsiz 2D:</b> «USB Virtual Com» (13-bet). «Factory Default» skanerni HID-KBW rejimiga qaytaradi (4-bet).</li>
</ul>
<p>Klaviatura rejimida belgilar orasidagi kechikishni o'zgartirish mumkin: H1X — 0 dan 35 ms gacha, standart 0 (19–20-bet); V3.6 — kechikishsiz (standart), 20 ms, 40 ms yoki o'z qiymatingiz (11-bet).</p>
HTML . $n['uz'],
                ],
            ],

            // ──────────────────────────────────────── Factory reset ────────────────────────────────────────
            [
                'factory-reset',
                [
                    'uz' => "Zavod sozlamalarini tiklash (reset) va o'z sozlamalarini saqlash",
                    'ru' => 'Сброс к заводским настройкам и сохранение своих настроек',
                    'en' => 'Restoring factory defaults (reset) and saving your own defaults',
                ],
                [
                    'uz' => "reset, zavod sozlamalari, tiklash, standart, ishlamay qoldi, sozlama buzildi, factory default, sozlamalarni saqlash, foydalanuvchi sozlamalari, noto'g'ri kod skanerlandi",
                    'ru' => 'сброс, заводские настройки, reset, по умолчанию, перестал работать, сбились настройки, factory default, сохранить настройки, пользовательские настройки, отсканировали не тот код',
                    'en' => 'reset, factory defaults, restore, default settings, stopped working, settings broken, factory default, save settings, user defaults, scanned wrong code',
                ],
                [
                    'en' => <<<'HTML'
<p>If the scanner behaves oddly, or a setting code was scanned by mistake and you do not know which, restore the factory defaults first.</p>
<ul>
<li><b>H1X series (p. 11):</b> scan “Factory Settings (Recall Default)” RBBBBBA. All scanner properties return to the factory state. The manual recommends it when the settings are wrong (for example the scanner cannot read barcodes) or when you have forgotten what was changed.</li>
<li><b>Wired 2D, manual V3.6 (p. 9):</b> “Enter setup” → “Restore All Factory Defaults” → “Exit setup”. The interface returns to USB keyboard (HID-KBW).</li>
<li><b>Wireless 2D (p. 4):</b> scan “Factory Default”. The transmission method returns to HID-KBW and the other parameters to their defaults. The manual does not say whether pairing is kept; if the scanner no longer connects, pair it again.</li>
</ul>
<p>After a reset set your own options again: Enter or Tab after the code, keyboard language, connection mode.</p>
<p><b>Saving your own defaults</b></p>
<ul>
<li><b>H1X (p. 11–12):</b> “Save User Default Settings” RBBB237 stores the current settings; “Restore User Default Configuration” RBBB236 brings them back (the scanner restarts). A factory reset does not delete the saved user defaults.</li>
<li><b>V3.6 (p. 9):</b> “Save Current Setting” and “Restore User Default Setting” (between “Enter setup” and “Exit setup”).</li>
<li><b>Wireless 2D (p. 4):</b> “Save as User's Default Settings” replaces previously saved user defaults. The manual gives no separate code for restoring them.</li>
</ul>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Если сканер ведёт себя странно или по ошибке был отсканирован настроечный код и неизвестно какой, сначала верните заводские настройки.</p>
<ul>
<li><b>Серия H1X (стр. 11):</b> отсканируйте «Factory Settings (Recall Default)» RBBBBBA. Все параметры сканера возвращаются к заводским. Руководство советует делать это, когда настройки неверны (например, сканер не читает штрих-коды) или когда вы забыли, что было изменено.</li>
<li><b>Проводной 2D, руководство V3.6 (стр. 9):</b> «Enter setup» → «Restore All Factory Defaults» → «Exit setup». Интерфейс возвращается к USB-клавиатуре (HID-KBW).</li>
<li><b>Беспроводной 2D (стр. 4):</b> отсканируйте «Factory Default». Способ передачи возвращается к HID-KBW, остальные параметры — к значениям по умолчанию. В руководстве не сказано, сохраняется ли сопряжение; если сканер перестал подключаться, выполните сопряжение заново.</li>
</ul>
<p>После сброса заново задайте свои настройки: Enter или Tab после кода, язык клавиатуры, режим подключения.</p>
<p><b>Сохранение своих настроек по умолчанию</b></p>
<ul>
<li><b>H1X (стр. 11–12):</b> «Save User Default Settings» RBBB237 сохраняет текущие настройки; «Restore User Default Configuration» RBBB236 возвращает их (сканер перезапускается). Заводской сброс не удаляет сохранённые пользовательские настройки.</li>
<li><b>V3.6 (стр. 9):</b> «Save Current Setting» и «Restore User Default Setting» (между «Enter setup» и «Exit setup»).</li>
<li><b>Беспроводной 2D (стр. 4):</b> «Save as User's Default Settings» заменяет ранее сохранённые пользовательские настройки. Отдельного кода для их восстановления в руководстве нет.</li>
</ul>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Skaner g'alati ishlasa yoki xato bilan sozlash kodi skanerlangan bo'lib, qaysi biri ekani noma'lum bo'lsa, avval zavod sozlamalarini tiklang.</p>
<ul>
<li><b>H1X seriyasi (11-bet):</b> «Factory Settings (Recall Default)» RBBBBBA ni skanerlang. Skanerning barcha parametrlari zavod holatiga qaytadi. Qo'llanma buni sozlamalar noto'g'ri bo'lganda (masalan, skaner shtrix-kodlarni o'qimasa) yoki nima o'zgartirilganini unutganingizda tavsiya qiladi.</li>
<li><b>Simli 2D, V3.6 qo'llanmasi (9-bet):</b> «Enter setup» → «Restore All Factory Defaults» → «Exit setup». Interfeys USB klaviaturaga (HID-KBW) qaytadi.</li>
<li><b>Simsiz 2D (4-bet):</b> «Factory Default» ni skanerlang. Uzatish usuli HID-KBW ga, qolgan parametrlar standart qiymatlarga qaytadi. Qo'llanmada juftlash saqlanib qolishi aytilmagan; skaner ulanmay qolsa, qaytadan juftlang.</li>
</ul>
<p>Tiklashdan keyin o'z sozlamalaringizni qayta o'rnating: koddan keyin Enter yoki Tab, klaviatura tili, ulanish rejimi.</p>
<p><b>O'z standart sozlamalaringizni saqlash</b></p>
<ul>
<li><b>H1X (11–12-bet):</b> «Save User Default Settings» RBBB237 joriy sozlamalarni saqlaydi; «Restore User Default Configuration» RBBB236 ularni qaytaradi (skaner qayta ishga tushadi). Zavod sozlamalarini tiklash saqlangan foydalanuvchi sozlamalarini o'chirmaydi.</li>
<li><b>V3.6 (9-bet):</b> «Save Current Setting» va «Restore User Default Setting» («Enter setup» va «Exit setup» orasida).</li>
<li><b>Simsiz 2D (4-bet):</b> «Save as User's Default Settings» avval saqlangan foydalanuvchi sozlamalarini almashtiradi. Ularni tiklash uchun alohida kod qo'llanmada berilmagan.</li>
</ul>
HTML . $n['uz'],
                ],
            ],

            // ───────────────────────────────────────── Scan modes ─────────────────────────────────────────
            [
                'scan-modes-trigger-auto-continuous',
                [
                    'uz' => "Skanerlash rejimlari: tugma bilan, avtomatik (sensorli) va uzluksiz",
                    'ru' => 'Режимы сканирования: по кнопке, автоматический (сенсорный) и непрерывный',
                    'en' => 'Scan modes: trigger, automatic (sensing) and continuous',
                ],
                [
                    'uz' => "skanerlash rejimi, avto skanerlash, avtomatik, tugmasiz, taglik, sensor, uzluksiz, tugma bilan, bir kodni ikki marta o'qiydi, takror o'qish, sezgirlik, kechikish",
                    'ru' => 'режим сканирования, автосканирование, автоматический, без кнопки, подставка, сенсорный, непрерывный, по кнопке, читает один код дважды, повторное чтение, чувствительность, задержка',
                    'en' => 'scan mode, auto scan, automatic, hands-free, stand, sensing, continuous, trigger, reads the same code twice, re-read delay, sensitivity, timeout',
                ],
                [
                    'en' => <<<'HTML'
<p>Scan modes are described in the H1X and V3.6 manuals. The wireless 2D manual (V3.0) has no scan-mode settings.</p>
<p><b>H1X series (p. 27–36)</b></p>
<ul>
<li><b>Manual trigger</b> 3A5662 (default): press and hold the trigger; reading ends when the code is read or the trigger is released.</li>
<li><b>Sensing mode</b> 3A5668: the scanner starts reading by itself when a new barcode is presented. Sensitivity is set from 1 (highest, default) to 15 (lowest) (p. 32–34).</li>
<li><b>Automatic (continuous) mode</b> 3A5660: the scanner keeps reading; pressing and releasing the trigger stops and starts it. After switching to this mode the scanner pauses for 3 seconds and then starts reading.</li>
<li><b>Pulse mode</b> 3A5666 and <b>batch reading</b> 3A5663 (p. 35): in batch reading the scanner keeps reading while the trigger is held and outputs each barcode only once.</li>
<li><b>The same barcode is read twice:</b> increase the same-barcode interval 3AB29x (default 750 ms, p. 35–36).</li>
<li><b>Read timeout:</b> 30 seconds by default; ready codes from 15 to 300 seconds (p. 28–29).</li>
</ul>
<p><b>Wired 2D, manual V3.6 (p. 29–34)</b> — every code between “Enter setup” and “Exit setup”</p>
<ul>
<li><b>Manual mode</b> (default): press the button to read, release to stop; reading also ends on a successful read or when the single reading time runs out.</li>
<li><b>Automatic mode:</b> reading is started by the button, by a command or by auto-sensing. Sensitivity: hyper, high, medium or low (p. 34).</li>
<li><b>Continuous mode:</b> after a successful read the next reading starts automatically; pressing the button stops and starts it.</li>
<li><b>Timings</b> are entered as values: “Decode Session Timeout” (pause between readings, p. 31), “Single reading timeout” (p. 32), and the delay for the same barcode — “Enable Timeout between Decodes (Same Barcode)” plus “Same code reading time setting” (p. 33). Defaults: single read time 3000 ms, read interval 1000 ms (p. 140).</li>
</ul>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Режимы сканирования описаны в руководствах H1X и V3.6. В руководстве беспроводного 2D-сканера (V3.0) настроек режима сканирования нет.</p>
<p><b>Серия H1X (стр. 27–36)</b></p>
<ul>
<li><b>По кнопке</b> 3A5662 (по умолчанию): нажмите и удерживайте курок; чтение заканчивается, когда код прочитан или курок отпущен.</li>
<li><b>Сенсорный режим</b> 3A5668: сканер сам начинает чтение, когда ему подносят новый штрих-код. Чувствительность — от 1 (наибольшая, по умолчанию) до 15 (наименьшая) (стр. 32–34).</li>
<li><b>Автоматический (непрерывный) режим</b> 3A5660: сканер читает постоянно; нажатие и отпускание курка останавливает и запускает чтение. После перехода в этот режим сканер делает паузу 3 секунды и затем начинает читать.</li>
<li><b>Импульсный режим</b> 3A5666 и <b>пакетное чтение</b> 3A5663 (стр. 35): при пакетном чтении сканер читает, пока курок удерживается, и выдаёт каждый штрих-код только один раз.</li>
<li><b>Один и тот же код читается дважды:</b> увеличьте интервал для одинакового кода 3AB29x (по умолчанию 750 мс, стр. 35–36).</li>
<li><b>Время ожидания чтения:</b> по умолчанию 30 секунд; готовые коды от 15 до 300 секунд (стр. 28–29).</li>
</ul>
<p><b>Проводной 2D, руководство V3.6 (стр. 29–34)</b> — каждый код между «Enter setup» и «Exit setup»</p>
<ul>
<li><b>Manual mode</b> (по умолчанию): нажмите кнопку для чтения, отпустите для остановки; чтение также заканчивается при успешном чтении или по истечении времени одного чтения.</li>
<li><b>Automatic mode:</b> чтение запускается кнопкой, командой или датчиком (автоматически). Чувствительность: hyper, high, medium или low (стр. 34).</li>
<li><b>Continuous mode:</b> после успешного чтения следующее начинается автоматически; нажатие кнопки останавливает и запускает чтение.</li>
<li><b>Времена</b> вводятся значениями: «Decode Session Timeout» (пауза между чтениями, стр. 31), «Single reading timeout» (стр. 32) и задержка для одинакового кода — «Enable Timeout between Decodes (Same Barcode)» плюс «Same code reading time setting» (стр. 33). По умолчанию: время одного чтения 3000 мс, интервал чтения 1000 мс (стр. 140).</li>
</ul>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Skanerlash rejimlari H1X va V3.6 qo'llanmalarida yozilgan. Simsiz 2D skaner qo'llanmasida (V3.0) skanerlash rejimi sozlamalari yo'q.</p>
<p><b>H1X seriyasi (27–36-bet)</b></p>
<ul>
<li><b>Tugma bilan</b> 3A5662 (standart): tugmani bosib turing; kod o'qilganda yoki tugma qo'yib yuborilganda o'qish tugaydi.</li>
<li><b>Sensorli rejim</b> 3A5668: yangi shtrix-kod ko'rsatilganda skaner o'zi o'qishni boshlaydi. Sezgirlik 1 (eng yuqori, standart) dan 15 (eng past) gacha o'rnatiladi (32–34-bet).</li>
<li><b>Avtomatik (uzluksiz) rejim</b> 3A5660: skaner doim o'qib turadi; tugmani bosib qo'yib yuborish o'qishni to'xtatadi va boshlaydi. Bu rejimga o'tgandan keyin skaner 3 soniya to'xtab, so'ng o'qishni boshlaydi.</li>
<li><b>Impuls rejimi</b> 3A5666 va <b>paketli o'qish</b> 3A5663 (35-bet): paketli o'qishda skaner tugma bosib turilgan vaqt davomida o'qiydi va har bir shtrix-kodni faqat bir marta chiqaradi.</li>
<li><b>Bitta kod ikki marta o'qilsa:</b> bir xil kod uchun intervalni oshiring 3AB29x (standart 750 ms, 35–36-bet).</li>
<li><b>O'qishni kutish vaqti:</b> standart 30 soniya; tayyor kodlar 15 dan 300 soniyagacha (28–29-bet).</li>
</ul>
<p><b>Simli 2D, V3.6 qo'llanmasi (29–34-bet)</b> — har bir kod «Enter setup» va «Exit setup» orasida</p>
<ul>
<li><b>Manual mode</b> (standart): o'qish uchun tugmani bosing, to'xtatish uchun qo'yib yuboring; kod o'qilganda yoki bitta o'qish vaqti tugaganda ham o'qish tugaydi.</li>
<li><b>Automatic mode:</b> o'qish tugma, buyruq yoki datchik (avtomatik) orqali boshlanadi. Sezgirlik: hyper, high, medium yoki low (34-bet).</li>
<li><b>Continuous mode:</b> kod o'qilgandan keyin navbatdagi o'qish avtomatik boshlanadi; tugmani bosish o'qishni to'xtatadi va boshlaydi.</li>
<li><b>Vaqtlar</b> qiymat bilan kiritiladi: «Decode Session Timeout» (o'qishlar orasidagi tanaffus, 31-bet), «Single reading timeout» (32-bet) va bir xil kod uchun kechikish — «Enable Timeout between Decodes (Same Barcode)» hamda «Same code reading time setting» (33-bet). Standart: bitta o'qish vaqti 3000 ms, o'qish intervali 1000 ms (140-bet).</li>
</ul>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Does not read a barcode / QR / screen ───────────────────────────────
            [
                'cannot-read-qr-screen',
                [
                    'uz' => "Skaner shtrix-kodni, QR kodni yoki ekrandagi kodni o'qimaydi",
                    'ru' => 'Сканер не читает штрих-код, QR-код или код с экрана',
                    'en' => 'Scanner does not read a barcode, a QR code or a code on a screen',
                ],
                [
                    'uz' => "o'qimaydi, skanerlamaydi, qr, ekran, telefon, monitor, datamatrix, 2d, oq kod qora fonda, teskari kod, inversiya, havola, url, kontrast, dpm, ishlamayapti",
                    'ru' => 'не читает, не сканирует, qr, экран, телефон, монитор, datamatrix, 2d, белый код на чёрном, инверсный код, инверсия, ссылка, url, контраст, dpm, не работает',
                    'en' => 'not reading, does not scan, qr, screen, phone, monitor, datamatrix, 2d, white on black, inverted code, reverse, link, url, low contrast, dpm, not working',
                ],
                [
                    'en' => <<<'HTML'
<p>All three manuals are for 2D scanners. None of them has a separate “screen” mode, so a code on a screen is read with the same settings as a printed one. Check the following.</p>
<ol>
<li><b>The code type may be switched off.</b> QR Code and Data Matrix are on by default in the H1X series (p. 90, 95) and in wired 2D V3.6 (p. 145–146). To switch them back on: H1X — “Enable All 2D Barcodes” RBBBAB5 (p. 55); V3.6 — “Enter setup” → “Enable all 2D codes” (p. 60) → “Exit setup”. Other code types: see the article about switching barcode types on and off.</li>
<li><b>Light code on a dark background (inverted).</b> H1X: for QR Code inverted reading is off by default — scan “Normal/Inverted enable” 228531 (p. 95); Data Matrix reads both by default (p. 91). V3.6: “Enable all 2D reverse barcode” (on by default) and “Enable all 1D reverse barcode” (off by default) (p. 61).</li>
<li><b>H1X, QR codes with a web link:</b> “URL QR Code” can be set to “Shield” 62A231, then such codes are not output. Default is “Output” 62A230 (p. 96).</li>
<li><b>H1X, pale or engraved Data Matrix:</b> “Low contrast level 2” 524742 (level 1 is the default, p. 91); for dot-peen marks switch DPM on, 227231 (p. 92).</li>
<li><b>H1X, very short codes:</b> a code shorter than the minimum length is not output; the default minimum is 3 characters (p. 44).</li>
<li><b>V3.6:</b> “Vertical Scan — Enable” raises the chance of decoding, but a failed attempt takes longer (p. 43).</li>
<li><b>Nothing helped:</b> restore factory defaults — see the article about factory reset.</li>
</ol>
<p>The wireless 2D manual (V3.0) has no code-type settings. For a wireless scanner scan “Factory Default” (p. 4); if the code is still not read, contact a service center.</p>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Все три руководства — для 2D-сканеров. Отдельного «экранного» режима ни в одном из них нет, поэтому код с экрана читается с теми же настройками, что и напечатанный. Проверьте следующее.</p>
<ol>
<li><b>Тип кода может быть выключен.</b> QR Code и Data Matrix включены по умолчанию в серии H1X (стр. 90, 95) и в проводном 2D V3.6 (стр. 145–146). Чтобы включить снова: H1X — «Enable All 2D Barcodes» RBBBAB5 (стр. 55); V3.6 — «Enter setup» → «Enable all 2D codes» (стр. 60) → «Exit setup». Другие типы кодов — см. статью о включении и выключении типов штрих-кодов.</li>
<li><b>Светлый код на тёмном фоне (инверсный).</b> H1X: для QR Code чтение инверсных кодов по умолчанию выключено — отсканируйте «Normal/Inverted enable» 228531 (стр. 95); Data Matrix по умолчанию читается в обоих вариантах (стр. 91). V3.6: «Enable all 2D reverse barcode» (по умолчанию включено) и «Enable all 1D reverse barcode» (по умолчанию выключено) (стр. 61).</li>
<li><b>H1X, QR-коды со ссылкой:</b> «URL QR Code» можно поставить в «Shield» 62A231 — тогда такие коды не выводятся. По умолчанию «Output» 62A230 (стр. 96).</li>
<li><b>H1X, бледный или гравированный Data Matrix:</b> «Low contrast level 2» 524742 (по умолчанию уровень 1, стр. 91); для точечной маркировки включите DPM, 227231 (стр. 92).</li>
<li><b>H1X, очень короткие коды:</b> код короче минимальной длины не выводится; по умолчанию минимум 3 символа (стр. 44).</li>
<li><b>V3.6:</b> «Vertical Scan — Enable» повышает вероятность декодирования, но неудачная попытка длится дольше (стр. 43).</li>
<li><b>Ничего не помогло:</b> верните заводские настройки — см. статью о сбросе.</li>
</ol>
<p>В руководстве беспроводного 2D-сканера (V3.0) настроек типов кодов нет. Для беспроводного сканера отсканируйте «Factory Default» (стр. 4); если код по-прежнему не читается, обратитесь в сервисный центр.</p>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Uchala qo'llanma ham 2D skanerlar uchun. Ularning hech birida alohida «ekran» rejimi yo'q, shuning uchun ekrandagi kod chop etilgan kod bilan bir xil sozlamalarda o'qiladi. Quyidagilarni tekshiring.</p>
<ol>
<li><b>Kod turi o'chirilgan bo'lishi mumkin.</b> QR Code va Data Matrix H1X seriyasida (90, 95-bet) va simli 2D V3.6 da (145–146-bet) standart holatda yoqilgan. Qayta yoqish uchun: H1X — «Enable All 2D Barcodes» RBBBAB5 (55-bet); V3.6 — «Enter setup» → «Enable all 2D codes» (60-bet) → «Exit setup». Boshqa kod turlari — shtrix-kod turlarini yoqish va o'chirish haqidagi maqolaga qarang.</li>
<li><b>Qora fondagi och rangli (teskari) kod.</b> H1X: QR Code uchun teskari kodlarni o'qish standart holatda o'chiq — «Normal/Inverted enable» 228531 ni skanerlang (95-bet); Data Matrix standart holatda ikkala ko'rinishda o'qiladi (91-bet). V3.6: «Enable all 2D reverse barcode» (standart holatda yoqilgan) va «Enable all 1D reverse barcode» (standart holatda o'chiq) (61-bet).</li>
<li><b>H1X, havolali QR kodlar:</b> «URL QR Code» ni «Shield» 62A231 ga qo'yish mumkin — shunda bunday kodlar chiqarilmaydi. Standart — «Output» 62A230 (96-bet).</li>
<li><b>H1X, xira yoki o'yib yozilgan Data Matrix:</b> «Low contrast level 2» 524742 (standart — 1-daraja, 91-bet); nuqtali markirovka uchun DPM ni yoqing, 227231 (92-bet).</li>
<li><b>H1X, juda qisqa kodlar:</b> minimal uzunlikdan qisqa kod chiqarilmaydi; standart minimum — 3 belgi (44-bet).</li>
<li><b>V3.6:</b> «Vertical Scan — Enable» kodni o'qish ehtimolini oshiradi, lekin muvaffaqiyatsiz urinish uzoqroq davom etadi (43-bet).</li>
<li><b>Hech narsa yordam bermasa:</b> zavod sozlamalarini tiklang — zavod sozlamalari haqidagi maqolaga qarang.</li>
</ol>
<p>Simsiz 2D skaner qo'llanmasida (V3.0) kod turlari sozlamalari yo'q. Simsiz skaner uchun «Factory Default» ni skanerlang (4-bet); kod baribir o'qilmasa, servis markaziga murojaat qiling.</p>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Enable / disable barcode types ───────────────────────────────
            [
                'enable-disable-barcode-types',
                [
                    'uz' => "Shtrix-kod turlarini yoqish va o'chirish (QR, DataMatrix, EAN, Code 128 va boshqalar)",
                    'ru' => 'Включение и выключение типов штрих-кодов (QR, DataMatrix, EAN, Code 128 и другие)',
                    'en' => 'Switching barcode types on and off (QR, DataMatrix, EAN, Code 128 and others)',
                ],
                [
                    'uz' => "kod turlari, simvologiya, yoqish, o'chirish, qr, datamatrix, ean, upc, code 128, code 39, code 93, aztec, pdf417, itf, gs1 databar, 1d, 2d, faqat qr, tezroq o'qish",
                    'ru' => 'типы кодов, символика, включить, выключить, qr, datamatrix, ean, upc, code 128, code 39, code 93, aztec, pdf417, itf, gs1 databar, 1d, 2d, только qr, быстрее читать',
                    'en' => 'code types, symbology, symbologies, enable, disable, qr, datamatrix, ean, upc, code 128, code 39, code 93, aztec, pdf417, itf, gs1 databar, 1d, 2d, only qr, faster reading',
                ],
                [
                    'en' => <<<'HTML'
<p>Code-type settings are in the H1X and V3.6 manuals. The wireless 2D manual (V3.0) has none.</p>
<p><b>H1X series (p. 54–104)</b></p>
<ul>
<li>All types: “Enable All Barcodes” RBBBAB9 / “Disable All Barcodes” RBBBAB8. After “Disable All Barcodes” the scanner reads only setting codes.</li>
<li>All 1D: on RBBBAB7 / off RBBBAB6. All 2D: on RBBBAB5 / off RBBBAB4 (p. 55).</li>
<li>Each type has its own “Enable / Disable” codes on p. 56–104. On by default, for example: Code 128, EAN/UPC, Codabar, Code 39, Data Matrix, QR Code. Off by default, for example: Code 93 (p. 70), Aztec (p. 90), MicroPDF417 (p. 95), Codablock A and F (p. 60).</li>
<li>The manual notes: the fewer types are enabled, the faster the scanner reads (p. 54).</li>
</ul>
<p><b>Wired 2D, manual V3.6 (p. 60–137)</b> — every code between “Enter setup” and “Exit setup”</p>
<ul>
<li>“Enable all barcode” / “Disable all barcode”; “Enable all 1D Codes” / “Disable all 1D code”; “Enable all 2D codes” / “Disable all 2D codes” (p. 60). After “Disable all barcode” the scanner reads only setting codes. The manual notes that Code 128 and QR are mandatorily enabled and cannot both be disabled.</li>
<li>Inverted codes: “Enable all 1D reverse barcode” (off by default), “Enable all 2D reverse barcode” (on by default) (p. 61).</li>
<li>Each type has its own Enable / Disable codes on p. 62–137. On by default: Code 128, UPC/EAN, Codabar, Code 39, Code 93, ITF, Data Matrix, PDF417, QR. Off by default: Code 11, Industrial 25, Matrix 25, Standard 25, MSI-Plessey, Plessey, GS1 DataBar (RSS), Telepen, PharmaCode, Aztec, Codablock A/F, MaxiCode, Micro PDF, Micro QR, Han Xin (p. 142–146).</li>
</ul>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Настройки типов кодов есть в руководствах H1X и V3.6. В руководстве беспроводного 2D-сканера (V3.0) их нет.</p>
<p><b>Серия H1X (стр. 54–104)</b></p>
<ul>
<li>Все типы: «Enable All Barcodes» RBBBAB9 / «Disable All Barcodes» RBBBAB8. После «Disable All Barcodes» сканер читает только настроечные коды.</li>
<li>Все 1D: включить RBBBAB7 / выключить RBBBAB6. Все 2D: включить RBBBAB5 / выключить RBBBAB4 (стр. 55).</li>
<li>У каждого типа свои коды «Enable / Disable» на стр. 56–104. По умолчанию включены, например: Code 128, EAN/UPC, Codabar, Code 39, Data Matrix, QR Code. По умолчанию выключены, например: Code 93 (стр. 70), Aztec (стр. 90), MicroPDF417 (стр. 95), Codablock A и F (стр. 60).</li>
<li>В руководстве отмечено: чем меньше типов включено, тем быстрее сканер читает (стр. 54).</li>
</ul>
<p><b>Проводной 2D, руководство V3.6 (стр. 60–137)</b> — каждый код между «Enter setup» и «Exit setup»</p>
<ul>
<li>«Enable all barcode» / «Disable all barcode»; «Enable all 1D Codes» / «Disable all 1D code»; «Enable all 2D codes» / «Disable all 2D codes» (стр. 60). После «Disable all barcode» сканер читает только настроечные коды. В руководстве указано, что Code 128 и QR включены принудительно и отключить оба нельзя.</li>
<li>Инверсные коды: «Enable all 1D reverse barcode» (по умолчанию выключено), «Enable all 2D reverse barcode» (по умолчанию включено) (стр. 61).</li>
<li>У каждого типа свои коды Enable / Disable на стр. 62–137. По умолчанию включены: Code 128, UPC/EAN, Codabar, Code 39, Code 93, ITF, Data Matrix, PDF417, QR. По умолчанию выключены: Code 11, Industrial 25, Matrix 25, Standard 25, MSI-Plessey, Plessey, GS1 DataBar (RSS), Telepen, PharmaCode, Aztec, Codablock A/F, MaxiCode, Micro PDF, Micro QR, Han Xin (стр. 142–146).</li>
</ul>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Kod turlari sozlamalari H1X va V3.6 qo'llanmalarida bor. Simsiz 2D skaner qo'llanmasida (V3.0) ular yo'q.</p>
<p><b>H1X seriyasi (54–104-bet)</b></p>
<ul>
<li>Barcha turlar: «Enable All Barcodes» RBBBAB9 / «Disable All Barcodes» RBBBAB8. «Disable All Barcodes» dan keyin skaner faqat sozlash kodlarini o'qiydi.</li>
<li>Barcha 1D: yoqish RBBBAB7 / o'chirish RBBBAB6. Barcha 2D: yoqish RBBBAB5 / o'chirish RBBBAB4 (55-bet).</li>
<li>Har bir turning o'z «Enable / Disable» kodlari 56–104-betlarda. Standart holatda yoqilgan, masalan: Code 128, EAN/UPC, Codabar, Code 39, Data Matrix, QR Code. Standart holatda o'chiq, masalan: Code 93 (70-bet), Aztec (90-bet), MicroPDF417 (95-bet), Codablock A va F (60-bet).</li>
<li>Qo'llanmada qayd etilgan: qancha kam tur yoqilgan bo'lsa, skaner shuncha tez o'qiydi (54-bet).</li>
</ul>
<p><b>Simli 2D, V3.6 qo'llanmasi (60–137-bet)</b> — har bir kod «Enter setup» va «Exit setup» orasida</p>
<ul>
<li>«Enable all barcode» / «Disable all barcode»; «Enable all 1D Codes» / «Disable all 1D code»; «Enable all 2D codes» / «Disable all 2D codes» (60-bet). «Disable all barcode» dan keyin skaner faqat sozlash kodlarini o'qiydi. Qo'llanmada Code 128 va QR majburiy yoqilgani va ikkalasini ham o'chirib bo'lmasligi ko'rsatilgan.</li>
<li>Teskari kodlar: «Enable all 1D reverse barcode» (standart holatda o'chiq), «Enable all 2D reverse barcode» (standart holatda yoqilgan) (61-bet).</li>
<li>Har bir turning o'z Enable / Disable kodlari 62–137-betlarda. Standart holatda yoqilgan: Code 128, UPC/EAN, Codabar, Code 39, Code 93, ITF, Data Matrix, PDF417, QR. Standart holatda o'chiq: Code 11, Industrial 25, Matrix 25, Standard 25, MSI-Plessey, Plessey, GS1 DataBar (RSS), Telepen, PharmaCode, Aztec, Codablock A/F, MaxiCode, Micro PDF, Micro QR, Han Xin (142–146-bet).</li>
</ul>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Marking codes: DataMatrix + GS ───────────────────────────────
            [
                'asl-belgisi-datamatrix',
                [
                    'uz' => "«Asl belgisi» markirovkasi (DataMatrix) va GS ajratuvchi belgisi uchun skaner sozlash",
                    'ru' => 'Настройка сканера для маркировки «Asl belgisi» (DataMatrix) и разделителя GS',
                    'en' => 'Scanner setup for “Asl belgisi” marking codes (DataMatrix) and the GS separator',
                ],
                [
                    'uz' => "asl belgisi, markirovka, datamatrix, gs1, gs belgisi, ajratuvchi, 0x1d, ascii 29, fnc1, dori, tamaki, ichimlik, kassa, kod qabul qilinmayapti, ko'rinmas belgi",
                    'ru' => 'asl belgisi, маркировка, datamatrix, gs1, символ gs, разделитель, 0x1d, ascii 29, fnc1, лекарства, табак, напитки, касса, код не принимается, невидимый символ',
                    'en' => 'asl belgisi, marking, datamatrix, gs1, gs separator, group separator, 0x1d, ascii 29, fnc1, pharmacy, tobacco, drinks, cash register, code rejected, invisible character',
                ],
                [
                    'en' => <<<'HTML'
<p>Marking codes are Data Matrix codes that contain the invisible GS character (group separator, ASCII 29, hex 0x1D) between data fields. Which form of GS your cash-register or accounting program expects must be checked with the supplier of that program; the manuals describe the following scanner settings.</p>
<p><b>H1X series</b></p>
<ul>
<li>Data Matrix is on by default: 227531 on / 227530 off (p. 90).</li>
<li>“GS Control Character Conversion” — Enable 685631 / Off 685630 (default), then choose what is sent in place of GS: the GS character itself, &lt;GS&gt;, (GS), 'GS', `GS`, the | character, or nothing (“Do not transmit GS character”) (p. 114–115). The GS character is sent only when the barcode itself contains it.</li>
<li>“Invisible Character Output” — Enable 642931 / Off 642930 (default). The manual recommends serial-port (COM) mode for invisible characters, because some special characters may not be transmitted through USB HID (p. 114).</li>
<li>Other ways to output control characters in keyboard mode: “Enable Ctrl+X Mode” 67B331 (p. 116) and “Enable ALT+Numeric Keypad Transmission” for control characters 626531 (p. 118).</li>
<li>GS1-AI (application identifiers) is off by default: “Only enable GS1-DM” 52B2A8, “All enabled” 52B2A15, “Off” 52B2A0; brackets output 528530 (default) / not output 528531 (p. 100–101).</li>
</ul>
<p><b>Wired 2D, manual V3.6</b> — every code between “Enter setup” and “Exit setup”</p>
<ul>
<li>Data Matrix is on by default (p. 123, 145); “GS1_DM Output Enable” is on p. 125.</li>
<li>“Enable GS characters conversion” (p. 56), then either a quick code for the replacement — GS, &lt;GS&gt;, (GS), [GS], | and others (p. 57) — or your own replacement with “Set GS Conversion” (p. 56). “Disable GS characters conversion” switches it off.</li>
<li>Invisible characters: “Enable / Disable invisible character output”, and “Output function key” (default) or “Output CTRL key combination” (p. 24).</li>
</ul>
<p><b>Wireless 2D (V3.0)</b></p>
<ul>
<li>“Set GS Character Convert”, then the replacement character from the character table at the end of the manual; “Turn off GS Character Convert” switches it off (p. 32).</li>
<li>How control characters are sent in keyboard mode is chosen with “Set escape character set 0–4” (p. 33). According to the control character table, GS is sent as ALT+029 in sets 0 and 3, as F8 in sets 1 and 4, and as Ctrl+] in set 2.</li>
</ul>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Коды маркировки — это коды Data Matrix, в которых между полями данных стоит невидимый символ GS (разделитель групп, ASCII 29, hex 0x1D). В каком виде GS ожидает ваша кассовая или учётная программа, нужно уточнить у её поставщика; в руководствах описаны следующие настройки сканера.</p>
<p><b>Серия H1X</b></p>
<ul>
<li>Data Matrix включён по умолчанию: 227531 включить / 227530 выключить (стр. 90).</li>
<li>«GS Control Character Conversion» — Enable 685631 / Off 685630 (по умолчанию), затем выберите, что отправляется вместо GS: сам символ GS, &lt;GS&gt;, (GS), 'GS', `GS`, символ | или ничего («Do not transmit GS character») (стр. 114–115). Символ GS отправляется только тогда, когда он есть в самом штрих-коде.</li>
<li>«Invisible Character Output» — Enable 642931 / Off 642930 (по умолчанию). Для невидимых символов руководство рекомендует режим последовательного порта (COM), так как некоторые специальные символы могут не передаваться через USB HID (стр. 114).</li>
<li>Другие способы вывода управляющих символов в режиме клавиатуры: «Enable Ctrl+X Mode» 67B331 (стр. 116) и «Enable ALT+Numeric Keypad Transmission» для управляющих символов 626531 (стр. 118).</li>
<li>GS1-AI (идентификаторы применения) по умолчанию выключен: «Only enable GS1-DM» 52B2A8, «All enabled» 52B2A15, «Off» 52B2A0; скобки выводить 528530 (по умолчанию) / не выводить 528531 (стр. 100–101).</li>
</ul>
<p><b>Проводной 2D, руководство V3.6</b> — каждый код между «Enter setup» и «Exit setup»</p>
<ul>
<li>Data Matrix включён по умолчанию (стр. 123, 145); «GS1_DM Output Enable» — на стр. 125.</li>
<li>«Enable GS characters conversion» (стр. 56), затем либо быстрый код замены — GS, &lt;GS&gt;, (GS), [GS], | и другие (стр. 57), — либо своя замена через «Set GS Conversion» (стр. 56). «Disable GS characters conversion» выключает преобразование.</li>
<li>Невидимые символы: «Enable / Disable invisible character output», а также «Output function key» (по умолчанию) или «Output CTRL key combination» (стр. 24).</li>
</ul>
<p><b>Беспроводной 2D (V3.0)</b></p>
<ul>
<li>«Set GS Character Convert», затем символ замены из таблицы символов в конце руководства; «Turn off GS Character Convert» выключает преобразование (стр. 32).</li>
<li>Как управляющие символы отправляются в режиме клавиатуры, выбирается кодами «Set escape character set 0–4» (стр. 33). По таблице управляющих символов GS отправляется как ALT+029 в наборах 0 и 3, как F8 в наборах 1 и 4 и как Ctrl+] в наборе 2.</li>
</ul>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Markirovka kodlari — ma'lumot maydonlari orasida ko'rinmas GS belgisi (guruh ajratuvchisi, ASCII 29, hex 0x1D) bo'lgan Data Matrix kodlaridir. Kassa yoki hisob dasturingiz GS ni qaysi ko'rinishda kutishini shu dastur yetkazib beruvchisidan aniqlang; qo'llanmalarda skanerning quyidagi sozlamalari yozilgan.</p>
<p><b>H1X seriyasi</b></p>
<ul>
<li>Data Matrix standart holatda yoqilgan: 227531 yoqish / 227530 o'chirish (90-bet).</li>
<li>«GS Control Character Conversion» — Enable 685631 / Off 685630 (standart), so'ng GS o'rniga nima yuborilishini tanlang: GS belgisining o'zi, &lt;GS&gt;, (GS), 'GS', `GS`, | belgisi yoki hech narsa («Do not transmit GS character») (114–115-bet). GS belgisi faqat shtrix-kodning o'zida bo'lgandagina yuboriladi.</li>
<li>«Invisible Character Output» — Enable 642931 / Off 642930 (standart). Ko'rinmas belgilar uchun qo'llanma ketma-ket port (COM) rejimini tavsiya qiladi, chunki ayrim maxsus belgilar USB HID orqali uzatilmasligi mumkin (114-bet).</li>
<li>Klaviatura rejimida boshqaruv belgilarini chiqarishning boshqa usullari: «Enable Ctrl+X Mode» 67B331 (116-bet) va boshqaruv belgilari uchun «Enable ALT+Numeric Keypad Transmission» 626531 (118-bet).</li>
<li>GS1-AI (qo'llash identifikatorlari) standart holatda o'chiq: «Only enable GS1-DM» 52B2A8, «All enabled» 52B2A15, «Off» 52B2A0; qavslarni chiqarish 528530 (standart) / chiqarmaslik 528531 (100–101-bet).</li>
</ul>
<p><b>Simli 2D, V3.6 qo'llanmasi</b> — har bir kod «Enter setup» va «Exit setup» orasida</p>
<ul>
<li>Data Matrix standart holatda yoqilgan (123, 145-bet); «GS1_DM Output Enable» 125-betda.</li>
<li>«Enable GS characters conversion» (56-bet), so'ng almashtirish uchun tezkor kod — GS, &lt;GS&gt;, (GS), [GS], | va boshqalar (57-bet) — yoki «Set GS Conversion» orqali o'z almashtirishingiz (56-bet). «Disable GS characters conversion» almashtirishni o'chiradi.</li>
<li>Ko'rinmas belgilar: «Enable / Disable invisible character output», shuningdek «Output function key» (standart) yoki «Output CTRL key combination» (24-bet).</li>
</ul>
<p><b>Simsiz 2D (V3.0)</b></p>
<ul>
<li>«Set GS Character Convert», so'ng qo'llanma oxiridagi belgilar jadvalidan almashtirish belgisi; «Turn off GS Character Convert» almashtirishni o'chiradi (32-bet).</li>
<li>Klaviatura rejimida boshqaruv belgilari qanday yuborilishi «Set escape character set 0–4» kodlari bilan tanlanadi (33-bet). Boshqaruv belgilari jadvaliga ko'ra GS 0 va 3-to'plamlarda ALT+029, 1 va 4-to'plamlarda F8, 2-to'plamda Ctrl+] sifatida yuboriladi.</li>
</ul>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Prefix / suffix / trimming ───────────────────────────────
            [
                'prefix-suffix-trim-data',
                [
                    'uz' => "Prefiks, suffiks va ma'lumotni qirqish",
                    'ru' => 'Префикс, суффикс и обрезка данных',
                    'en' => 'Prefix, suffix and trimming data',
                ],
                [
                    'uz' => "prefiks, suffiks, old qo'shimcha, belgi qo'shish, belgilarni olib tashlash, qirqish, birinchi belgilarni o'chirish, oxirgi belgi, code id, aim id, vaqt qo'shish, tab suffiks",
                    'ru' => 'префикс, суффикс, добавить символ, убрать символы, обрезать, удалить первые символы, последний символ, code id, aim id, добавить время, суффикс tab',
                    'en' => 'prefix, suffix, add character, remove characters, trim, strip leading characters, last character, code id, aim id, add time, tab suffix',
                ],
                [
                    'en' => <<<'HTML'
<p><b>H1X series (p. 106–112)</b> — up to 10 characters each for the prefix and the suffix</p>
<ol>
<li>Scan “Enter/Exit Programming Mode” RBBBBBB.</li>
<li>Scan “Configuration Prefix First Byte” 2572B0 (for a suffix: “Configuration Suffix First Byte” 2672B0).</li>
<li>Scan three digit codes — the decimal ASCII value of the character. Example from the manual: “(” is 040. The digit codes are on p. 48–49 and in the appendix (p. 125), the ASCII table on p. 130.</li>
<li>For more characters scan “… Second Byte” and its three digits, and so on.</li>
<li>Scan “Enter/Exit Programming Mode” RBBBBBB again to save.</li>
</ol>
<ul>
<li>Clear: “Clear All Prefixes” RBBBBA7, “Clear All Suffixes” RBBBBA6.</li>
<li>Trim: remove x characters from the beginning 7242Ax, from the end 7272Ax (p. 43). Keep only part of the code: “Keep the beginning” 684230 or “Keep the end” 684231, then the number of characters 7252Ax (p. 43–44).</li>
</ul>
<p><b>Wired 2D, manual V3.6 (p. 47–55)</b> — output order: prefix, barcode data, suffix, terminator</p>
<ol>
<li>“Enter setup”.</li>
<li>“Enable all prefixes and suffixes” (p. 47).</li>
<li>“Set custom prefix” (p. 48) or “Setting Custom Suffix” (p. 52).</li>
<li>The hexadecimal value of each character from the “Data code” appendix (p. 156–157). Example from the manual: CODE is 43 4F 44 45.</li>
<li>“Save” (p. 158).</li>
<li>“Enable add custom prefixes” or “Allow Custom Suffix”.</li>
<li>“Exit setup”.</li>
</ol>
<ul>
<li>The custom suffix can be up to 5 characters.</li>
<li>Also available: code type name, AIM ID and Code ID before the data (p. 49–50); keeping only the front, back or middle part of the code — “Field Interception” (p. 55).</li>
</ul>
<p><b>Wireless 2D (p. 30–31)</b></p>
<ul>
<li>Scan “Set Prefix” or “Set Suffix”, then the character barcodes from the tables at the end of the manual — up to 32 bytes.</li>
<li>Hide characters: “Hide the Front Character” or “Hide the Back-end Character”, then the number from the character table — up to 4 bytes.</li>
<li>Scan time before or after the code: “Display Time at the Front”, “Display Time at the Back”, “Turn Off Time Display”.</li>
</ul>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p><b>Серия H1X (стр. 106–112)</b> — до 10 символов для префикса и для суффикса</p>
<ol>
<li>Отсканируйте «Enter/Exit Programming Mode» RBBBBBB.</li>
<li>Отсканируйте «Configuration Prefix First Byte» 2572B0 (для суффикса: «Configuration Suffix First Byte» 2672B0).</li>
<li>Отсканируйте три кода цифр — десятичное ASCII-значение символа. Пример из руководства: «(» — это 040. Коды цифр — на стр. 48–49 и в приложении (стр. 125), таблица ASCII — на стр. 130.</li>
<li>Для следующих символов отсканируйте «… Second Byte» и его три цифры и так далее.</li>
<li>Снова отсканируйте «Enter/Exit Programming Mode» RBBBBBB, чтобы сохранить.</li>
</ol>
<ul>
<li>Очистка: «Clear All Prefixes» RBBBBA7, «Clear All Suffixes» RBBBBA6.</li>
<li>Обрезка: убрать x символов с начала 7242Ax, с конца 7272Ax (стр. 43). Оставить только часть кода: «Keep the beginning» 684230 или «Keep the end» 684231, затем число символов 7252Ax (стр. 43–44).</li>
</ul>
<p><b>Проводной 2D, руководство V3.6 (стр. 47–55)</b> — порядок вывода: префикс, данные штрих-кода, суффикс, терминатор</p>
<ol>
<li>«Enter setup».</li>
<li>«Enable all prefixes and suffixes» (стр. 47).</li>
<li>«Set custom prefix» (стр. 48) или «Setting Custom Suffix» (стр. 52).</li>
<li>Шестнадцатеричное значение каждого символа из приложения «Data code» (стр. 156–157). Пример из руководства: CODE — это 43 4F 44 45.</li>
<li>«Save» (стр. 158).</li>
<li>«Enable add custom prefixes» или «Allow Custom Suffix».</li>
<li>«Exit setup».</li>
</ol>
<ul>
<li>Свой суффикс — не более 5 символов.</li>
<li>Также доступны: название типа кода, AIM ID и Code ID перед данными (стр. 49–50); вывод только начальной, конечной или средней части кода — «Field Interception» (стр. 55).</li>
</ul>
<p><b>Беспроводной 2D (стр. 30–31)</b></p>
<ul>
<li>Отсканируйте «Set Prefix» или «Set Suffix», затем штрих-коды символов из таблиц в конце руководства — до 32 байт.</li>
<li>Скрыть символы: «Hide the Front Character» или «Hide the Back-end Character», затем число из таблицы символов — до 4 байт.</li>
<li>Время сканирования перед кодом или после него: «Display Time at the Front», «Display Time at the Back», «Turn Off Time Display».</li>
</ul>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p><b>H1X seriyasi (106–112-bet)</b> — prefiks va suffiks uchun 10 tadan belgigacha</p>
<ol>
<li>«Enter/Exit Programming Mode» RBBBBBB ni skanerlang.</li>
<li>«Configuration Prefix First Byte» 2572B0 ni skanerlang (suffiks uchun: «Configuration Suffix First Byte» 2672B0).</li>
<li>Uchta raqam kodini skanerlang — belgining o'nlik ASCII qiymati. Qo'llanmadagi misol: «(» — bu 040. Raqam kodlari 48–49-betlarda va ilovada (125-bet), ASCII jadvali 130-betda.</li>
<li>Keyingi belgilar uchun «… Second Byte» va uning uchta raqamini skanerlang va hokazo.</li>
<li>Saqlash uchun «Enter/Exit Programming Mode» RBBBBBB ni yana skanerlang.</li>
</ol>
<ul>
<li>Tozalash: «Clear All Prefixes» RBBBBA7, «Clear All Suffixes» RBBBBA6.</li>
<li>Qirqish: boshidan x ta belgini olib tashlash 7242Ax, oxiridan 7272Ax (43-bet). Kodning faqat bir qismini qoldirish: «Keep the beginning» 684230 yoki «Keep the end» 684231, so'ng belgilar soni 7252Ax (43–44-bet).</li>
</ul>
<p><b>Simli 2D, V3.6 qo'llanmasi (47–55-bet)</b> — chiqarish tartibi: prefiks, shtrix-kod ma'lumoti, suffiks, terminator</p>
<ol>
<li>«Enter setup».</li>
<li>«Enable all prefixes and suffixes» (47-bet).</li>
<li>«Set custom prefix» (48-bet) yoki «Setting Custom Suffix» (52-bet).</li>
<li>«Data code» ilovasidan har bir belgining o'n oltilik qiymati (156–157-bet). Qo'llanmadagi misol: CODE — bu 43 4F 44 45.</li>
<li>«Save» (158-bet).</li>
<li>«Enable add custom prefixes» yoki «Allow Custom Suffix».</li>
<li>«Exit setup».</li>
</ol>
<ul>
<li>O'z suffiksingiz 5 belgidan oshmasligi kerak.</li>
<li>Yana mavjud: ma'lumot oldidan kod turi nomi, AIM ID va Code ID (49–50-bet); kodning faqat bosh, oxirgi yoki o'rta qismini chiqarish — «Field Interception» (55-bet).</li>
</ul>
<p><b>Simsiz 2D (30–31-bet)</b></p>
<ul>
<li>«Set Prefix» yoki «Set Suffix» ni, so'ng qo'llanma oxiridagi jadvallardan belgi shtrix-kodlarini skanerlang — 32 baytgacha.</li>
<li>Belgilarni yashirish: «Hide the Front Character» yoki «Hide the Back-end Character», so'ng belgilar jadvalidan son — 4 baytgacha.</li>
<li>Koddan oldin yoki keyin skanerlash vaqti: «Display Time at the Front», «Display Time at the Back», «Turn Off Time Display».</li>
</ul>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Beeps but nothing appears ───────────────────────────────
            [
                'beeps-no-data',
                [
                    'uz' => "Skaner signal beradi, lekin kod ekranda chiqmaydi",
                    'ru' => 'Сканер пищит, но код не появляется',
                    'en' => 'Scanner beeps but no code appears',
                ],
                [
                    'uz' => "signal beradi, chiqmaydi, ma'lumot kelmaydi, yozmayapti, kursor, ulanmagan, uchta signal, uch marta signal, kod yo'qoldi, xotiraga saqlayapti, com rejim",
                    'ru' => 'пищит, не появляется, не вводит, данные не приходят, курсор, не печатает, три сигнала, пищит три раза, код пропал, сохраняет в память, режим com',
                    'en' => 'beeps, nothing appears, no data, not typing, cursor, no input, three beeps, beeps three times, code lost, stores to memory, com mode',
                ],
                [
                    'en' => <<<'HTML'
<ol>
<li><b>Cursor.</b> In keyboard mode the code is typed where the cursor is, so the cursor must be in a field that accepts keyboard input (H1X p. 18, V3.6 p. 10). Test in Notepad.</li>
<li><b>Another interface is selected.</b> In USB COM, USB POS or RS-232 mode the code goes to a port and is not typed. Switch back to USB keyboard — see the article about connection modes.</li>
<li><b>Wireless 2D, three short beeps and three green flashes:</b> in Immediate Mode this means the transmission failed and the data is lost. One short beep and one green flash mean the data was sent (p. 10). Check the connection and pair again.</li>
<li><b>Wireless 2D, one beep but nothing arrives:</b> the scanner may be in “Offline Inventory” mode, where every scan is saved in the scanner’s memory. Scan “Upload Data” to send what was stored and “Immediate Mode” to return to normal work (p. 10–11).</li>
<li><b>H1X, short codes:</b> a code shorter than the minimum length is not output; the default minimum is 3 characters (p. 44).</li>
<li><b>Still nothing:</b> restore factory defaults — see the article about factory reset.</li>
</ol>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<ol>
<li><b>Курсор.</b> В режиме клавиатуры код вводится туда, где стоит курсор, поэтому курсор должен быть в поле, принимающем ввод с клавиатуры (H1X стр. 18, V3.6 стр. 10). Проверьте в Блокноте.</li>
<li><b>Выбран другой интерфейс.</b> В режимах USB COM, USB POS или RS-232 код уходит в порт и не «печатается». Вернитесь к USB-клавиатуре — см. статью о режимах подключения.</li>
<li><b>Беспроводной 2D, три коротких сигнала и три вспышки зелёного:</b> в режиме Immediate Mode это значит, что передача не удалась и данные потеряны. Один короткий сигнал и одна вспышка зелёного — данные отправлены (стр. 10). Проверьте подключение и выполните сопряжение заново.</li>
<li><b>Беспроводной 2D, один сигнал, но ничего не приходит:</b> сканер может быть в режиме «Offline Inventory», в котором каждый код сохраняется в памяти сканера. Отсканируйте «Upload Data», чтобы отправить сохранённое, и «Immediate Mode», чтобы вернуться к обычной работе (стр. 10–11).</li>
<li><b>H1X, короткие коды:</b> код короче минимальной длины не выводится; по умолчанию минимум 3 символа (стр. 44).</li>
<li><b>Всё равно ничего:</b> верните заводские настройки — см. статью о сбросе.</li>
</ol>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<ol>
<li><b>Kursor.</b> Klaviatura rejimida kod kursor turgan joyga yoziladi, shuning uchun kursor klaviaturadan kiritishni qabul qiladigan maydonda turishi kerak (H1X 18-bet, V3.6 10-bet). Bloknotda tekshiring.</li>
<li><b>Boshqa interfeys tanlangan.</b> USB COM, USB POS yoki RS-232 rejimida kod portga ketadi va yozilmaydi. USB klaviaturaga qayting — ulanish rejimlari haqidagi maqolaga qarang.</li>
<li><b>Simsiz 2D, uchta qisqa signal va yashil chiroqning uch marta miltillashi:</b> Immediate Mode rejimida bu uzatish amalga oshmagani va ma'lumot yo'qolganini bildiradi. Bitta qisqa signal va yashil chiroqning bir marta miltillashi — ma'lumot yuborildi (10-bet). Ulanishni tekshiring va qaytadan juftlang.</li>
<li><b>Simsiz 2D, bitta signal, lekin hech narsa kelmaydi:</b> skaner «Offline Inventory» rejimida bo'lishi mumkin, bunda har bir kod skaner xotirasiga saqlanadi. Saqlanganlarni yuborish uchun «Upload Data» ni, oddiy ishga qaytish uchun «Immediate Mode» ni skanerlang (10–11-bet).</li>
<li><b>H1X, qisqa kodlar:</b> minimal uzunlikdan qisqa kod chiqarilmaydi; standart minimum — 3 belgi (44-bet).</li>
<li><b>Baribir chiqmasa:</b> zavod sozlamalarini tiklang — zavod sozlamalari haqidagi maqolaga qarang.</li>
</ol>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Inventory (offline) mode ───────────────────────────────
            [
                'inventory-mode-upload',
                [
                    'uz' => "Inventarizatsiya (oflayn) rejimi va saqlangan kodlarni yuklash",
                    'ru' => 'Режим инвентаризации (офлайн) и выгрузка сохранённых кодов',
                    'en' => 'Inventory (offline) mode and uploading stored codes',
                ],
                [
                    'uz' => "inventarizatsiya, oflayn, xotira, saqlash, yuklash, ombor, uzoqda skanerlash, aralash rejim, mixed mode, xotira to'ldi, ma'lumotni o'chirish, nechta kod, upload data",
                    'ru' => 'инвентаризация, офлайн, оффлайн, память, сохранение, выгрузка, склад, вне зоны, смешанный режим, mixed mode, память заполнена, удалить данные, сколько кодов, upload data',
                    'en' => 'inventory, offline, memory, storage, upload, warehouse, out of range, mixed mode, memory full, delete data, how many codes, upload data, batch',
                ],
                [
                    'en' => <<<'HTML'
<p>Applies to wireless 2D scanners (manual V3.0, p. 10–11 and 14–15). The H1X and V3.6 manuals describe no storage mode.</p>
<ol>
<li>Scan “Offline Inventory”.</li>
<li>Scan your items. Each code is saved in the scanner’s memory and confirmed with one short beep. Three short beeps and three green flashes are the warning that the memory is full.</li>
<li>Back at the computer, with the scanner connected, put the cursor in Notepad or your program and scan “Upload Data” — all stored data is sent.</li>
<li>“Upload Statistics” shows how many scans are stored.</li>
<li>When you are sure everything has been received and saved, scan “Delete All Data”. Deleted data cannot be restored.</li>
<li>To return to normal work scan “Immediate Mode” (the default).</li>
</ol>
<ul>
<li><b>Mixed Mode</b> (2.4G dongle, p. 14–15): within range the data is sent at once; out of range it is saved in the scanner’s memory.</li>
<li><b>Upload speed</b> (p. 11–12): “Fast”, “Medium”, “Low”, “Ultra-low”.</li>
</ul>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Относится к беспроводным 2D-сканерам (руководство V3.0, стр. 10–11 и 14–15). В руководствах H1X и V3.6 режим накопления не описан.</p>
<ol>
<li>Отсканируйте «Offline Inventory».</li>
<li>Сканируйте товары. Каждый код сохраняется в памяти сканера и подтверждается одним коротким сигналом. Три коротких сигнала и три вспышки зелёного — предупреждение, что память заполнена.</li>
<li>Вернувшись к компьютеру, при подключённом сканере поставьте курсор в Блокнот или в свою программу и отсканируйте «Upload Data» — отправятся все сохранённые данные.</li>
<li>«Upload Statistics» показывает, сколько кодов сохранено.</li>
<li>Когда вы уверены, что всё получено и сохранено, отсканируйте «Delete All Data». Удалённые данные восстановить нельзя.</li>
<li>Чтобы вернуться к обычной работе, отсканируйте «Immediate Mode» (режим по умолчанию).</li>
</ol>
<ul>
<li><b>Mixed Mode</b> (адаптер 2.4G, стр. 14–15): в зоне связи данные отправляются сразу, вне зоны — сохраняются в памяти сканера.</li>
<li><b>Скорость выгрузки</b> (стр. 11–12): «Fast», «Medium», «Low», «Ultra-low».</li>
</ul>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Simsiz 2D skanerlarga tegishli (V3.0 qo'llanmasi, 10–11 va 14–15-bet). H1X va V3.6 qo'llanmalarida xotiraga yig'ish rejimi yozilmagan.</p>
<ol>
<li>«Offline Inventory» ni skanerlang.</li>
<li>Tovarlarni skanerlang. Har bir kod skaner xotirasiga saqlanadi va bitta qisqa signal bilan tasdiqlanadi. Uchta qisqa signal va yashil chiroqning uch marta miltillashi — xotira to'lgani haqida ogohlantirish.</li>
<li>Kompyuter yoniga qaytib, skaner ulangan holda kursorni Bloknotga yoki o'z dasturingizga qo'ying va «Upload Data» ni skanerlang — saqlangan barcha ma'lumot yuboriladi.</li>
<li>«Upload Statistics» nechta kod saqlanganini ko'rsatadi.</li>
<li>Hammasi qabul qilingani va saqlanganiga ishonch hosil qilgach, «Delete All Data» ni skanerlang. O'chirilgan ma'lumotni tiklab bo'lmaydi.</li>
<li>Oddiy ishga qaytish uchun «Immediate Mode» ni (standart rejim) skanerlang.</li>
</ol>
<ul>
<li><b>Mixed Mode</b> (2.4G adapter, 14–15-bet): aloqa zonasida ma'lumot darhol yuboriladi, zonadan tashqarida skaner xotirasiga saqlanadi.</li>
<li><b>Yuklash tezligi</b> (11–12-bet): «Fast», «Medium», «Low», «Ultra-low».</li>
</ul>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Battery level / sleep / power off ───────────────────────────────
            [
                'battery-charging',
                [
                    'uz' => "Batareya zaryadi, uyqu rejimi va skanerni o'chirish",
                    'ru' => 'Заряд аккумулятора, спящий режим и выключение сканера',
                    'en' => 'Battery level, sleep mode and switching the scanner off',
                ],
                [
                    'uz' => "batareya, zaryad, zaryad darajasi, necha foiz, tez tugaydi, o'chib qoladi, uyqu, uyquga ketadi, uxlab qoladi, o'chirish, yoqish, uyqu vaqti, zaryadlash",
                    'ru' => 'аккумулятор, батарея, заряд, уровень заряда, сколько процентов, быстро садится, выключается, сон, засыпает, спящий режим, выключить, время сна, зарядка',
                    'en' => 'battery, charge, battery level, percent, drains fast, turns off, sleep, goes to sleep, sleep time, power off, switch off, charging',
                ],
                [
                    'en' => <<<'HTML'
<p><b>Wireless 2D scanners (manual V3.0)</b></p>
<ul>
<li><b>Battery level (p. 5):</b> scan “Battery Capacity”. The value shown may differ from the real one by about 10%.</li>
<li><b>Sleep time (p. 17–19):</b> “30s”, “1 min”, “2mins” (default), “5mins”, “10mins”, “30mins” or “Turn Off Sleep Mode”. If the scanner seems to switch off too soon, choose a longer time. “Initiate Sleep Mode Immediately” puts it to sleep at once.</li>
<li><b>Switching off (p. 16):</b> hold the button for 10 seconds (“Hold to Power Off”, the default action). The long-press functions are switched with “Hold to Turn Off Button Functions” and “Hold to Turn On Button Functions” (p. 16–17).</li>
</ul>
<p>The manual gives no charging time, charger requirements or description of a charging indicator. For these see the specifications of your model or ask the seller.</p>
<p><b>Wired 2D, manual V3.6 (p. 35)</b></p>
<ul>
<li>“Disable automatic sleep” / “Enable automatic sleep”; the time is entered with “Sleep time” as a value in milliseconds (between “Enter setup” and “Exit setup”). According to the defaults table, sleep is disabled and the sleep time is 5000 ms (p. 140).</li>
</ul>
<p>The H1X manual has no sleep or power settings.</p>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p><b>Беспроводные 2D-сканеры (руководство V3.0)</b></p>
<ul>
<li><b>Уровень заряда (стр. 5):</b> отсканируйте «Battery Capacity». Показанное значение может отличаться от реального примерно на 10%.</li>
<li><b>Время до сна (стр. 17–19):</b> «30s», «1 min», «2mins» (по умолчанию), «5mins», «10mins», «30mins» или «Turn Off Sleep Mode». Если кажется, что сканер выключается слишком быстро, выберите большее время. «Initiate Sleep Mode Immediately» переводит сканер в сон сразу.</li>
<li><b>Выключение (стр. 16):</b> удерживайте кнопку 10 секунд («Hold to Power Off», действие по умолчанию). Функции долгого нажатия переключаются кодами «Hold to Turn Off Button Functions» и «Hold to Turn On Button Functions» (стр. 16–17).</li>
</ul>
<p>Время зарядки, требования к зарядному устройству и описание индикатора зарядки в руководстве не приведены. Смотрите характеристики вашей модели или уточните у продавца.</p>
<p><b>Проводной 2D, руководство V3.6 (стр. 35)</b></p>
<ul>
<li>«Disable automatic sleep» / «Enable automatic sleep»; время задаётся кодом «Sleep time» как значение в миллисекундах (между «Enter setup» и «Exit setup»). По таблице значений по умолчанию сон выключен, время сна 5000 мс (стр. 140).</li>
</ul>
<p>В руководстве H1X настроек сна и питания нет.</p>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p><b>Simsiz 2D skanerlar (V3.0 qo'llanmasi)</b></p>
<ul>
<li><b>Zaryad darajasi (5-bet):</b> «Battery Capacity» ni skanerlang. Ko'rsatilgan qiymat haqiqiysidan taxminan 10% farq qilishi mumkin.</li>
<li><b>Uyquga o'tish vaqti (17–19-bet):</b> «30s», «1 min», «2mins» (standart), «5mins», «10mins», «30mins» yoki «Turn Off Sleep Mode». Skaner juda tez o'chib qolayotgandek tuyulsa, uzoqroq vaqtni tanlang. «Initiate Sleep Mode Immediately» skanerni darhol uyquga o'tkazadi.</li>
<li><b>O'chirish (16-bet):</b> tugmani 10 soniya bosib turing («Hold to Power Off», standart amal). Uzoq bosish funksiyalari «Hold to Turn Off Button Functions» va «Hold to Turn On Button Functions» kodlari bilan almashtiriladi (16–17-bet).</li>
</ul>
<p>Zaryadlash vaqti, zaryadlovchi qurilmaga talablar va zaryadlash indikatori tavsifi qo'llanmada berilmagan. Buning uchun modelingiz xususiyatlariga qarang yoki sotuvchidan so'rang.</p>
<p><b>Simli 2D, V3.6 qo'llanmasi (35-bet)</b></p>
<ul>
<li>«Disable automatic sleep» / «Enable automatic sleep»; vaqt «Sleep time» kodi bilan millisekundlarda qiymat sifatida kiritiladi («Enter setup» va «Exit setup» orasida). Standart qiymatlar jadvaliga ko'ra uyqu o'chirilgan, uyqu vaqti 5000 ms (140-bet).</li>
</ul>
<p>H1X qo'llanmasida uyqu va quvvat sozlamalari yo'q.</p>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Wireless: lights and beeps ───────────────────────────────
            [
                'wireless-indicator-beeps',
                [
                    'uz' => "Simsiz skanerning chiroq va ovoz signallari nimani bildiradi",
                    'ru' => 'Что означают световые и звуковые сигналы беспроводного сканера',
                    'en' => 'What the lights and beeps of the wireless scanner mean',
                ],
                [
                    'uz' => "chiroq, indikator, yashil chiroq, ko'k chiroq, miltillaydi, uchta signal, uch marta signal beradi, bitta signal, signal ma'nosi, xotira to'ldi, yuborilmadi",
                    'ru' => 'индикатор, лампочка, светодиод, зелёный, синий, мигает, три сигнала, пищит три раза, один сигнал, что означает сигнал, память заполнена, не отправлено',
                    'en' => 'indicator, light, led, green light, blue light, flashing, blinking, three beeps, beeps three times, one beep, beep meaning, memory full, not sent',
                ],
                [
                    'en' => <<<'HTML'
<p>Applies to wireless 2D scanners (manual V3.0).</p>
<p><b>After a scan</b></p>
<ul>
<li>One short beep and one green flash — the data was sent (Immediate Mode, p. 10).</li>
<li>Three short beeps and three green flashes in Immediate Mode — the transmission failed and the data is lost (p. 10).</li>
<li>One short beep in Offline Inventory mode — the code was saved in the scanner’s memory (p. 10).</li>
<li>Three short beeps and three green flashes in Offline Inventory mode — the memory is full (p. 10).</li>
</ul>
<p><b>While pairing</b></p>
<ul>
<li>Blue and green flashing — Bluetooth HID search (p. 6); blue and green flashing alternately — Bluetooth BLE search (p. 7).</li>
<li>Blue flashing — Bluetooth SPP search (p. 7).</li>
<li>Green flashing — waiting for the 2.4G dongle (p. 12).</li>
<li>A beep and a light that stays on — pairing succeeded. With the 2.4G dongle blue and green stay on; with SPP blue stays on.</li>
</ul>
<p>Volume and vibration are changed with the codes on p. 27–28 — see the article about sound, vibration and lights. The manual does not describe a low-battery or charging indication.</p>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Относится к беспроводным 2D-сканерам (руководство V3.0).</p>
<p><b>После сканирования</b></p>
<ul>
<li>Один короткий сигнал и одна вспышка зелёного — данные отправлены (Immediate Mode, стр. 10).</li>
<li>Три коротких сигнала и три вспышки зелёного в режиме Immediate Mode — передача не удалась, данные потеряны (стр. 10).</li>
<li>Один короткий сигнал в режиме Offline Inventory — код сохранён в памяти сканера (стр. 10).</li>
<li>Три коротких сигнала и три вспышки зелёного в режиме Offline Inventory — память заполнена (стр. 10).</li>
</ul>
<p><b>Во время сопряжения</b></p>
<ul>
<li>Мигают синий и зелёный — поиск Bluetooth HID (стр. 6); синий и зелёный мигают поочерёдно — поиск Bluetooth BLE (стр. 7).</li>
<li>Мигает синий — поиск Bluetooth SPP (стр. 7).</li>
<li>Мигает зелёный — ожидание адаптера 2.4G (стр. 12).</li>
<li>Сигнал и постоянно горящий индикатор — сопряжение выполнено. С адаптером 2.4G постоянно горят синий и зелёный, в режиме SPP — синий.</li>
</ul>
<p>Громкость и вибрация меняются кодами на стр. 27–28 — см. статью о звуке, вибрации и подсветке. Индикация низкого заряда и зарядки в руководстве не описана.</p>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Simsiz 2D skanerlarga tegishli (V3.0 qo'llanmasi).</p>
<p><b>Skanerlashdan keyin</b></p>
<ul>
<li>Bitta qisqa signal va yashil chiroqning bir marta miltillashi — ma'lumot yuborildi (Immediate Mode, 10-bet).</li>
<li>Immediate Mode rejimida uchta qisqa signal va yashil chiroqning uch marta miltillashi — uzatish amalga oshmadi, ma'lumot yo'qoldi (10-bet).</li>
<li>Offline Inventory rejimida bitta qisqa signal — kod skaner xotirasiga saqlandi (10-bet).</li>
<li>Offline Inventory rejimida uchta qisqa signal va yashil chiroqning uch marta miltillashi — xotira to'ldi (10-bet).</li>
</ul>
<p><b>Juftlash vaqtida</b></p>
<ul>
<li>Ko'k va yashil miltillaydi — Bluetooth HID qidiruvi (6-bet); ko'k va yashil navbat bilan miltillaydi — Bluetooth BLE qidiruvi (7-bet).</li>
<li>Ko'k miltillaydi — Bluetooth SPP qidiruvi (7-bet).</li>
<li>Yashil miltillaydi — 2.4G adapter kutilmoqda (12-bet).</li>
<li>Signal va doimiy yonib turgan chiroq — juftlash bajarildi. 2.4G adapter bilan ko'k va yashil doimiy yonadi, SPP rejimida — ko'k.</li>
</ul>
<p>Ovoz balandligi va tebranish 27–28-betlardagi kodlar bilan o'zgartiriladi — ovoz, tebranish va yoritish haqidagi maqolaga qarang. Zaryad kamligi va zaryadlash indikatsiyasi qo'llanmada yozilmagan.</p>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Sound, vibration, lights ───────────────────────────────
            [
                'beep-volume-vibration-lights',
                [
                    'uz' => "Ovoz signali, tebranish, yoritish va nishon chirog'ini sozlash",
                    'ru' => 'Настройка звукового сигнала, вибрации, подсветки и прицела',
                    'en' => 'Setting the beep, vibration, illumination and aiming light',
                ],
                [
                    'uz' => "ovoz, signal, ovozni o'chirish, ovozsiz, balandlik, baland, past, tebranish, vibratsiya, yoritish, chiroq, nishon, lazer nuqta, yorug'lik ko'zni qamashtiradi, yoqilganda signal",
                    'ru' => 'звук, сигнал, отключить звук, без звука, громкость, громко, тихо, вибрация, подсветка, свет, прицел, красная точка, слепит, звук при включении',
                    'en' => 'sound, beep, mute, silent, volume, loud, quiet, vibration, illumination, light, aiming, aimer, red dot, too bright, power-on beep',
                ],
                [
                    'en' => <<<'HTML'
<p><b>H1X series</b></p>
<ul>
<li><b>Beep after a successful read (p. 15):</b> on 722931 (default) / off 722930. Duration: normal 3A6630 (default) / short 3A6631. Tone: 2.7 kHz by default, other frequencies and “No sound” 3A7750 on p. 15–16.</li>
<li><b>Vibration after a successful read (p. 17):</b> on 356442 / off 356440 (default).</li>
<li><b>Illumination light (p. 13):</b> on 722431 (default) / off 722430. <b>Aiming light:</b> on 722331 (default) / off 722330.</li>
<li><b>LED decoding indicator (p. 14):</b> normal 722540 (default — lights after a successful read), reverse 722541, always off 722542, always on 722543.</li>
</ul>
<p><b>Wired 2D, manual V3.6</b> — every code between “Enter setup” and “Exit setup”</p>
<ul>
<li><b>Beep (p. 36–38):</b> “Enable / Disable prompt tone for successful reading”; “Read Tone Sound” — low, medium, loud; “Prompt Tone Duration” — 40 ms, 80 ms (default), 120 ms; “Beep Frequency” — low, medium, loud.</li>
<li><b>Mute and power-on tone (p. 40):</b> “Enable Mute” / “Disable Mute”; “Enable Power tone” (default) / “Disable Power tone”.</li>
<li><b>LED after a successful read (p. 39):</b> “Enable the LED” / “Disable the LED”.</li>
<li><b>Illumination (p. 44) and aiming (p. 45):</b> “Off”, “Reading On” (default — lit while reading) or “Always On”.</li>
<li><b>Automatic light in a dark environment (p. 46):</b> enabled by default.</li>
</ul>
<p><b>Wireless 2D (V3.0)</b></p>
<ul>
<li><b>Volume (p. 27):</b> “High Volume” (default), “Medium Volume”, “Low Volume”, “Mute”.</li>
<li><b>Vibration (p. 28):</b> “Vibration on” (default) / “Vibration off”.</li>
</ul>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p><b>Серия H1X</b></p>
<ul>
<li><b>Сигнал после успешного чтения (стр. 15):</b> включить 722931 (по умолчанию) / выключить 722930. Длительность: обычная 3A6630 (по умолчанию) / короткая 3A6631. Тон: по умолчанию 2,7 кГц, другие частоты и «No sound» 3A7750 — на стр. 15–16.</li>
<li><b>Вибрация после успешного чтения (стр. 17):</b> включить 356442 / выключить 356440 (по умолчанию).</li>
<li><b>Подсветка (стр. 13):</b> включить 722431 (по умолчанию) / выключить 722430. <b>Прицел:</b> включить 722331 (по умолчанию) / выключить 722330.</li>
<li><b>Индикатор декодирования (стр. 14):</b> обычный 722540 (по умолчанию — загорается после успешного чтения), обратный 722541, всегда выключен 722542, всегда включён 722543.</li>
</ul>
<p><b>Проводной 2D, руководство V3.6</b> — каждый код между «Enter setup» и «Exit setup»</p>
<ul>
<li><b>Сигнал (стр. 36–38):</b> «Enable / Disable prompt tone for successful reading»; «Read Tone Sound» — low, medium, loud; «Prompt Tone Duration» — 40 мс, 80 мс (по умолчанию), 120 мс; «Beep Frequency» — low, medium, loud.</li>
<li><b>Без звука и сигнал при включении (стр. 40):</b> «Enable Mute» / «Disable Mute»; «Enable Power tone» (по умолчанию) / «Disable Power tone».</li>
<li><b>Индикатор после успешного чтения (стр. 39):</b> «Enable the LED» / «Disable the LED».</li>
<li><b>Подсветка (стр. 44) и прицел (стр. 45):</b> «Off», «Reading On» (по умолчанию — горит во время чтения) или «Always On».</li>
<li><b>Автоматическая подсветка в темноте (стр. 46):</b> по умолчанию включена.</li>
</ul>
<p><b>Беспроводной 2D (V3.0)</b></p>
<ul>
<li><b>Громкость (стр. 27):</b> «High Volume» (по умолчанию), «Medium Volume», «Low Volume», «Mute».</li>
<li><b>Вибрация (стр. 28):</b> «Vibration on» (по умолчанию) / «Vibration off».</li>
</ul>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p><b>H1X seriyasi</b></p>
<ul>
<li><b>Kod o'qilgandan keyingi signal (15-bet):</b> yoqish 722931 (standart) / o'chirish 722930. Davomiyligi: oddiy 3A6630 (standart) / qisqa 3A6631. Ohang: standart 2,7 kHz, boshqa chastotalar va «No sound» 3A7750 — 15–16-betlarda.</li>
<li><b>Kod o'qilgandan keyingi tebranish (17-bet):</b> yoqish 356442 / o'chirish 356440 (standart).</li>
<li><b>Yoritish (13-bet):</b> yoqish 722431 (standart) / o'chirish 722430. <b>Nishon chirog'i:</b> yoqish 722331 (standart) / o'chirish 722330.</li>
<li><b>O'qish indikatori (14-bet):</b> oddiy 722540 (standart — kod o'qilgandan keyin yonadi), teskari 722541, doim o'chiq 722542, doim yoniq 722543.</li>
</ul>
<p><b>Simli 2D, V3.6 qo'llanmasi</b> — har bir kod «Enter setup» va «Exit setup» orasida</p>
<ul>
<li><b>Signal (36–38-bet):</b> «Enable / Disable prompt tone for successful reading»; «Read Tone Sound» — low, medium, loud; «Prompt Tone Duration» — 40 ms, 80 ms (standart), 120 ms; «Beep Frequency» — low, medium, loud.</li>
<li><b>Ovozsiz rejim va yoqilgandagi signal (40-bet):</b> «Enable Mute» / «Disable Mute»; «Enable Power tone» (standart) / «Disable Power tone».</li>
<li><b>Kod o'qilgandan keyingi indikator (39-bet):</b> «Enable the LED» / «Disable the LED».</li>
<li><b>Yoritish (44-bet) va nishon (45-bet):</b> «Off», «Reading On» (standart — o'qish vaqtida yonadi) yoki «Always On».</li>
<li><b>Qorong'i muhitda avtomatik yoritish (46-bet):</b> standart holatda yoqilgan.</li>
</ul>
<p><b>Simsiz 2D (V3.0)</b></p>
<ul>
<li><b>Ovoz balandligi (27-bet):</b> «High Volume» (standart), «Medium Volume», «Low Volume», «Mute».</li>
<li><b>Tebranish (28-bet):</b> «Vibration on» (standart) / «Vibration off».</li>
</ul>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────────────────── Firmware version / serial number ───────────────────────────────
            [
                'firmware-version-serial-number',
                [
                    'uz' => "Skanerning proshivka versiyasi va seriya raqamini bilish",
                    'ru' => 'Как узнать версию прошивки и серийный номер сканера',
                    'en' => 'How to find the firmware version and serial number of the scanner',
                ],
                [
                    'uz' => "proshivka, versiya, dasturiy ta'minot versiyasi, seriya raqami, serial, sn, qurilma haqida ma'lumot, version info",
                    'ru' => 'прошивка, версия, версия по, серийный номер, серийник, sn, информация об устройстве, version info',
                    'en' => 'firmware, version, software version, serial number, sn, device info, product information, version info',
                ],
                [
                    'en' => <<<'HTML'
<p>A service center may ask for the firmware version or the serial number. Put the cursor in Notepad and scan the code — the scanner sends the information to the computer.</p>
<ul>
<li><b>H1X series (p. 12):</b> “Obtain Current Version Number” RBBBB26 and “Obtain Serial Number” RBBB249.</li>
<li><b>Wireless 2D (p. 5):</b> “Version Info” shows the software version; “Battery Capacity” shows the battery level.</li>
<li><b>Wired 2D, manual V3.6:</b> the manual has no version or serial-number code.</li>
</ul>
HTML . $n['en'],
                    'ru' => <<<'HTML'
<p>Сервисный центр может попросить версию прошивки или серийный номер. Поставьте курсор в Блокнот и отсканируйте код — сканер отправит информацию на компьютер.</p>
<ul>
<li><b>Серия H1X (стр. 12):</b> «Obtain Current Version Number» RBBBB26 и «Obtain Serial Number» RBBB249.</li>
<li><b>Беспроводной 2D (стр. 5):</b> «Version Info» показывает версию программного обеспечения; «Battery Capacity» — уровень заряда.</li>
<li><b>Проводной 2D, руководство V3.6:</b> кода версии или серийного номера в руководстве нет.</li>
</ul>
HTML . $n['ru'],
                    'uz' => <<<'HTML'
<p>Servis markazi proshivka versiyasi yoki seriya raqamini so'rashi mumkin. Kursorni Bloknotga qo'ying va kodni skanerlang — skaner ma'lumotni kompyuterga yuboradi.</p>
<ul>
<li><b>H1X seriyasi (12-bet):</b> «Obtain Current Version Number» RBBBB26 va «Obtain Serial Number» RBBB249.</li>
<li><b>Simsiz 2D (5-bet):</b> «Version Info» dasturiy ta'minot versiyasini ko'rsatadi; «Battery Capacity» — zaryad darajasini.</li>
<li><b>Simli 2D, V3.6 qo'llanmasi:</b> qo'llanmada versiya yoki seriya raqami kodi yo'q.</li>
</ul>
HTML . $n['uz'],
                ],
            ],

            // ─────────────────── Warranty (distributor policy — not covered by the manuals) ───────────────────
            [
                'warranty-service',
                ['uz' => "Kafolat va servis xizmati", 'ru' => 'Гарантия и сервисное обслуживание', 'en' => 'Warranty and service'],
                ['uz' => "kafolat, garantiya, ta'mirlash, servis, buzildi, almashtirish, servis markazi", 'ru' => 'гарантия, ремонт, сервис, сломался, замена, сервисный центр', 'en' => 'warranty, repair, service, broken, replacement, service center'],
                [
                    'uz' => "<p>HENEX skanerlariga rasmiy distribyutor tomonidan kafolat beriladi (muddati modelga bog'liq — sotuvchidan so'rang).</p><ol><li>Murojaat qilishdan oldin zavod sozlamalarini tiklab ko'ring — ko'p muammolar shunday hal bo'ladi.</li><li>Xarid cheki yoki hujjatini va skanerning seriya raqamini tayyorlang.</li><li>Eng yaqin servis markazini botdagi «Qayerdan sotib olish» bo'limidan toping yoki «Menejerga yuborish» tugmasini bosing.</li></ol><p>Kafolat mexanik shikast, suv tegishi va ruxsatsiz ta'mirlashni qamramaydi.</p>",
                    'ru' => '<p>На сканеры HENEX действует гарантия официального дистрибьютора (срок зависит от модели — уточните у продавца).</p><ol><li>Перед обращением попробуйте сброс к заводским настройкам — многие проблемы решаются так.</li><li>Подготовьте чек или документ о покупке и серийный номер сканера.</li><li>Ближайший сервисный центр — в разделе бота «Где купить», либо нажмите «Отправить менеджеру».</li></ol><p>Гарантия не распространяется на механические повреждения, попадание жидкости и неавторизованный ремонт.</p>',
                    'en' => '<p>HENEX scanners carry the official distributor’s warranty (the period depends on the model — ask your reseller).</p><ol><li>Before contacting us, try a factory reset — it solves many issues.</li><li>Have your receipt or purchase document and the scanner’s serial number ready.</li><li>Find the nearest service center under “Where to buy” in the bot, or press “Send to a manager”.</li></ol><p>The warranty does not cover physical damage, liquid damage or unauthorised repair.</p>',
                ],
            ],
        ];
    }
}
