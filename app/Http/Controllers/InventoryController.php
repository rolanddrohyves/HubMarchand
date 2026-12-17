<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use App\Notifications\ProductDeletionRequestedNotification;
use App\Services\StoreRecordDeletion;
use App\Services\StoreRoleAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request, StoreRoleAccess $roles): View
    {
        $store = $request->user()->currentStore();
        $section = $request->query('section', 'products');
        $sections = ['products', 'movements', 'suppliers', 'replenishment'];

        abort_unless(is_string($section) && in_array($section, $sections, true), 404);

        $sectionData = match ($section) {
            'products' => [
                'activeProductCount' => $store->activeProductCount(),
                'productLimit' => $store->subscriptionPlan?->product_limit,
                'products' => $store->products()
                    ->with(['suppliers', 'components', 'variants'])
                    ->when($request->filled('edit_product'), fn ($query) => $query->where('products.id', $request->integer('edit_product')))
                    ->when($request->filled('search'), function ($query) use ($request): void {
                        $search = $request->string('search')->toString();
                        $query->where(function ($query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%")
                                ->orWhere('barcode', 'like', "%{$search}%")
                                ->orWhere('category', 'like', "%{$search}%");
                        });
                    })
                    ->when($request->input('stock') === 'low', function ($query) use ($store): void {
                        $query->where(function ($query) use ($store): void {
                            $query->where(function ($query): void {
                                $query->whereDoesntHave('components')
                                    ->whereColumn('stock_quantity', '<=', 'minimum_stock');
                            })->orWhereExists(function ($query) use ($store): void {
                                $query->selectRaw('1')
                                    ->from('product_components')
                                    ->join('products as component_products', 'component_products.id', '=', 'product_components.component_product_id')
                                    ->whereColumn('product_components.bundle_product_id', 'products.id')
                                    ->where('products.product_type', 'bundle')
                                    ->where('component_products.store_id', $store->id)
                                    ->whereRaw('component_products.stock_quantity < (products.minimum_stock + 1) * product_components.quantity');
                            });
                        });
                    })
                    ->latest()
                    ->paginate(12)
                    ->withQueryString(),
                'componentProducts' => $store->products()
                    ->where('product_type', '!=', 'bundle')
                    ->orderBy('name')
                    ->get(['id', 'name', 'sku']),
                'productSuppliers' => $store->suppliers()
                    ->orderBy('name')
                    ->get(['id', 'name', 'contact_name']),
            ],
            'movements' => [
                'movements' => StockMovement::query()
                    ->with('product')
                    ->whereHas('product', fn ($query) => $query->where('store_id', $store->id))
                    ->latest()
                    ->paginate(25)
                    ->withQueryString(),
            ],
            'suppliers' => [
                'suppliers' => $store->suppliers()->latest()->paginate(12)->withQueryString(),
            ],
            'replenishment' => [
                'suppliers' => $store->suppliers()->orderBy('name')->get(['id', 'name']),
                'products' => $store->products()
                    ->where('is_active', true)
                    ->whereDoesntHave('components')
                    ->orderBy('name')
                    ->get(['id', 'name', 'stock_quantity']),
                'purchaseOrders' => $store->purchaseOrders()
                    ->with(['supplier', 'items.product'])
                    ->latest()
                    ->paginate(12)
                    ->withQueryString(),
            ],
        };
        $productIds = $section === 'products'
            ? $sectionData['products']->getCollection()->modelKeys()
            : [];
        $productIdsWithOperations = $productIds === []
            ? []
            : $store->products()
                ->withRecordedOperations()
                ->whereKey($productIds)
                ->pluck('products.id')
                ->map(fn ($productId): int => (int) $productId)
                ->all();

        return view('inventory.index', [
            'store' => $store,
            'section' => $section,
            'canDeleteImmediately' => $roles->isOwner($request->user(), $store),
            'isStoreOwner' => $roles->isOwner($request->user(), $store),
            'productIdsWithOperations' => $productIdsWithOperations,
            ...$sectionData,
        ]);
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:255'],
        ]);
        $search = trim($validated['q']);

        $products = $request->user()->currentStore()->products()
            ->with('components')
            ->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->limit(12)
            ->get([
                'id',
                'name',
                'sku',
                'barcode',
                'category',
                'image_path',
                'stock_quantity',
                'unit',
                'unit_price',
                'product_type',
                'is_trade_item',
            ]);

        return response()->json([
            'products' => $products->map(fn (Product $product): array => [
                'name' => $product->name,
                'sku' => $product->sku,
                'category' => $product->category,
                'stock' => $product->availableStock(),
                'unit' => $product->unit,
                'unit_price' => $product->unit_price,
                'is_trade_item' => $product->is_trade_item,
                'image_url' => $product->image_path ? asset('storage/'.$product->image_path) : null,
                'url' => route('inventory.products.show', $product),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $store = $request->user()->currentStore();
        $request->merge([
            'product_type' => $request->input('product_type', 'standard'),
            'unit' => $request->input('unit', 'unité'),
            'is_trade_item' => $request->boolean('is_trade_item'),
        ]);
        if ($request->boolean('custom_attributes_present') && ! is_array($request->input('custom_attributes'))) {
            $request->merge(['custom_attributes' => []]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products')->where('store_id', $store->id)],
            'provenance' => ['required', 'string', 'max:255'],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')->where('store_id', $store->id)],
            'supplier_name' => ['nullable', 'required_without:supplier_id', 'string', 'max:255'],
            'supplier_contact_name' => ['nullable', 'string', 'max:255'],
            'supplier_email' => ['nullable', 'email', 'max:255'],
            'supplier_phone' => ['nullable', 'string', 'max:30'],
            'supplier_address' => ['nullable', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'product_type' => ['required', Rule::in(['standard', 'fashion', 'electronics', 'bundle', 'other'])],
            'brand' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'unit' => ['required', 'string', 'max:50'],
            'custom_attributes' => ['nullable', 'array', 'max:30'],
            'custom_attributes_present' => ['sometimes', 'boolean'],
            'custom_attributes.*.name' => ['required', 'string', 'max:100', 'distinct'],
            'custom_attributes.*.value' => ['required', 'string', 'max:500'],
            'bundle_mode' => ['nullable', Rule::in(['standalone', 'components'])],
            'components' => ['nullable', 'array', 'max:50'],
            'components.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->where('store_id', $store->id)],
            'components.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'stock_quantity' => ['nullable', 'required_unless:bundle_mode,components', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'purchase_price' => [Rule::requiredIf(! $request->boolean('is_trade_item')), 'nullable', 'integer', 'min:0'],
            'unit_price' => [Rule::requiredIf(! $request->boolean('is_trade_item')), 'nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_trade_item' => ['sometimes', 'boolean'],
            'trade_value' => [Rule::requiredIf($request->boolean('is_trade_item')), 'nullable', 'integer', 'min:0'],
            'variants' => ['nullable', 'array'],
            'variants.*.size' => ['nullable', 'string', 'max:50'],
            'variants.*.color' => ['nullable', 'string', 'max:50'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.stock_quantity' => ['nullable', 'integer', 'min:0'],
            'variants.*.price' => ['nullable', 'integer', 'min:0'],
        ], [
            'image.max' => 'La taille de l’image ne doit pas dépasser 2 Mo.',
            'provenance.required' => 'Indiquez la provenance de l’article.',
            'supplier_name.required_without' => 'Sélectionnez un fournisseur existant ou saisissez son nom.',
        ]);
        if ($request->filled('supplier_id') && $request->filled('supplier_name')) {
            throw ValidationException::withMessages([
                'supplier_name' => 'Sélectionnez un fournisseur existant ou saisissez les informations d’un nouveau fournisseur, pas les deux.',
            ]);
        }
        $this->validateBundleConfiguration($validated, $store);

        if ($request->boolean('is_trade_item')) {
            $validated['purchase_price'] = (int) $validated['trade_value'];
            $validated['unit_price'] = (int) $validated['trade_value'];
            $validated['category'] = $validated['category'] ?? 'Article de troc';
        }

        $productLimit = $store->subscriptionPlan?->product_limit;
        if ($productLimit !== null && $store->activeProductCount() >= $productLimit) {
            return back()
                ->withErrors(['product' => 'La limite de produits actifs de votre forfait est atteinte. Désactivez un produit existant ou demandez un forfait supérieur.'])
                ->withInput();
        }

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('products', 'public');
        }
        $variants = array_filter($validated['variants'] ?? [], fn (array $variant): bool => filled($variant['size'] ?? null) || filled($variant['color'] ?? null));
        $components = $validated['components'] ?? [];
        $stockQuantity = ($validated['product_type'] === 'bundle' && ($validated['bundle_mode'] ?? null) === 'components')
            ? 0
            : (int) $validated['stock_quantity'];
        $productData = collect($validated)->except([
            'image',
            'variants',
            'components',
            'bundle_mode',
            'stock_quantity',
            'custom_attributes_present',
            'trade_value',
            'supplier_id',
            'supplier_name',
            'supplier_contact_name',
            'supplier_email',
            'supplier_phone',
            'supplier_address',
        ])->all();
        $productData['stock_quantity'] = $stockQuantity;

        DB::transaction(function () use ($productData, $store, $components, $variants, $request, $stockQuantity, $validated): void {
            $product = $store->products()->create($productData);
            $this->syncProductSupplier($store, $product, $validated);
            $this->syncBundleComponents($product, $components);
            $product->variants()->createMany($variants);

            if ($stockQuantity > 0) {
                $product->movements()->create([
                    'user_id' => $request->user()->id,
                    'type' => 'entry',
                    'quantity' => $stockQuantity,
                    'stock_after' => $stockQuantity,
                    'reason' => 'Stock initial',
                ]);
            }
        });

        return redirect()->route('inventory.index')->with(
            'status',
            $productData['is_trade_item'] ? 'Article de troc ajouté au stock.' : 'Produit ajouté au stock.',
        );
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->ensureProductBelongsToUser($request, $product);
        $requestedProductType = $request->input('product_type', $product->product_type);
        $request->merge([
            'product_type' => $requestedProductType,
            'unit' => $request->input('unit', $product->unit),
            'stock_quantity' => $request->input('stock_quantity', $product->stock_quantity),
            'is_trade_item' => $request->has('is_trade_item')
                ? $request->boolean('is_trade_item')
                : $product->is_trade_item,
            'bundle_mode' => $request->input(
                'bundle_mode',
                $requestedProductType === 'bundle' && $product->hasComponentStock() ? 'components' : 'standalone',
            ),
        ]);
        if ($request->boolean('custom_attributes_present') && ! is_array($request->input('custom_attributes'))) {
            $request->merge(['custom_attributes' => []]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products')->where('store_id', $product->store_id)->ignore($product->id)],
            'provenance' => ['nullable', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'product_type' => ['required', Rule::in(['standard', 'fashion', 'electronics', 'bundle', 'other'])],
            'is_trade_item' => ['required', 'boolean'],
            'brand' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'unit' => ['required', 'string', 'max:50'],
            'custom_attributes' => ['nullable', 'array', 'max:30'],
            'custom_attributes_present' => ['sometimes', 'boolean'],
            'custom_attributes.*.name' => ['required', 'string', 'max:100', 'distinct'],
            'custom_attributes.*.value' => ['required', 'string', 'max:500'],
            'bundle_mode' => ['nullable', Rule::in(['standalone', 'components'])],
            'components' => ['nullable', 'array', 'max:50'],
            'components.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->where('store_id', $product->store_id)],
            'components.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'stock_quantity' => ['nullable', 'required_unless:bundle_mode,components', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'purchase_price' => ['required', 'integer', 'min:0'],
            'unit_price' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
            'variants_present' => ['sometimes', 'boolean'],
            'variants' => ['nullable', 'array', 'max:50'],
            'variants.*.size' => ['nullable', 'string', 'max:50'],
            'variants.*.color' => ['nullable', 'string', 'max:50'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.stock_quantity' => ['nullable', 'integer', 'min:0'],
            'variants.*.price' => ['nullable', 'integer', 'min:0'],
            '_form' => ['sometimes', Rule::in(['product-detail-edit'])],
            '_return_to' => ['sometimes', Rule::in(['detail'])],
        ]);
        $this->validateBundleConfiguration($validated, $product->store, $product);

        $productLimit = $product->store->subscriptionPlan?->product_limit;
        if (
            $request->boolean('is_active')
            && ! $product->is_active
            && $productLimit !== null
            && $product->store->activeProductCount() >= $productLimit
        ) {
            return back()
                ->withErrors(['product' => 'La limite de produits actifs de votre forfait est atteinte. Désactivez un produit existant ou demandez un forfait supérieur.'])
                ->withInput();
        }

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('products', 'public');
        }
        $variants = array_values(array_filter(
            $validated['variants'] ?? [],
            fn (array $variant): bool => filled($variant['size'] ?? null) || filled($variant['color'] ?? null),
        ));
        $components = $validated['components'] ?? [];
        $shouldSyncVariants = $request->boolean('variants_present');
        $stockQuantity = $validated['product_type'] === 'bundle' && ($validated['bundle_mode'] ?? null) === 'components'
            ? 0
            : (int) ($validated['stock_quantity'] ?? $product->stock_quantity);
        $productData = collect($validated)->except([
            'image',
            'components',
            'bundle_mode',
            'stock_quantity',
            'custom_attributes_present',
            'variants_present',
            'variants',
            '_form',
            '_return_to',
        ])->all();
        $productData['stock_quantity'] = $stockQuantity;
        if ($request->has('is_active')) {
            $productData['is_active'] = $request->boolean('is_active');
        }

        DB::transaction(function () use ($product, $productData, $components, $variants, $shouldSyncVariants): void {
            $product->update($productData);
            $this->syncBundleComponents($product, $components);

            if ($shouldSyncVariants) {
                $product->variants()->delete();
                $product->variants()->createMany($variants);
            }
        });

        $redirect = ($validated['_return_to'] ?? null) === 'detail'
            ? redirect()->route('inventory.products.show', $product)
            : redirect()->route('inventory.index');

        return $redirect->with(
            'status',
            $productData['is_trade_item'] ? 'Produit mis à jour et classé comme article de troc.' : 'Produit mis à jour.',
        );
    }

    public function show(Request $request, StoreRoleAccess $roles, Product $product): View
    {
        $this->ensureProductBelongsToUser($request, $product);
        $store = $request->user()->currentStore();
        $product->load(['variants', 'suppliers', 'components', 'movements' => fn ($query) => $query->latest()->limit(20)]);
        $componentProducts = $store
            ->products()
            ->where('product_type', '!=', 'bundle')
            ->orderBy('name')
            ->get(['id', 'name', 'sku']);
        $canDeleteImmediately = $roles->isOwner($request->user(), $store);
        $productHasRecordedOperations = $product->hasRecordedOperations();

        return view('inventory.show', compact(
            'product',
            'componentProducts',
            'canDeleteImmediately',
            'productHasRecordedOperations',
        ));
    }

    public function destroy(
        Request $request,
        StoreRoleAccess $roles,
        StoreRecordDeletion $deletion,
        Product $product,
    ): RedirectResponse {
        $this->ensureProductBelongsToUser($request, $product);
        $store = $request->user()->currentStore();
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Veuillez indiquer le motif de cette suppression.',
        ]);

        if (! $roles->isOwner($request->user(), $store)) {
            $pendingRequest = $store->actionRequests()
                ->where('action', 'delete')
                ->where('subject_type', 'product')
                ->where('subject_id', $product->id)
                ->where('status', 'pending')
                ->where('requested_by', '<>', $store->user_id)
                ->exists();

            if ($pendingRequest) {
                return back()->with('status', 'Une demande de suppression de ce produit est déjà en attente.');
            }

            $store->actionRequests()->create([
                'requested_by' => $request->user()->id,
                'action' => 'delete',
                'subject_type' => 'product',
                'subject_id' => $product->id,
                'subject_label' => $product->name,
                'reason' => $validated['reason'],
            ]);

            return back()->with('status', 'Demande de suppression envoyée au propriétaire de la boutique.');
        }

        $result = DB::transaction(function () use ($request, $store, $product, $deletion, $validated): string {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            if ($lockedProduct->hasRecordedOperations()) {
                $pendingRequest = $store->actionRequests()
                    ->where('action', 'delete')
                    ->where('subject_type', 'product')
                    ->where('subject_id', $lockedProduct->id)
                    ->where('status', 'pending')
                    ->where('requested_by', $store->user_id)
                    ->exists();

                if ($pendingRequest) {
                    return 'already_requested';
                }

                $store->actionRequests()->create([
                    'requested_by' => $request->user()->id,
                    'action' => 'delete',
                    'subject_type' => 'product',
                    'subject_id' => $lockedProduct->id,
                    'subject_label' => $lockedProduct->name,
                    'reason' => $validated['reason'],
                ]);

                return 'requested';
            }

            return $deletion->deleteOrArchiveProduct(
                $lockedProduct,
                $validated['reason'],
                $request->user(),
                $request->ip(),
            );
        });

        if ($result === 'already_requested') {
            return back()->with('status', 'Une demande de suppression de cet article est déjà en attente du super administrateur.');
        }

        if ($result === 'requested') {
            Notification::send(
                User::query()->where('is_super_admin', true)->get(),
                new ProductDeletionRequestedNotification($store, $product, $validated['reason']),
            );

            return back()->with('status', 'Votre demande de suppression a été envoyée au super administrateur. L’article reste dans votre catalogue jusqu’à sa décision.');
        }

        return redirect()
            ->route('inventory.index')
            ->with('status', 'Produit supprimé.');
    }

    public function movement(Request $request, Product $product): RedirectResponse
    {
        $this->ensureProductBelongsToUser($request, $product);
        if ($product->hasComponentStock()) {
            return back()->withErrors(['product' => 'Le stock de ce pack est calculé à partir des produits qui le composent. Modifiez la quantité de ces produits.']);
        }

        $validated = $request->validate([
            'type' => ['required', 'in:entry,exit,adjustment'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStock = match ($validated['type']) {
            'entry' => $product->stock_quantity + $validated['quantity'],
            'exit' => $product->stock_quantity - $validated['quantity'],
            'adjustment' => $validated['quantity'],
        };

        if ($newStock < 0) {
            return back()->withErrors(['quantity' => 'La sortie dépasse le stock disponible.'])->withInput();
        }

        DB::transaction(function () use ($product, $request, $validated, $newStock): void {
            $product->update(['stock_quantity' => $newStock]);
            $product->movements()->create([
                'user_id' => $request->user()->id,
                'type' => $validated['type'],
                'quantity' => $validated['quantity'],
                'stock_after' => $newStock,
                'reason' => $validated['reason'] ?? null,
                'note' => $validated['note'] ?? null,
            ]);
        });

        return redirect()->route('inventory.index', ['section' => 'movements'])->with('status', 'Mouvement de stock enregistré.');
    }

    public function supplier(Request $request): RedirectResponse
    {
        $store = $request->user()->currentStore();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $store->suppliers()->create($validated);

        return redirect()->route('inventory.index', ['section' => 'suppliers'])->with('status', 'Fournisseur ajouté.');
    }

    public function purchaseOrder(Request $request): RedirectResponse
    {
        $store = $request->user()->currentStore();
        $validated = $request->validate([
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('store_id', $store->id)],
            'product_id' => ['required', Rule::exists('products', 'id')->where('store_id', $store->id)],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_price' => ['required', 'integer', 'min:0'],
            'expected_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $product = $store->products()->findOrFail($validated['product_id']);
        if ($product->hasComponentStock()) {
            throw ValidationException::withMessages([
                'product_id' => 'Un pack composé ne peut pas être réapprovisionné directement. Commandez les produits qui le composent.',
            ]);
        }

        DB::transaction(function () use ($request, $store, $validated): void {
            $order = $store->purchaseOrders()->create([
                'supplier_id' => $validated['supplier_id'],
                'user_id' => $request->user()->id,
                'reference' => 'BC-'.now()->format('YmdHis').'-'.random_int(100, 999),
                'status' => 'ordered',
                'expected_at' => $validated['expected_at'] ?? null,
                'total_amount' => $validated['quantity'] * $validated['unit_price'],
                'notes' => $validated['notes'] ?? null,
            ]);
            $order->items()->create([
                'product_id' => $validated['product_id'],
                'quantity' => $validated['quantity'],
                'unit_price' => $validated['unit_price'],
            ]);
            $order->supplier->products()->syncWithoutDetaching([$validated['product_id']]);
        });

        return redirect()->route('inventory.index', ['section' => 'replenishment'])->with('status', 'Bon de commande créé.');
    }

    public function receivePurchaseOrder(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        abort_unless($purchaseOrder->store_id === $request->user()->store?->id, 404);

        if ($purchaseOrder->status !== 'ordered') {
            return back()->withErrors(['purchase_order' => 'Seul un bon de commande en cours peut être réceptionné.']);
        }

        DB::transaction(function () use ($purchaseOrder, $request): void {
            $order = PurchaseOrder::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            foreach ($order->items as $item) {
                $product = Product::query()->lockForUpdate()->findOrFail($item->product_id);
                if ($product->hasComponentStock()) {
                    throw ValidationException::withMessages([
                        'purchase_order' => "Le produit {$product->name} est maintenant un pack composé. Réceptionnez ses produits séparément.",
                    ]);
                }

                $newStock = $product->stock_quantity + $item->quantity;
                $product->update([
                    'stock_quantity' => $newStock,
                    'purchase_price' => $item->unit_price,
                ]);
                $product->movements()->create([
                    'user_id' => $request->user()->id,
                    'type' => 'entry',
                    'quantity' => $item->quantity,
                    'stock_after' => $newStock,
                    'reason' => 'Réception '.$order->reference,
                ]);
            }

            $order->update([
                'status' => 'received',
                'received_at' => now()->toDateString(),
            ]);
        });

        return redirect()->route('inventory.index', ['section' => 'replenishment'])->with('status', 'Bon de commande réceptionné et stock mis à jour.');
    }

    private function ensureProductBelongsToUser(Request $request, Product $product): void
    {
        abort_unless($product->store_id === $request->user()->currentStore()->id, 404);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncProductSupplier(Store $store, Product $product, array $validated): void
    {
        $supplierId = $validated['supplier_id'] ?? null;
        $supplierName = trim((string) ($validated['supplier_name'] ?? ''));
        $supplier = $supplierId
            ? $store->suppliers()->findOrFail((int) $supplierId)
            : $store->suppliers()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($supplierName)])
                ->first();
        $profile = collect([
            'contact_name' => $validated['supplier_contact_name'] ?? null,
            'email' => $validated['supplier_email'] ?? null,
            'phone' => $validated['supplier_phone'] ?? null,
            'address' => $validated['supplier_address'] ?? null,
        ])->filter(fn ($value): bool => filled($value))->all();

        if ($supplier === null) {
            $supplier = $store->suppliers()->create([
                'name' => $supplierName,
                ...$profile,
            ]);
        } elseif ($profile !== []) {
            $supplier->update($profile);
        }

        $product->suppliers()->syncWithoutDetaching([$supplier->id]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function validateBundleConfiguration(array $validated, Store $store, ?Product $product = null): void
    {
        $components = $validated['components'] ?? [];
        $isComponentBundle = ($validated['product_type'] ?? null) === 'bundle'
            && ($validated['bundle_mode'] ?? null) === 'components';

        if (($validated['product_type'] ?? null) !== 'bundle' && ($validated['bundle_mode'] ?? null) === 'components') {
            throw ValidationException::withMessages([
                'bundle_mode' => 'Le calcul du stock à partir des produits du pack est réservé aux packs et aux lots.',
            ]);
        }

        if (! $isComponentBundle && $components !== []) {
            throw ValidationException::withMessages([
                'components' => 'Ajoutez les produits du pack uniquement lorsque son stock est calculé automatiquement.',
            ]);
        }

        if ($isComponentBundle && $components === []) {
            throw ValidationException::withMessages([
                'components' => 'Ajoutez au moins un produit à ce pack.',
            ]);
        }

        if ($isComponentBundle) {
            $componentIds = collect($components)->pluck('product_id')->map(fn ($id): int => (int) $id);
            if ($product && $componentIds->contains($product->id)) {
                throw ValidationException::withMessages([
                    'components' => 'Un pack ne peut pas contenir un autre pack.',
                ]);
            }

            if ($store->products()->whereIn('id', $componentIds)->where('product_type', 'bundle')->exists()) {
                throw ValidationException::withMessages([
                    'components' => 'Les packs imbriqués ne sont pas autorisés. Choisissez des produits simples.',
                ]);
            }

            if ($product && $product->product_type !== 'bundle' && $product->bundles()->exists()) {
                throw ValidationException::withMessages([
                    'product_type' => 'Ce produit est déjà utilisé dans un kit et ne peut pas devenir un kit.',
                ]);
            }
        }
    }

    /**
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $components
     */
    private function syncBundleComponents(Product $product, array $components): void
    {
        $componentQuantities = collect($components)
            ->mapWithKeys(fn (array $component): array => [
                (int) $component['product_id'] => ['quantity' => (int) $component['quantity']],
            ])
            ->all();

        $product->components()->sync($product->product_type === 'bundle' ? $componentQuantities : []);
    }
}
