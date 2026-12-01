<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Industry extends Model
{
    use HasTranslations, HasAutoSlug, \App\Models\Concerns\HasAiPrompt;

    // Auto slug (fixed after creation: referenced by seeders / bot / MCP)
    protected array $slugSourceFields = ['name'];
    protected bool $slugFollowsSource = false;

    protected function slugSource(): string
    {
        return $this->firstTranslation('name');
    }

    protected $fillable = ['slug', 'name', 'emoji', 'sort_order', 'is_active'];
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Categories recommended to clients of this industry. */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function telegramUsers(): HasMany
    {
        return $this->hasMany(TelegramUser::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /** Chatbot fact sheet generated from this industry's data. */
    public function defaultAiPrompt(): string
    {
        $this->loadMissing(['categories']);

        return $this->aiLines([
            'Industry / use case: ' . $this->aiText('name') . '.',
            $this->categories->isNotEmpty()
                ? 'Recommend scanners from these categories first: ' . $this->categories->map(fn ($c) => $c->getTranslation('name', 'en'))->join(', ') . '.'
                : 'No specific category is tied to this industry — ask what codes are scanned (1D or 2D, printed or on a screen) and how far.',
        ]);
    }
}
