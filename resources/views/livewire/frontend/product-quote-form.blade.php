<div>
    {{-- Modal overlay: bottom sheet on phones, centered dialog from sm up --}}
    <div x-data="{ open: @entangle('open') }"
         x-show="open"
         x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
         x-transition:enter="transition-opacity duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="if (open) { open = false; $wire.close() }"
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-neutral-950/60 backdrop-blur-sm overscroll-contain"
         role="dialog" aria-modal="true" aria-labelledby="quote-modal-title"
         x-cloak>

        <div @click.outside="open = false; $wire.close()"
             class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl shadow-2xl relative
                    max-h-[92dvh] sm:max-h-[calc(100dvh-2rem)] overflow-y-auto overscroll-contain
                    p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:p-7">

            {{-- Drag handle (visual cue for the sheet on mobile) --}}
            <div class="sm:hidden mx-auto -mt-1 mb-3 h-1.5 w-10 rounded-full bg-gray-200"></div>

            {{-- Close: 44px tap target --}}
            <button type="button" @click="open = false; $wire.close()"
                    aria-label="{{ __('site.contact.close') }}"
                    class="absolute top-2 right-2 sm:top-3 sm:right-3 p-2.5 rounded-full text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition">
                <x-site.icon name="close" class="w-5 h-5" />
            </button>

            @if($sent)
            <div class="text-center py-6">
                <div class="text-5xl mb-4">✅</div>
                <h3 id="quote-modal-title" class="text-xl font-bold text-neutral-950 mb-2">{{ __('site.contact.sent_title') }}</h3>
                <p class="text-gray-500 text-sm mb-6">{{ __('site.contact.sent_subtitle') }}</p>
                <button type="button" @click="open = false; $wire.close()" class="w-full sm:w-auto bg-brand text-white font-bold px-6 py-3 sm:py-2.5 rounded-xl hover:bg-brand-dark transition">{{ __('site.contact.close') }}</button>
            </div>
            @else
            <div class="mb-5 pr-10">
                <h3 id="quote-modal-title" class="text-xl font-bold text-neutral-950">{{ __('site.cta.request_quote') }}</h3>
                @if($productName)
                <p class="text-sm text-brand font-semibold mt-1">{{ $productName }}</p>
                @endif
                @error('productId')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            {{-- text-base on mobile: iOS zooms the page when focusing inputs under 16px --}}
            <form wire:submit="submit" class="space-y-4">
                <div>
                    <label for="quote-name" class="block text-sm font-semibold text-gray-700 mb-1">{{ __('site.form.name') }} <span class="text-red-500">*</span></label>
                    <input id="quote-name" wire:model="name" type="text" autocomplete="name" enterkeyhint="next"
                           class="w-full rounded-xl border-gray-300 shadow-sm focus:ring-brand focus:border-brand text-base sm:text-sm @error('name') border-red-400 @enderror">
                    @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="quote-phone" class="block text-sm font-semibold text-gray-700 mb-1">{{ __('site.form.phone') }} <span class="text-red-500">*</span></label>
                    <input id="quote-phone" wire:model="phone" type="tel" inputmode="tel" autocomplete="tel" enterkeyhint="next" placeholder="+998 __ ___ __ __"
                           class="w-full rounded-xl border-gray-300 shadow-sm focus:ring-brand focus:border-brand text-base sm:text-sm @error('phone') border-red-400 @enderror">
                    @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="quote-email" class="block text-sm font-semibold text-gray-700 mb-1">{{ __('site.form.email') }}</label>
                    <input id="quote-email" wire:model="email" type="email" inputmode="email" autocomplete="email" enterkeyhint="next"
                           class="w-full rounded-xl border-gray-300 shadow-sm focus:ring-brand focus:border-brand text-base sm:text-sm @error('email') border-red-400 @enderror">
                    @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="quote-message" class="block text-sm font-semibold text-gray-700 mb-1">{{ __('site.form.message') }}</label>
                    <textarea id="quote-message" wire:model="message" rows="3"
                              class="w-full rounded-xl border-gray-300 shadow-sm focus:ring-brand focus:border-brand text-base sm:text-sm"
                              placeholder="{{ __('site.form.message_placeholder') }}"></textarea>
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                        class="w-full bg-brand hover:bg-brand-dark disabled:opacity-70 text-white font-bold py-3 rounded-xl transition flex items-center justify-center gap-2">
                    <span wire:loading.remove wire:target="submit">{{ __('site.form.send') }}</span>
                    <span wire:loading wire:target="submit" class="flex items-center gap-2">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                        {{ __('site.form.sending') }}
                    </span>
                </button>
            </form>
            @endif
        </div>
    </div>
</div>
