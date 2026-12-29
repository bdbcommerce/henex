<div>
    <h2 class="text-xl font-bold text-neutral-950 mb-6">Site Settings</h2>

    <form wire:submit="save" class="space-y-6">

        {{-- Contacts --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4 uppercase tracking-wide">Contacts</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach(['site_phone' => 'Phone (primary)', 'site_phone2' => 'Phone (secondary)', 'site_email' => 'Email', 'working_hours' => 'Working Hours'] as $key => $label)
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">{{ $label }}</label>
                    <input type="text" wire:model="settings.{{ $key }}"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                </div>
                @endforeach
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
                @foreach(['address_uz' => 'Address (UZ)', 'address_ru' => 'Address (RU)', 'address_en' => 'Address (EN)'] as $key => $label)
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">{{ $label }}</label>
                    <input type="text" wire:model="settings.{{ $key }}"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                </div>
                @endforeach
            </div>
        </div>

        {{-- Social / Messaging --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4 uppercase tracking-wide">Social & Messaging</h3>
            <p class="text-xs text-gray-500 mb-4">Enter full URLs (https://...). The Telegram link is also used for the floating chat button.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach(['social_telegram' => 'Telegram URL', 'social_whatsapp' => 'WhatsApp URL', 'social_instagram' => 'Instagram URL', 'social_youtube' => 'YouTube URL'] as $key => $label)
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">{{ $label }}</label>
                    <input type="url" wire:model="settings.{{ $key }}"
                           placeholder="https://..."
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                </div>
                @endforeach
            </div>
        </div>

        {{-- Analytics & search consoles (read-only: set in .env) --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-1 uppercase tracking-wide">Analytics &amp; Search Consoles</h3>
            <p class="text-xs text-gray-400 mb-4">Set in the .env file. If the config is cached, rebuild the caches after a change.</p>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                @foreach($seoKeys as $name => $value)
                <div class="flex items-center justify-between gap-3 min-w-0">
                    <dt class="font-mono text-xs text-gray-500">{{ $name }}</dt>
                    <dd class="font-mono text-xs truncate {{ $value ? 'text-gray-900' : 'text-gray-400' }}">{{ $value ?: 'not set' }}</dd>
                </div>
                @endforeach
            </dl>
        </div>

        {{-- Maps --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4 uppercase tracking-wide">Yandex Map Embed</h3>
            <label class="block text-xs font-semibold text-gray-500 mb-1">iframe HTML</label>
            <textarea wire:model="settings.yandex_map_embed" rows="4"
                      placeholder='<iframe src="https://yandex.uz/map-widget/..." ...></iframe>'
                      class="w-full rounded-lg border-gray-300 text-sm font-mono focus:border-brand focus:ring-brand"></textarea>
        </div>

        <div class="flex items-center gap-3 pb-4">
            <button type="submit"
                    wire:loading.attr="disabled" wire:loading.class="opacity-70 cursor-wait"
                    class="bg-brand text-white font-semibold px-6 py-2.5 rounded-lg hover:bg-brand-dark transition text-sm">
                <span wire:loading.remove wire:target="save">Save Settings</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>

    </form>

    @include('livewire.admin.settings.integrations')

    {{-- Performance --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6">
        <div class="flex items-start justify-between gap-4 mb-4">
            <div>
                <h3 class="text-sm font-semibold text-gray-700">Performance</h3>
                <p class="text-xs text-gray-500">Red rows slow the site down. .env values are changed in the hosting file manager; then press “Rebuild caches”.</p>
            </div>
            <button type="button" wire:click="rebuildCaches" wire:loading.attr="disabled"
                    class="shrink-0 px-4 py-2 rounded-lg text-sm font-semibold bg-neutral-900 text-white hover:bg-neutral-700 transition disabled:opacity-60">
                <span wire:loading.remove wire:target="rebuildCaches">Rebuild caches</span>
                <span wire:loading wire:target="rebuildCaches">Rebuilding…</span>
            </button>
        </div>
        <table class="w-full text-sm">
            <thead class="text-xs text-gray-400 uppercase"><tr><th class="text-left py-1">Setting</th><th class="text-left py-1">Now</th><th class="text-left py-1">Recommended</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($checks as [$name, $now, $recommended, $ok])
                <tr>
                    <td class="py-1.5 font-mono text-xs">{{ $name }}</td>
                    <td class="py-1.5 font-mono text-xs {{ $ok ? 'text-green-700' : 'text-red-600 font-semibold' }}">{{ $ok ? '✔' : '✘' }} {{ $now }}</td>
                    <td class="py-1.5 font-mono text-xs text-gray-500">{{ $recommended }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
