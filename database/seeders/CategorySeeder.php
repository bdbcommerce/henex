<?php

namespace Database\Seeders;

use App\Models\Category;
use Database\Seeders\Concerns\AttachesSeedMedia;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    use AttachesSeedMedia;

    /**
     * Run the database seeds.
     *
     * The same five categories as henex.cn, in its order. 'image' is a file name inside
     * database/seeders/media/categories/ (a missing file only prints a warning).
     */
    public function run(): void
    {
        $categories = [
            ['slug' => 'wireless-barcode-scanners', 'image' => 'wireless-barcode-scanners.jpg', 'name' => ['uz' => 'Simsiz Shtrix-kod Skanerlari', 'ru' => 'Беспроводные сканеры штрих-кода', 'en' => 'Wireless Barcode Scanners']],
            ['slug' => 'wired-barcode-scanners', 'image' => 'wired-barcode-scanners.jpg', 'name' => ['uz' => 'Simli Shtrix-kod Skanerlari', 'ru' => 'Проводные сканеры штрих-кода', 'en' => 'Wired Barcode Scanners']],
            ['slug' => 'desktop-barcode-scanners', 'image' => 'desktop-barcode-scanners.jpg', 'name' => ['uz' => 'Stol Shtrix-kod Skanerlari', 'ru' => 'Настольные сканеры штрих-кода', 'en' => 'Desktop Barcode Scanners']],
            ['slug' => 'barcode-scanner-modules', 'image' => 'barcode-scanner-modules.jpg', 'name' => ['uz' => 'Shtrix-kod Skaneri Modullar', 'ru' => 'Модули сканеров штрих-кода', 'en' => 'Barcode Scanner Modules']],
            ['slug' => 'data-collectors', 'image' => 'data-collectors.jpg', 'name' => ['uz' => 'Ma\'lumot Yig\'uvchilar', 'ru' => 'Сборщики данных', 'en' => 'Data Collectors']],
        ];

        foreach ($categories as $position => $data) {
            $image = $data['image'] ?? null;
            unset($data['image']);

            // Re-runnable: an existing category keeps whatever was edited in the admin.
            $category = Category::firstOrCreate(['slug' => $data['slug']], $data + ['sort_order' => $position + 1]);

            if ($image) {
                $this->attachSeedMedia($category, 'image', 'categories', $image, prefix: 'category-');
            }
        }
    }
}
