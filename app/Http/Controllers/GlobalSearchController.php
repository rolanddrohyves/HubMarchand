<?php

namespace App\Http\Controllers;

use App\Models\B2bDocument;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Services\StoreRoleAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function index(Request $request, StoreRoleAccess $roleAccess): View
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'max:100'],
        ]);
        $searchTerm = trim($validated['q']);
        $user = $request->user();
        $store = $user->currentStore();
        $resultSections = [];
        $searchableCategories = [];

        if ($store->hasModuleAccess('stock') && $roleAccess->canAccessModule($user, $store, 'stock')) {
            $searchableCategories[] = 'les produits';
            $products = $store->products()
                ->where(function (Builder $query) use ($searchTerm): void {
                    $query->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('sku', 'like', "%{$searchTerm}%")
                        ->orWhere('barcode', 'like', "%{$searchTerm}%")
                        ->orWhere('category', 'like', "%{$searchTerm}%");
                })
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'sku', 'category']);

            if ($products->isNotEmpty()) {
                $resultSections[] = [
                    'key' => 'products',
                    'label' => 'Produits',
                    'items' => $products->map(fn (Product $product): array => [
                        'title' => $product->name,
                        'subtitle' => implode(' · ', array_filter([
                            $product->sku ? 'Réf. '.$product->sku : null,
                            $product->category,
                        ])),
                        'url' => route('inventory.products.show', $product),
                    ]),
                ];
            }
        }

        if ($store->hasModuleAccess('crm') && $roleAccess->canAccessModule($user, $store, 'crm')) {
            $searchableCategories[] = 'les clients';
            $customers = $store->customers()
                ->where(function (Builder $query) use ($searchTerm): void {
                    $query->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('email', 'like', "%{$searchTerm}%")
                        ->orWhere('phone', 'like', "%{$searchTerm}%")
                        ->orWhere('tax_id', 'like', "%{$searchTerm}%");
                })
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'email', 'phone']);

            if ($customers->isNotEmpty()) {
                $resultSections[] = [
                    'key' => 'customers',
                    'label' => 'Clients',
                    'items' => $customers->map(fn (Customer $customer): array => [
                        'title' => $customer->name,
                        'subtitle' => implode(' · ', array_filter([$customer->email, $customer->phone])),
                        'url' => route('customers.show', $customer),
                    ]),
                ];
            }
        }

        if ($store->hasModuleAccess('pos') && $roleAccess->canAccessModule($user, $store, 'pos')) {
            $searchableCategories[] = 'les ventes';
            $orders = $store->salesOrders()
                ->with(['customer' => fn (BelongsTo $query) => $query
                    ->where('store_id', $store->id)
                    ->select('id', 'name', 'store_id')])
                ->where(function (Builder $query) use ($searchTerm, $store): void {
                    $query->where('reference', 'like', "%{$searchTerm}%")
                        ->orWhere('customer_name', 'like', "%{$searchTerm}%")
                        ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery
                            ->where('store_id', $store->id)
                            ->where('name', 'like', "%{$searchTerm}%"));
                })
                ->latest('ordered_at')
                ->limit(5)
                ->get(['id', 'customer_id', 'reference', 'customer_name', 'ordered_at']);

            if ($orders->isNotEmpty()) {
                $resultSections[] = [
                    'key' => 'sales',
                    'label' => 'Ventes',
                    'items' => $orders->map(fn (SalesOrder $order): array => [
                        'title' => 'Vente '.$order->reference,
                        'subtitle' => implode(' · ', array_filter([
                            $order->customer?->name ?: $order->customer_name ?: 'Client comptoir',
                            $order->ordered_at?->format('d/m/Y'),
                        ])),
                        'url' => route('pos.orders.show', $order),
                    ]),
                ];
            }
        }

        if ($store->hasModuleAccess('invoice') && $roleAccess->canAccessModule($user, $store, 'invoice')) {
            $searchableCategories[] = 'les factures et devis';
            $documents = $store->b2bDocuments()
                ->with(['customer' => fn (BelongsTo $query) => $query
                    ->where('store_id', $store->id)
                    ->select('id', 'name', 'store_id')])
                ->where(function (Builder $query) use ($searchTerm, $store): void {
                    $query->where('number', 'like', "%{$searchTerm}%")
                        ->orWhereHas('customer', function (Builder $customerQuery) use ($searchTerm, $store): void {
                            $customerQuery->where('store_id', $store->id)
                                ->where(function (Builder $customerQuery) use ($searchTerm): void {
                                    $customerQuery->where('name', 'like', "%{$searchTerm}%")
                                        ->orWhere('tax_id', 'like', "%{$searchTerm}%");
                                });
                        });
                })
                ->latest('issued_at')
                ->limit(5)
                ->get(['id', 'customer_id', 'number', 'type', 'issued_at']);

            if ($documents->isNotEmpty()) {
                $resultSections[] = [
                    'key' => 'billing',
                    'label' => 'Factures et devis',
                    'items' => $documents->map(fn (B2bDocument $document): array => [
                        'title' => match ($document->type) {
                            'quote' => 'Devis '.$document->number,
                            'proforma' => 'Pro forma '.$document->number,
                            'invoice' => 'Facture '.$document->number,
                            'credit_note' => 'Avoir '.$document->number,
                            default => 'Document '.$document->number,
                        },
                        'subtitle' => implode(' · ', array_filter([
                            $document->customer?->name,
                            $document->issued_at?->format('d/m/Y'),
                        ])),
                        'url' => route('billing.show', $document),
                    ]),
                ];
            }
        }

        return view('search.index', [
            'query' => $searchTerm,
            'resultSections' => $resultSections,
            'searchableCategories' => $searchableCategories,
            'store' => $store,
        ]);
    }
}
