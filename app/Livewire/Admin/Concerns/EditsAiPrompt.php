<?php

namespace App\Livewire\Admin\Concerns;

use App\Services\BotBrain;
use Illuminate\Database\Eloquent\Model;

/**
 * "AI prompt" textarea on admin forms: the fact sheet the chatbot reads for the record
 * (see App\Models\Concerns\HasAiPrompt). View: livewire.admin.partials.ai-prompt
 *
 * While the text is left as generated it follows the record: saving the form regenerates
 * it from the new data. Once staff edit it, their text is kept as is.
 */
trait EditsAiPrompt
{
    public string $aiPrompt = '';

    /** The generated text for the record as it was when the form opened. */
    public string $aiPromptGenerated = '';

    private bool $aiPromptLoaded = false;

    /** The record this form edits (null while creating). */
    abstract protected function aiPromptModel(): ?Model;

    public function mountEditsAiPrompt(): void
    {
        // Runs before the component's own mount(), so the record is not known yet.
    }

    public function renderingEditsAiPrompt(): void
    {
        if ($this->aiPromptLoaded || $this->aiPrompt !== '' || $this->aiPromptGenerated !== '') {
            return;
        }
        $this->aiPromptLoaded = true;

        if ($model = $this->aiPromptModel()) {
            $this->aiPromptGenerated = $model->defaultAiPrompt();
            $this->aiPrompt = trim((string) $model->ai_prompt) ?: $this->aiPromptGenerated;
        }
    }

    public function regenerateAiPrompt(): void
    {
        if (! $model = $this->aiPromptModel()) {
            $this->dispatch('toast', message: 'Save the record first; the AI prompt is then generated from it.', type: 'error');

            return;
        }

        $this->aiPromptGenerated = $model->fresh()->defaultAiPrompt();
        $this->aiPrompt = $this->aiPromptGenerated;
        $this->dispatch('toast', message: 'AI prompt regenerated from the saved data. Press Save to keep it.', type: 'success');
    }

    /** Call after the record and its relations are saved. */
    protected function saveAiPrompt(Model $model): void
    {
        $text = trim($this->aiPrompt);
        $untouched = $text === '' || $text === trim($this->aiPromptGenerated);

        $model->forceFill(['ai_prompt' => $untouched ? $model->fresh()->defaultAiPrompt() : mb_substr($text, 0, 6000)])->saveQuietly();

        cache()->forget(BotBrain::CONTEXT_KEY);
        cache()->forget(BotBrain::CONTEXT_KEY . '_skus');
    }
}
