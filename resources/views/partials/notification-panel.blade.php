<section class="notification-dropdown-panel absolute right-0 top-14 z-50 max-h-[min(32rem,calc(100dvh-6rem))] w-[min(24rem,calc(100vw-2rem))] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-4 text-slate-800 shadow-xl" aria-label="Notifications récentes">
    <header class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Notifications</h2>
            <p class="mt-0.5 text-xs text-slate-500">{{ $unreadNotificationsCount }} non lue(s)</p>
        </div>
        <a href="{{ route('notifications.index') }}" class="shrink-0 text-xs font-semibold text-cyan-700 hover:text-cyan-900">Tout voir</a>
    </header>

    <div class="divide-y divide-slate-100">
        @forelse ($recentNotifications as $notification)
            <article @class([
                'notification-dropdown-item py-3',
                'notification-dropdown-item-unread' => ! $notification->read_at,
            ])>
                <div class="flex items-start gap-3">
                    <span @class([
                        'mt-1.5 h-2 w-2 shrink-0 rounded-full',
                        'bg-cyan-500' => ! $notification->read_at,
                        'bg-slate-200' => $notification->read_at,
                    ]) aria-hidden="true"></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-xs font-bold text-slate-900">{{ data_get($notification->data, 'title') ?: 'Notification' }}</h3>
                            @if ($notification->read_at)
                                <span class="shrink-0 text-[10px] font-medium text-slate-400">Lue</span>
                            @endif
                        </div>
                        @if (data_get($notification->data, 'message'))
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ data_get($notification->data, 'message') }}</p>
                        @endif
                        <p class="mt-1.5 text-[10px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            @if (data_get($notification->data, 'url'))
                                <a href="{{ data_get($notification->data, 'url') }}" class="text-[11px] font-semibold text-cyan-700 hover:text-cyan-900">Examiner</a>
                            @endif
                            @if (! $notification->read_at)
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-[11px] font-semibold text-slate-500 hover:text-slate-800">Marquer comme lue</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <p class="py-6 text-center text-xs text-slate-500">Aucune notification pour le moment.</p>
        @endforelse
    </div>
</section>
