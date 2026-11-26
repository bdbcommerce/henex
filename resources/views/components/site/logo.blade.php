{{-- Original HENEX wordmark (source: database/seeders/media/logo/henex-logo.png, 589 × 100). --}}
<img src="{{ asset('images/henex-logo.png') }}" alt="HENEX" width="589" height="100"
     {{ $attributes->class(['shrink-0', 'h-6 w-auto' => ! preg_match('/(^|\s)(w-|h-|size-)/', (string) $attributes->get('class', ''))]) }}>
