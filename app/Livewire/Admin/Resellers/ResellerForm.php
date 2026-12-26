<?php
namespace App\Livewire\Admin\Resellers;
use App\Models\Region;
use App\Models\Reseller;
use App\Support\YandexMaps;
use Livewire\Component;
class ResellerForm extends Component
{
    use \App\Livewire\Admin\Concerns\EditsAiPrompt;

    protected function aiPromptModel(): ?\Illuminate\Database\Eloquent\Model
    {
        return $this->reseller?->exists ? $this->reseller : null;
    }

    public ?Reseller $reseller = null;
    public array $form = ['region_id'=>'','name'=>'','type'=>'reseller','phone'=>'','phone2'=>'','email'=>'','website'=>'','is_active'=>true,'sort_order'=>0,'address'=>['uz'=>'','ru'=>'','en'=>''],'map_url'=>''];
    public function mount(?Reseller $reseller = null): void
    {
        if ($reseller?->exists) {
            $this->reseller = $reseller;
            $this->form = array_merge($this->form, $reseller->only(['region_id','name','type','phone','phone2','email','website','is_active','sort_order']));
            $this->form['map_url'] = $reseller->mapLink() ?? '';
            $this->form['address'] = $reseller->getTranslations('address');
        }
    }
    public function save(): void
    {
        $this->form['map_url'] = trim((string) $this->form['map_url']);

        $this->validate([
            'form.name'      => 'required|min:2',
            'form.region_id' => 'required|exists:regions,id',
            'form.type'      => 'required|in:reseller,service_center,both',
            'form.email'     => 'nullable|email',
            'form.website'   => 'nullable|url',
            'form.map_url'   => ['nullable', 'max:2000', 'regex:' . YandexMaps::URL_PATTERN],
        ], [
            'form.name.required'      => 'Reseller name is required.',
            'form.region_id.required' => 'Please select a region.',
            'form.map_url.regex'      => 'Paste a Yandex Maps link, e.g. https://yandex.uz/maps/...',
        ]);

        $this->reseller ??= new Reseller;
        $attributes = array_diff_key($this->form, ['address' => '']);
        $attributes['map_url'] = $attributes['map_url'] !== '' ? $attributes['map_url'] : null;
        // Coordinates feed the search-engine data. Take them from the link; a changed link without any clears the old ones.
        if ($attributes['map_url'] !== $this->reseller->mapLink()) {
            $point = YandexMaps::coordinates((string) $attributes['map_url']);
            $attributes['latitude'] = $point['latitude'] ?? null;
            $attributes['longitude'] = $point['longitude'] ?? null;
        }
        $attributes['region_id'] = $attributes['region_id'] !== '' ? $attributes['region_id'] : null;
        $this->reseller->fill($attributes);
        $this->reseller->setTranslations('address', $this->form['address']);
        $this->reseller->save();
        $this->saveAiPrompt($this->reseller);
        session()->flash('success', 'Reseller saved successfully.');
        $this->redirect(route('admin.resellers.index'));
    }
    public function render()
    {
        $regions = Region::orderBy('sort_order')->get();
        return view('livewire.admin.resellers.form', compact('regions'))->layout('layouts.admin');
    }
}
