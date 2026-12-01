{{-- "AI prompt" field of a record (App\Livewire\Admin\Concerns\EditsAiPrompt). --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
    <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
        <div>
            <h3 class="text-sm font-semibold text-gray-700">AI prompt</h3>
            <p class="text-xs text-gray-500 mt-1 max-w-2xl">
                What the Henex chatbot knows about this record. It is generated from the fields above; edit it to add
                what the bot should say (who it suits, what to warn about, what not to promise). Write in English —
                the bot answers customers in their own language.
            </p>
        </div>
        <button type="button" wire:click="regenerateAiPrompt" wire:loading.attr="disabled" wire:target="regenerateAiPrompt"
                class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold border border-gray-300 text-gray-600 hover:bg-gray-50 transition disabled:opacity-60">
            Regenerate from data
        </button>
    </div>
    <textarea wire:model="aiPrompt" rows="7" maxlength="6000"
              placeholder="Generated after the first save."
              class="w-full rounded-lg border-gray-300 text-sm font-mono leading-relaxed focus:border-brand focus:ring-brand"></textarea>
    <p class="text-xs text-gray-400 mt-1">Left unchanged, this text is refreshed automatically each time you save the record.</p>
</div>
