<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class Reseller extends Model
{
    use HasTranslations, \App\Models\Concerns\HasAiPrompt;

    protected $fillable = ['region_id', 'name', 'type', 'phone', 'phone2', 'email', 'website', 'address', 'latitude', 'longitude', 'is_active', 'sort_order'];
    public array $translatable = ['address'];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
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
            $this->website ? "Website: {$this->website}" : '',
            $this->email ? "E-mail: {$this->email}" : '',
        ]);
    }
}
