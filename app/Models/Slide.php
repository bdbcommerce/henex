<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

/**
 * Homepage hero slide. Exactly one slide is the "base" (is_base): the original homepage
 * banner. It is always shown first, and can be edited and copied but never deleted or hidden.
 */
class Slide extends Model implements HasMedia
{
    use HasTranslations, InteractsWithMedia;

    protected $fillable = ['sort_order', 'is_active', 'link', 'eyebrow', 'title', 'subtitle', 'button_text', 'button2_text', 'link2'];

    protected $casts = ['is_base' => 'boolean', 'is_active' => 'boolean'];

    public array $translatable = ['eyebrow', 'title', 'subtitle', 'button_text', 'button2_text'];

    protected static function booted(): void
    {
        static::saving(function (Slide $slide) {
            if ($slide->is_base) {
                $slide->is_active = true;
            }
        });

        static::deleting(fn (Slide $slide) => ! $slide->is_base);
    }

    /** Base slide first, then by sort order. */
    public function scopeOrdered($query)
    {
        return $query->orderByDesc('is_base')->orderBy('sort_order')->orderBy('id');
    }

    /** Turns a stored link ("/products" or a full URL) into an href; null when empty or not a plain web link. */
    public static function href(?string $link): ?string
    {
        $link = trim((string) $link);

        return match (true) {
            $link === '' => null,
            (bool) preg_match('#^https?://|^(mailto|tel):#i', $link) => $link,
            (bool) preg_match('#^/(?!/)#', $link) => url($link),
            default => null,   // javascript:, data:, protocol-relative and anything else is never rendered
        };
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('slide')->singleFile();
    }
}
