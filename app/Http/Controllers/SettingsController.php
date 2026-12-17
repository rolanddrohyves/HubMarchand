<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\StoreRoleAccess;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(StoreRoleAccess $roles): View
    {
        $store = request()->user()->currentStore();

        $members = $store->members()->where('id', '<>', request()->user()->id)->latest()->get();
        $pendingActionRequests = $store->actionRequests()
            ->with('requester')
            ->where('requested_by', '<>', $store->user_id)
            ->where('status', 'pending')
            ->latest()
            ->get();
        $platformProductDeletionRequests = $store->actionRequests()
            ->with('reviewer')
            ->where('requested_by', $store->user_id)
            ->where('subject_type', 'product')
            ->latest()
            ->limit(10)
            ->get();
        $modules = $this->modules();
        $timezones = DateTimeZone::listIdentifiers(DateTimeZone::ALL);

        return view('Settings.config', compact(
            'store',
            'members',
            'modules',
            'timezones',
            'pendingActionRequests',
            'platformProductDeletionRequests',
            'roles',
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge([
            'payment_methods' => $request->input('payment_methods', ['mobile_money', 'card', 'cash']),
            'enabled_modules' => $request->has('enabled_modules')
                ? $request->input('enabled_modules')
                : [],
            'invoice_prefix' => $request->input('invoice_prefix', 'INV'),
            'tax_rate' => $request->input('tax_rate', 18),
        ]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'email' => ['required', 'email', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'invoice_prefix' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'tax_rate' => ['required', 'integer', 'between:0,100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'country' => ['required', 'in:BJ,BF,CI,GW,ML,NE,SN,TG'],
            'currency' => ['required', 'in:XOF'],
            'timezone' => ['required', 'timezone:all'],
            'date_format' => ['required', 'in:d/m/Y,m/d/Y,Y-m-d'],
            'payment_methods' => ['required', 'array', 'min:1'],
            'payment_methods.*' => ['required', 'in:mobile_money,card,cash'],
            'enabled_modules' => ['nullable', 'array'],
            'enabled_modules.*' => ['string', Rule::in(array_keys($this->modules()))],
        ]);

        $store = $request->user()->currentStore();

        if ($request->hasFile('logo')) {
            if ($store->logo_path) {
                Storage::disk('public')->delete($store->logo_path);
            }

            $validated['logo_path'] = $request->file('logo')->store('stores/logos', 'public');
        }

        unset($validated['logo']);
        $validated['payment_methods'] = array_values($validated['payment_methods']);
        $validated['enabled_modules'] = array_values($validated['enabled_modules'] ?? []);
        $store->update($validated);

        return redirect()
            ->route('settings')
            ->with('status', 'Les paramètres de la boutique ont été enregistrés.');
    }

    public function addMember(Request $request): RedirectResponse
    {
        $store = $this->boutique($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['cashier', 'seller', 'stock_manager', 'supervisor'])],
        ]);
        $validated['password'] = Hash::make($validated['password']);
        $validated['store_id'] = $store->id;
        $member = User::create($validated);

        return back()->with('status', 'Membre ajouté à l’équipe.');
    }

    public function removeMember(Request $request, User $member): RedirectResponse
    {
        $store = $this->boutique($request);
        abort_unless($member->store_id === $store->id && $member->id !== $store->user_id, 404);
        $member->delete();

        return back()->with('status', 'Membre retiré de l’équipe.');
    }

    public function updateMemberRole(Request $request, User $member): RedirectResponse
    {
        $store = $this->boutique($request);
        abort_unless($member->store_id === $store->id && $member->id !== $store->user_id, 404);
        $validated = $request->validate([
            'role' => ['required', Rule::in(['cashier', 'seller', 'stock_manager', 'supervisor'])],
        ]);
        $member->update($validated);

        return back()->with('status', 'Rôle du membre mis à jour.');
    }

    private function boutique(Request $request)
    {
        return $request->user()->currentStore();
    }

    private function modules(): array
    {
        return [
            'stock' => ['name' => 'Gestion du stock', 'description' => 'Produits, quantités disponibles et fournisseurs.'],
            'pos' => ['name' => 'Caisse', 'description' => 'Ventes en boutique et commandes.'],
            'analytics' => ['name' => 'Ventes et résultats', 'description' => 'Chiffre d’affaires, marges et dépenses.'],
            'shop' => ['name' => 'Boutique en ligne', 'description' => 'Produits vendus en ligne et commandes reçues.'],
            'crm' => ['name' => 'Clients et fidélité', 'description' => 'Clients, achats et paiements à recevoir.'],
            'delivery' => ['name' => 'Livraisons', 'description' => 'Zones, livreurs et paiements remis.'],
            'invoice' => ['name' => 'Devis et factures', 'description' => 'Documents de vente pour vos clients professionnels.'],
            'copilot' => ['name' => 'Assistant du commerçant', 'description' => 'Aide pour vos produits et votre activité.'],
        ];
    }
}
