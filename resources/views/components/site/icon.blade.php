@props(['name'])
{{--
    HENEX icon set — one visual language for the whole public site.

    Grid 24 × 24 · stroke 1.6 · round caps and joins · one colour (currentColor).
    Colour an icon with a text-* class on it or its parent.

    Size defaults to 20px (h-5 w-5) unless a w-* / h-* / size-* class is passed.
    Full catalogue with names: /_icons (local environment only).
--}}
@php
    $sized = preg_match('/(^|\s)(w-|h-|size-)/', (string) $attributes->get('class', ''));
@endphp
<svg {{ $attributes->class(['shrink-0', 'h-5 w-5' => ! $sized]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)

    {{-- ── Interface ─────────────────────────────────────────────── --}}
    @case('search')        <circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/> @break
    @case('zoom')          <circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/><path d="M11 8.5v5M8.5 11h5"/> @break
    @case('menu')          <path d="M4 7h16M4 17h16"/><path d="M4 12h16"/> @break
    @case('close')         <path d="M6 6l12 12M18 6L6 18"/> @break
    @case('check')         <path d="M5 12.5l4.5 4.5L19 7.5"/> @break
    @case('plus')          <path d="M12 5v14M5 12h14"/> @break
    @case('minus')         <path d="M5 12h14"/> @break
    @case('arrow-right')   <path d="M4 12h16M14 6l6 6-6 6"/> @break
    @case('arrow-left')    <path d="M20 12H4M10 6l-6 6 6 6"/> @break
    @case('chevron-down')  <path d="M6 9l6 6 6-6"/> @break
    @case('chevron-up')    <path d="M6 15l6-6 6 6"/> @break
    @case('chevron-right') <path d="M9 6l6 6-6 6"/> @break
    @case('chevron-left')  <path d="M15 6l-6 6 6 6"/> @break
    @case('external')      <path d="M10 5H6.5A1.5 1.5 0 005 6.5v11A1.5 1.5 0 006.5 19h11a1.5 1.5 0 001.5-1.5V14"/><path d="M14 4h6v6M20 4l-9 9"/> @break
    @case('filter')        <path d="M4 6h16M10 18h4"/><path d="M7 12h10"/> @break
    @case('grid')          <rect x="4" y="4" width="6.5" height="6.5" rx="1"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1"/> @break
    @case('list')          <path d="M8.5 6.5H20M8.5 12H20M8.5 17.5H20"/><path d="M4 6.5h.01M4 12h.01M4 17.5h.01"/> @break
    @case('compare')       <path d="M5 8h5M5 12h5M5 16h5M14 8h5M14 12h5M14 16h5"/><path d="M12 4v16"/> @break
    @case('download')      <path d="M5 20h14"/><path d="M12 4v11M7.5 11l4.5 4.5 4.5-4.5"/> @break
    @case('info')          <circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8h.01"/> @break
    @case('alert')         <path d="M12 4l9 15.5H3L12 4z"/><path d="M12 10v4M12 16.5h.01"/> @break

    {{-- ── Contact & content ─────────────────────────────────────── --}}
    @case('phone')         <path d="M5 4h3.5l1.5 4-2 1.5a12 12 0 006.5 6.5l1.5-2 4 1.5V19a1.5 1.5 0 01-1.5 1.5C10.5 20.5 3.5 13.5 3.5 5.5A1.5 1.5 0 015 4z"/> @break
    @case('mail')          <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 7l8.5 6 8.5-6"/> @break
    @case('clock')         <circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/> @break
    @case('pin')           <path d="M12 21s7-6.2 7-11.5a7 7 0 10-14 0C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/> @break
    @case('calendar')      <rect x="4" y="5" width="16" height="15.5" rx="2"/><path d="M8 3v4M16 3v4"/><path d="M4 10h16"/> @break
    @case('user')          <circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0115 0"/> @break
    @case('building')      <path d="M5 21V4.5A1.5 1.5 0 016.5 3h11A1.5 1.5 0 0119 4.5V21M3 21h18M10 21v-4h4v4"/><path d="M9 7h1.5M13.5 7H15M9 11h1.5M13.5 11H15"/> @break
    @case('document')      <path d="M7 3h7l4 4v12.5a1.5 1.5 0 01-1.5 1.5h-9A1.5 1.5 0 016 19.5v-15A1.5 1.5 0 017.5 3M14 3v4h4"/><path d="M9.5 12h5M9.5 15.5h5"/> @break
    @case('news')          <path d="M4 5.5A1.5 1.5 0 015.5 4h9A1.5 1.5 0 0116 5.5V20H6a2 2 0 01-2-2V5.5zM16 9h2.5A1.5 1.5 0 0120 10.5V18a2 2 0 01-2 2h-2"/><path d="M7.5 8h5M7.5 11.5h5M7.5 15h3"/> @break
    @case('globe')         <circle cx="12" cy="12" r="8.5"/><path d="M12 3.5c2.5 2.5 3.5 5.3 3.5 8.5s-1 6-3.5 8.5c-2.5-2.5-3.5-5.3-3.5-8.5s1-6 3.5-8.5z"/><path d="M3.5 12h17"/> @break

    {{-- ── Social (drawn in the set's own line style) ────────────── --}}
    @case('telegram')      <path d="M20.5 4L3 11l6 2.5L11.5 20l3-4.5 4 3L20.5 4z"/><path d="M9 13.5L20.5 4"/> @break
    @case('whatsapp')      <path d="M4 20l1.3-4.3A8 8 0 118.3 19L4 20z"/><path d="M9.3 8.8c-.3 2.6 2.4 5.6 5.4 5.6"/> @break
    @case('instagram')     <rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="3.5"/><path d="M16.6 7.4h.01"/> @break
    @case('youtube')       <rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="M10.3 9.3l4.7 2.7-4.7 2.7V9.3z"/> @break
    @case('facebook')      <path d="M14 21v-7.5h2.6l.4-3.2h-3V8.4c0-1 .4-1.7 1.8-1.7H17V3.8c-.4-.1-1.3-.2-2.3-.2-2.4 0-4 1.5-4 4.1v2.6H8.5v3.2h2.2V21"/> @break

    {{-- ── Trust pillars ─────────────────────────────────────────── --}}
    @case('shield')        <path d="M12 3l8 3v6c0 4.6-3.3 8-8 9-4.7-1-8-4.4-8-9V6l8-3z"/><path d="M8.8 12l2.2 2.2 4.2-4.4"/> @break
    @case('warranty')      <circle cx="12" cy="10" r="6"/><path d="M8.5 15l-1.5 6 5-2.5 5 2.5-1.5-6"/><path d="M9.6 10l1.7 1.7 3.1-3.3"/> @break
    @case('support')       <path d="M4.5 14v-2a7.5 7.5 0 0115 0v2"/><rect x="3.5" y="13" width="4" height="6" rx="1.5"/><rect x="16.5" y="13" width="4" height="6" rx="1.5"/><path d="M18.5 19c0 1.5-1.5 2-3.5 2h-2"/> @break
    @case('truck')         <path d="M2.5 6.5h11v10h-11zM13.5 10h4l3.5 3.5v3h-7.5"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/> @break

    {{-- ── Scanning technology (spec attributes) ─────────────────── --}}
    @case('scan')          <path d="M4 8V5.5A1.5 1.5 0 015.5 4H8M16 4h2.5A1.5 1.5 0 0120 5.5V8M20 16v2.5a1.5 1.5 0 01-1.5 1.5H16M8 20H5.5A1.5 1.5 0 014 18.5V16"/><path d="M2.5 12h19"/> @break
    @case('barcode')       <path d="M4 6v12M7.5 6v12M10.5 6v8.5M13.5 6v12M16.5 6v8.5M20 6v12"/><path d="M10.5 17.5v.5M16.5 17.5v.5"/> @break
    @case('qr')            <rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2.5v2.5H14zM20 14v.01M20 17.5V20h-2.5M14 20v.01"/> @break
    @case('laser')         <path d="M3 12h4"/><circle cx="10" cy="12" r="3"/><path d="M13 12h8M17 7.5l3-2M17 16.5l3 2"/> @break
    @case('bluetooth')     <path d="M7 7.5l10 9-5 4.5V3l5 4.5-10 9"/> @break
    @case('wifi')          <path d="M3.5 9.5a12.5 12.5 0 0117 0M6.5 13a8.3 8.3 0 0111 0M9.5 16.3a4 4 0 015 0"/><path d="M12 19.5h.01"/> @break
    @case('radio')         <path d="M12 21v-9"/><circle cx="12" cy="10" r="2"/><path d="M7.8 14.2a6 6 0 010-8.4M16.2 5.8a6 6 0 010 8.4M5 17a10 10 0 010-14M19 3a10 10 0 010 14"/> @break
    @case('usb')           <path d="M8.5 9V3.5h7V9M6.5 9h11v5a5.5 5.5 0 01-11 0V9zM12 19.5V22"/><path d="M11 6h.01M13 6h.01"/> @break
    @case('battery')       <rect x="2.5" y="7.5" width="16.5" height="9" rx="2"/><path d="M21.5 10.5v3"/><path d="M6 10.5v3M9 10.5v3M12 10.5v3"/> @break
    @case('cradle')        <path d="M9 3h6v10H9zM5.5 21l1.5-5h10l1.5 5h-13z"/><path d="M12 13v3"/> @break
    @case('screen')        <rect x="6.5" y="2.5" width="11" height="19" rx="2"/><path d="M11 18.5h2"/><path d="M9.5 7h2v2h-2zM13 7h1.5M9.5 12h1.5M13 10.5h1.5v1.5H13z"/> @break
    @case('rugged')        <path d="M12 3l8 3v6c0 4.6-3.3 8-8 9-4.7-1-8-4.4-8-9V6l8-3z"/><path d="M9.5 9.5v5M12 9.5v5M14.5 9.5v5"/> @break
    @case('drop')          <rect x="8" y="3" width="8" height="12" rx="1.5"/><path d="M4 21h16"/><path d="M12 16.5v2.5M7 19l-1.5-1.5M17 19l1.5-1.5"/> @break

    {{-- ── Product categories (keyed by Category slug) ───────────── --}}
    @case('desktop-barcode-scanners')
        <rect x="6" y="3" width="12" height="10" rx="2.5"/><path d="M12 13v4M7 20.5c0-1.9 2.2-3.5 5-3.5s5 1.6 5 3.5H7z"/><path d="M9 8h6"/> @break
    @case('wired-barcode-scanners')
        <path d="M5 4.5h10a3 3 0 013 3v1a3 3 0 01-3 3H5v-7zM9 11.5l1.3 6a1.5 1.5 0 001.5 1.2h1.4a1.5 1.5 0 001.5-1.9l-1.4-5.3M14.5 18.2c1 2.8 5.5 2.5 5.5-.7 0-1.8 1.5-2.5 1.5-2.5"/><path d="M2 6v4"/> @break
    @case('wireless-barcode-scanners')
        <path d="M5 6.5h8a3 3 0 013 3v1a3 3 0 01-3 3H5v-7zM8.5 13.5l1.3 5.3a1.5 1.5 0 001.5 1.2h1.4a1.5 1.5 0 001.5-1.9l-1.2-4.6"/><path d="M2 8v4"/><path d="M16.5 5.5a3.5 3.5 0 013.5 3.5M16.5 2.5a6.5 6.5 0 016.5 6.5"/> @break
    @case('wearable-barcode-scanners')
        <rect x="7" y="3" width="10" height="7" rx="1.8"/><path d="M8.2 10a5.5 5.5 0 107.6 0"/><path d="M10 6.5h4"/> @break
    @case('industrial-barcode-scanners')
        <path d="M10.3 3h3.4l.5 2.3 1.7.9 2.2-.8 1.7 3-1.7 1.6v2l1.7 1.6-1.7 3-2.2-.8-1.7.9-.5 2.3h-3.4l-.5-2.3-1.7-.9-2.2.8-1.7-3L5.9 12v-2L4.2 8.4l1.7-3 2.2.8 1.7-.9.5-2.3z" transform="translate(0 1)"/><path d="M9.8 10v4M12 10v4M14.2 10v4"/> @break
    @case('barcode-scanner-modules')
        <rect x="6" y="6" width="12" height="12" rx="1.5"/><path d="M9 3v3M12 3v3M15 3v3M9 18v3M12 18v3M15 18v3M3 9h3M3 12h3M3 15h3M18 9h3M18 12h3M18 15h3"/><circle cx="12" cy="12" r="2.5"/> @break
    @case('data-collectors')
        <rect x="6.5" y="2.5" width="11" height="19" rx="2"/><path d="M6.5 12.5h11M9.5 15.5h.01M12 15.5h.01M14.5 15.5h.01M9.5 18.5h.01M12 18.5h.01M14.5 18.5h.01"/><path d="M9.5 5.5v4M12 5.5v4M14.5 5.5v4"/> @break
    @case('pos-terminals')
        <rect x="4" y="3.5" width="16" height="10.5" rx="1.5"/><path d="M12 14v3.5M7 17.5h10l1 3H6l1-3z"/><path d="M7.5 7h5M7.5 10.5h3"/> @break

    {{-- ── Industries (keyed by Industry slug) ───────────────────── --}}
    @case('retail')        <path d="M3 4h2.2l2.3 10.5h10.3L20 7.5H6.3"/><circle cx="9" cy="18.5" r="1.4"/><circle cx="16.5" cy="18.5" r="1.4"/> @break
    @case('pharmacy')      <rect x="4" y="4" width="16" height="16" rx="3"/><path d="M12 8.5v7M8.5 12h7"/> @break
    @case('horeca')        <path d="M6 3v6a2 2 0 004 0V3M8 3v18"/><path d="M16.5 3C15 5 14.5 7.5 14.5 11h3V3M17.5 11v10"/> @break
    @case('production')    <path d="M3 20.5V10l5.5 3.5V10l5.5 3.5V4.5h5v16H3z"/><path d="M7 17h2M12 17h2"/> @break
    @case('logistics')     <path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/> @break
    @case('healthcare')    <path d="M12 20s-7.5-4.4-7.5-10A4.3 4.3 0 0112 7.2 4.3 4.3 0 0119.5 10c0 5.6-7.5 10-7.5 10z"/><path d="M8 12.5h2l1-2 2 4 1-2h2"/> @break
    @case('other')         <rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 12h.01M12 12h.01M16 12h.01"/> @break

    @default               <rect x="4" y="4" width="16" height="16" rx="3"/><path d="M4 12h16M12 4v16"/>
@endswitch
</svg>
