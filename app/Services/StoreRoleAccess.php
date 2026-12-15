<?php

namespace App\Services;

use App\Models\Store;
use App\Models\User;

class StoreRoleAccess
{
    private const MODULES_BY_ROLE = [
        'cashier' => ['pos'],
        'seller' => ['pos', 'crm', 'invoice', 'delivery'],
        'stock_manager' => ['stock'],
        'supervisor' => ['analytics', 'copilot', 'shop', 'invoice', 'delivery', 'stock', 'pos', 'crm'],
    ];

    public function isOwner(User $user, Store $store): bool
    {
        return ! $user->isPlatformAdmin() && (int) $store->user_id === (int) $user->id;
    }

    public function canAccessModule(User $user, Store $store, string $module): bool
    {
        if ($this->isOwner($user, $store)) {
            return true;
        }

        if ((int) $user->store_id !== (int) $store->id) {
            return false;
        }

        $role = match ($user->role) {
            'admin', 'manager' => 'supervisor',
            default => $user->role,
        };

        return in_array($module, self::MODULES_BY_ROLE[$role] ?? [], true);
    }

    public function roleLabel(?string $role): string
    {
        return match ($role) {
            'cashier' => 'Caissier / caissière',
            'seller' => 'Vendeur',
            'stock_manager' => 'Gestionnaire de stock',
            'supervisor', 'manager', 'admin' => 'Superviseur',
            default => 'Employé',
        };
    }
}
