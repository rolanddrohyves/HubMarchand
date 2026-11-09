<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Services\CashClosingSchedule;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCashClosing
{
    public function __construct(private CashClosingSchedule $schedule) {}

    public function handle(Request $request, Closure $next): Response
    {
        $store = $request->user()->currentStore();
        abort_unless($store instanceof Store, 404);

        $requiredDate = $this->schedule->requiredDate($store);

        if ($requiredDate !== null) {
            return redirect()
                ->route('pos.closings.show', ['date' => $requiredDate])
                ->with('warning', "La clôture de la journée du {$requiredDate} est obligatoire avant de poursuivre.");
        }

        return $next($request);
    }
}
