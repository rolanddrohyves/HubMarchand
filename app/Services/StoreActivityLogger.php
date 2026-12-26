<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StoreActivityLog;
use App\Models\StoreActivitySession;
use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use LogicException;

class StoreActivityLogger
{
    private const ACTION_LABELS = [
        'accounting.entries.store' => 'Écriture comptable enregistrée',
        'analytics.expenses.destroy' => 'Dépense supprimée',
        'analytics.expenses.store' => 'Dépense enregistrée',
        'billing.convert' => 'Document B2B converti',
        'billing.payments.store' => 'Paiement B2B enregistré',
        'billing.status' => 'Statut du document B2B modifié',
        'billing.store' => 'Document B2B créé',
        'copilot.abandoned-message' => 'Relance générée avec l’assistant',
        'copilot.content' => 'Contenu généré avec l’assistant',
        'copilot.faq' => 'Réponse FAQ générée avec l’assistant',
        'copilot.social' => 'Publication générée avec l’assistant',
        'customers.payments.store' => 'Paiement client enregistré',
        'customers.reminders.store' => 'Rappel client envoyé',
        'customers.store' => 'Client créé',
        'delivery.couriers.store' => 'Livreur ajouté',
        'delivery.orders.update' => 'Livraison mise à jour',
        'delivery.settlements.store' => 'Règlement de livraison enregistré',
        'delivery.zones.store' => 'Zone de livraison ajoutée',
        'ecommerce.products.publish' => 'Publication d’un produit modifiée',
        'ecommerce.update' => 'Paramètres de la boutique en ligne modifiés',
        'inventory.movements.store' => 'Mouvement de stock enregistré',
        'inventory.products.destroy' => 'Suppression de produit demandée',
        'inventory.products.store' => 'Produit ajouté au stock',
        'inventory.products.update' => 'Produit modifié',
        'inventory.purchase-orders.receive' => 'Bon de commande réceptionné',
        'inventory.purchase-orders.store' => 'Bon de commande créé',
        'inventory.suppliers.store' => 'Fournisseur ajouté',
        'merchant-messages.store' => 'Message envoyé à la plateforme',
        'notifications.read' => 'Notification marquée comme lue',
        'pos.orders.returns.store' => 'Retour de vente enregistré',
        'pos.orders.status' => 'Statut de commande modifié',
        'pos.orders.store' => 'Vente enregistrée en caisse',
        'settings.action-requests.approve' => 'Demande approuvée',
        'settings.action-requests.reject' => 'Demande refusée',
        'settings.team.destroy' => 'Membre retiré de l’équipe',
        'settings.team.role.update' => 'Rôle d’un membre modifié',
        'settings.team.store' => 'Membre ajouté à l’équipe',
        'settings.update' => 'Paramètres de la boutique modifiés',
        'subscription.requests.store' => 'Demande d’abonnement envoyée',
    ];

    public function __construct(private StoreRoleAccess $roles) {}

    public function startSession(User $user, Request $request): void
    {
        $store = $this->storeFor($user);

        if ($store === null || ! $request->hasSession()) {
            return;
        }

        $now = now();
        $session = StoreActivitySession::query()->create([
            ...$this->identity($user, $store),
            'session_reference' => $this->sessionReference($request),
            'start_type' => 'login',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'started_at' => $now,
            'last_activity_at' => $now,
        ]);
        $session->setRelation('store', $store);

        $this->record($session, $user, $request, 'auth.login', 'Connexion réussie à la plateforme', 'login.post');
    }

    public function touchSession(User $user, Request $request): ?StoreActivitySession
    {
        $store = $this->storeFor($user);

        if ($store === null || ! $request->hasSession()) {
            return null;
        }

        $now = now();
        $session = StoreActivitySession::query()->firstOrCreate(
            ['session_reference' => $this->sessionReference($request)],
            [
                ...$this->identity($user, $store),
                'start_type' => 'observed',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'started_at' => $now,
                'last_activity_at' => $now,
            ],
        );

        if ($session->store_id !== $store->id || $session->user_id !== $user->id) {
            throw new LogicException('La session suivie ne correspond pas à son utilisateur ou à sa boutique.');
        }

        $session->setRelation('store', $store);
        $session->forceFill(['last_activity_at' => $now])->save();

        return $session;
    }

    public function endSession(User $user, Request $request): void
    {
        $session = $this->touchSession($user, $request);

        if ($session === null) {
            return;
        }

        $now = now();
        $session->forceFill([
            'last_activity_at' => $now,
            'ended_at' => $now,
            'end_reason' => 'explicit_logout',
        ])->save();

        $this->record($session, $user, $request, 'auth.logout', 'Déconnexion explicite', 'logout');
    }

    public function recordBusinessAction(StoreActivitySession $session, User $user, Request $request): void
    {
        $routeName = $request->route()?->getName();
        $action = $routeName ?: 'http.'.$request->method();
        $description = self::ACTION_LABELS[$routeName ?? '']
            ?? Str::ucfirst($request->method().' : '.str_replace('.', ' / ', $action));
        $target = $this->routeTarget($request);

        if ($target !== '') {
            $description .= ' — '.$target;
        }

        $this->record($session, $user, $request, $action, $description, $routeName);
    }

    /**
     * @return array<string, int|string|null>
     */
    private function identity(User $user, Store $store): array
    {
        return [
            'store_id' => $store->id,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->id === $store->user_id
                ? 'Propriétaire'
                : $this->roles->roleLabel($user->role),
        ];
    }

    private function storeFor(User $user): ?Store
    {
        if ($user->isPlatformAdmin()) {
            return null;
        }

        return $user->memberStore()->first() ?? $user->store()->first();
    }

    private function sessionReference(Request $request): string
    {
        return hash_hmac('sha256', $request->session()->getId(), (string) config('app.key'));
    }

    private function routeTarget(Request $request): string
    {
        $parameters = $request->route()?->parameters() ?? [];

        return collect($parameters)
            ->map(function (mixed $parameter, string $name): ?string {
                if ($parameter instanceof EloquentModel) {
                    $label = $parameter->getAttribute('reference')
                        ?: $parameter->getAttribute('name')
                        ?: '#'.$parameter->getKey();

                    return Str::headline(class_basename($parameter)).' '.$label;
                }

                if (is_scalar($parameter)) {
                    return Str::headline($name).' #'.$parameter;
                }

                return null;
            })
            ->filter()
            ->implode(', ');
    }

    private function record(
        StoreActivitySession $session,
        User $user,
        Request $request,
        string $action,
        string $description,
        ?string $routeName,
    ): void {
        StoreActivityLog::query()->create([
            ...$this->identity($user, $session->store),
            'session_reference' => $session->session_reference,
            'action' => $action,
            'route_name' => $routeName,
            'http_method' => $request->method(),
            'description' => $description,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'occurred_at' => now(),
        ]);
    }
}
