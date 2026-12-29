<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;
use Anthropic\Messages\ToolUseBlock;
use App\Support\Integrations;
use Illuminate\Support\Facades\Log;

/**
 * Claude API client for the Henex bots (website chat and Telegram).
 * The key comes from .env, the model from Admin → Settings → Integrations (see App\Support\Integrations).
 */
class AiAssistant
{
    /** Most tool rounds one answer may take (a round = Claude calls a tool, we answer it). */
    private const MAX_TOOL_ROUNDS = 3;

    public ?string $lastError = null;

    public function isEnabled(): bool
    {
        return filled(Integrations::aiKey());
    }

    /**
     * @param  string|array<int, array<string, mixed>>  $system    text, or text blocks (put 'cacheControl' on the last stable block)
     * @param  array<int, array{role: string, content: mixed}>  $messages
     * @param  array<int, array<string, mixed>>  $tools  tool definitions (camelCase keys: name, description, inputSchema)
     * @param  (callable(string, array): string)|null  $onTool  runs a tool call, returns the result text
     * @return string|null  null when disabled, refused or the API failed (callers fall back); see $lastError
     */
    public function chat(string|array $system, array $messages, int $maxTokens = 2000, array $tools = [], ?callable $onTool = null): ?string
    {
        $this->lastError = null;

        if (! $this->isEnabled()) {
            $this->lastError = 'No Claude API key is set.';

            return null;
        }

        try {
            // The SDK leaves timeouts to the HTTP client, so give it one with real limits.
            $client = new Client(apiKey: Integrations::aiKey(), requestOptions: [
                'transporter' => new \GuzzleHttp\Client(['timeout' => (float) config('services.anthropic.timeout', 40), 'connect_timeout' => 10]),
                'maxRetries'  => 1,
            ]);

            for ($round = 0; ; $round++) {
                $response = $client->messages->create(
                    maxTokens: $maxTokens,
                    messages: $messages,
                    model: Integrations::aiModel(),
                    system: $system,
                    // Short customer-service answers: low effort keeps replies fast and cheap.
                    outputConfig: ['effort' => 'low'],
                    tools: $tools ?: null,
                );

                if ($response->stopReason !== 'tool_use' || ! $onTool || $round >= self::MAX_TOOL_ROUNDS) {
                    break;
                }

                $results = [];
                foreach ($response->content as $block) {
                    if ($block instanceof ToolUseBlock) {
                        $results[] = [
                            'type'      => 'tool_result',
                            'toolUseID' => $block->id,
                            'content'   => (string) $onTool($block->name, (array) $block->input),
                        ];
                    }
                }

                $messages[] = ['role' => 'assistant', 'content' => $response->content];
                $messages[] = ['role' => 'user', 'content' => $results];
            }
        } catch (AuthenticationException $e) {
            return $this->fail('The Claude API key was rejected. Check ANTHROPIC_API_KEY in .env.', $e);
        } catch (RateLimitException $e) {
            return $this->fail('Claude API rate limit reached. Try again in a moment.', $e);
        } catch (APIStatusException $e) {
            return $this->fail('Claude API error ' . $e->status . ' (' . ($e->type?->value ?? 'unknown') . ').', $e);
        } catch (APIConnectionException $e) {
            return $this->fail('Could not reach the Claude API.', $e);
        } catch (\Throwable $e) {
            return $this->fail('AI request failed.', $e);
        }

        if ($response->stopReason === 'refusal') {
            $this->lastError = 'The model declined to answer.';

            return null;
        }

        $text = '';
        foreach ($response->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }
        $text = trim($text);

        return $text !== '' ? $text : null;
    }

    /** One tiny request to check the saved key and model. @return array{ok: bool, message: string} */
    public function test(): array
    {
        $reply = $this->chat('Reply with the single word: ok', [['role' => 'user', 'content' => 'ping']], 200);

        return $reply !== null
            ? ['ok' => true, 'message' => 'Connected. Model ' . Integrations::aiModel() . ' answered.']
            : ['ok' => false, 'message' => $this->lastError ?? 'No answer.'];
    }

    private function fail(string $message, \Throwable $e): null
    {
        $this->lastError = $message;
        Log::warning('AI request failed: ' . class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 300));

        return null;
    }
}
