<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres de la boutique - HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
@include('partials.module-navbar')
    <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-center justify-between gap-4">
            <div>
                <a href="{{ route('accueil') }}" class="text-sm font-medium text-cyan-700 hover:text-cyan-600">
                    Retour à l’accueil
                </a>
                <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-900">Paramètres de la boutique</h1>
                <p class="mt-2 text-slate-600">Configurez les informations principales de votre boutique.</p>
            </div>

            <a href="{{ route('logout') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
                Déconnexion
            </a>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <p class="font-semibold">Les paramètres n'ont pas été enregistrés.</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php($paymentMethods = old('payment_methods', $store->payment_methods ?: ['mobile_money', 'card', 'cash']))
        @php($enabledModules = old('enabled_modules', $store->enabled_modules ?? array_keys($modules)))

        <section class="mb-6 rounded-2xl border border-cyan-100 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="live-preview-heading">
            <div class="flex flex-wrap items-start justify-between gap-5">
                <div class="flex min-w-0 items-center gap-4">
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                        <img id="live-preview-logo" src="{{ $store->logo_path ? asset('storage/'.$store->logo_path) : '' }}" data-original-src="{{ $store->logo_path ? asset('storage/'.$store->logo_path) : '' }}" alt="Logo de {{ $store->name }}" @class(['hidden' => ! $store->logo_path, 'h-full w-full object-contain' => true])>
                        <span id="live-preview-logo-placeholder" @class(['hidden' => (bool) $store->logo_path, 'text-xl font-bold text-slate-400' => true])>{{ strtoupper(substr($store->name, 0, 1)) }}</span>
                    </div>
                    <div class="min-w-0">
                        <p id="live-preview-heading" class="text-xs font-semibold uppercase tracking-wide text-cyan-700">Aperçu en direct</p>
                        <h2 id="live-preview-name" class="mt-1 truncate text-lg font-bold text-slate-900">{{ old('name', $store->name) }}</h2>
                        <p id="live-preview-email" class="truncate text-sm text-slate-500">{{ old('email', $store->email) }}</p>
                    </div>
                </div>
                <p id="settings-save-state" class="rounded-full bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-600" role="status" aria-live="polite">Tous les paramètres sont enregistrés.</p>
            </div>

            <p id="live-preview-description" class="mt-4 text-sm text-slate-600">{{ old('description', $store->description) ?: 'La description de votre boutique apparaîtra ici.' }}</p>
            <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 border-t border-slate-100 pt-4 text-sm">
                <p><span class="font-medium text-slate-500">Paiements :</span> <span id="live-preview-payments" class="text-slate-800"></span></p>
                <p><span class="font-medium text-slate-500">Fonctionnalités :</span> <span id="live-preview-modules" class="text-slate-800"></span></p>
            </div>
        </section>

        <form id="store-settings-form" method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-6" data-modal-title="Modifier les paramètres de la boutique" data-modal-trigger="Modifier les paramètres" data-modal-key="store-settings" data-modal-reopen="{{ old('_modal_form') === 'store-settings' ? 'true' : 'false' }}" data-modal-size="wide">
            @csrf
            @method('PUT')
            <input type="hidden" name="_modal_form" value="store-settings">

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-slate-900">Informations générales</h2>
                <p class="mt-1 text-sm text-slate-500">Ces informations sont utilisées pour identifier votre boutique.</p>

                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="logo" class="mb-2 block text-sm font-medium text-slate-700">Logo de la boutique</label>
                        <div class="flex flex-wrap items-center gap-4">
                            @if ($store->logo_path)
                                <img id="settings-logo-preview" src="{{ asset('storage/'.$store->logo_path) }}" data-original-src="{{ asset('storage/'.$store->logo_path) }}" alt="Logo de {{ $store->name }}" class="h-16 w-16 rounded-xl border border-slate-200 object-cover">
                            @else
                                <div class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-xl border border-dashed border-slate-300 text-xs font-semibold text-slate-400">
                                    <img id="settings-logo-preview" src="" data-original-src="" alt="Logo de {{ $store->name }}" class="hidden h-full w-full object-cover">
                                    <span id="settings-logo-placeholder">Logo</span>
                                </div>
                            @endif
                            <input id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp" class="block w-full max-w-md rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-700">
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Formats acceptés : JPG, PNG ou WEBP. Taille maximale : 2 Mo.</p>
                    </div>

                    <div>
                        <label for="shop_name" class="mb-2 block text-sm font-medium text-slate-700">Nom de la boutique</label>
                        <input id="shop_name" name="name" type="text" value="{{ old('name', $store->name) }}" class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                    </div>

                    <div>
                        <label for="shop_email" class="mb-2 block text-sm font-medium text-slate-700">E-mail professionnel</label>
                        <input id="shop_email" name="email" type="email" value="{{ old('email', $store->email) }}" class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                    </div>

                    <div class="md:col-span-2">
                        <label for="shop_description" class="mb-2 block text-sm font-medium text-slate-700">Description</label>
                        <textarea id="shop_description" name="description" rows="4" class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">{{ old('description', $store->description) }}</textarea>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-slate-900">Modes de paiement acceptés</h2>
                <p class="mt-1 text-sm text-slate-500">Choisissez les moyens proposés à la caisse.</p>
                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    @foreach (['mobile_money' => 'Mobile Money', 'card' => 'Carte bancaire', 'cash' => 'Espèces'] as $value => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-cyan-300">
                            <input type="checkbox" name="payment_methods[]" value="{{ $value }}" @checked(in_array($value, $paymentMethods, true)) class="h-4 w-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-slate-900">Fonctionnalités de la boutique</h2>
                <p class="mt-1 text-sm text-slate-500">Activez uniquement les outils utiles à votre équipe.</p>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    @foreach ($modules as $key => $module)
                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 p-4 transition hover:border-cyan-300">
                            <input type="checkbox" name="enabled_modules[]" value="{{ $key }}" @checked(in_array($key, $enabledModules, true)) class="mt-1 h-4 w-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span><span class="block font-semibold text-slate-800">{{ $module['name'] }}</span><span class="mt-1 block text-sm text-slate-500">{{ $module['description'] }}</span></span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-slate-900">Coordonnées</h2>
                <p class="mt-1 text-sm text-slate-500">Ajoutez les coordonnées visibles sur vos documents commerciaux.</p>

                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="phone" class="mb-2 block text-sm font-medium text-slate-700">Téléphone</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone', $store->phone) }}" placeholder="+33 1 00 00 00 00" class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                    </div>

                    <div>
                        <label for="website" class="mb-2 block text-sm font-medium text-slate-700">Site internet</label>
                        <input id="website" name="website" type="url" value="{{ old('website', $store->website) }}" placeholder="https://exemple.com" class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                    </div>

                    <div class="md:col-span-2">
                        <label for="address" class="mb-2 block text-sm font-medium text-slate-700">Adresse</label>
                        <input id="address" name="address" type="text" value="{{ old('address', $store->address) }}" placeholder="Adresse de la boutique" class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-slate-900">Identification fiscale</h2>
                <p class="mt-1 text-sm text-slate-500">Renseignez les informations fiscales utilisées sur les devis et factures de vos clients professionnels.</p>

                <div class="mt-6 grid gap-5 md:grid-cols-3">
                    <div>
                        <label for="tax_id" class="mb-2 block text-sm font-medium text-slate-700">Identifiant fiscal</label>
                        <input id="tax_id" name="tax_id" type="text" value="{{ old('tax_id', $store->tax_id) }}" maxlength="100" placeholder="Ex. CI-ABJ-2026-A-12345" class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                    </div>

                    <div>
                        <label for="invoice_prefix" class="mb-2 block text-sm font-medium text-slate-700">Préfixe des factures</label>
                        <input id="invoice_prefix" name="invoice_prefix" type="text" value="{{ old('invoice_prefix', $store->invoice_prefix ?: 'INV') }}" maxlength="20" pattern="[A-Za-z0-9_-]+" required class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                        <p class="mt-2 text-xs text-slate-500">Exemple : INV-2026-000001</p>
                    </div>

                    <div>
                        <label for="tax_rate" class="mb-2 block text-sm font-medium text-slate-700">Taux de taxe (TVA) par défaut</label>
                        <input id="tax_rate" name="tax_rate" type="number" min="0" max="100" value="{{ old('tax_rate', $store->tax_rate ?? 18) }}" required class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-slate-900">Préférences régionales</h2>
                <p class="mt-1 text-sm text-slate-500">Ces préférences servent à afficher les prix et les dates correctement.</p>

                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="country" class="mb-2 block text-sm font-medium text-slate-700">Pays</label>
                        <select id="country" name="country" class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                            @foreach (['BJ' => 'Bénin', 'BF' => 'Burkina Faso', 'CI' => 'Côte d’Ivoire', 'GW' => 'Guinée-Bissau', 'ML' => 'Mali', 'NE' => 'Niger', 'SN' => 'Sénégal', 'TG' => 'Togo'] as $code => $label)
                                <option value="{{ $code }}" @selected(old('country', $store->country) === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="currency" class="mb-2 block text-sm font-medium text-slate-700">Devise</label>
                        <select id="currency" name="currency" class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                            @foreach (['XOF' => 'Franc CFA BCEAO (F CFA)'] as $code => $label)
                                <option value="{{ $code }}" @selected(old('currency', $store->currency) === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="timezone" class="mb-2 block text-sm font-medium text-slate-700">Heure locale</label>
                        <select id="timezone" name="timezone" class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                            @foreach ($timezones as $timezone)
                                <option value="{{ $timezone }}" @selected(old('timezone', $store->timezone) === $timezone)>{{ $timezone }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="date_format" class="mb-2 block text-sm font-medium text-slate-700">Format des dates</label>
                        <select id="date_format" name="date_format" class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/10">
                            @foreach (['d/m/Y' => '31/12/2026', 'm/d/Y' => '12/31/2026', 'Y-m-d' => '2026-12-31'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('date_format', $store->date_format) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button id="save-settings" type="submit" class="rounded-xl bg-cyan-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-500">
                    Enregistrer les paramètres
                </button>
        </div>
        </form>

        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-slate-900">Gestion de l’équipe</h2>
            <p class="mt-1 text-sm text-slate-500">Seul le propriétaire gère les accès. Chaque rôle donne accès à certains outils ; les suppressions demandent son approbation.</p>
            <div class="mt-5 space-y-3">
                @forelse ($members as $member)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-4">
                        <div><p class="font-semibold text-slate-800">{{ $member->name }}</p><p class="text-sm text-slate-500">{{ $member->email }} · {{ $roles->roleLabel($member->role) }}</p></div>
                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('settings.team.role.update', $member) }}" class="flex gap-2" data-modal-title="Modifier le rôle de {{ $member->name }}" data-modal-trigger="Modifier le rôle" data-modal-key="member-role-{{ $member->id }}" data-modal-reopen="{{ old('_modal_form') === 'member-role-'.$member->id ? 'true' : 'false' }}">
                                @csrf @method('PUT')
                                <select name="role" aria-label="Rôle de {{ $member->name }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="cashier" @selected($member->role === 'cashier')>Caissier / caissière</option><option value="seller" @selected($member->role === 'seller')>Vendeur</option><option value="stock_manager" @selected($member->role === 'stock_manager')>Gestionnaire de stock</option><option value="supervisor" @selected(in_array($member->role, ['supervisor', 'manager', 'admin'], true))>Responsable</option></select>
                                <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700">Enregistrer</button>
                            </form>
                            <form id="remove-member-{{ $member->id }}" method="POST" action="{{ route('settings.team.destroy', $member) }}" data-modal-title="Retirer {{ $member->name }} de l’équipe" data-modal-trigger="Retirer" data-modal-key="remove-member-{{ $member->id }}" data-modal-reopen="{{ old('_modal_form') === 'remove-member-'.$member->id ? 'true' : 'false' }}">
                                @csrf @method('DELETE')
                                <p class="text-sm text-slate-600">Cette personne ne pourra plus se connecter à la boutique.</p>
                                <button class="mt-4 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Confirmer le retrait</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Aucun employé ajouté.</p>
                @endforelse
            </div>
            <div class="mt-6 border-t border-slate-200 pt-5">
                <h3 class="font-semibold text-slate-900">Demandes de suppression à approuver</h3>
                <div class="mt-3 space-y-3">
                    @forelse ($pendingActionRequests as $actionRequest)
                        <article class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $actionRequest->subject_label }}</p>
                                <p class="text-sm text-slate-600">{{ $actionRequest->subject_type === 'product' ? 'Produit' : 'Dépense' }} · demandée par {{ $actionRequest->requester->name }} · {{ $actionRequest->created_at->format('d/m/Y H:i') }}</p>
                                <p class="mt-1 text-sm text-slate-700"><span class="font-semibold">Motif :</span> {{ $actionRequest->reason ?: 'Non renseigné' }}</p>
                            </div>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('settings.action-requests.approve', $actionRequest) }}" data-modal-title="Confirmer la suppression de {{ $actionRequest->subject_label }}" data-modal-trigger="Approuver" data-modal-key="approve-action-{{ $actionRequest->id }}" data-modal-reopen="{{ old('_modal_form') === 'approve-action-'.$actionRequest->id ? 'true' : 'false' }}">
                                    @csrf
                                    @if ($actionRequest->subject_type === 'product')
                                        <p class="text-sm text-slate-600">Un produit avec des opérations sera archivé; sinon, il sera supprimé.</p>
                                        @if (blank($actionRequest->reason))
                                            <label class="mt-3 grid gap-1 text-sm font-medium text-slate-700">Motif obligatoire
                                                <textarea name="reason" required maxlength="500" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('reason') }}</textarea>
                                            </label>
                                        @endif
                                    @else
                                        <p class="text-sm text-slate-600">Cette action supprimera définitivement cet élément.</p>
                                    @endif
                                    <button class="mt-4 rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700">Confirmer</button>
                                </form>
                                <form method="POST" action="{{ route('settings.action-requests.reject', $actionRequest) }}" data-modal-title="Refuser la demande de suppression" data-modal-trigger="Refuser" data-modal-key="reject-action-{{ $actionRequest->id }}" data-modal-reopen="{{ old('_modal_form') === 'reject-action-'.$actionRequest->id ? 'true' : 'false' }}">
                                    @csrf
                                    <p class="text-sm text-slate-600">L’élément restera dans la boutique et la demande sera refusée.</p>
                                    <button class="mt-4 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700">Confirmer le refus</button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Aucune demande en attente.</p>
                    @endforelse
                </div>
            </div>
            <div class="mt-6 border-t border-slate-200 pt-5">
                <h3 class="font-semibold text-slate-900">Demandes envoyées au super administrateur</h3>
                <p class="mt-1 text-sm text-slate-500">Les articles avec historique restent dans votre catalogue jusqu’à la décision du super administrateur.</p>
                <div class="mt-3 space-y-3">
                    @forelse ($platformProductDeletionRequests as $platformRequest)
                        <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="font-semibold text-slate-900">{{ $platformRequest->subject_label }}</p>
                            <p class="mt-1 text-sm text-slate-600">
                                @switch($platformRequest->status)
                                    @case('pending')
                                        En attente du super administrateur
                                        @break
                                    @case('approved')
                                        Approuvée — article retiré du catalogue
                                        @break
                                    @case('rejected')
                                        Refusée — article conservé
                                        @break
                                    @default
                                        Statut inconnu
                                @endswitch
                                · envoyée le {{ $platformRequest->created_at->format('d/m/Y H:i') }}
                            </p>
                            <p class="mt-1 text-sm text-slate-700"><span class="font-semibold">Motif :</span> {{ $platformRequest->reason }}</p>
                            @if ($platformRequest->reviewer)
                                <p class="mt-1 text-sm text-slate-600">Traitée par {{ $platformRequest->reviewer->name }} le {{ $platformRequest->reviewed_at?->format('d/m/Y H:i') }}</p>
                            @endif
                        </article>
                    @empty
                        <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Vous n’avez envoyé aucune demande de suppression d’article.</p>
                    @endforelse
                </div>
            </div>
            <div class="mt-6 border-t border-slate-200 pt-5">
                <form id="team-member-form" method="POST" action="{{ route('settings.team.store') }}" class="grid gap-3 sm:grid-cols-2" data-modal-title="Ajouter un membre à l’équipe" data-modal-trigger="Ajouter un membre" data-modal-key="team-member-create" data-modal-reopen="{{ old('_modal_form') === 'team-member-create' ? 'true' : 'false' }}">
                    @csrf
                    <input type="hidden" name="_modal_form" value="team-member-create">
                    <input name="name" value="{{ old('name') }}" required placeholder="Nom de l’employé" class="rounded-xl border border-slate-300 px-4 py-3 text-sm">
                    <input name="email" value="{{ old('email') }}" type="email" required placeholder="Email professionnel" class="rounded-xl border border-slate-300 px-4 py-3 text-sm">
                    <input name="password" type="password" required minlength="8" placeholder="Mot de passe temporaire" class="rounded-xl border border-slate-300 px-4 py-3 text-sm">
                    <select name="role" class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm"><option value="cashier" @selected(old('role', 'cashier') === 'cashier')>Caissier / caissière · caisse uniquement</option><option value="seller" @selected(old('role') === 'seller')>Vendeur · caisse, clients, facturation et livraisons</option><option value="stock_manager" @selected(old('role') === 'stock_manager')>Gestionnaire de stock</option><option value="supervisor" @selected(old('role') === 'supervisor')>Responsable · tous les outils de la boutique</option></select>
                    <button type="submit" class="rounded-xl bg-slate-800 px-4 py-3 text-sm font-semibold text-white sm:col-span-2">Ajouter à l’équipe</button>
                </form>
            </div>
        </section>
    </main>
    <script>
        (() => {
            const form = document.getElementById('store-settings-form');
            const saveButton = document.getElementById('save-settings');
            const saveState = document.getElementById('settings-save-state');

            if (!form || !saveButton || !saveState) {
                return;
            }

            const nameInput = form.elements.namedItem('name');
            const emailInput = form.elements.namedItem('email');
            const descriptionInput = form.elements.namedItem('description');
            const logoInput = form.elements.namedItem('logo');
            const namePreview = document.getElementById('live-preview-name');
            const emailPreview = document.getElementById('live-preview-email');
            const descriptionPreview = document.getElementById('live-preview-description');
            const paymentPreview = document.getElementById('live-preview-payments');
            const modulePreview = document.getElementById('live-preview-modules');
            const logoPreviews = [
                document.getElementById('live-preview-logo'),
                document.getElementById('settings-logo-preview'),
            ];
            const logoPlaceholders = [
                document.getElementById('live-preview-logo-placeholder'),
                document.getElementById('settings-logo-placeholder'),
            ];
            const paymentLabels = {
                mobile_money: 'Mobile Money',
                card: 'Carte bancaire',
                cash: 'Espèces',
            };
            const initialState = getFormState();

            function getFormState() {
                return JSON.stringify(Array.from(form.elements)
                    .filter((element) => element.name && !['_token', '_method'].includes(element.name))
                    .map((element) => [
                        element.name,
                        element.type,
                        element.type === 'checkbox'
                            ? element.checked
                            : element.type === 'file'
                                ? Array.from(element.files, (file) => `${file.name}:${file.size}`)
                                : element.value,
                    ]));
            }

            function updateLogoPreview(source, name) {
                logoPreviews.forEach((image) => {
                    if (!image) {
                        return;
                    }

                    image.src = source;
                    image.alt = `Logo de ${name}`;
                    image.classList.toggle('hidden', !source);
                });

                logoPlaceholders.forEach((placeholder) => {
                    if (placeholder) {
                        placeholder.textContent = name.trim().charAt(0).toLocaleUpperCase() || 'L';
                        placeholder.classList.toggle('hidden', Boolean(source));
                    }
                });
            }

            function updatePreview() {
                const storeName = nameInput.value.trim() || 'Nom de la boutique';
                const description = descriptionInput.value.trim() || 'La description de votre boutique apparaîtra ici.';
                const selectedPayments = Array.from(form.querySelectorAll('[name="payment_methods[]"]:checked'))
                    .map((input) => paymentLabels[input.value])
                    .filter(Boolean);
                const selectedModules = form.querySelectorAll('[name="enabled_modules[]"]:checked').length;

                namePreview.textContent = storeName;
                emailPreview.textContent = emailInput.value.trim() || 'Aucun e-mail renseigné';
                descriptionPreview.textContent = description;
                paymentPreview.textContent = selectedPayments.join(' · ') || 'Aucun mode sélectionné';
                modulePreview.textContent = `${selectedModules} outil${selectedModules === 1 ? '' : 's'} activé${selectedModules === 1 ? '' : 's'}`;

                logoPreviews.forEach((image) => {
                    if (image) {
                        image.alt = `Logo de ${storeName}`;
                    }
                });
                logoPlaceholders.forEach((placeholder) => {
                    if (placeholder && !logoPreviews.some((image) => image && !image.classList.contains('hidden'))) {
                        placeholder.textContent = storeName.charAt(0).toLocaleUpperCase();
                    }
                });
            }

            function updateSaveState() {
                const hasChanges = getFormState() !== initialState;

                saveState.textContent = hasChanges
                    ? 'Modifications non enregistrées'
                    : 'Tous les paramètres sont enregistrés.';
                saveButton.disabled = !hasChanges;
                saveButton.classList.toggle('cursor-not-allowed', !hasChanges);
                saveButton.classList.toggle('opacity-50', !hasChanges);
                saveButton.textContent = hasChanges
                    ? 'Enregistrer les modifications'
                    : 'Paramètres enregistrés';
            }

            form.addEventListener('input', () => {
                updatePreview();
                updateSaveState();
            });
            form.addEventListener('change', () => {
                updatePreview();
                updateSaveState();
            });
            form.addEventListener('reset', () => {
                window.setTimeout(() => {
                    updatePreview();
                    updateSaveState();
                });
            });
            form.addEventListener('submit', () => {
                saveButton.disabled = true;
                saveButton.textContent = 'Enregistrement…';
                saveState.textContent = 'Enregistrement des paramètres…';
            });
            logoInput.addEventListener('change', () => {
                const [file] = logoInput.files;

                if (!file) {
                    updateLogoPreview(logoPreviews[0].dataset.originalSrc, nameInput.value);
                    return;
                }

                const reader = new FileReader();
                reader.addEventListener('load', () => {
                    updateLogoPreview(reader.result, nameInput.value);
                });
                reader.addEventListener('error', () => {
                    saveState.textContent = 'Impossible de prévisualiser ce logo. Vous pouvez tout de même essayer de l’enregistrer.';
                });
                reader.readAsDataURL(file);
            });

            updatePreview();
            updateSaveState();
        })();
    </script>
</body>
</html>