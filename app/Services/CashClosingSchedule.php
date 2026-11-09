<?php

namespace App\Services;

use App\Models\Store;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class CashClosingSchedule
{
    public const CLOSING_TIME = '22:00';

    public function now(Store $store): CarbonImmutable
    {
        return CarbonImmutable::now($store->timezone ?: config('app.timezone'));
    }

    public function hasReachedCutoff(Store $store): bool
    {
        return $this->now($store)->format('H:i') >= self::CLOSING_TIME;
    }

    public function requiredDate(Store $store): ?string
    {
        $now = $this->now($store);
        $today = $now->toDateString();

        if ($this->hasClosing($store, $today)) {
            return $today;
        }

        $dueThrough = $this->hasReachedCutoff($store)
            ? $today
            : $now->subDay()->toDateString();
        $nextDate = $this->nextClosingDate($store);

        return $nextDate <= $dueThrough ? $nextDate : null;
    }

    public function nextClosingDate(Store $store): string
    {
        $startDate = $store->cash_closing_required_from?->toDateString()
            ?? CarbonImmutable::instance($store->created_at)
                ->setTimezone($store->timezone ?: config('app.timezone'))
                ->toDateString();
        $latestDate = $store->cashClosings()
            ->where('closed_on', '>=', $startDate)
            ->max('closed_on');

        return $latestDate === null
            ? $startDate
            : CarbonImmutable::parse($latestDate)->addDay()->toDateString();
    }

    public function canCloseDate(Store $store, string $date): bool
    {
        return $date === $this->nextClosingDate($store)
            && ($date !== $this->now($store)->toDateString() || $this->hasReachedCutoff($store));
    }

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function period(Store $store, string $date): array
    {
        $end = CarbonImmutable::parse(
            "{$date} ".self::CLOSING_TIME.':00',
            $store->timezone ?: config('app.timezone'),
        );

        return [
            'start' => $end->subDay(),
            'end' => $end,
        ];
    }

    public function hasClosing(Store $store, string $date): bool
    {
        return $store->cashClosings()->whereDate('closed_on', $date)->exists();
    }

    public function assertCanRecord(Store $store, ?string $date = null): void
    {
        $requiredDate = $this->requiredDate($store);

        if ($requiredDate !== null) {
            throw ValidationException::withMessages([
                'cash_closing' => "La clôture de la journée du {$requiredDate} est obligatoire avant tout nouvel encaissement.",
            ]);
        }

        $movementDate = $date ?? $this->now($store)->toDateString();

        if ($this->hasClosing($store, $movementDate)) {
            throw ValidationException::withMessages([
                'cash_closing' => 'Cette journée de caisse est déjà clôturée. Le mouvement ne peut plus être ajouté.',
            ]);
        }
    }
}
