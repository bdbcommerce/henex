<?php

namespace App\Models\Concerns;

/**
 * "AI prompt" of a record: a compact, plain-English fact sheet the Henex chatbot reads
 * instead of the raw record (ai_prompt column). Staff can edit it in the admin panel to
 * steer what the bot says; when it is empty the fact sheet is generated from the data.
 */
trait HasAiPrompt
{
    /** Fact sheet generated from the record's current data. */
    abstract public function defaultAiPrompt(): string;

    /** What the chatbot is given for this record. */
    public function aiContext(): string
    {
        $custom = trim((string) $this->ai_prompt);

        return $custom !== '' ? $custom : $this->defaultAiPrompt();
    }

    /** Store the generated fact sheet (optionally replacing a hand-written one). */
    public function fillAiPrompt(bool $overwrite = false): bool
    {
        if (! $overwrite && trim((string) $this->ai_prompt) !== '') {
            return false;
        }

        $this->forceFill(['ai_prompt' => $this->defaultAiPrompt()])->saveQuietly();

        return true;
    }

    /** A translatable field as plain one-line English (falls back to Russian, then Uzbek). */
    protected function aiText(string $field, int $limit = 0): string
    {
        $value = '';
        foreach (['en', 'ru', 'uz'] as $locale) {
            $value = (string) $this->getTranslation($field, $locale, false);
            if (trim(strip_tags($value)) !== '') {
                break;
            }
        }

        $value = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</li>', '</p>', '<br>'], ' ', $value)))));

        return $limit > 0 && mb_strlen($value) > $limit ? rtrim(mb_substr($value, 0, $limit)) . '…' : $value;
    }

    /** Joins the non-empty parts of a fact sheet into lines. */
    protected function aiLines(array $lines): string
    {
        return implode("\n", array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== '')));
    }
}
