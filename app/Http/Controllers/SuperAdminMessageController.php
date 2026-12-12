<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuperAdminMessageController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $currentUserId = $request->user()->id;

        $stores = Store::query()
            ->with('user')
            ->with(['messages' => fn ($query) => $query->latest('id')->limit(1)])
            ->withMax('messages', 'created_at')
            ->withCount([
                'messages as unread_messages_count' => fn ($query) => $query
                    ->whereNull('read_at')
                    ->where(fn ($query) => $query->whereNull('sender_id')->orWhere('sender_id', '!=', $currentUserId)),
            ])
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('stores.id')
            ->paginate(20);

        return view('super-admin.messages.index', ['stores' => $stores]);
    }

    public function show(Request $request, Store $store): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $store->load('user');
        $store->messages()
            ->whereNull('read_at')
            ->where(function ($query) use ($request): void {
                $query->whereNull('sender_id')
                    ->orWhere('sender_id', '!=', $request->user()->id);
            })
            ->update(['read_at' => now()]);

        $messages = $store->messages()
            ->with('sender')
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        return view('super-admin.messages.show', [
            'store' => $store,
            'messages' => $messages,
            'currentUser' => $request->user(),
        ]);
    }

    public function store(Request $request, Store $store): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $store->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $validated['body'],
            'message_type' => 'user',
        ]);

        return back()->with('chat_open', true)->with('status', 'Message envoyé au marchand.');
    }
}
