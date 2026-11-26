@props(['items' => [], 'dark' => false])

<nav aria-label="breadcrumb" class="{{ $dark ? 'text-gray-300' : 'text-gray-500' }} text-sm">
    <ol class="flex items-center flex-wrap gap-1">
        @foreach($items as $index => [$label, $url])
            <li class="flex items-center gap-1">
                @if($url)
                    <a href="{{ $url }}" class="{{ $dark ? 'hover:text-white' : 'hover:text-brand' }} transition">
                        {{ $label }}
                    </a>
                @else
                    <span class="{{ $dark ? 'text-white' : 'text-neutral-950' }} font-medium">{{ $label }}</span>
                @endif

                @if(!$loop->last)
                    <x-site.icon name="chevron-right" class="w-3.5 h-3.5" />
                @endif
            </li>
        @endforeach
    </ol>
</nav>
