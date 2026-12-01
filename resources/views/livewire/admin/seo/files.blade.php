<div>
    <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-neutral-950">SEO files</h2>
            <p class="text-sm text-gray-500 mt-1">sitemap.xml, robots.txt and the llms.txt summary for AI assistants. They are rebuilt automatically every night.</p>
        </div>
        <button type="button" wire:click="generate" wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 bg-brand text-white text-sm font-semibold px-5 py-2.5 rounded-lg hover:bg-brand-dark transition disabled:opacity-60">
            <span wire:loading.remove wire:target="generate">Generate now</span>
            <span wire:loading wire:target="generate">Generating…</span>
        </button>
    </div>

    {{-- Status --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-xs text-gray-400 uppercase">
                <tr>
                    <th class="text-left px-6 py-3">File</th>
                    <th class="text-left px-6 py-3">What it is for</th>
                    <th class="text-left px-6 py-3">On the server</th>
                    <th class="text-left px-6 py-3">Last built</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach([
                    'sitemap.xml'   => "List of all {$urlCount} public pages for Google and Yandex",
                    'robots.txt'    => 'Tells crawlers what they may read',
                    'llms.txt'      => 'Short summary of the site for AI assistants',
                    'llms-full.txt' => 'Full product specifications and guides for AI assistants',
                ] as $file => $purpose)
                    @php $s = $status[$file]; $run = $lastRun[$file] ?? null; @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 font-mono text-xs">
                            <a href="{{ $s['url'] }}" target="_blank" rel="noopener" class="text-blue-700 hover:underline">/{{ $file }}</a>
                        </td>
                        <td class="px-6 py-3 text-gray-600">{{ $purpose }}</td>
                        <td class="px-6 py-3">
                            @if($run && ! $run['written'])
                                <span class="text-amber-600">Not written: {{ $run['error'] }}</span>
                            @elseif($s['exists'])
                                <span class="text-green-700">Saved, {{ number_format($s['bytes'] / 1024, 1) }} KB</span>
                            @else
                                <span class="text-amber-600">Not generated yet (built on each request)</span>
                            @endif
                        </td>
                        <td class="px-6 py-3 text-gray-500">{{ $s['modified']?->diffForHumans() ?? 'never' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if(collect($lastRun)->contains(fn ($r) => ! $r['written']))
        <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 mb-6">
            The server did not allow writing into the <span class="font-mono">public</span> folder. The files still work at their addresses, because the site builds them on request, only slower. To fix it, make the <span class="font-mono">public</span> folder writable in the hosting file manager.
        </p>
    @endif

    {{-- robots.txt editor --}}
    <form wire:submit="saveRobots" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
            <div>
                <h3 class="text-sm font-semibold text-gray-700">robots.txt</h3>
                <p class="text-xs text-gray-500 mt-1">
                    {{ $isCustom ? 'You are using your own edited version.' : 'You are using the recommended version; it updates itself.' }}
                    The recommended version opens the site to search engines and AI assistants and hides the admin panel.
                </p>
            </div>
            <button type="button" wire:click="useRecommendedRobots"
                    class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold border border-gray-300 text-gray-600 hover:bg-gray-50 transition">
                Generate recommended
            </button>
        </div>
        <textarea wire:model="robots" rows="18" spellcheck="false"
                  class="w-full rounded-lg border-gray-300 text-xs font-mono leading-relaxed focus:border-brand focus:ring-brand"></textarea>
        @error('robots') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        <div class="mt-4">
            <button type="submit" wire:loading.attr="disabled"
                    class="bg-brand text-white font-semibold px-6 py-2.5 rounded-lg hover:bg-brand-dark transition text-sm disabled:opacity-60">
                <span wire:loading.remove wire:target="saveRobots">Save robots.txt</span>
                <span wire:loading wire:target="saveRobots">Saving…</span>
            </button>
        </div>
    </form>

    {{-- Schedule --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="text-sm font-semibold text-gray-700">Nightly regeneration</h3>
        <p class="text-sm text-gray-600 mt-2">
            All four files are rebuilt every day at 03:00. This needs one cron job in the hosting panel, running every minute:
        </p>
        <pre class="mt-3 rounded-lg bg-gray-900 text-gray-100 text-xs p-4 overflow-x-auto">* * * * * cd {{ base_path() }} && php artisan schedule:run >> /dev/null 2>&1</pre>
        <p class="text-xs text-gray-500 mt-3">
            Last built: {{ $generatedAt ? \Illuminate\Support\Carbon::parse($generatedAt)->diffForHumans() : 'never' }}.
            If this stays older than a day, the cron job is not running.
        </p>
    </div>
</div>
