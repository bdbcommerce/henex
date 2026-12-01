<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

/**
 * Homepage slide, of one of two kinds:
 *  - "banner": our hero layout (texts, two buttons, image). Exactly one is the base slide
 *    (is_base): the original homepage banner, always first, never deleted or hidden.
 *  - "image": a wide 16:5 picture in the strip under the hero. The henex.cn banners are
 *    image slides marked is_protected: they can be edited, hidden and copied, not deleted.
 */
class Slide extends Model implements HasMedia
{
    use HasTranslations, InteractsWithMedia;

    public const KIND_BANNER = 'banner';
    public const KIND_IMAGE = 'image';

    protected $fillable = ['kind', 'sort_order', 'is_active', 'link', 'eyebrow', 'title', 'subtitle', 'button_text', 'button2_text', 'link2'];

    protected $casts = ['is_base' => 'boolean', 'is_protected' => 'boolean', 'is_active' => 'boolean'];

    protected $attributes = ['kind' => self::KIND_BANNER];

    public array $translatable = ['eyebrow', 'title', 'subtitle', 'button_text', 'button2_text'];

    protected static function booted(): void
    {
        static::saving(function (Slide $slide) {
            if ($slide->is_base) {
                $slide->is_active = true;
                $slide->kind = self::KIND_BANNER;
            }
        });

        static::deleting(fn (Slide $slide) => ! $slide->is_base && ! $slide->is_protected);
    }

    /** Base slide first, then by sort order. */
    public function scopeOrdered($query)
    {
        return $query->orderByDesc('is_base')->orderBy('sort_order')->orderBy('id');
    }

    public function scopeKind($query, string $kind)
    {
        return $query->where('kind', $kind);
    }

    public function isImage(): bool
    {
        return $this->kind === self::KIND_IMAGE;
    }

    public function canBeDeleted(): bool
    {
        return ! $this->is_base && ! $this->is_protected;
    }

    /** The slide's picture: the one staff picked, else the built-in default (henex.cn banners), else null. */
    public function imageUrl(): ?string
    {
        return $this->getFirstMediaUrl('slide') ?: ($this->default_image ? asset($this->default_image) : null);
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
