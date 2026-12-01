<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    use HasTranslations, InteractsWithMedia, HasAutoSlug, \App\Models\Concerns\HasAiPrompt;

    // Auto slug (public URL: slug follows the source, old slugs 301-redirect)
    protected array $slugSourceFields = ['sku', 'name'];
    protected bool $slugFollowsSource = true;

    protected function slugSource(): string
    {
        return $this->sku ?: $this->firstTranslation('name');
    }

    protected $fillable = ['sku', 'recommended_price', 'slug', 'is_featured', 'is_active', 'sort_order', 'name', 'short_description', 'description', 'meta_title', 'meta_description'];
    protected $casts = ['is_featured' => 'boolean', 'is_active' => 'boolean', 'recommended_price' => 'integer'];
    public array $translatable = ['name', 'short_description', 'description', 'meta_title', 'meta_description'];

    /** Recommended price as shown on the site, e.g. "1 250 000 so'm"; null when no price is set. */
    public function formattedPrice(): ?string
    {
        if (! $this->recommended_price) {
            return null;
        }

        return number_format($this->recommended_price, 0, '.', " ") . " " . __('site.product.currency');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('documents');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(400)->height(400)
            ->format('webp')
            ->performOnCollections('gallery');

        $this->addMediaConversion('medium')
            ->width(800)
            ->format('webp')
            ->performOnCollections('gallery');
    }

    /** Chatbot fact sheet generated from this product's data. */
    public function defaultAiPrompt(): string
    {
        $this->loadMissing(['categories', 'attributeValues.attribute']);

        $specs = $this->attributeValues
            ->filter(fn ($v) => $v->attribute)
            ->groupBy('attribute_id')
            ->map(fn ($values) => $values->first()->attribute->getTranslation('name', 'en') . ': '
                . $values->map(fn ($v) => $v->getTranslation('value', 'en'))->join(', '))
            ->join('; ');

        return $this->aiLines([
            'Product ' . ($this->sku ?: $this->slug) . ': ' . $this->aiText('name') . ' — ' . $this->aiText('short_description') . '.',
            'Categories: ' . ($this->categories->map(fn ($c) => $c->getTranslation('name', 'en'))->join(', ') ?: 'none') . '.',
            $specs !== '' ? "Specifications: {$specs}." : '',
            'Details: ' . $this->aiText('description', 420),
            $this->recommended_price
                ? 'Recommended price: ' . number_format($this->recommended_price, 0, '.', ' ') . ' UZS (reseller prices may differ).'
                : 'Recommended price: not set — the price is given by a reseller or on request.',
            'Page: ' . route('products.show', $this->slug, false),
        ]);
    }
}
