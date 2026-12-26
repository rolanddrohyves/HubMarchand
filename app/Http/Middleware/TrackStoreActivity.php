<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\StoreActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\Response;

class TrackStoreActivity
{
    public function __construct(private StoreActivityLogger $activityLogger) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $session = $this->activityLogger->touchSession($user, $request);

        $response = $next($request);

        if (
            $session !== null
            && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && ! in_array($request->route()?->getName(), ['logout', 'logout.post'], true)
            && $response->getStatusCode() < 400
            && ! $this->hasValidationErrors($request)
        ) {
            $this->activityLogger->recordBusinessAction($session, $user, $request);
        }

        return $response;
    }

    private function hasValidationErrors(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        $errors = $request->session()->get('errors');

        return $errors instanceof ViewErrorBag && $errors->any();
    }
}
