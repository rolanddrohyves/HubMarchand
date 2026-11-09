<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Store;
use App\Services\ProductStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EcommerceController extends Controller
{
    public function index(Request $request): View
    {
        $store = $request->user()->currentStore();
        $products = $store->products()->with('components')->latest()->get();
        $publishedCount = $products->where('is_active', true)->where('is_published', true)->count();
        $availableCount = $products
            ->filter(fn (Product $product): bool => $product->is_active && $product->availableStock() > 0)
            ->count();
        $outOfStockCount = $products
            ->filter(fn (Product $product): bool => $product->is_active && $product->is_published && $product->availableStock() === 0)
            ->count();

        return view('ecommerce.index', compact(
            'store',
            'products',
            'publishedCount',
            'availableCount',
            'outOfStockCount',
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $store = $request->user()->currentStore();
        $validated = $request->validate([
            'shop_theme' => ['required', Rule::in(['minimal', 'mode', 'epicerie', 'restaurant', 'electronique'])],
            'shop_tagline' => ['nullable', 'string', 'max:255'],
            'shop_announcement' => ['nullable', 'string', 'max:1000'],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'favicon' => ['nullable', 'image', 'mimes:png,ico,jpg,jpeg', 'max:1024'],
            'homepage_banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'subdomain' => ['nullable', 'alpha_dash', 'max:63', Rule::unique('stores', 'subdomain')->ignore($store->id)],
            'custom_domain' => ['nullable', 'string', 'max:255', Rule::unique('stores', 'custom_domain')->ignore($store->id)],
            'web_payment_methods' => ['nullable', 'array'],
            'web_payment_methods.*' => ['in:mobile_money,card'],
            'cash_on_delivery' => ['sometimes', 'boolean'],
            'homepage_blocks' => ['nullable', 'array'],
            'homepage_blocks.*' => ['in:banner,featured,testimonials'],
            'collections' => ['nullable', 'array'],
            'collections.*' => ['nullable', 'string', 'max:100'],
        ]);
        if ($request->hasFile('favicon')) {
            if ($store->favicon_path) {
                Storage::disk('public')->delete($store->favicon_path);
            }
            $validated['favicon_path'] = $request->file('favicon')->store('stores/favicons', 'public');
        }
        if ($request->hasFile('homepage_banner')) {
            if ($store->homepage_banner_path) {
                Storage::disk('public')->delete($store->homepage_banner_path);
            }
            $validated['homepage_banner_path'] = $request->file('homepage_banner')->store('stores/banners', 'public');
        }
        unset($validated['favicon'], $validated['homepage_banner'], $validated['collections']);
        $validated['web_payment_methods'] = array_values($validated['web_payment_methods'] ?? []);
        $validated['cash_on_delivery'] = $request->boolean('cash_on_delivery');
        $validated['homepage_blocks'] = array_values($validated['homepage_blocks'] ?? []);
        $store->update($validated);

        return back()->with('status', 'Configuration e-commerce enregistrée.');
    }

    public function publish(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->store_id === $request->user()->currentStore()->id, 404);
        $validated = $request->validate([
            'is_published' => ['required', 'boolean'],
            'web_collection' => ['nullable', 'string', 'max:100'],
        ]);
        $product->update($validated);

        return back()->with('status', $product->is_published ? 'Produit publié sur la boutique en ligne.' : 'Produit retiré de la boutique en ligne.');
    }

    public function shop(Request $request, Store $store): View
    {
        abort_unless($store->hasActiveSubscription(), 404);
        abort_unless($store->enabled_modules === null || in_array('shop', $store->enabled_modules, true), 404);
        $visitorKey = hash('sha256', $request->ip().'|'.$request->userAgent());
        $store->shopVisits()->create([
            'visitor_key' => $visitorKey,
            'visited_at' => now(),
        ]);
        $authenticatedCustomer = Auth::guard('customer')->user();
        $customer = $authenticatedCustomer instanceof Customer && $authenticatedCustomer->store_id === $store->id
            ? $authenticatedCustomer
            : null;
        $products = $store->products()->with(['components', 'variants'])->where('is_active', true)->where('is_published', true)->orderBy('name')->get();
        $collections = $products->pluck('web_collection')->filter()->unique()->values();

        return view('ecommerce.shop', compact('store', 'products', 'collections', 'customer'));
    }

    public function checkout(Request $request, Store $store, ProductStockService $productStockService): RedirectResponse
    {
        abort_unless($store->hasActiveSubscription(), 404);
        abort_unless($store->enabled_modules === null || in_array('shop', $store->enabled_modules, true), 404);
        $authenticatedCustomer = Auth::guard('customer')->user();
        if (! $authenticatedCustomer instanceof Customer || $authenticatedCustomer->store_id !== $store->id) {
            return redirect()->route('ecommerce.customer.login', $store)
                ->with('status', 'Connectez-vous ou créez un compte client pour passer commande.');
        }

        if ($request->filled('items') && is_string($request->input('items'))) {
            $items = json_decode($request->string('items')->toString(), true);
            if (is_array($items)) {
                $request->merge(['items' => $items]);
            }
        }
        $paymentMethods = array_values($store->web_payment_methods ?? []);
        if ($store->cash_on_delivery) {
            $paymentMethods[] = 'cash_on_delivery';
        }
        $validated = $request->validate([
            'delivery_address' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in($paymentMethods)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $order = DB::transaction(function () use ($store, $validated, $productStockService, $authenticatedCustomer): SalesOrder {
            $customer = $store->customers()->lockForUpdate()->findOrFail($authenticatedCustomer->id);
            $total = 0;
            $cost = 0;
            $lines = [];
            $productIds = collect($validated['items'])->pluck('product_id')->map(fn ($id): int => (int) $id);
            $sellableProductCount = $store->products()
                ->where('is_active', true)
                ->where('is_published', true)
                ->whereIn('id', $productIds)
                ->count();

            abort_unless($sellableProductCount === $productIds->unique()->count(), 404);
            $productStockService->lockForSale($store, $productIds->all());

            foreach ($validated['items'] as $line) {
                $stock = $productStockService->consumeForSale(
                    $store,
                    (int) $line['product_id'],
                    (int) $line['quantity'],
                    (int) $store->user_id,
                    'Commande boutique en ligne',
                );
                $product = $stock['product'];
                $total += $product->unit_price * $line['quantity'];
                $cost += $stock['unit_cost'] * $line['quantity'];
                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'original_unit_price' => $product->unit_price,
                    'unit_price' => $product->unit_price,
                    'discount_type' => 'none',
                    'discount_value' => 0,
                    'discount_amount' => 0,
                    'unit_cost' => $stock['unit_cost'],
                    'line_total' => $product->unit_price * $line['quantity'],
                    'component_snapshot' => $stock['components'],
                ];
            }
            $customer->update(['address' => $validated['delivery_address']]);
            $order = $store->salesOrders()->create([
                'customer_id' => $customer->id,
                'reference' => 'WEB-'.now()->format('YmdHis').'-'.random_int(100, 999),
                'source' => 'ecommerce',
                'customer_name' => $customer->name.' - '.$customer->phone,
                'status' => 'pending',
                'fulfillment_status' => 'preparing',
                'delivery_address' => $validated['delivery_address'],
                'payment_method' => $validated['payment_method'],
                'subtotal_amount' => $total,
                'discount_type' => 'none',
                'discount_value' => 0,
                'discount_amount' => 0,
                'total_amount' => $total,
                'cost_amount' => $cost,
                'ordered_at' => now(),
            ]);
            foreach ($lines as $line) {
                $componentSnapshot = $line['component_snapshot'];
                unset($line['component_snapshot']);
                $orderItem = $order->items()->create($line);

                if ($componentSnapshot !== []) {
                    $timestamp = now();
                    DB::table('sales_order_item_components')->insert(array_map(
                        fn (array $component): array => [
                            'sales_order_item_id' => $orderItem->id,
                            'product_id' => $component['product_id'],
                            'quantity_per_bundle' => $component['quantity_per_bundle'],
                            'unit_cost' => $component['unit_cost'],
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ],
                        $componentSnapshot,
                    ));
                }
            }

            return $order;
        });

        return redirect()->route('ecommerce.shop', $store)
            ->with('status', "Commande {$order->reference} enregistrée.")
            ->with('clear_cart', true);
    }
}
