<?php

namespace App\Livewire\Admin\Slides;

use App\Livewire\Admin\Concerns\PicksServerImage;
use App\Models\Slide;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class SlideIndex extends Component
{
    use WithFileUploads, PicksServerImage;

    private const TEXT_FIELDS = ['eyebrow', 'title', 'subtitle', 'button_text', 'button2_text'];

    public bool $showForm = false;
    public ?int $editingId = null;
    public bool $editingBase = false;

    public array $form = [];

    public function mount(): void
    {
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $slide = Slide::findOrFail($id);
        $this->resetForm();
        $this->editingId = $id;
        $this->editingBase = $slide->is_base;

        foreach (self::TEXT_FIELDS as $field) {
            $this->form[$field] = array_merge($this->form[$field], $slide->getTranslations($field));
        }
        $this->form['link'] = $slide->link ?? '';
        $this->form['link2'] = $slide->link2 ?? '';
        $this->form['sort_order'] = $slide->sort_order;
        $this->form['is_active'] = $slide->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'form.title.uz' => 'required|min:2',
            'form.link'     => ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https?://|mailto:|tel:)#i'],
            'form.link2'    => ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https?://|mailto:|tel:)#i'],
        ], [
            'form.link.regex'        => 'A link starts with / (a page of this site) or with https://',
            'form.link2.regex'       => 'A link starts with / (a page of this site) or with https://',
            'form.title.uz.required' => 'Title (Uzbek) is required.',
        ]);

        $slide = $this->editingId ? Slide::findOrFail($this->editingId) : new Slide();
        $slide->fill([
            'link'       => trim($this->form['link']) ?: null,
            'link2'      => trim($this->form['link2']) ?: null,
            'sort_order' => (int) $this->form['sort_order'],
            'is_active'  => $slide->is_base ? true : (bool) $this->form['is_active'],   // the base slide is always shown
        ]);
        foreach (self::TEXT_FIELDS as $field) {
            $slide->setTranslations($field, $this->form[$field]);
        }
        $slide->save();

        $this->attachPickedImage($slide, 'slide');

        cache()->forget('slides');
        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('toast', message: 'Slide saved.', type: 'success');
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    /** Remove the slide's own image; it then shows the featured product photo again. */
    public function removeSlideImage(): void
    {
        if ($this->editingId) {
            Slide::find($this->editingId)?->clearMediaCollection('slide');
            $this->dispatch('toast', message: 'Image removed.', type: 'success');
        }
    }

    /** New slide with the same texts, links and image; starts hidden so it can be edited first. */
    public function duplicate(int $id): void
    {
        $source = Slide::findOrFail($id);

        $copy = new Slide();
        foreach (self::TEXT_FIELDS as $field) {
            $copy->setTranslations($field, $source->getTranslations($field));
        }
        $copy->link = $source->link;
        $copy->link2 = $source->link2;
        $copy->is_active = false;
        $copy->sort_order = (int) Slide::max('sort_order') + 1;
        $copy->save();

        if ($image = $source->getFirstMedia('slide')) {
            $stamp = time();
            do {
                $name = $stamp++ . '_' . preg_replace('/^\d{9,}_/', '', $image->file_name);
            } while (Storage::disk('public')->exists('images/' . $name));

            $copy->addMedia($image->getPath())->preservingOriginal()->usingFileName($name)->toMediaCollection('slide');
        }

        cache()->forget('slides');
        $this->openEdit($copy->id);
        $this->dispatch('toast', message: 'Slide copied. Edit it, then tick "Active" to show it.', type: 'success');
    }

    public function toggleActive(int $id): void
    {
        $slide = Slide::findOrFail($id);
        if ($slide->is_base) {
            $this->dispatch('toast', message: 'The base slide is always shown.', type: 'error');

            return;
        }

        $slide->update(['is_active' => ! $slide->is_active]);
        cache()->forget('slides');
        $this->dispatch('toast', message: $slide->is_active ? 'Slide shown on homepage.' : 'Slide hidden from homepage.', type: 'success');
    }

    public function moveUp(int $id): void
    {
        $this->swapWithNeighbour($id, -1);
    }

    public function moveDown(int $id): void
    {
        $this->swapWithNeighbour($id, 1);
    }

    /** Reorders the non-base slides; the base slide always stays first. */
    private function swapWithNeighbour(int $id, int $direction): void
    {
        $slides = Slide::where('is_base', false)->ordered()->get()->values();
        $index = $slides->search(fn ($s) => $s->id === $id);
        $other = $index === false ? null : $slides->get($index + $direction);
        if (! $other) {
            return;
        }

        // Renumber so two slides can never share a sort order.
        $slides->splice($index, 1);
        $slides->splice($index + $direction, 0, [Slide::find($id)]);
        foreach ($slides->values() as $position => $slide) {
            Slide::whereKey($slide->id)->update(['sort_order' => $position + 1]);
        }
        cache()->forget('slides');
    }

    public function delete(int $id): void
    {
        $slide = Slide::findOrFail($id);
        if ($slide->is_base) {
            $this->dispatch('toast', message: 'The base slide cannot be deleted.', type: 'error');

            return;
        }

        $slide->delete();
        cache()->forget('slides');
        $this->dispatch('toast', message: 'Slide deleted.', type: 'success');
    }

    public function render()
    {
        $slides = Slide::ordered()->with('media')->get();
        $editingImage = $this->editingId ? $slides->firstWhere('id', $this->editingId)?->getFirstMediaUrl('slide') : null;

        return view('livewire.admin.slides.index', compact('slides', 'editingImage'))->layout('layouts.admin');
    }

    private function resetForm(): void
    {
        $empty = ['uz' => '', 'ru' => '', 'en' => ''];
        $this->form = [
            'eyebrow'      => $empty,
            'title'        => $empty,
            'subtitle'     => $empty,
            'button_text'  => $empty,
            'button2_text' => $empty,
            'link'         => '',
            'link2'        => '',
            'sort_order'   => 0,
            'is_active'    => true,
        ];
        $this->editingId = null;
        $this->editingBase = false;
        $this->pickedImage = null;
        $this->showImagePicker = false;
    }
}
