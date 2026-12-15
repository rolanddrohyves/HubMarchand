<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages · Super Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-end justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Service marchand</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Messagerie</h1>
                <p class="mt-2 text-sm text-slate-600">Conversations privées entre les marchands et l’équipe plateforme.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">{{ $stores->total() }} conversation(s)</span>
                @if ($stores->sum('unread_messages_count') > 0)
                    <span class="rounded-full bg-cyan-50 px-3 py-1.5 text-xs font-semibold text-cyan-800 ring-1 ring-cyan-600/20">{{ $stores->sum('unread_messages_count') }} non lu(s)</span>
                @endif
            </div>
        </header>

        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm" aria-label="Conversations des marchands">
            <div class="divide-y divide-slate-100">
                @forelse ($stores as $store)
                    @php($latestMessage = $store->messages->first())
                    <a href="{{ route('super-admin.messages.show', $store) }}" class="flex flex-wrap items-center justify-between gap-4 p-5 transition hover:bg-slate-50 sm:px-6">
                        <div class="flex min-w-0 flex-1 items-center gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full {{ $store->unread_messages_count > 0 ? 'bg-cyan-100 text-cyan-800' : 'bg-slate-100 text-slate-600' }} text-sm font-bold">{{ strtoupper(substr($store->name, 0, 1)) }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="truncate text-sm font-bold text-slate-950">{{ $store->name }}</span>
                                    @if ($store->unread_messages_count > 0)
                                        <span class="rounded-full bg-cyan-50 px-2.5 py-1 text-[11px] font-semibold text-cyan-800">{{ $store->unread_messages_count }} non lu(s)</span>
                                    @endif
                                </span>
                                <span class="mt-1 block truncate text-xs text-slate-500">{{ $store->user?->name }} · {{ $store->user?->email }}</span>
                                <span class="mt-2 block truncate text-sm {{ $latestMessage ? 'text-slate-700' : 'italic text-slate-400' }}">{{ $latestMessage?->body ?? 'Aucun message — ouvrir la conversation' }}</span>
                            </span>
                        </div>
                        <span class="flex shrink-0 items-center gap-3 pl-14 text-xs text-slate-500 sm:pl-0">
                            <time @if($latestMessage) datetime="{{ $latestMessage->created_at->toIso8601String() }}" @endif>{{ $latestMessage?->created_at?->format('d/m/Y H:i') ?? 'Nouvelle conversation' }}</time>
                            <span class="text-base font-semibold text-cyan-700" aria-hidden="true">→</span>
                        </span>
                    </a>
                @empty
                    <div class="px-6 py-14 text-center">
                        <p class="font-semibold text-slate-800">Aucune conversation à afficher</p>
                        <p class="mt-1 text-sm text-slate-500">Les échanges des marchands apparaîtront ici.</p>
                    </div>
                @endforelse
            </div>
            @if ($stores->hasPages())
                <div class="border-t border-slate-200 p-4">{{ $stores->links() }}</div>
            @endif
        </section>
    </main>
</body>
</html>
