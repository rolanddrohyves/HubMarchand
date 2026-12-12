<svg class="h-5 w-5 shrink-0 {{ ($active ?? false) ? 'text-cyan-300' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($icon)
        @case('home')
            <path d="M3 11 12 3l9 8"/><path d="M5 10v10h14V10M9 20v-6h6v6"/>
            @break
        @case('stock')
            <path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>
            @break
        @case('pos')
            <rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h2m4 0h2m-8 4h2m4 0h2m-8 4h2m4 0h2"/>
            @break
        @case('users')
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
            @break
        @case('messages')
            <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>
            @break
        @case('chart')
            <path d="M4 19V5m0 14h17"/><path d="M8 16v-5m5 5V7m5 9v-8"/>
            @break
        @case('delivery')
            <path d="M3 6h11v12H3z"/><path d="M14 10h4l3 3v5h-7"/><circle cx="7.5" cy="18.5" r="1.5"/><circle cx="17.5" cy="18.5" r="1.5"/>
            @break
        @case('invoice')
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8m-8 4h8"/>
            @break
        @case('shop')
            <path d="M3 10h18l-1.5-6h-15L3 10Z"/><path d="M5 10v10h14V10M9 20v-6h6v6"/>
            @break
        @case('sparkles')
            <path d="m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3Z"/>
            @break
        @case('settings')
            <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l-1.42 1.42A1.7 1.7 0 0 0 16.44 19a1.7 1.7 0 0 0-1 1.55V21h-2v-.45A1.7 1.7 0 0 0 12.4 19a1.7 1.7 0 0 0-1.88.34l-1.42-1.42A1.7 1.7 0 0 0 9.44 16a1.7 1.7 0 0 0-1.55-1H7.4v-2h.49A1.7 1.7 0 0 0 9.44 12a1.7 1.7 0 0 0-.34-1.88l1.42-1.42A1.7 1.7 0 0 0 12.4 9a1.7 1.7 0 0 0 1-1.55V7h2v.45A1.7 1.7 0 0 0 16.44 9a1.7 1.7 0 0 0 1.88-.34l1.42 1.42A1.7 1.7 0 0 0 19.4 12a1.7 1.7 0 0 0 1.55 1H21v2h-.05A1.7 1.7 0 0 0 19.4 15Z"/>
            @break
    @endswitch
</svg>
