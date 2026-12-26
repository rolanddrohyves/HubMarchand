<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\StoreActivityLog;
use App\Models\StoreActivitySession;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SuperAdminActivityController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $store = isset($validated['store_id'])
            ? Store::query()->findOrFail((int) $validated['store_id'])
            : null;
        $period = $this->period($request, $store);
        $activityLogs = null;
        $sessions = null;

        if ($store !== null) {
            $activityLogs = $this->activityQuery($store, $period['startAt'], $period['endAt'])
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->paginate(50)
                ->withQueryString();
            $sessions = $this->sessionQuery($store, $period['startAt'], $period['endAt'])
                ->orderByDesc('started_at')
                ->orderByDesc('id')
                ->paginate(50, ['*'], 'sessions_page')
                ->withQueryString();
        }

        return view('super-admin.activity', [
            'stores' => Store::query()->orderBy('name')->get(['id', 'name']),
            'store' => $store,
            'activityLogs' => $activityLogs,
            'sessions' => $sessions,
            ...$period,
        ]);
    }

    public function download(Request $request, Store $store): Response|BinaryFileResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $period = $this->period($request, $store);
        $activityLogs = $this->activityQuery($store, $period['startAt'], $period['endAt'])
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();
        $sessions = $this->sessionQuery($store, $period['startAt'], $period['endAt'])
            ->orderBy('started_at')
            ->orderBy('id')
            ->get();

        return Pdf::loadView('super-admin.activity-report', [
            'store' => $store,
            'activityLogs' => $activityLogs,
            'sessions' => $sessions,
            ...$period,
            'generatedAt' => CarbonImmutable::now($period['timezone']),
        ])->setPaper('a4', 'landscape')
            ->download('rapport-activite-'.Str::slug($store->name).'-'.$period['fromDate'].'-'.$period['toDate'].'.pdf');
    }

    /**
     * @return array{fromDate: string, toDate: string, startAt: CarbonImmutable, endAt: CarbonImmutable, timezone: string}
     */
    private function period(Request $request, ?Store $store): array
    {
        $timezone = $store?->timezone ?: (string) config('app.timezone');
        $toDate = $request->string('to')->toString()
            ?: CarbonImmutable::now($timezone)->toDateString();
        $fromDate = $request->string('from')->toString()
            ?: CarbonImmutable::parse($toDate, $timezone)->subDays(29)->toDateString();

        if ($fromDate > $toDate) {
            throw ValidationException::withMessages([
                'from' => 'La date de début doit être antérieure ou égale à la date de fin.',
            ]);
        }

        return [
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'startAt' => CarbonImmutable::parse($fromDate, $timezone)->startOfDay()->utc(),
            'endAt' => CarbonImmutable::parse($toDate, $timezone)->endOfDay()->utc(),
            'timezone' => $timezone,
        ];
    }

    /**
     * @return Builder<StoreActivityLog>
     */
    private function activityQuery(Store $store, CarbonImmutable $startAt, CarbonImmutable $endAt): Builder
    {
        return StoreActivityLog::query()
            ->where('store_id', $store->id)
            ->whereBetween('occurred_at', [$startAt, $endAt]);
    }

    /**
     * @return Builder<StoreActivitySession>
     */
    private function sessionQuery(Store $store, CarbonImmutable $startAt, CarbonImmutable $endAt): Builder
    {
        $sessionLifetime = (int) config('session.lifetime', 120);
        $lastActivityThreshold = $startAt->subMinutes($sessionLifetime);

        return StoreActivitySession::query()
            ->where('store_id', $store->id)
            ->where('started_at', '<=', $endAt)
            ->where(function (Builder $query) use ($startAt, $lastActivityThreshold): void {
                $query->where('ended_at', '>=', $startAt)
                    ->orWhere(function (Builder $openSession) use ($lastActivityThreshold): void {
                        $openSession->whereNull('ended_at')
                            ->where('last_activity_at', '>=', $lastActivityThreshold);
                    });
            });
    }
}
