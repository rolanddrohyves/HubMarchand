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
        <header>
            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-cyan-700">Service marchand</p>
            <h1 class="mt-2 text-3xl font-bold">Messagerie</h1>
            <p class="mt-2 text-sm text-slate-600">Conversations privées entre chaque marchand et le super administrateur.</p>
        </header>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="divide-y divide-slate-100">
                @forelse ($stores as $store)
                    @php($latestMessage = $store->messages->first())
                    <a href="{{ route('super-admin.messages.show', $store) }}" class="flex flex-wrap items-center justify-between gap-4 p-5 transition hover:bg-slate-50">
                        <div class="min-w-0 flex-1">
                            <h2 class="font-bold text-slate-950">{{ $store->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $store->user?->name }} · {{ $store->user?->email }}</p>
                            <p class="mt-2 truncate text-sm text-slate-700">{{ $latestMessage?->body ?? 'Aucun message — ouvrir la conversation' }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            @if ($store->unread_messages_count > 0)
                                <span class="rounded-full bg-cyan-100 px-3 py-1 text-xs font-semibold text-cyan-900">{{ $store->unread_messages_count }} non lu(s)</span>
                            @endif
                            <time class="text-xs text-slate-500">{{ $latestMessage?->created_at?->format('d/m/Y H:i') }}</time>
                            <span class="text-sm font-semibold text-cyan-800">Ouvrir</span>
                        </div>
                    </a>
                @empty
                    <p class="p-6 text-sm text-slate-500">Aucun marchand à afficher.</p>
                @endforelse
            </div>
            <div class="border-t border-slate-100 p-4">{{ $stores->links() }}</div>
        </section>
    </main>
</body>
</html>
