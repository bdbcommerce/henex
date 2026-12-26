<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class Reseller extends Model
{
    use HasTranslations, \App\Models\Concerns\HasAiPrompt;

    protected $fillable = ['region_id', 'name', 'type', 'phone', 'phone2', 'email', 'website', 'address', 'map_url', 'latitude', 'longitude', 'is_active', 'sort_order'];
    public array $translatable = ['address'];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** Yandex Maps link: the one pasted in the admin, else built from the coordinates. */
    public function mapLink(): ?string
    {
        if ($this->map_url) {
            return $this->map_url;
        }

        return $this->latitude && $this->longitude
            ? \App\Support\YandexMaps::pointUrl($this->latitude, $this->longitude)
            : null;
    }

    /** Chatbot fact sheet generated from this reseller's data. */
    public function defaultAiPrompt(): string
    {
        $this->loadMissing(['region']);
        $role = ['reseller' => 'Reseller (sells Henex scanners)', 'service_center' => 'Service center (repairs and warranty)', 'both' => 'Reseller and service center'][$this->type] ?? 'Reseller';

        return $this->aiLines([
            "{$role}: {$this->name}. Region: " . ($this->region?->getTranslation('name', 'en') ?: 'not set') . '.',
            'Phone: ' . (implode(', ', array_filter([$this->phone, $this->phone2])) ?: 'not listed') . '.',
            $this->aiText('address') !== '' ? 'Address: ' . $this->aiText('address') . '.' : '',
            $this->mapLink() ? "Yandex Maps: {$this->mapLink()}" : '',
            $this->website ? "Website: {$this->website}" : '',
            $this->email ? "E-mail: {$this->email}" : '',
        ]);
    }
}
