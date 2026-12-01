<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

class KnowledgeArticle extends Model implements HasMedia
{
    use HasTranslations, InteractsWithMedia, HasAutoSlug, \App\Models\Concerns\HasAiPrompt;

    // Auto slug (fixed after creation: referenced by seeders / bot / MCP)
    protected array $slugSourceFields = ['title'];
    protected bool $slugFollowsSource = false;

    protected function slugSource(): string
    {
        return $this->firstTranslation('title');
    }

    protected $fillable = ['slug', 'title', 'keywords', 'answer', 'is_active', 'sort_order', 'views'];
    public array $translatable = ['title', 'keywords', 'answer'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function registerMediaCollections(): void
    {
        // Configuration barcodes the client scans with the device (sent as photos by the bot)
        $this->addMediaCollection('barcodes')->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
        // Manuals / setting guides (sent as documents by the bot)
        $this->addMediaCollection('manuals')->acceptsMimeTypes(['application/pdf']);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Chatbot fact sheet generated from this support guide's data. */
    public function defaultAiPrompt(): string
    {
        return $this->aiLines([
            'Support guide: ' . $this->aiText('title') . '.',
            $this->aiText('keywords') !== '' ? 'Use when the customer asks about: ' . $this->aiText('keywords') . '.' : '',
            'Answer: ' . $this->aiText('answer', 3000),
            $this->getMedia('barcodes')->isNotEmpty() ? 'This guide has setting barcodes the customer must scan — send them to its page; never describe or invent a barcode.' : '',
            'Page: ' . route('support.show', $this->slug, false),
        ]);
    }
}
