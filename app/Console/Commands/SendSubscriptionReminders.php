<?php

namespace App\Console\Commands;

use App\Models\Store;
use Illuminate\Console\Command;

class SendSubscriptionReminders extends Command
{
    protected $signature = 'subscriptions:remind';

    protected $description = 'Envoie des rappels de fin d’abonnement dans le chat des marchands';

    public function handle(): int
    {
        $reminderDates = [
            7 => now()->addDays(7)->toDateString(),
            1 => now()->addDay()->toDateString(),
        ];
        $createdCount = 0;

        Store::query()
            ->with('subscriptionPlan')
            ->where('status', 'active')
            ->whereNotNull('subscription_ends_at')
            ->whereHas('subscriptionPlan', fn ($query) => $query->where('is_active', true))
            ->where(function ($query) use ($reminderDates): void {
                foreach ($reminderDates as $date) {
                    $query->orWhereDate('subscription_ends_at', $date);
                }
            })
            ->chunkById(100, function ($stores) use ($reminderDates, &$createdCount): void {
                foreach ($stores as $store) {
                    foreach ($reminderDates as $days => $date) {
                        if ($store->subscription_ends_at?->toDateString() !== $date) {
                            continue;
                        }

                        $message = $store->messages()->firstOrCreate(
                            [
                                'reminder_days' => $days,
                                'subscription_ends_at' => $store->subscription_ends_at,
                            ],
                            [
                                'message_type' => 'system',
                                'body' => $this->reminderMessage($store, $days),
                            ],
                        );

                        if ($message->wasRecentlyCreated) {
                            $createdCount++;
                        }
                    }
                }
            });

        $this->info("Rappels créés : {$createdCount}.");

        return self::SUCCESS;
    }

    private function reminderMessage(Store $store, int $days): string
    {
        $planName = $store->subscriptionPlan?->name ?? 'votre forfait';
        $endsAt = $store->subscription_ends_at->format('d/m/Y');
        $duration = $days === 1 ? '1 jour' : "{$days} jours";
        $period = $store->trial_ends_at?->isSameDay($store->subscription_ends_at)
            ? "Votre essai gratuit du forfait {$planName}"
            : "Votre abonnement {$planName}";

        return "{$period} prend fin dans {$duration} (le {$endsAt}). Pour éviter une interruption, envoyez une demande de renouvellement depuis la page Forfait. Toute demande reste soumise à l’approbation du super administrateur.";
    }
}
