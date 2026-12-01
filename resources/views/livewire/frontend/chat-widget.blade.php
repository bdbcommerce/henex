@php
    // Assistant text is plain text from the model: escape it, then turn only links to this
    // site into anchors. Nothing else from the model is ever rendered as HTML.
    $host = preg_quote(parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost(), '#');
    $format = function (string $text) use ($host): string {
        $safe = e($text);
        $safe = preg_replace_callback('#https?://(?:www\.)?' . $host . '(/[^\s<]*)?#iu', function ($m) {
            $url = rtrim($m[0], '.,;:!?)');

            return '<a href="' . $url . '" class="font-semibold text-brand-dark underline underline-offset-2">' . $url . '</a>' . substr($m[0], strlen($url));
        }, $safe);

        return nl2br($safe, false);
    };
@endphp

<div x-data="{
        open: false, text: '', pending: '', busy: false,
        toggle() { this.open = ! this.open; if (this.open) this.$nextTick(() => { this.scroll(); this.$refs.input.focus() }) },
        scroll() { this.$nextTick(() => { const el = this.$refs.log; if (el) el.scrollTop = el.scrollHeight }) },
        submit() {
            const message = this.text.trim();
            if (! message || this.busy) return;
            this.pending = message; this.text = ''; this.busy = true; this.scroll();
            $wire.send(message).finally(() => { this.pending = ''; this.busy = false; this.scroll(); this.$refs.input.focus() });
        },
     }"
     @keydown.escape.window="open = false">

    {{-- Launcher --}}
    <button type="button" @click="toggle()" :aria-expanded="open" aria-controls="henex-chat"
            aria-label="{{ __('site.chat.title') }}"
            class="fixed right-5 z-40 flex h-13 w-13 items-center justify-center rounded-full bg-ink text-white shadow-lg ring-1 ring-white/10 transition hover:scale-105 {{ $position }}">
        <x-site.icon name="support" class="h-6 w-6" x-show="! open" />
        <x-site.icon name="close" class="h-6 w-6" x-show="open" x-cloak />
    </button>

    {{-- Panel --}}
    <section id="henex-chat" x-show="open" x-cloak x-transition.opacity role="dialog" aria-label="{{ __('site.chat.title') }}"
             class="fixed inset-x-3 bottom-3 z-50 flex max-h-[min(34rem,calc(100dvh-1.5rem))] flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-2xl sm:inset-x-auto sm:right-5 sm:bottom-5 sm:w-[23rem]">

        <header class="flex items-center justify-between gap-3 bg-ink px-4 py-3 text-white">
            <div class="min-w-0">
                <p class="text-sm font-bold">{{ __('site.chat.title') }}</p>
                <p class="truncate text-xs text-neutral-400">{{ __('site.chat.subtitle') }}</p>
            </div>
            <div class="flex items-center gap-1">
                @if($messages)
                    <button type="button" wire:click="clear" class="rounded-lg px-2 py-1 text-xs text-neutral-400 hover:text-white">{{ __('site.chat.clear') }}</button>
                @endif
                <button type="button" @click="open = false" aria-label="{{ __('site.chat.close') }}" class="rounded-lg p-1.5 text-neutral-400 hover:text-white">
                    <x-site.icon name="close" class="h-5 w-5" />
                </button>
            </div>
        </header>

        <div x-ref="log" class="flex-1 space-y-3 overflow-y-auto bg-surface px-4 py-4 text-sm" aria-live="polite">
            <div class="max-w-[88%] rounded-2xl rounded-tl-md bg-white px-3.5 py-2.5 leading-relaxed text-ink shadow-sm">
                {{ __('site.chat.greeting') }}
            </div>

            @foreach($messages as $message)
                @if($message['role'] === 'user')
                    <div class="ml-auto max-w-[88%] rounded-2xl rounded-tr-md bg-ink px-3.5 py-2.5 leading-relaxed text-white" wire:key="chat-{{ $loop->index }}">{{ $message['text'] }}</div>
                @else
                    <div class="max-w-[88%]" wire:key="chat-{{ $loop->index }}">
                        <div class="break-words rounded-2xl rounded-tl-md bg-white px-3.5 py-2.5 leading-relaxed text-ink shadow-sm">{!! $format($message['text']) !!}</div>
                        @foreach($message['products'] ?? [] as $product)
                            <a href="{{ $product['url'] }}" class="mt-2 flex items-center gap-3 rounded-xl border border-line bg-white p-2 transition hover:border-ink">
                                @if($product['image'])
                                    <img src="{{ $product['image'] }}" alt="" width="48" height="48" loading="lazy" class="h-12 w-12 shrink-0 object-contain">
                                @endif
                                <span class="min-w-0 flex-1 truncate font-mono text-sm font-medium text-ink">{{ $product['name'] }}</span>
                                <x-site.icon name="arrow-right" class="h-4 w-4 shrink-0 text-neutral-400" />
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach

            {{-- The visitor's message is shown at once; the answer replaces the dots when it arrives. --}}
            <template x-if="pending">
                <div class="space-y-3">
                    <div class="ml-auto max-w-[88%] rounded-2xl rounded-tr-md bg-ink px-3.5 py-2.5 leading-relaxed text-white" x-text="pending"></div>
                    <div class="w-fit rounded-2xl rounded-tl-md bg-white px-3.5 py-2.5 text-neutral-500 shadow-sm">{{ __('site.chat.typing') }}</div>
                </div>
            </template>
        </div>

        <form @submit.prevent="submit()" class="border-t border-line bg-white p-3">
            <div class="flex items-end gap-2">
                <label for="henex-chat-input" class="sr-only">{{ __('site.chat.placeholder') }}</label>
                <textarea id="henex-chat-input" x-ref="input" x-model="text" rows="1" maxlength="600"
                          @keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); submit() }"
                          placeholder="{{ __('site.chat.placeholder') }}"
                          class="max-h-28 min-h-[2.75rem] flex-1 resize-none rounded-xl border-line text-sm focus:border-ink focus:ring-ink"></textarea>
                <button type="submit" :disabled="busy || ! text.trim()" aria-label="{{ __('site.chat.send') }}"
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand text-ink transition hover:bg-brand-dark hover:text-white disabled:opacity-40">
                    <x-site.icon name="arrow-right" class="h-5 w-5" />
                </button>
            </div>
            <p class="mt-2 text-[11px] leading-snug text-neutral-500">{{ __('site.chat.disclaimer') }}</p>
        </form>
    </section>
</div>
