<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comptabilité - {{ $store->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
@include('partials.module-navbar')
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <header class="mb-7 flex flex-wrap items-end justify-between gap-5">
        <div>
            <a href="{{ route('analytics.index') }}" class="text-sm font-semibold text-cyan-700 hover:text-cyan-900">← Retour à l’analytique</a>
            <p class="mt-3 text-sm font-semibold text-cyan-700">{{ $store->name }} / Comptabilité</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Gestion comptable</h1>
            <p class="mt-2 text-sm text-slate-500">Synthèse, journal des opérations et bilan simplifié OHADA.</p>
        </div>
    </header>

    @if (session('status'))
        <div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
    @endif

    @php($currencyLabel = $store->currency === 'XOF' ? 'F CFA' : $store->currency)
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Chiffre d’affaires</p><p class="mt-2 text-2xl font-bold text-slate-950">{{ number_format($revenue, 0, ',', ' ') }} {{ $currencyLabel }}</p></article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Coût des ventes</p><p class="mt-2 text-2xl font-bold text-slate-950">{{ number_format($cost, 0, ',', ' ') }} {{ $currencyLabel }}</p></article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Dépenses</p><p class="mt-2 text-2xl font-bold text-slate-950">{{ number_format($expenses, 0, ',', ' ') }} {{ $currencyLabel }}</p></article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Résultat</p><p class="mt-2 text-2xl font-bold {{ $result >= 0 ? 'text-green-700' : 'text-red-700' }}">{{ number_format($result, 0, ',', ' ') }} {{ $currencyLabel }}</p></article>
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.4fr_0.6fr]">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-xl font-bold">Journal des opérations</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="border-b bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-3">Date</th><th class="px-3 py-3">Référence</th><th class="px-3 py-3">Libellé</th><th class="px-3 py-3">Débit</th><th class="px-3 py-3">Crédit</th><th class="px-3 py-3 text-right">Montant</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse($journal as $line)
                        <tr><td class="px-3 py-3 text-slate-600">{{ $line['date'] instanceof \Carbon\CarbonInterface ? $line['date']->format('d/m/Y') : $line['date'] }}</td><td class="px-3 py-3">{{ $line['reference'] ?? '—' }}</td><td class="px-3 py-3 font-medium">{{ $line['label'] }}</td><td class="px-3 py-3">{{ $line['debit'] }}</td><td class="px-3 py-3">{{ $line['credit'] }}</td><td class="px-3 py-3 text-right font-semibold">{{ number_format($line['amount'], 0, ',', ' ') }} {{ $currencyLabel }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">Aucune opération comptable.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-xl font-bold">Bilan simplifié OHADA</h2>
            <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div><p class="font-semibold text-slate-700">Actif</p><div class="mt-2 space-y-2">@foreach($balance['assets'] as $line)<p class="flex justify-between gap-2"><span>{{ $line['account'] }} · {{ $line['label'] }}</span><strong>{{ number_format($line['amount'], 0, ',', ' ') }}</strong></p>@endforeach</div></div>
                <div><p class="font-semibold text-slate-700">Passif</p><div class="mt-2 space-y-2">@foreach($balance['liabilities'] as $line)<p class="flex justify-between gap-2"><span>{{ $line['account'] }} · {{ $line['label'] }}</span><strong>{{ number_format($line['amount'], 0, ',', ' ') }}</strong></p>@endforeach</div></div>
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-xl font-bold">Ajouter une écriture</h2>
            <form method="POST" action="{{ route('accounting.entries.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <input type="hidden" name="_modal_form" value="accounting-entry">
                <label class="grid gap-1 text-sm font-medium">Date<input name="entry_date" type="date" value="{{ $today }}" required class="rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <label class="grid gap-1 text-sm font-medium">Référence<input name="reference" value="{{ old('reference') }}" placeholder="Ex. FAC-2026-001" class="rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <label class="grid gap-1 text-sm font-medium sm:col-span-2">Libellé<input name="label" value="{{ old('label') }}" required class="rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <label class="grid gap-1 text-sm font-medium">Compte débit<select name="debit_account" required class="rounded-xl border border-slate-300 px-3 py-2.5">@foreach($accounts as $number => $label)<option value="{{ $number }}" @selected(old('debit_account') === $number)>{{ $label }}</option>@endforeach</select></label>
                <label class="grid gap-1 text-sm font-medium">Compte crédit<select name="credit_account" required class="rounded-xl border border-slate-300 px-3 py-2.5">@foreach($accounts as $number => $label)<option value="{{ $number }}" @selected(old('credit_account') === $number)>{{ $label }}</option>@endforeach</select></label>
                <label class="grid gap-1 text-sm font-medium sm:col-span-2">Montant ({{ $currencyLabel }})<input name="amount" type="number" min="1" value="{{ old('amount') }}" required class="rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <label class="grid gap-1 text-sm font-medium sm:col-span-2">Description<textarea name="description" rows="3" class="rounded-xl border border-slate-300 px-3 py-2.5">{{ old('description') }}</textarea></label>
                <button type="submit" class="sm:col-span-2 rounded-xl bg-cyan-600 px-4 py-3 text-sm font-semibold text-white hover:bg-cyan-700">Enregistrer l’écriture</button>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-xl font-bold">Écritures enregistrées</h2>
            <div class="mt-4 space-y-3">
                @forelse($entries as $entry)
                    <article class="rounded-xl border border-slate-200 p-4"><div class="flex justify-between gap-3"><p class="font-semibold">{{ $entry->label }}</p><p class="shrink-0 font-bold">{{ number_format($entry->amount, 0, ',', ' ') }} {{ $currencyLabel }}</p></div><p class="mt-1 text-xs text-slate-500">{{ $entry->entry_date->format('d/m/Y') }} · {{ $entry->debit_account }} / {{ $entry->credit_account }} · {{ $entry->reference ?: 'Sans référence' }}</p></article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">Aucune écriture saisie manuellement.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $entries->links() }}</div>
        </section>
    </div>
</main>
</body>
</html>
