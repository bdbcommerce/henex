{{-- Claude API + Telegram bot credentials (App\Livewire\Admin\Settings\ManagesIntegrations). --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6">
    <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Integrations</h3>
    <p class="text-xs text-gray-500 mt-1 mb-5">Keys and tokens are stored encrypted and are never shown again. To change one, type the new value and save.</p>

    {{-- ── AI assistant ── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-x-8 gap-y-6">
        <div>
            <h4 class="text-sm font-semibold text-neutral-950 mb-3">AI assistant (Claude API)</h4>

            <label class="block text-xs font-semibold text-gray-500 mb-1">Claude API key</label>
            <input type="password" wire:model="aiKeyInput" autocomplete="new-password"
                   placeholder="{{ $integration['ai_key_mask'] ? 'Key is set — type a new one to replace it' : 'sk-ant-…' }}"
                   class="w-full rounded-lg border-gray-300 text-sm font-mono focus:border-brand focus:ring-brand">
            @error('aiKeyInput') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            <p class="text-xs mt-1 {{ $integration['ai_key_mask'] ? 'text-green-700' : 'text-amber-600' }}">
                @if($integration['ai_key_mask'])
                    Current key: <span class="font-mono">{{ $integration['ai_key_mask'] }}</span>
                    ({{ $integration['ai_key_source'] === 'env' ? 'from the .env file' : 'saved here' }})
                    @if($integration['ai_key_source'] === 'admin')
                        <button type="button" wire:click="removeAiKey" wire:confirm="Remove the Claude API key? The chat and AI answers switch off."
                                class="ml-1 text-red-500 underline hover:text-red-700">Remove</button>
                    @endif
                @else
                    No key set. The website chat is hidden and the Telegram bot answers by keyword search only.
                    Create a key at console.anthropic.com → API keys.
                @endif
            </p>

            <label class="block text-xs font-semibold text-gray-500 mb-1 mt-4">Model</label>
            <select wire:model="integrations.ai_model" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand focus:ring-brand">
                @foreach($integration['models'] as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('integrations.ai_model') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror

            <label class="flex items-center gap-2 text-sm cursor-pointer mt-4">
                <input type="checkbox" wire:model="integrations.ai_site_chat" class="rounded border-gray-300 text-brand focus:ring-brand">
                <span>Show the chat assistant on the website</span>
            </label>

            <div class="flex flex-wrap items-center gap-3 mt-4">
                <button type="button" wire:click="testAi" wire:loading.attr="disabled"
                        class="px-4 py-2 rounded-lg text-sm font-semibold border border-gray-300 text-gray-700 hover:bg-gray-50 transition disabled:opacity-60">
                    <span wire:loading.remove wire:target="testAi">Save and test connection</span>
                    <span wire:loading wire:target="testAi">Testing…</span>
                </button>
            </div>
            @isset($integrationResult['ai'])
                <p class="text-sm mt-2 {{ $integrationResult['ai']['ok'] ? 'text-green-700' : 'text-red-600' }}">{{ $integrationResult['ai']['message'] }}</p>
            @endisset
        </div>

        {{-- ── Telegram bot ── --}}
        <div>
            <h4 class="text-sm font-semibold text-neutral-950 mb-3">Telegram bot</h4>

            <label class="block text-xs font-semibold text-gray-500 mb-1">Bot token (from @BotFather)</label>
            <input type="password" wire:model="telegramTokenInput" autocomplete="new-password"
                   placeholder="{{ $integration['telegram_mask'] ? 'Token is set — type a new one to replace it' : '123456789:AA…' }}"
                   class="w-full rounded-lg border-gray-300 text-sm font-mono focus:border-brand focus:ring-brand">
            @error('telegramTokenInput') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            <p class="text-xs mt-1 {{ $integration['telegram_mask'] ? 'text-green-700' : 'text-amber-600' }}">
                @if($integration['telegram_mask'])
                    Current token: <span class="font-mono">{{ $integration['telegram_mask'] }}</span>
                    ({{ $integration['telegram_source'] === 'env' ? 'from the .env file' : 'saved here' }})
                    @if($integration['telegram_source'] === 'admin')
                        <button type="button" wire:click="removeTelegramToken" wire:confirm="Remove the bot token? The bot stops answering."
                                class="ml-1 text-red-500 underline hover:text-red-700">Remove</button>
                    @endif
                @else
                    No token set. The bot and Telegram notifications are off.
                @endif
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Chat ID for new-inquiry notifications</label>
                    <input type="text" wire:model="integrations.telegram_admin_chat_id" placeholder="-1001234567890"
                           class="w-full rounded-lg border-gray-300 text-sm font-mono focus:border-brand focus:ring-brand">
                    @error('integrations.telegram_admin_chat_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Public site address</label>
                    <input type="text" wire:model="integrations.telegram_webapp_url" placeholder="{{ rtrim(config('app.url'), '/') }}"
                           class="w-full rounded-lg border-gray-300 text-sm font-mono focus:border-brand focus:ring-brand">
                    @error('integrations.telegram_webapp_url') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <p class="text-xs text-gray-500 mt-3">
                Webhook address: <span class="font-mono break-all">{{ $integration['webhook_url'] }}</span><br>
                Webhook secret: {{ $integration['webhook_secret_set'] ? 'set' : 'created automatically when you connect' }}.
            </p>

            <div class="flex flex-wrap items-center gap-3 mt-4">
                <button type="button" wire:click="connectTelegram" wire:loading.attr="disabled"
                        class="px-4 py-2 rounded-lg text-sm font-semibold bg-neutral-900 text-white hover:bg-neutral-700 transition disabled:opacity-60">
                    <span wire:loading.remove wire:target="connectTelegram">Save and set webhook</span>
                    <span wire:loading wire:target="connectTelegram">Connecting…</span>
                </button>
                <a href="{{ route('admin.telegram.index') }}" class="text-sm text-gray-500 hover:text-brand">Bot status and clients →</a>
            </div>
            @isset($integrationResult['telegram'])
                <p class="text-sm mt-2 {{ $integrationResult['telegram']['ok'] ? 'text-green-700' : 'text-red-600' }}">{{ $integrationResult['telegram']['message'] }}</p>
            @endisset
        </div>
    </div>

    <div class="mt-6 pt-4 border-t border-gray-100">
        <button type="button" wire:click="saveIntegrationsOnly" wire:loading.attr="disabled"
                class="bg-brand text-white font-semibold px-6 py-2.5 rounded-lg hover:bg-brand-dark transition text-sm disabled:opacity-60">
            <span wire:loading.remove wire:target="saveIntegrationsOnly">Save integrations</span>
            <span wire:loading wire:target="saveIntegrationsOnly">Saving…</span>
        </button>
    </div>
</div>
