<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MerchantMessageController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(! $request->user()->isPlatformAdmin(), 403);

        $store = $request->user()->currentStore();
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

        return view('messages.merchant', [
            'store' => $store,
            'messages' => $messages,
            'currentUser' => $request->user(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(! $request->user()->isPlatformAdmin(), 403);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $request->user()->currentStore()->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $validated['body'],
            'message_type' => 'user',
        ]);

        return back()->with('chat_open', true)->with('status', 'Message envoyé au super administrateur.');
    }
}
