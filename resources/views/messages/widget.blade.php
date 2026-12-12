@if ($chatWidget)
    @php($isSuperAdmin = $chatWidget['currentUser']->isSuperAdmin())
    @php($selectedStore = $chatWidget['selectedStore'])
    <details @class(['group fixed bottom-4 right-4 z-[60]']) @if ($chatWidget['shouldOpen']) open @endif>
        <summary class="chat-widget-trigger relative ml-auto flex h-14 w-14 cursor-pointer list-none items-center justify-center rounded-full bg-cyan-700 text-white shadow-xl transition hover:scale-110 hover:bg-cyan-800 active:scale-95 focus:outline-none focus:ring-4 focus:ring-cyan-200 [&::-webkit-details-marker]:hidden" aria-label="Ouvrir ou réduire la messagerie">
            <svg class="h-6 w-6 group-open:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>
            </svg>
            <svg class="hidden h-6 w-6 group-open:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <path d="m6 6 12 12M18 6 6 18"/>
            </svg>
            @if ($chatWidget['unreadMessagesCount'] > 0)
                <span class="absolute -right-1 -top-1 flex min-h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white" aria-label="{{ $chatWidget['unreadMessagesCount'] }} message(s) non lu(s)">{{ $chatWidget['unreadMessagesCount'] }}</span>
            @endif
        </summary>
        <section class="chat-widget-panel absolute bottom-16 right-0 flex h-[min(36rem,calc(100dvh-6rem))] w-[min(24rem,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <header class="flex shrink-0 items-center justify-between gap-3 bg-cyan-800 px-4 py-3 text-white">
                <div class="flex min-w-0 items-center gap-3">
                    @if ($isSuperAdmin && $selectedStore?->logo_path)
                        <img src="{{ asset('storage/'.$selectedStore->logo_path) }}" alt="{{ $selectedStore->name }}" class="h-9 w-9 shrink-0 rounded-full border border-white/30 bg-white object-cover">
                    @elseif ($isSuperAdmin)
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/15 text-sm font-bold">{{ strtoupper(substr($selectedStore?->name ?? 'M', 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0">
                    <h2 class="truncate font-bold">{{ $isSuperAdmin ? ($selectedStore ? 'Conversation marchand' : 'Messages marchands') : 'Assistance HubMarchand' }}</h2>
                    <p class="truncate text-xs text-cyan-100">{{ $isSuperAdmin ? ($selectedStore?->name ?? 'Choisissez un marchand') : $chatWidget['selectedStore']->name }}</p>
                    </div>
                </div>
                @if ($isSuperAdmin && $selectedStore)
                    <a href="{{ request()->url() }}?chat_open=1" class="shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-cyan-100 hover:bg-white/10" aria-label="Retour à la liste des marchands">Liste</a>
                @endif
            </header>

            @if (session('status'))
                <div class="shrink-0 border-b border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="shrink-0 border-b border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800" role="alert">{{ $errors->first() }}</div>
            @endif

            @if ($isSuperAdmin && ! $selectedStore)
                <div class="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto bg-white">
                    @forelse ($chatWidget['stores'] as $storeConversation)
                        @php($latestMessage = $storeConversation->messages->first())
                        <a href="{{ request()->fullUrlWithQuery(['chat_store' => $storeConversation->id, 'chat_open' => 1]) }}" class="block px-4 py-3 transition hover:bg-slate-50">
                            <span class="flex items-center gap-3">
                                @if ($storeConversation->logo_path)
                                    <img src="{{ asset('storage/'.$storeConversation->logo_path) }}" alt="{{ $storeConversation->name }}" class="h-9 w-9 shrink-0 rounded-full border border-slate-200 object-cover">
                                @else
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-cyan-100 text-sm font-bold text-cyan-900">{{ strtoupper(substr($storeConversation->name, 0, 1)) }}</span>
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="truncate text-sm font-semibold text-slate-900">{{ $storeConversation->name }}</span>
                                        @if ($storeConversation->unread_messages_count > 0)
                                            <span class="shrink-0 rounded-full bg-cyan-100 px-2 py-0.5 text-[10px] font-bold text-cyan-900">{{ $storeConversation->unread_messages_count }} non lu(s)</span>
                                        @endif
                                    </span>
                                    <span class="mt-1 block truncate text-xs text-slate-500">{{ $latestMessage?->body ?? 'Commencer une conversation' }}</span>
                                </span>
                            </span>
                        </a>
                    @empty
                        <p class="p-5 text-center text-sm text-slate-500">Aucun marchand disponible.</p>
                    @endforelse
                </div>
                <a href="{{ route('super-admin.messages') }}" class="shrink-0 border-t border-slate-200 px-4 py-3 text-center text-xs font-semibold text-cyan-800 hover:bg-slate-50">Ouvrir la boîte de réception</a>
            @else
                <div class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto bg-slate-50 p-3" aria-live="polite">
                    @forelse ($chatWidget['messages'] as $message)
                        @include('messages.partials.message', ['message' => $message, 'currentUser' => $chatWidget['currentUser'], 'chatStore' => $selectedStore])
                    @empty
                        <p class="my-auto px-3 py-8 text-center text-sm text-slate-500">Aucun message pour le moment. Écrivez-nous si vous avez besoin d’aide.</p>
                    @endforelse
                </div>

                @if (! $isSuperAdmin || $selectedStore)
                    <form method="POST" action="{{ $chatWidget['formAction'] }}" class="shrink-0 border-t border-slate-200 bg-white p-3">
                        @csrf
                        <label for="message-body" class="sr-only">{{ $isSuperAdmin ? 'Votre message au marchand' : 'Votre message' }}</label>
                        <textarea id="message-body" name="body" rows="2" maxlength="5000" required placeholder="{{ $isSuperAdmin ? 'Votre message au marchand' : 'Votre message' }}" class="w-full resize-none rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-cyan-600 focus:outline-none focus:ring-2 focus:ring-cyan-100">{{ old('body') }}</textarea>
                        <div class="mt-2 flex justify-end">
                            <button type="submit" class="rounded-xl bg-cyan-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cyan-800">Envoyer</button>
                        </div>
                    </form>
                @endif
            @endif
        </section>
    </details>
@endif
