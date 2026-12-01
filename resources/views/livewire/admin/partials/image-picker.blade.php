{{--
    Single-image field backed by App\Livewire\Admin\Concerns\PicksServerImage.
    Variables: $currentUrl (saved image or null), $removeAction (Livewire method that removes
    the saved image, optional), $previewClass (optional size classes for the preview).
--}}
@php
    $previewClass ??= 'w-28 h-20';
    $removeAction ??= null;
    $pickedUrl = $this->pickedImageUrl();
@endphp

<div class="flex items-center gap-4">
    @if($pickedUrl)
        <img src="{{ $pickedUrl }}" alt="" class="{{ $previewClass }} object-cover rounded-lg border-2 border-brand">
    @elseif($currentUrl)
        <img src="{{ $currentUrl }}" alt="" class="{{ $previewClass }} object-cover rounded-lg border border-gray-200">
    @else
        <div class="{{ $previewClass }} rounded-lg bg-gray-100 border border-dashed border-gray-300 flex items-center justify-center text-gray-300 text-xs">No image</div>
    @endif

    <div class="flex-1 space-y-1">
        <button type="button" wire:click="openImagePicker"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold bg-brand/10 text-brand hover:bg-brand/20 transition">
            {{ $pickedUrl || $currentUrl ? 'Change image' : 'Choose image' }}
        </button>

        @if($pickedUrl)
            <p class="text-xs text-green-600">
                {{ basename($pickedImage) }} selected. It is applied when you save.
                <button type="button" wire:click="clearPickedImage" class="ml-1 text-gray-400 underline hover:text-gray-700">Undo</button>
            </p>
        @elseif($currentUrl && $removeAction)
            <button type="button" wire:click="{{ $removeAction }}" wire:confirm="Remove this image?" class="block text-xs text-red-500 hover:text-red-700">Remove current image</button>
        @endif

        @error('pickedImage') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
    </div>
</div>

@if($showImagePicker)
    @php $server = $this->serverImages(); @endphp
    <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" wire:click.self="closeImagePicker" wire:key="image-picker">
        <div class="bg-white rounded-xl shadow-lg max-w-4xl w-full max-h-[88vh] flex flex-col">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between shrink-0">
                <h3 class="text-sm font-semibold text-gray-700">Images on the server</h3>
                <button type="button" wire:click="closeImagePicker" class="text-gray-400 hover:text-gray-700 transition" aria-label="Close">
                    <x-admin.icon name="close" class="w-4 h-4" />
                </button>
            </div>

            <div class="px-6 py-3 border-b border-gray-100 flex flex-wrap items-center gap-3 shrink-0">
                <input type="search" wire:model.live.debounce.300ms="pickerSearch" placeholder="Search by file name…"
                       class="flex-1 min-w-[12rem] rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">

                <label class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold bg-brand text-white hover:bg-brand-dark transition cursor-pointer">
                    <span wire:loading.remove wire:target="pickerUpload">Upload to server</span>
                    <span wire:loading wire:target="pickerUpload">Uploading…</span>
                    <input type="file" wire:model="pickerUpload" accept="image/*" class="sr-only">
                </label>
            </div>
            @error('pickerUpload') <p class="px-6 pt-2 text-red-500 text-xs">{{ $message }}</p> @enderror

            <div class="px-6 py-4 overflow-y-auto">
                @if(count($server['items']))
                    <p class="text-xs text-gray-500 mb-3">Click an image to select it. Newest first, {{ $server['total'] }} {{ Str::plural('image', $server['total']) }}.</p>
                    <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-6 gap-3">
                        @foreach($server['items'] as $file)
                            <button type="button" wire:click="pickImage(@js($file['path']))" wire:key="pick-{{ md5($file['path']) }}" title="{{ $file['name'] }}"
                                    class="group text-left rounded-lg border {{ $pickedImage === $file['path'] ? 'border-brand ring-2 ring-brand/30' : 'border-gray-200 hover:border-brand' }} overflow-hidden transition">
                                <span class="block aspect-square bg-gray-50">
                                    <img src="{{ $file['thumb'] }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-contain">
                                </span>
                                <span class="block px-2 py-1 text-[11px] text-gray-500 truncate group-hover:text-brand">{{ $file['name'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    @if($server['total'] > count($server['items']))
                        <div class="mt-4 text-center">
                            <button type="button" wire:click="showMorePickerImages" class="px-4 py-2 rounded-lg text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50 transition">
                                Show more ({{ $server['total'] - count($server['items']) }} left)
                            </button>
                        </div>
                    @endif
                @else
                    <p class="py-10 text-center text-sm text-gray-400">
                        {{ $pickerSearch !== '' ? 'No images match this search.' : 'No images on the server yet. Use "Upload to server".' }}
                    </p>
                @endif
            </div>
        </div>
    </div>
@endif
