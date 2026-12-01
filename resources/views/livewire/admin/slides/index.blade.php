<div x-data="{ locale: 'uz', deleteId: null }">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-xl font-bold text-neutral-950">Hero Slides</h2>
            <p class="text-sm text-gray-500 mt-1">The base slide is the homepage banner. Copy it to make more slides.</p>
        </div>
        @if(!$showForm)
        <button wire:click="openCreate"
                class="inline-flex items-center gap-1.5 bg-brand text-white text-sm font-semibold px-4 py-2 rounded-lg hover:bg-brand-dark transition">
            <x-admin.icon name="plus" class="w-4 h-4" /> New Slide
        </button>
        @endif
    </div>

    {{-- Create / Edit Form --}}
    @if($showForm)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-sm font-semibold text-gray-700">
                {{ $editingBase ? 'Edit Base Slide (homepage banner)' : ($editingId ? 'Edit Slide' : 'New Slide') }}
            </h3>
            <button wire:click="closeForm" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
        </div>

        <form wire:submit="save" class="space-y-5">

            {{-- Locale tabs --}}
            <div>
                <div class="flex gap-1 mb-4 border-b border-gray-200">
                    @foreach(['uz' => "O'zbek", 'ru' => 'Русский', 'en' => 'English'] as $code => $label)
                    <button type="button" @click="locale = '{{ $code }}'"
                            :class="locale === '{{ $code }}' ? 'border-b-2 border-brand text-brand font-semibold' : 'text-gray-400 hover:text-gray-600'"
                            class="pb-2 px-4 text-sm transition">{{ $label }}</button>
                    @endforeach
                </div>

                @foreach(['uz', 'ru', 'en'] as $code)
                <div x-show="locale === '{{ $code }}'" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Small heading above the title ({{ strtoupper($code) }})</label>
                        <input type="text" wire:model="form.eyebrow.{{ $code }}"
                               class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">
                            Title ({{ strtoupper($code) }})@if($code === 'uz') <span class="text-red-400">*</span>@endif
                        </label>
                        <input type="text" wire:model="form.title.{{ $code }}"
                               class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                        @error("form.title.{$code}") <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Subtitle ({{ strtoupper($code) }})</label>
                        <textarea wire:model="form.subtitle.{{ $code }}" rows="2"
                                  class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand"></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Main button text ({{ strtoupper($code) }})</label>
                            <input type="text" wire:model="form.button_text.{{ $code }}" placeholder="e.g. View Products"
                                   class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Second button text ({{ strtoupper($code) }})</label>
                            <input type="text" wire:model="form.button2_text.{{ $code }}" placeholder="e.g. Where to Buy"
                                   class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- Links + order --}}
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-4 pt-2 border-t border-gray-100">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Main button link</label>
                    <input type="text" wire:model="form.link" placeholder="/products or https://..."
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                    @error('form.link') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Second button link</label>
                    <input type="text" wire:model="form.link2" placeholder="/where-to-buy or https://..."
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                    @error('form.link2') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                @unless($editingBase)
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Sort Order</label>
                    <input type="number" wire:model="form.sort_order"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                </div>
                @endunless
            </div>
            <p class="text-xs text-gray-400 -mt-2">A button is shown only when it has both a text and a link.</p>

            @if($editingBase)
                <p class="text-sm text-gray-500">The base slide is always shown first on the homepage. It cannot be hidden or deleted.</p>
            @else
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" wire:model="form.is_active"
                           class="rounded border-gray-300 text-brand focus:ring-brand">
                    <span>Active (visible on homepage)</span>
                </label>
            @endif

            {{-- Image --}}
            <div class="pt-2 border-t border-gray-100">
                <label class="block text-xs font-semibold text-gray-500 mb-1">Slide Image</label>
                @include('livewire.admin.partials.image-picker', [
                    'currentUrl'   => $editingImage,
                    'removeAction' => 'removeSlideImage',
                ])
                <p class="text-xs text-gray-400 mt-2">Without an image the slide shows the first featured product.</p>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                        wire:loading.attr="disabled" wire:loading.class="opacity-70 cursor-wait"
                        class="bg-brand text-white font-semibold px-6 py-2.5 rounded-lg hover:bg-brand-dark transition text-sm">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Update Slide' : 'Create Slide' }}</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
                <button type="button" wire:click="closeForm"
                        class="px-6 py-2.5 rounded-lg border border-gray-300 text-sm text-gray-600 hover:bg-gray-50 transition">
                    Cancel
                </button>
            </div>
        </form>
    </div>
    @endif

    {{-- Slide list --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm divide-y divide-gray-100">
        @forelse($slides as $slide)
        <div class="flex flex-wrap items-center gap-4 px-5 py-4" wire:key="slide-{{ $slide->id }}">

            {{-- Thumbnail --}}
            @if($slide->hasMedia('slide'))
            <img src="{{ $slide->getFirstMediaUrl('slide') }}" alt=""
                 class="w-16 h-10 object-cover rounded-lg border border-gray-200 shrink-0">
            @else
            <div class="w-16 h-10 rounded-lg bg-gray-100 border border-dashed border-gray-300 shrink-0 flex items-center justify-center text-gray-300 text-xs">auto</div>
            @endif

            {{-- Info --}}
            <div class="flex-1 min-w-[10rem]">
                <p class="font-semibold text-sm truncate">
                    {{ $slide->getTranslation('title', 'uz') ?: $slide->getTranslation('title', 'en') }}
                </p>
                <p class="text-xs text-gray-400 truncate">{{ $slide->getTranslation('subtitle', 'uz') }}</p>
            </div>

            @if($slide->is_base)
                <span class="bg-brand/10 text-brand-dark text-xs font-semibold px-2 py-0.5 rounded-full">Base · always shown</span>
            @else
                {{-- Sort --}}
                <div class="flex flex-col gap-0.5">
                    <button wire:click="moveUp({{ $slide->id }})"
                            class="text-gray-400 hover:text-gray-700 p-0.5 leading-none" title="Move up">
                        <x-admin.icon name="chevron-up" class="w-4 h-4" />
                    </button>
                    <button wire:click="moveDown({{ $slide->id }})"
                            class="text-gray-400 hover:text-gray-700 p-0.5 leading-none" title="Move down">
                        <x-admin.icon name="chevron-down" class="w-4 h-4" />
                    </button>
                </div>

                <span class="{{ $slide->is_active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-400' }} text-xs font-semibold px-2 py-0.5 rounded-full">
                    {{ $slide->is_active ? 'Active' : 'Hidden' }}
                </span>

                <button wire:click="toggleActive({{ $slide->id }})"
                        class="text-xs px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50 transition">
                    {{ $slide->is_active ? 'Hide' : 'Show' }}
                </button>
            @endif

            {{-- Actions --}}
            <button wire:click="openEdit({{ $slide->id }})"
                    class="text-xs px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50 transition">
                Edit
            </button>
            <button wire:click="duplicate({{ $slide->id }})" title="Create a new slide from this one"
                    class="text-xs px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50 transition">
                Copy
            </button>
            @unless($slide->is_base)
            <button type="button" @click="deleteId = {{ $slide->id }}"
                    class="text-xs text-red-500 hover:text-red-700 px-2 transition">
                Delete
            </button>
            @endunless
        </div>
        @empty
        <div class="px-5 py-12 text-center text-gray-400 text-sm">
            No slides yet. Click <span class="font-semibold text-gray-600">"+ New Slide"</span> to add one.
        </div>
        @endforelse
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="deleteId" x-transition class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" style="display: none">
        <div class="bg-white rounded-xl shadow-lg max-w-sm w-full" @click.stop>
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="text-lg font-bold text-neutral-950">Delete Slide?</h3>
            </div>
            <div class="px-6 py-4">
                <p class="text-gray-600">This will permanently remove the slide from the homepage. This action cannot be undone.</p>
            </div>
            <div class="px-6 py-4 border-t border-gray-100 flex gap-3 justify-end">
                <button type="button" @click="deleteId = null"
                        class="px-4 py-2 text-gray-600 rounded-lg hover:bg-gray-100 transition font-medium">
                    Cancel
                </button>
                <button type="button" @click="$wire.delete(deleteId); deleteId = null"
                        class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-medium">
                    Delete
                </button>
            </div>
        </div>
    </div>
</div>
