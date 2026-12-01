<?php

namespace App\Livewire\Frontend;

use App\Models\Inquiry;
use App\Models\Product;
use App\Services\BotBrain;
use App\Services\InquiryNotifier;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Floating "Henex assistant" chat on the public site. The conversation lives in the
 * visitor's session; each message is one Claude API call, so sending is rate-limited
 * per visitor and capped per day for the whole site.
 */
class ChatWidget extends Component
{
    private const SESSION_KEY = 'henex_chat';

    /** Turns kept in the session and sent back to the model as history. */
    private const MAX_TURNS = 16;

    private const MAX_MESSAGE_LENGTH = 600;

    /** CSS classes that position the launcher above the other floating buttons. */
    public string $position = 'bottom-5';

    /** @var array<int, array{role: string, text: string, products?: array<int, array{name: string, url: string, image: ?string}>}> */
    public array $messages = [];

    public function mount(): void
    {
        $this->messages = session(self::SESSION_KEY, []);
    }

    public function send(string $text, BotBrain $brain, InquiryNotifier $notifier): void
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if ($text === '') {
            return;
        }
        $text = mb_substr($text, 0, self::MAX_MESSAGE_LENGTH);

        $this->messages[] = ['role' => 'user', 'text' => $text];

        if ($limit = $this->limitReached()) {
            $this->reply(__($limit));

            return;
        }

        // Everything before the new message, as the model's conversation history.
        $history = collect($this->messages)->slice(0, -1)
            ->map(fn ($m) => ['role' => $m['role'], 'content' => $m['text']])
            ->values()->all();

        $result = $brain->assistant(app()->getLocale(), $text, $history, fn (array $request) => $this->saveRequest($request, $notifier));

        if ($result['text'] === null) {
            Log::info('Site chat got no answer: ' . ($result['error'] ?? 'unknown'));
            $this->reply(__('site.chat.error', ['phone' => settings('site_phone', '')]));

            return;
        }

        $this->reply($result['text'], $result['products']->map(fn (Product $p) => [
            'name'  => $p->sku ?: $p->getTranslation('name', app()->getLocale()),
            'url'   => route('products.show', $p->slug),
            'image' => $p->getFirstMediaUrl('gallery', 'thumb') ?: ($p->getFirstMediaUrl('gallery') ?: null),
        ])->values()->all());
    }

    public function clear(): void
    {
        $this->messages = [];
        session()->forget(self::SESSION_KEY);
    }

    public function render()
    {
        return view('livewire.frontend.chat-widget');
    }

    private function reply(string $text, array $products = []): void
    {
        $this->messages[] = array_filter(['role' => 'assistant', 'text' => $text, 'products' => $products]);
        $this->messages = array_slice($this->messages, -self::MAX_TURNS);

        // History must start with a user turn.
        while ($this->messages && $this->messages[0]['role'] !== 'user') {
            array_shift($this->messages);
        }

        session([self::SESSION_KEY => $this->messages]);
    }

    /** @return string|null translation key of the "slow down" message, or null when sending is allowed */
    private function limitReached(): ?string
    {
        $visitor = 'chat:' . sha1((string) request()->ip());

        if (RateLimiter::tooManyAttempts($visitor . ':burst', 10) || RateLimiter::tooManyAttempts($visitor . ':day', 80)) {
            return 'site.chat.slow_down';
        }
        if (RateLimiter::tooManyAttempts('chat:site:day', (int) config('services.anthropic.site_chat_daily_limit', 3000))) {
            return 'site.chat.busy';
        }

        RateLimiter::hit($visitor . ':burst', 300);
        RateLimiter::hit($visitor . ':day', 86400);
        RateLimiter::hit('chat:site:day', 86400);

        return null;
    }

    /** Called by the model's save_request tool. Everything in $request is untrusted model output. */
    private function saveRequest(array $request, InquiryNotifier $notifier): bool
    {
        $name = mb_substr(strip_tags($request['name']), 0, 120);
        $phone = mb_substr($request['phone'], 0, 50);

        if (mb_strlen($name) < 2 || ! preg_match('/^\+?[\d\s()\-]{7,25}$/', $phone) || preg_match_all('/\d/', $phone) < 7) {
            return false;
        }

        // At most a few saved requests per visitor: the tool must not become a spam cannon.
        $key = 'chat-request:' . sha1((string) request()->ip());
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return false;
        }
        RateLimiter::hit($key, 3600);

        $inquiry = Inquiry::create([
            'name'       => $name,
            'phone'      => $phone,
            'message'    => mb_substr(strip_tags($request['message']) ?: 'Request from the website chat.', 0, 2000),
            'product_id' => filled($request['product_sku']) ? Product::where('sku', $request['product_sku'])->value('id') : null,
            'locale'     => app()->getLocale(),
            'source'     => 'chat',
        ]);

        try {
            $notifier->notify($inquiry);
        } catch (\Throwable $e) {
            Log::warning('Chat inquiry notification failed: ' . $e->getMessage());
        }

        return true;
    }
}
