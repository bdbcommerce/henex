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

    private const LINK_RULE = ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https?://|mailto:|tel:)#i'];

    public bool $showForm = false;
    public ?int $editingId = null;
    public bool $editingBase = false;
    public bool $editingProtected = false;

    public array $form = [];

    public function mount(): void
    {
        $this->resetForm();
    }

    public function openCreate(string $kind = Slide::KIND_BANNER): void
    {
        $this->resetForm();
        $this->form['kind'] = $kind === Slide::KIND_IMAGE ? Slide::KIND_IMAGE : Slide::KIND_BANNER;
        $this->form['sort_order'] = (int) Slide::max('sort_order') + 1;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $slide = Slide::findOrFail($id);
        $this->resetForm();
        $this->editingId = $id;
        $this->editingBase = $slide->is_base;
        $this->editingProtected = $slide->is_protected;

        foreach (self::TEXT_FIELDS as $field) {
            $this->form[$field] = array_merge($this->form[$field], $slide->getTranslations($field));
        }
        $this->form['kind'] = $slide->kind;
        $this->form['link'] = $slide->link ?? '';
        $this->form['link2'] = $slide->link2 ?? '';
        $this->form['sort_order'] = $slide->sort_order;
        $this->form['is_active'] = $slide->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $slide = $this->editingId ? Slide::findOrFail($this->editingId) : new Slide();
        $kind = $slide->exists ? $slide->kind : ($this->form['kind'] === Slide::KIND_IMAGE ? Slide::KIND_IMAGE : Slide::KIND_BANNER);
        $isImage = $kind === Slide::KIND_IMAGE;

        $this->validate([
            'form.title.uz' => 'required|min:2',
            'form.link'     => self::LINK_RULE,
            'form.link2'    => self::LINK_RULE,
            // A wide image banner is nothing without its picture.
            'pickedImage'   => $isImage && ! $slide->imageUrl() ? 'required' : 'nullable',
        ], [
            'form.title.uz.required' => $isImage ? 'Name (Uzbek) is required.' : 'Title (Uzbek) is required.',
            'form.link.regex'        => 'A link starts with / (a page of this site) or with https://',
            'form.link2.regex'       => 'A link starts with / (a page of this site) or with https://',
            'pickedImage.required'   => 'Please choose an image.',
        ]);

        $slide->fill([
            'kind'       => $kind,
            'link'       => trim($this->form['link']) ?: null,
            'link2'      => $isImage ? null : (trim($this->form['link2']) ?: null),
            'sort_order' => (int) $this->form['sort_order'],
            'is_active'  => $slide->is_base ? true : (bool) $this->form['is_active'],   // the base slide is always shown
        ]);
        foreach (self::TEXT_FIELDS as $field) {
            // An image banner only has a name (its alt text); the other texts are not shown.
            $slide->setTranslations($field, $isImage && $field !== 'title' ? [] : $this->form[$field]);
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

    /** Remove the picture staff picked; the slide falls back to its default (or the featured product). */
    public function removeSlideImage(): void
    {
        if ($this->editingId) {
            Slide::find($this->editingId)?->clearMediaCollection('slide');
            $this->dispatch('toast', message: 'Image removed.', type: 'success');
        }
    }

    /** New slide with the same kind, texts, links and image; starts hidden so it can be edited first. */
    public function duplicate(int $id): void
    {
        $source = Slide::findOrFail($id);

        $copy = new Slide();
        foreach (self::TEXT_FIELDS as $field) {
            $copy->setTranslations($field, $source->getTranslations($field));
        }
        $copy->kind = $source->kind;
        $copy->link = $source->link;
        $copy->link2 = $source->link2;
        $copy->default_image = $source->default_image;   // a copied henex.cn banner keeps its picture until replaced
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

    /** Reorders a slide among the other slides of its kind; the base slide always stays first. */
    private function swapWithNeighbour(int $id, int $direction): void
    {
        $moving = Slide::findOrFail($id);
        if ($moving->is_base) {
            return;
        }

        $slides = Slide::where('is_base', false)->kind($moving->kind)->ordered()->get()->values();
        $index = $slides->search(fn ($s) => $s->id === $id);
        if ($index === false || ! $slides->has($index + $direction)) {
            return;
        }

        // Swap the two sort orders; if they were equal, renumber the whole group instead.
        $other = $slides[$index + $direction];
        if ($moving->sort_order !== $other->sort_order) {
            [$a, $b] = [$moving->sort_order, $other->sort_order];
            Slide::whereKey($moving->id)->update(['sort_order' => $b]);
            Slide::whereKey($other->id)->update(['sort_order' => $a]);
        } else {
            $slides->splice($index, 1);
            $slides->splice($index + $direction, 0, [$moving]);
            $start = (int) $slides->min('sort_order');
            foreach ($slides->values() as $position => $slide) {
                Slide::whereKey($slide->id)->update(['sort_order' => $start + $position]);
            }
        }
        cache()->forget('slides');
    }

    public function delete(int $id): void
    {
        $slide = Slide::findOrFail($id);
        if (! $slide->canBeDeleted()) {
            $this->dispatch('toast',
                message: $slide->is_base ? 'The base slide cannot be deleted.' : 'A henex.cn banner cannot be deleted. Hide it instead.',
                type: 'error');

            return;
        }

        $slide->delete();
        cache()->forget('slides');
        $this->dispatch('toast', message: 'Slide deleted.', type: 'success');
    }

    public function render()
    {
        $all = Slide::ordered()->with('media')->get();
        $editing = $this->editingId ? $all->firstWhere('id', $this->editingId) : null;

        return view('livewire.admin.slides.index', [
            'heroSlides'   => $all->where('kind', Slide::KIND_BANNER)->values(),
            'imageSlides'  => $all->where('kind', Slide::KIND_IMAGE)->values(),
            'editingImage' => $editing?->getFirstMediaUrl('slide') ?: null,
            'defaultImage' => $editing?->default_image ? asset($editing->default_image) : null,
        ])->layout('layouts.admin');
    }

    private function resetForm(): void
    {
        $empty = ['uz' => '', 'ru' => '', 'en' => ''];
        $this->form = [
            'kind'         => Slide::KIND_BANNER,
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
        $this->editingProtected = false;
        $this->pickedImage = null;
        $this->showImagePicker = false;
    }
}
