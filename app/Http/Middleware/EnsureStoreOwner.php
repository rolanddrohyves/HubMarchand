<?php

namespace App\Http\Middleware;

use App\Models\Store;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStoreOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()->isPlatformAdmin(), 403);

        $store = $request->user()->currentStore();

        abort_unless($store instanceof Store && (int) $store->user_id === (int) $request->user()->id, 403);

        return $next($request);
    }
}
