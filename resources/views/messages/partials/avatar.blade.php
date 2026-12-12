@if ($message->sender?->isSuperAdmin())
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-200 text-slate-700" aria-label="Administrateur">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="8" r="4"/>
            <path d="M5 21a7 7 0 0 1 14 0"/>
        </svg>
    </span>
@elseif ($chatStore?->logo_path)
    <img src="{{ asset('storage/'.$chatStore->logo_path) }}" alt="{{ $chatStore->name }}" class="h-9 w-9 shrink-0 rounded-full border border-slate-200 bg-white object-cover">
@else
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-cyan-100 text-sm font-bold text-cyan-900" aria-label="{{ $message->sender?->name ?? 'Marchand' }}">
        {{ strtoupper(substr($message->sender?->name ?? $chatStore?->name ?? 'M', 0, 1)) }}
    </span>
@endif
