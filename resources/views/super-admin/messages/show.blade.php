<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conversation · {{ $store->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <div class="flex min-w-0 items-center gap-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-cyan-100 text-lg font-bold text-cyan-800">{{ strtoupper(substr($store->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Service marchand</p>
                    <h1 class="mt-1 truncate text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $store->name }}</h1>
                    <p class="mt-1 truncate text-sm text-slate-600">{{ $store->user?->name }} · {{ $store->user?->email }}</p>
                </div>
            </div>
            <a href="{{ route('super-admin.messages') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-cyan-200 hover:text-cyan-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6M9 12h12"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 5v14"/></svg>
                Toutes les conversations
            </a>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm" aria-label="Conversation avec {{ $store->name }}">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="font-bold text-slate-950">Historique des messages</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $messages->count() }} message(s) récent(s)</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                    Conversation privée
                </span>
            </div>

            <div class="flex max-h-[min(60vh,42rem)] min-h-72 flex-col gap-3 overflow-y-auto bg-slate-50 p-4 sm:p-6" aria-live="polite">
                @forelse ($messages as $message)
                    @include('messages.partials.message', ['message' => $message, 'currentUser' => $currentUser, 'chatStore' => $store])
                @empty
                    <div class="m-auto max-w-sm py-10 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm ring-1 ring-slate-200">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/></svg>
                        </span>
                        <p class="mt-4 text-sm font-semibold text-slate-800">Aucun message pour le moment</p>
                        <p class="mt-1 text-sm text-slate-500">Envoyez un message au marchand pour démarrer la conversation.</p>
                    </div>
                @endforelse
            </div>

            <form method="POST" action="{{ route('super-admin.messages.store', $store) }}" class="border-t border-slate-200 bg-white p-4 sm:p-5">
                @csrf
                <label for="message-body" class="mb-2 block text-sm font-semibold text-slate-700">Votre réponse</label>
                <textarea id="message-body" name="body" rows="3" maxlength="5000" required placeholder="Écrivez votre message au marchand…" class="w-full resize-y rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-cyan-600 focus:outline-none focus:ring-2 focus:ring-cyan-100">{{ old('body') }}</textarea>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs text-slate-500">Maximum 5 000 caractères.</p>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-cyan-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700">
                        Envoyer le message
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m22 2-7 20-4-9-9-4Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M22 2 11 13"/></svg>
                    </button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
