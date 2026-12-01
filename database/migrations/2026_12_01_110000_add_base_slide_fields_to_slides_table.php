<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turns the fixed homepage banner into an editable "base" slide: every hero slide now
 * uses the banner layout (eyebrow, title, subtitle, two buttons, image). The base slide
 * is created here from the banner's former texts and can never be deleted or hidden.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slides', function (Blueprint $table) {
            $table->boolean('is_base')->default(false)->after('id');
            $table->json('eyebrow')->nullable()->after('link');
            $table->json('button2_text')->nullable()->after('button_text');
            $table->string('link2', 255)->nullable()->after('button2_text');
        });

        if (DB::table('slides')->where('is_base', true)->exists()) {
            return;
        }

        $text = fn (string $key) => json_encode(
            collect(['uz', 'ru', 'en'])->mapWithKeys(fn ($locale) => [$locale => trans($key, [], $locale)])->all(),
            JSON_UNESCAPED_UNICODE,
        );

        DB::table('slides')->insert([
            'is_base'      => true,
            'is_active'    => true,
            'sort_order'   => (int) DB::table('slides')->min('sort_order') - 1,
            'eyebrow'      => $text('site.home.hero_eyebrow'),
            'title'        => $text('site.home.hero_title'),
            'subtitle'     => $text('site.home.hero_subtitle'),
            'button_text'  => $text('site.home.hero_cta'),
            'link'         => '/products',
            'button2_text' => $text('site.nav.where_to_buy'),
            'link2'        => '/where-to-buy',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('slides')->where('is_base', true)->delete();

        Schema::table('slides', function (Blueprint $table) {
            $table->dropColumn(['is_base', 'eyebrow', 'button2_text', 'link2']);
        });
    }
};
