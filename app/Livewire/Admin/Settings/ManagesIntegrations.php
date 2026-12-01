<?php

namespace App\Livewire\Admin\Settings;

use App\Services\AiAssistant;
use App\Support\Integrations;
use App\Telegram\BotSetup;

/**
 * Claude API and Telegram bot credentials on the Settings page (super_admin only).
 *
 * Secrets are write-only: the inputs start empty, a typed value replaces the stored one,
 * and the stored secret is never put into a public property (those reach the browser).
 */
trait ManagesIntegrations
{
    /** New Claude API key typed by the admin; empty = keep the stored one. */
    public string $aiKeyInput = '';

    /** New Telegram bot token typed by the admin; empty = keep the stored one. */
    public string $telegramTokenInput = '';

    public array $integrations = [
        'ai_model'               => Integrations::DEFAULT_AI_MODEL,
        'ai_site_chat'           => true,
        'telegram_admin_chat_id' => '',
        'telegram_webapp_url'    => '',
    ];

    /** Result of the last "Test" / "Connect" press, shown under the buttons. */
    public array $integrationResult = [];

    public function mountManagesIntegrations(): void
    {
        $this->integrations = [
            'ai_model'               => Integrations::aiModel(),
            'ai_site_chat'           => Integrations::get('ai_site_chat', '1') === '1',
            'telegram_admin_chat_id' => (string) Integrations::telegramAdminChatId(),
            'telegram_webapp_url'    => (string) Integrations::get('telegram_webapp_url', config('services.telegram.webapp_url')),
        ];
    }

    public function saveIntegrations(): void
    {
        $this->validate([
            'aiKeyInput'                          => 'nullable|string|min:20|max:300',
            'telegramTokenInput'                  => ['nullable', 'string', 'regex:/^\d{6,12}:[A-Za-z0-9_-]{30,}$/'],
            'integrations.ai_model'               => 'required|in:' . implode(',', array_keys(Integrations::AI_MODELS)),
            'integrations.telegram_admin_chat_id' => ['nullable', 'regex:/^-?\d{4,20}$/'],
            'integrations.telegram_webapp_url'    => 'nullable|url|starts_with:https://',
        ], [
            'aiKeyInput.min'                            => 'That does not look like a Claude API key.',
            'telegramTokenInput.regex'                  => 'A bot token looks like 123456789:AA… (copy it from @BotFather).',
            'integrations.telegram_admin_chat_id.regex' => 'The chat ID is a number (group IDs start with a minus).',
            'integrations.telegram_webapp_url.*'        => 'Enter the public site address starting with https://',
        ]);

        if (trim($this->aiKeyInput) !== '') {
            Integrations::set('ai_api_key', $this->aiKeyInput);
        }
        if (trim($this->telegramTokenInput) !== '') {
            Integrations::set('telegram_bot_token', $this->telegramTokenInput);
        }
        Integrations::set('ai_model', $this->integrations['ai_model']);
        Integrations::set('ai_site_chat', $this->integrations['ai_site_chat'] ? '1' : '0');
        Integrations::set('telegram_admin_chat_id', $this->integrations['telegram_admin_chat_id']);
        Integrations::set('telegram_webapp_url', rtrim((string) $this->integrations['telegram_webapp_url'], '/'));

        $this->aiKeyInput = '';
        $this->telegramTokenInput = '';
    }

    public function saveIntegrationsOnly(): void
    {
        $this->saveIntegrations();
        $this->integrationResult = [];
        $this->dispatch('toast', message: 'Integration settings saved.', type: 'success');
    }

    public function removeAiKey(): void
    {
        Integrations::set('ai_api_key', null);
        $this->integrationResult = [];
        $this->dispatch('toast', message: 'Claude API key removed.', type: 'success');
    }

    public function removeTelegramToken(): void
    {
        Integrations::set('telegram_bot_token', null);
        $this->integrationResult = [];
        $this->dispatch('toast', message: 'Telegram bot token removed. The bot stops answering until a new one is set.', type: 'success');
    }

    /** Save, then make one small request to Claude with the stored key and model. */
    public function testAi(): void
    {
        $this->saveIntegrations();
        $result = app(AiAssistant::class)->test();

        $this->integrationResult = ['ai' => $result];
        $this->dispatch('toast', message: $result['message'], type: $result['ok'] ? 'success' : 'error');
    }

    /** Save, then register the webhook, commands and menu button with Telegram. */
    public function connectTelegram(): void
    {
        $this->saveIntegrations();

        $steps = app(BotSetup::class)->run();
        $failed = array_filter($steps, fn ($ok) => $ok !== true);

        $this->integrationResult = ['telegram' => [
            'ok'      => ! $failed,
            'message' => $failed
                ? collect($failed)->map(fn ($error, $step) => is_string($error) ? $error : "Step \"{$step}\" failed.")->join(' ')
                : 'Bot connected: webhook, commands and menu button are set.',
        ]];
        $this->dispatch('toast', message: $failed ? 'Telegram setup failed. See the message below.' : 'Telegram bot connected.', type: $failed ? 'error' : 'success');
    }

    /** What the view may show about the stored credentials (never the secrets themselves). */
    protected function integrationStatus(): array
    {
        $stored = fn (string $key) => filled(\App\Support\SiteData::settings()[$key] ?? null);

        return [
            'ai_key_mask'         => Integrations::mask(Integrations::aiKey()),
            'ai_key_source'       => $stored('ai_api_key') ? 'admin' : (Integrations::aiKey() ? 'env' : null),
            'telegram_mask'       => Integrations::mask(Integrations::telegramToken()),
            'telegram_source'     => $stored('telegram_bot_token') ? 'admin' : (Integrations::telegramToken() ? 'env' : null),
            'webhook_url'         => Integrations::telegramBaseUrl() . route('telegram.webhook', absolute: false),
            'webhook_secret_set'  => filled(Integrations::telegramWebhookSecret()),
            'models'              => Integrations::AI_MODELS,
        ];
    }
}
