<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountingController extends Controller
{
    private const OHADA_ACCOUNTS = [
        '401' => 'Fournisseurs à payer',
        '411' => 'Sommes à recevoir des clients',
        '571' => 'Espèces en caisse',
        '521' => 'Compte bancaire',
        '601' => 'Achats de produits à revendre',
        '607' => 'Fournitures et petits achats',
        '645' => 'Cotisations sociales',
        '661' => 'Salaires et charges du personnel',
        '701' => 'Ventes de produits',
        '758' => 'Autres revenus',
    ];

    public function index(Request $request): View
    {
        $store = $request->user()->currentStore();
        $today = now($store->timezone ?: config('app.timezone'))->toDateString();
        $entries = $store->accountingEntries()
            ->with('recorder')
            ->latest('entry_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $revenue = (int) $store->salesOrders()
            ->where('status', 'paid')
            ->sum(DB::raw('total_amount - returned_amount'));
        $expenses = (int) $store->expenses()->sum('amount');
        $cost = (int) $store->salesOrders()
            ->where('status', 'paid')
            ->sum('cost_amount');
        $result = $revenue - $cost - $expenses;

        $stockValue = (int) Product::query()
            ->where('store_id', $store->id)
            ->sum(DB::raw('stock_quantity * purchase_price'));
        $customerReceivables = (int) $store->salesOrders()
            ->where('payment_method', 'credit')
            ->sum(DB::raw('total_amount - paid_amount - returned_amount'));
        $supplierPayables = (int) $store->purchaseOrders()
            ->whereIn('status', ['draft', 'ordered', 'partial'])
            ->sum('total_amount');

        $balance = [
            'assets' => [
                ['label' => 'Stocks', 'amount' => max(0, $stockValue)],
                ['label' => 'Sommes à recevoir des clients', 'amount' => max(0, $customerReceivables)],
            ],
            'liabilities' => [
                ['label' => 'Factures fournisseurs à payer', 'amount' => max(0, $supplierPayables)],
                ['label' => 'Résultat de l’exercice', 'amount' => max(0, $result)],
            ],
        ];

        $journal = $store->salesOrders()
            ->where('status', 'paid')
            ->latest('ordered_at')
            ->limit(12)
            ->get()
            ->map(fn ($order): array => [
                'date' => $order->ordered_at,
                'reference' => $order->reference,
                'label' => 'Vente '.$order->reference,
                'debit' => 'Client, caisse ou banque',
                'credit' => 'Ventes de produits',
                'amount' => max(0, (int) $order->total_amount - (int) $order->returned_amount),
                'source' => 'Automatique',
            ])
            ->concat($store->expenses()
                ->latest('spent_at')
                ->limit(12)
                ->get()
                ->map(fn ($expense): array => [
                    'date' => $expense->spent_at,
                    'reference' => null,
                    'label' => $expense->label,
                    'debit' => 'Achats et charges',
                    'credit' => 'Paiement de la dépense',
                    'amount' => (int) $expense->amount,
                    'source' => 'Automatique',
                ]))
            ->sortByDesc('date')
            ->take(25)
            ->values();
        $accounts = self::OHADA_ACCOUNTS;

        return view('accounting.index', compact(
            'store',
            'today',
            'entries',
            'revenue',
            'expenses',
            'cost',
            'result',
            'balance',
            'journal',
            'accounts',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $store = $request->user()->currentStore();
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'label' => ['required', 'string', 'max:255'],
            'debit_account' => ['required', 'string', 'max:20', 'regex:/^[0-9]+$/'],
            'credit_account' => ['required', 'string', 'max:20', 'regex:/^[0-9]+$/'],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $store->accountingEntries()->create([
            ...$validated,
            'recorded_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Écriture comptable enregistrée.');
    }
}
