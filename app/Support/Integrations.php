<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Once;
use Illuminate\Support\Str;

/**
 * Credentials and options of the outside services (Claude API, Telegram bot), set in
 * Admin → Settings → Integrations. Secrets are stored encrypted with APP_KEY and are
 * never sent back to the browser. A value from .env is used while nothing is saved.
 * Exception: the Claude API key comes from .env only.
 */
class Integrations
{
    /** Setting keys that hold a secret (stored encrypted). */
    public const SECRETS = ['telegram_bot_token', 'telegram_webhook_secret'];

    public const DEFAULT_AI_MODEL = 'claude-haiku-5-5';

    /** Claude models offered in the admin panel. */
    public const AI_MODELS = [
        'claude-haiku-5-5'  => 'Claude Haiku 5.5 — fastest and cheapest (recommended)',
        'claude-sonnet-5-5' => 'Claude Sonnet 5.5 — stronger, about 20× the price',
        'claude-opus-5-5'   => 'Claude Opus 5.5 — strongest, about 40× the price',
    ];

    public static function get(string $key, ?string $fallback = null): ?string
    {
        $value = SiteData::settings()[$key] ?? null;

        if ($value !== null && $value !== '' && in_array($key, self::SECRETS, true)) {
            try {
                $value = Crypt::decryptString($value);
            } catch (\Throwable) {
                $value = null;   // APP_KEY changed: treat as not set, the admin re-enters it
            }
        }

        return $value !== null && $value !== '' ? $value : ($fallback !== null && $fallback !== '' ? $fallback : null);
    }

    /** Save a value; null or '' removes it (the .env value, if any, applies again). */
    public static function set(string $key, ?string $value): void
    {
        $value = trim((string) $value);

        if ($value === '') {
            Setting::whereKey($key)->delete();
            cache()->forget(SiteData::SETTINGS_KEY);
            Once::flush();

            return;
        }

        Setting::updateOrCreate(['key' => $key], [
            'value' => in_array($key, self::SECRETS, true) ? Crypt::encryptString($value) : $value,
        ]);
        Once::flush();   // SiteData::settings() is memoized per request
    }

    /** "••••••••abcd" for showing that a secret is set without revealing it. */
    public static function mask(?string $secret): ?string
    {
        return filled($secret) ? str_repeat('•', 8) . mb_substr($secret, -4) : null;
    }

    // ── Claude API ──────────────────────────────────────────────────────────

    /** From .env only (ANTHROPIC_API_KEY), never stored in the database. */
    public static function aiKey(): ?string
    {
        return config('services.anthropic.api_key') ?: null;
    }

    public static function aiModel(): string
    {
        $model = self::get('ai_model', config('services.anthropic.model'));

        return isset(self::AI_MODELS[$model]) ? $model : self::DEFAULT_AI_MODEL;
    }

    /** Website chat widget on/off (the Telegram bot uses the AI whenever a key is set). */
    public static function siteChatEnabled(): bool
    {
        return self::get('ai_site_chat', '1') === '1' && filled(self::aiKey());
    }

    // ── Telegram ────────────────────────────────────────────────────────────

    public static function telegramToken(): ?string
    {
        return self::get('telegram_bot_token', config('services.telegram.bot_token'));
    }

    public static function telegramUsername(): ?string
    {
        return ltrim((string) self::get('telegram_bot_username', config('services.telegram.bot_username')), '@') ?: null;
    }

    public static function telegramAdminChatId(): ?string
    {
        return self::get('telegram_admin_chat_id', config('services.telegram.admin_chat_id'));
    }

    public static function telegramWebhookSecret(): ?string
    {
        return self::get('telegram_webhook_secret', config('services.telegram.webhook_secret'));
    }

    /** Public https base URL Telegram calls (webhook) and opens (Mini App). */
    public static function telegramBaseUrl(): string
    {
        return rtrim(self::get('telegram_webapp_url', config('services.telegram.webapp_url')) ?: config('app.url'), '/');
    }

    /** Make sure a webhook secret exists (generated once, then kept). */
    public static function ensureTelegramWebhookSecret(): string
    {
        $secret = self::telegramWebhookSecret();
        if (! $secret) {
            $secret = Str::random(48);
            self::set('telegram_webhook_secret', $secret);
        }

        return $secret;
    }
}
