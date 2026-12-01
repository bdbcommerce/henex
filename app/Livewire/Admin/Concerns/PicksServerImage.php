<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Single-image field for admin forms: a dialog that lists the images already on the
 * server, lets the admin upload a new one straight into that list, and then pick one.
 * The picked file is attached to the model on save (attachPickedImage()).
 *
 * The component must also use Livewire\WithFileUploads. View: livewire.admin.partials.image-picker
 */
trait PicksServerImage
{
    public bool $showImagePicker = false;

    /** Disk-relative path ("images/x.jpg") of the image chosen in the dialog, not yet saved. */
    public ?string $pickedImage = null;

    public $pickerUpload = null;

    public string $pickerSearch = '';

    public int $pickerLimit = 48;

    /** Folder on the public disk every media file lives in (see FlatPathGenerator). */
    private function pickerDir(): string
    {
        return 'images';
    }

    public function openImagePicker(): void
    {
        $this->pickerSearch = '';
        $this->pickerLimit = 48;
        $this->showImagePicker = true;
    }

    public function closeImagePicker(): void
    {
        $this->showImagePicker = false;
        $this->pickerUpload = null;
    }

    public function showMorePickerImages(): void
    {
        $this->pickerLimit += 48;
    }

    /** "Upload to server": the file goes straight into the server list, newest first. */
    public function updatedPickerUpload(): void
    {
        $this->validateOnly('pickerUpload', ['pickerUpload' => 'image|max:4096'], [
            'pickerUpload.image' => 'The file must be an image.',
            'pickerUpload.max'   => 'The image may not be larger than 4 MB.',
        ]);

        $original = $this->pickerUpload->getClientOriginalName();
        $name = time() . '_' . (Str::slug(pathinfo($original, PATHINFO_FILENAME)) ?: 'image')
            . '.' . strtolower($this->pickerUpload->getClientOriginalExtension() ?: $this->pickerUpload->extension());

        $stored = $this->pickerUpload->storeAs($this->pickerDir(), $name, 'public');
        $this->pickerUpload = null;

        if (! $stored) {
            $this->addError('pickerUpload', 'The server could not save the file (check that storage/app/public/images is writable).');

            return;
        }

        $this->pickerSearch = '';
        $this->dispatch('toast', message: 'Uploaded to the server. Click the image to select it.', type: 'success');
    }

    public function pickImage(string $path): void
    {
        if (! $this->isPickableImage($path)) {
            return;
        }

        $this->pickedImage = $path;
        $this->resetErrorBag('pickedImage');
        $this->closeImagePicker();
    }

    public function clearPickedImage(): void
    {
        $this->pickedImage = null;
    }

    public function pickedImageUrl(): ?string
    {
        return $this->pickedImage ? Storage::disk('public')->url($this->pickedImage) : null;
    }

    /**
     * Original images on the server, newest first (generated "-thumb"/"-medium" versions are hidden).
     *
     * @return array{items: array<int, array{path: string, name: string, url: string, thumb: string}>, total: int}
     */
    public function serverImages(): array
    {
        $disk = Storage::disk('public');
        $dir = $disk->path($this->pickerDir());
        $search = Str::lower(trim($this->pickerSearch));

        $files = collect(glob($dir . DIRECTORY_SEPARATOR . '*') ?: [])
            ->filter(fn ($file) => preg_match('/\.(jpe?g|png|webp|gif)$/i', $file) && ! preg_match('/-(thumb|medium)\.webp$/i', $file))
            ->when($search !== '', fn ($c) => $c->filter(fn ($file) => str_contains(Str::lower(basename($file)), $search)))
            ->sortByDesc(fn ($file) => filemtime($file))
            ->values();

        $items = $files->take($this->pickerLimit)->map(function ($file) use ($disk, $dir) {
            $name = basename($file);
            $path = $this->pickerDir() . '/' . $name;
            $thumb = pathinfo($name, PATHINFO_FILENAME) . '-thumb.webp';

            return [
                'path'  => $path,
                'name'  => $name,
                'url'   => $disk->url($path),
                'thumb' => is_file($dir . DIRECTORY_SEPARATOR . $thumb) ? $disk->url($this->pickerDir() . '/' . $thumb) : $disk->url($path),
            ];
        })->all();

        return ['items' => $items, 'total' => $files->count()];
    }

    /**
     * Attach the picked image to the model (call after the model is saved).
     * A file no other record uses is moved into the new media record; a file that is
     * already in use is copied, so removing one never breaks the other.
     */
    protected function attachPickedImage(HasMedia $model, string $collection): void
    {
        $path = $this->pickedImage;
        $this->pickedImage = null;

        if (! $path || ! $this->isPickableImage($path)) {
            return;
        }

        $name = basename($path);
        $inUse = Media::where('disk', 'public')->where('file_name', $name)->exists();

        // Always a new, unused file name: media is stored flat, so a file must never be
        // written onto itself or onto another record's file.
        $clean = preg_replace('/^\d{9,}_/', '', $name);
        $stamp = time();
        do {
            $target = $stamp++ . '_' . $clean;
        } while (Storage::disk('public')->exists($this->pickerDir() . '/' . $target));

        $adder = $model->addMedia(Storage::disk('public')->path($path))->usingFileName($target);

        if ($inUse) {
            $adder->preservingOriginal();
        }

        $adder->toMediaCollection($collection);
    }

    private function isPickableImage(string $path): bool
    {
        return (bool) preg_match('#^' . preg_quote($this->pickerDir(), '#') . '/[^/\\\\]+\.(jpe?g|png|webp|gif)$#i', $path)
            && ! preg_match('/-(thumb|medium)\.webp$/i', $path)
            && Storage::disk('public')->exists($path);
    }
}
