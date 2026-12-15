<?php

namespace App\Http\Middleware;

use App\Services\StoreRoleAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleAccess
{
    public function __construct(private StoreRoleAccess $roles) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();
        $store = $user->currentStore();

        abort_unless($this->roles->canAccessModule($user, $store, $module), 403);

        if (! $store->hasModuleAccess($module)) {
            return redirect()
                ->route('accueil')
                ->with('error', 'Ce module n’est pas inclus dans votre forfait ou a été désactivé dans vos paramètres.');
        }

        return $next($request);
    }
}
