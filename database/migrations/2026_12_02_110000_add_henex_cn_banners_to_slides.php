<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wide image banners, and the six home-page banners of henex.cn as defaults.
 *
 * A slide is now one of two kinds: "banner" (our hero layout: texts, buttons, image) or
 * "image" (a wide 16:5 picture shown in the strip under the hero). The henex.cn banners are
 * image slides marked protected: they can be edited, hidden and copied, but not deleted.
 * Their pictures ship with the site (public/images/banners) and are used until staff pick
 * another image for the slide.
 */
return new class extends Migration
{
    /** In henex.cn's order: file, link on our site, label (also the image's alt text). */
    private array $banners = [
        ['henex-h310rc.gif',        '/products/h310rc',                   'H310RC — 2D wireless barcode scanner'],
        ['henex-desktop-2d.gif',    '/category/desktop-barcode-scanners', '2D desktop barcode scanners'],
        ['henex-4208-series.gif',   '/products/hc-4208',                  'HC-4208 series — 2D barcode scanners'],
        ['henex-h500-wearable.gif', '/products/h500',                     'H500 — 2D wearable scanner'],
        ['henex-h4.gif',            '/products/h4',                       'H4 — enterprise mobile computer'],
        ['henex-h5.gif',            '/products/h5',                       'H5 — enterprise mobile computer'],
    ];

    public function up(): void
    {
        Schema::table('slides', function (Blueprint $table) {
            $table->string('kind', 20)->default('banner')->after('is_base');
            $table->boolean('is_protected')->default(false)->after('kind');
            $table->string('default_image', 255)->nullable()->after('link2');
        });

        $next = (int) DB::table('slides')->max('sort_order');

        foreach ($this->banners as [$file, $link, $label]) {
            $image = 'images/banners/' . $file;
            if (DB::table('slides')->where('default_image', $image)->exists()) {
                continue;
            }

            DB::table('slides')->insert([
                'is_base'       => false,
                'kind'          => 'image',
                'is_protected'  => true,
                'is_active'     => true,
                'sort_order'    => ++$next,
                'title'         => json_encode(['uz' => $label, 'ru' => $label, 'en' => $label], JSON_UNESCAPED_UNICODE),
                'link'          => $link,
                'default_image' => $image,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('slides')->where('is_protected', true)->delete();

        Schema::table('slides', function (Blueprint $table) {
            $table->dropColumn(['kind', 'is_protected', 'default_image']);
        });
    }
};
