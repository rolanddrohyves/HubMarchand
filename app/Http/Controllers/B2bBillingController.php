<?php

namespace App\Http\Controllers;

use App\Models\B2bDocument;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class B2bBillingController extends Controller
{
    public function index(Request $request): View
    {
        $store = $request->user()->currentStore();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(['quote', 'proforma', 'invoice', 'credit_note'])],
            'status' => ['nullable', Rule::in(['draft', 'sent', 'accepted', 'converted', 'partially_paid', 'paid', 'cancelled'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $filters['search'] = $search;
        $documentsQuery = $store->b2bDocuments()->with(['customer', 'derivedDocuments']);

        if ($search !== '') {
            $documentsQuery->where(function (Builder $query) use ($search): void {
                $query->where('number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('tax_id', 'like', "%{$search}%"));
            });
        }

        if (isset($filters['type'])) {
            $documentsQuery->where('type', $filters['type']);
        }

        if (isset($filters['status'])) {
            $documentsQuery->where('status', $filters['status']);
        }

        $documents = $documentsQuery->latest('issued_at')->paginate(15)->withQueryString();
        $customers = $store->customers()->whereIn('segment', ['professionnel', 'vip'])->orderBy('name')->get();
        $products = $store->products()->where('is_active', true)->orderBy('name')->get();
        $currencyLabel = $store->currency === 'XOF' ? 'F CFA' : $store->currency;
        $openInvoiceStats = $store->b2bDocuments()
            ->where('type', 'invoice')
            ->whereIn('status', ['sent', 'partially_paid'])
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total_amount - paid_amount), 0) as outstanding')
            ->first();
        $activeQuotesCount = $store->b2bDocuments()
            ->where('type', 'quote')
            ->whereIn('status', ['draft', 'sent', 'accepted'])
            ->count();
        $today = now($store->timezone ?: config('app.timezone'))->toDateString();
        $overdueQuery = $store->b2bDocuments()
            ->whereIn('type', ['invoice', 'credit_note'])
            ->whereIn('status', ['sent', 'partially_paid'])
            ->whereNotNull('due_at')
            ->whereDate('due_at', '<', $today)
            ->whereColumn('paid_amount', '<', 'total_amount');
        $overdueStats = (clone $overdueQuery)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total_amount - paid_amount), 0) as outstanding')
            ->first();
        $overdue = (clone $overdueQuery)
            ->with('customer')
            ->orderBy('due_at')
            ->get();

        return view('billing.index', compact(
            'store',
            'documents',
            'customers',
            'products',
            'overdue',
            'filters',
            'currencyLabel',
            'openInvoiceStats',
            'activeQuotesCount',
            'overdueStats',
            'today',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $store = $request->user()->currentStore();
        $validated = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('store_id', $store->id)],
            'type' => ['required', Rule::in(['quote', 'proforma', 'invoice', 'credit_note'])],
            'valid_until' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date'],
            'discount_percent' => ['required', 'integer', 'between:0,100'],
            'tax_rate' => ['nullable', 'integer', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('store_id', $store->id)],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.discount_percent' => ['required', 'integer', 'between:0,100'],
        ]);
        $total = 0;
        $lines = [];
        foreach ($validated['items'] as $item) {
            $product = Product::query()->where('store_id', $store->id)->findOrFail($item['product_id']);
            $lineSubtotal = $product->unit_price * $item['quantity'];
            $lineTotal = (int) round($lineSubtotal * (1 - ($item['discount_percent'] / 100)));
            $total += $lineTotal;
            $lines[] = ['product_id' => $product->id, 'description' => $product->name, 'quantity' => $item['quantity'], 'unit_price' => $product->unit_price, 'discount_percent' => $item['discount_percent'], 'line_total' => $lineTotal];
        }
        $discountAmount = (int) round($total * ($validated['discount_percent'] / 100));
        $taxRate = $validated['tax_rate'] ?? $store->tax_rate ?? 18;
        $taxBase = max(0, $total - $discountAmount);
        $taxAmount = (int) round($taxBase * ($taxRate / 100));
        $document = DB::transaction(function () use ($store, $validated, $total, $discountAmount, $taxRate, $taxBase, $taxAmount, $lines): B2bDocument {
            $store = $store->newQuery()->whereKey($store->id)->lockForUpdate()->firstOrFail();
            $number = $this->nextFiscalNumber($store, $validated['type']);

            $document = $store->b2bDocuments()->create([
                'customer_id' => $validated['customer_id'],
                'number' => $number['number'],
                'type' => $validated['type'],
                'status' => 'draft',
                'issued_at' => today(),
                'fiscal_year' => $number['year'],
                'fiscal_sequence' => $number['sequence'],
                'valid_until' => $validated['valid_until'] ?? null,
                'due_at' => $validated['due_at'] ?? null,
                'subtotal' => $total,
                'discount_amount' => $discountAmount,
                'tax_base_amount' => $taxBase,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $taxBase + $taxAmount,
                'discount_percent' => $validated['discount_percent'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($lines as &$line) {
                $line['tax_amount'] = $taxBase > 0
                    ? (int) round($taxAmount * ($line['line_total'] / $taxBase))
                    : 0;
            }
            unset($line);
            $document->items()->createMany($lines);

            return $document;
        });

        return back()->with('status', 'Document de vente créé.');
    }

    public function convert(Request $request, B2bDocument $document): RedirectResponse
    {
        $store = $request->user()->currentStore();
        abort_unless($document->store_id === $store->id, 404);

        DB::transaction(function () use ($document, $store): void {
            $store = $store->newQuery()->whereKey($store->id)->lockForUpdate()->firstOrFail();
            $quote = $store->b2bDocuments()->lockForUpdate()->findOrFail($document->id);

            if ($quote->type !== 'quote' || $quote->status !== 'accepted') {
                throw ValidationException::withMessages([
                    'document' => 'Seul un devis accepté peut être transformé en facture.',
                ]);
            }

            if ($quote->derivedDocuments()->where('type', 'invoice')->exists()) {
                throw ValidationException::withMessages([
                    'document' => 'Ce devis a déjà donné lieu à une facture.',
                ]);
            }

            $number = $this->nextFiscalNumber($store, 'invoice');
            $invoice = $quote->replicate();
            $invoice->source_document_id = $quote->id;
            $invoice->number = $number['number'];
            $invoice->type = 'invoice';
            $invoice->status = 'draft';
            $invoice->issued_at = today();
            $invoice->fiscal_year = $number['year'];
            $invoice->fiscal_sequence = $number['sequence'];
            $invoice->save();
            foreach ($quote->items as $item) {
                $invoice->items()->create($item->only([
                    'product_id',
                    'description',
                    'quantity',
                    'unit_price',
                    'discount_percent',
                    'line_total',
                    'tax_amount',
                ]));
            }

            $quote->update(['status' => 'converted']);
        });

        return back()->with('status', 'Facture brouillon créée à partir du devis. Vérifiez-la avant de la transmettre au client.');
    }

    public function show(Request $request, B2bDocument $document): View
    {
        abort_unless($document->store_id === $request->user()->currentStore()->id, 404);
        $document->load(['customer', 'store', 'items.product', 'payments.recorder', 'sourceDocument', 'derivedDocuments']);
        $store = $request->user()->currentStore();
        $paymentMethods = $store->payment_methods ?: ['cash', 'mobile_money', 'card'];
        $currencyLabel = $store->currency === 'XOF' ? 'F CFA' : $store->currency;
        $today = now($store->timezone ?: config('app.timezone'))->toDateString();

        return view('billing.show', compact('document', 'paymentMethods', 'currencyLabel', 'today'));
    }

    public function updateStatus(Request $request, B2bDocument $document): RedirectResponse
    {
        $store = $request->user()->currentStore();
        abort_unless($document->store_id === $store->id, 404);
        $allowedStatuses = $document->type === 'quote'
            ? ['sent', 'accepted', 'cancelled']
            : ['sent', 'cancelled'];
        $validated = $request->validate(['status' => ['required', Rule::in($allowedStatuses)]]);

        DB::transaction(function () use ($store, $document, $validated): void {
            $lockedDocument = B2bDocument::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->findOrFail($document->id);

            if ($lockedDocument->paid_amount > 0 || $lockedDocument->status === 'paid') {
                throw ValidationException::withMessages([
                    'status' => 'Le statut d’un document ayant reçu un paiement ne peut pas être modifié ici.',
                ]);
            }

            $allowedTransitions = match (true) {
                $lockedDocument->status === 'draft' => ['sent', 'cancelled'],
                $lockedDocument->status === 'sent' && $lockedDocument->type === 'quote' => ['accepted', 'cancelled'],
                $lockedDocument->status === 'sent' => [],
                $lockedDocument->status === 'accepted' && $lockedDocument->type === 'quote' => ['cancelled'],
                default => [],
            };

            if (! in_array($validated['status'], $allowedTransitions, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Cette transition de statut n’est pas autorisée pour ce document.',
                ]);
            }

            $lockedDocument->update($validated);
        });

        return back()->with('status', 'Statut de la facture mis à jour.');
    }

    public function payment(
        Request $request,
        B2bDocument $document,
    ): RedirectResponse {
        $store = $request->user()->currentStore();
        abort_unless($document->store_id === $store->id, 404);
        $today = now($store->timezone ?: config('app.timezone'))->toDateString();
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::in($store->payment_methods ?: ['cash', 'mobile_money', 'card'])],
            'paid_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $store, $document, $validated): void {
            $lockedStore = Store::query()->lockForUpdate()->findOrFail($store->id);
            $lockedDocument = B2bDocument::query()
                ->where('store_id', $lockedStore->id)
                ->lockForUpdate()
                ->findOrFail($document->id);

            if ($lockedDocument->type !== 'invoice' || ! in_array($lockedDocument->status, ['sent', 'partially_paid'], true)) {
                throw ValidationException::withMessages([
                    'amount' => 'Seules les factures envoyées peuvent recevoir un règlement.',
                ]);
            }

            if ($validated['amount'] > $lockedDocument->outstandingAmount()) {
                throw ValidationException::withMessages([
                    'amount' => 'Le règlement dépasse le solde de cette facture.',
                ]);
            }

            $lockedDocument->payments()->create([
                'recorded_by' => $request->user()->id,
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'paid_at' => $validated['paid_at'],
                'note' => $validated['note'] ?? null,
            ]);
            $lockedDocument->increment('paid_amount', $validated['amount']);
            $lockedDocument->refresh()->update([
                'status' => $lockedDocument->outstandingAmount() === 0 ? 'paid' : 'partially_paid',
            ]);
        });

        return back()->with('status', 'Paiement enregistré.');
    }

    /**
     * @return array{number: string, year: int, sequence: int}
     */
    private function nextFiscalNumber($store, string $type): array
    {
        $year = (int) now()->format('Y');
        $sequence = ((int) $store->b2bDocuments()
            ->where('type', $type)
            ->where('fiscal_year', $year)
            ->max('fiscal_sequence')) + 1;

        $prefix = match ($type) {
            'invoice' => $store->invoice_prefix ?: 'INV',
            'credit_note' => 'AV',
            'proforma' => 'PRF',
            'quote' => 'DEV',
        };

        return [
            'number' => strtoupper($prefix).'-'.$year.'-'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'year' => $year,
            'sequence' => $sequence,
        ];
    }
}
