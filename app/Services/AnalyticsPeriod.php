<?php

namespace App\Services;

use App\Models\Store;
use Carbon\Carbon;

class AnalyticsPeriod
{
    /**
     * @return array{Carbon, Carbon, Carbon, Carbon}
     */
    public function resolve(Store $store, string $period, ?string $startDate = null, ?string $endDate = null): array
    {
        $timezone = $store->timezone ?: config('app.timezone');

        if ($startDate !== null && $endDate !== null) {
            $from = Carbon::parse($startDate, $timezone)->startOfDay();
            $to = Carbon::parse($endDate, $timezone)->endOfDay();
            $durationInSeconds = (int) $from->diffInSeconds($to);
            $previousTo = $from->copy()->subSecond();
            $previousFrom = $previousTo->copy()->subSeconds($durationInSeconds);

            return [$from, $to, $previousFrom, $previousTo];
        }

        $to = Carbon::now($timezone);
        $from = match ($period) {
            'day' => $to->copy()->startOfDay(),
            'week' => $to->copy()->startOfWeek(Carbon::MONDAY),
            'year' => $to->copy()->startOfYear(),
            default => $to->copy()->startOfMonth(),
        };
        $previousFrom = match ($period) {
            'day' => $from->copy()->subDay(),
            'week' => $from->copy()->subWeek(),
            'year' => $from->copy()->subYearNoOverflow()->startOfYear(),
            default => $from->copy()->subMonthNoOverflow()->startOfMonth(),
        };
        $previousTo = match ($period) {
            'day' => $to->copy()->subDay(),
            'week' => $to->copy()->subWeek(),
            'year' => $to->copy()->subYearNoOverflow(),
            default => $to->copy()->subMonthNoOverflow(),
        };

        return [$from, $to, $previousFrom, $previousTo];
    }
}
