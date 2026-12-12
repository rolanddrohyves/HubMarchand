@php
    $isSystemMessage = $message->message_type === 'system';
    $isOwnMessage = $message->sender_id === $currentUser->id;
    $senderName = $isSystemMessage
        ? 'Système'
        : ($isOwnMessage ? 'Vous' : ($message->sender?->isSuperAdmin() ? 'Super administrateur' : ($message->sender?->name ?? 'Équipe marchand')));
@endphp

@if ($isSystemMessage)
    <article class="mx-auto max-w-2xl rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
        <p class="font-semibold">{{ $senderName }} · rappel automatique</p>
        <p class="mt-1 whitespace-pre-line">{{ $message->body }}</p>
        <time class="mt-2 block text-xs text-amber-800" datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d/m/Y à H:i') }}</time>
    </article>
@else
    <div class="flex items-end gap-2 {{ $isOwnMessage ? 'justify-end' : 'justify-start' }}">
        <span class="{{ $isOwnMessage ? 'order-2' : 'order-1' }}">
            @include('messages.partials.avatar', ['message' => $message, 'chatStore' => $chatStore])
        </span>
        <article class="max-w-[85%] rounded-2xl px-4 py-3 shadow-sm sm:max-w-[75%] {{ $isOwnMessage ? 'order-1 bg-cyan-700 text-white' : 'order-2 border border-slate-200 bg-white text-slate-900' }}">
            <p class="text-xs font-semibold {{ $isOwnMessage ? 'text-cyan-100' : 'text-slate-500' }}">{{ $senderName }}</p>
            <p class="mt-1 whitespace-pre-line text-sm">{{ $message->body }}</p>
            <time class="mt-2 block text-right text-xs {{ $isOwnMessage ? 'text-cyan-100' : 'text-slate-500' }}" datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d/m/Y à H:i') }}</time>
        </article>
    </div>
@endif
