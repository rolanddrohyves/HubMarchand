<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EcommerceCustomerController extends Controller
{
    public function registerForm(Store $store): View|RedirectResponse
    {
        $this->ensureShopIsAvailable($store);

        if ($this->authenticatedCustomer($store)) {
            return redirect()->route('ecommerce.customer.account', $store);
        }

        return view('ecommerce.customer.register', compact('store'));
    }

    public function register(Request $request, Store $store): RedirectResponse
    {
        $this->ensureShopIsAvailable($store);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);
        $validated['email'] = mb_strtolower(trim($validated['email']));

        $customer = DB::transaction(function () use ($store, $validated): Customer {
            $lockedStore = Store::query()->lockForUpdate()->findOrFail($store->id);
            $emailAlreadyExists = $lockedStore->customers()
                ->whereRaw('LOWER(email) = ?', [$validated['email']])
                ->exists();

            if ($emailAlreadyExists) {
                throw ValidationException::withMessages([
                    'email' => 'Cette adresse est déjà enregistrée auprès de cette boutique. Connectez-vous ou contactez la boutique.',
                ]);
            }

            return $lockedStore->customers()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?? null,
                'password' => $validated['password'],
                'segment' => 'particulier',
            ]);
        });

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('ecommerce.customer.account', $store)
            ->with('status', 'Votre compte client a été créé.');
    }

    public function loginForm(Store $store): View|RedirectResponse
    {
        $this->ensureShopIsAvailable($store);

        if ($this->authenticatedCustomer($store)) {
            return redirect()->route('ecommerce.customer.account', $store);
        }

        return view('ecommerce.customer.login', compact('store'));
    }

    public function login(Request $request, Store $store): RedirectResponse
    {
        $this->ensureShopIsAvailable($store);
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $email = mb_strtolower(trim($validated['email']));
        $customer = $store->customers()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNotNull('password')
            ->first();

        if (! $customer || ! Hash::check($validated['password'], $customer->password)) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('ecommerce.customer.account', $store)
            ->with('status', 'Vous êtes connecté à votre compte client.');
    }

    public function account(Store $store): View|RedirectResponse
    {
        $this->ensureShopIsAvailable($store);
        $customer = $this->authenticatedCustomer($store);

        if (! $customer) {
            return redirect()->route('ecommerce.customer.login', $store);
        }

        $orders = $customer->orders()
            ->where('store_id', $store->id)
            ->with('items.product')
            ->latest('ordered_at')
            ->paginate(10);

        return view('ecommerce.customer.account', compact('store', 'customer', 'orders'));
    }

    public function logout(Request $request, Store $store): RedirectResponse
    {
        $this->ensureShopIsAvailable($store);

        if ($this->authenticatedCustomer($store)) {
            Auth::guard('customer')->logout();
            $request->session()->regenerate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('ecommerce.shop', $store);
    }

    private function authenticatedCustomer(Store $store): ?Customer
    {
        $customer = Auth::guard('customer')->user();

        return $customer instanceof Customer && $customer->store_id === $store->id
            ? $customer
            : null;
    }

    private function ensureShopIsAvailable(Store $store): void
    {
        abort_unless($store->hasActiveSubscription(), 404);
        abort_unless($store->enabled_modules === null || in_array('shop', $store->enabled_modules, true), 404);
    }
}
