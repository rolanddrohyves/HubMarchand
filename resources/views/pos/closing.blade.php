<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clôture de caisse - HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
@include('partials.module-navbar')
<main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('pos.index') }}" class="text-sm font-medium text-cyan-700">Retour à la caisse</a>
        <h1 class="mt-2 text-3xl font-bold">Clôture quotidienne de caisse</h1>
        <p class="mt-1 text-slate-600">{{ $store->name }} · comparez les montants enregistrés aux montants réellement comptés.</p>
        <p class="mt-2 text-sm text-slate-500">La journée de caisse va de 22 h la veille à 22 h le jour choisi. Les commandes en ligne après 22 h seront comptées à la prochaine clôture. Une clôture est requise chaque jour, même sans mouvement.</p>
    </div>

    @if (session('status'))
        <div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700" role="status">{{ session('status') }}</div>
    @endif
    @if (session('warning'))
        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">{{ session('warning') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <form method="GET" action="{{ route('pos.closings.show') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="date" class="mb-1 block text-sm font-medium">Date de clôture à consulter</label>
                <input id="date" name="date" type="date" value="{{ $date }}" max="{{ $today }}" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold">Afficher</button>
        </form>

        <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
            Période : {{ $period['start']->format('d/m/Y à H:i') }} – {{ $period['end']->format('d/m/Y à H:i') }}.
        </p>
        @if ($openingCashAmount > 0)
            <p class="mt-3 rounded-xl bg-cyan-50 px-4 py-3 text-sm text-cyan-800">
                Fond de caisse repris de la clôture précédente : {{ number_format($openingCashAmount, 0, ',', ' ') }} F CFA.
            </p>
        @endif

        <div class="mt-6 overflow-x-auto">
            <table class="w-full min-w-[38rem] text-left text-sm">
                <thead class="border-b text-xs uppercase text-slate-500">
                    <tr><th class="py-3">Mode de paiement</th><th class="py-3 text-right">Attendu net</th><th class="py-3 text-right">Remboursements espèces</th><th class="py-3 text-right">Montant compté</th><th class="py-3 text-right">Écart</th></tr>
                </thead>
                <tbody class="divide-y">
                @foreach ($paymentMethods as $method => $label)
                    @php
                        $line = $closing?->lines->firstWhere('payment_method', $method);
                        $expected = $expectedAmounts[$method] ?? 0;
                        $refund = $refundAmounts[$method] ?? 0;
                        $opening = $method === 'cash' ? $openingCashAmount : 0;
                        $netExpected = $opening + $expected - $refund;
                        $variance = $line?->variance_amount ?? 0;
                    @endphp
                    <tr>
                        <td class="py-3 font-medium">{{ $label }}</td>
                        <td class="py-3 text-right">{{ number_format($line ? $line->opening_amount + $line->expected_amount - $line->refund_amount : $netExpected, 0, ',', ' ') }} F CFA</td>
                        <td class="py-3 text-right">{{ number_format($line?->refund_amount ?? $refund, 0, ',', ' ') }} F CFA</td>
                        <td class="py-3 text-right">
                            @if ($closing)
                                {{ number_format($line?->counted_amount ?? 0, 0, ',', ' ') }} F CFA
                            @elseif ($canClose)
                                <span class="text-sm text-slate-500">À saisir dans la clôture</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="py-3 text-right {{ $variance === 0 ? 'text-green-700' : 'text-amber-700' }}">
                            @if ($closing)
                                {{ $variance > 0 ? '+' : '' }}{{ number_format($variance, 0, ',', ' ') }} F CFA
                            @else
                                À calculer
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @if ($closing)
            <div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm">
                <p class="font-semibold">Clôture enregistrée par {{ $closing->closer->name }} le {{ $closing->created_at->format('d/m/Y à H:i') }}.</p>
                @if ($closing->note)<p class="mt-1 whitespace-pre-line text-slate-600">{{ $closing->note }}</p>@endif
                <p class="mt-2 text-slate-500">Cette clôture est conservée comme instantané et ne peut pas être modifiée.</p>
                <a href="{{ route('pos.closings.pdf', $closing) }}" class="mt-4 inline-flex rounded-lg bg-cyan-700 px-4 py-2.5 font-semibold text-white hover:bg-cyan-800">Télécharger le rapport PDF</a>
            </div>
        @elseif ($canClose)
            <p class="mt-4 text-xs text-slate-500">Les montants attendus comprennent les ventes encaissées et les règlements de ventes à crédit enregistrés pour cette date.</p>
            <form id="closing-form" method="POST" action="{{ route('pos.closings.store') }}" class="space-y-4" data-modal-title="Clôturer la caisse" data-modal-trigger="Saisir les montants comptés" data-modal-key="cash-closing" data-modal-reopen="{{ old('_modal_form') === 'cash-closing' ? 'true' : 'false' }}" data-modal-size="wide">
                @csrf
                <input type="hidden" name="_modal_form" value="cash-closing">
                <input type="hidden" name="closed_on" value="{{ $date }}">
                <p class="text-sm text-slate-600">Saisissez les montants réellement comptés pour chaque moyen de paiement.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($paymentMethods as $method => $label)
                        @php
                            $expected = $expectedAmounts[$method] ?? 0;
                            $refund = $refundAmounts[$method] ?? 0;
                        @endphp
                        <label class="grid gap-2 rounded-xl border border-slate-200 p-4 text-sm font-medium text-slate-700">
                            <span>{{ $label }} · attendu {{ number_format($expected - $refund, 0, ',', ' ') }} F CFA</span>
                            <input name="counted[{{ $method }}]" type="number" min="0" step="1" value="{{ old('counted.'.$method, 0) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-right">
                        </label>
                    @endforeach
                </div>
                <label for="note" class="grid gap-2 text-sm font-medium">Note de clôture (facultative)
                    <textarea id="note" name="note" rows="2" maxlength="1000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('note') }}</textarea>
                </label>
                <button class="rounded-xl bg-cyan-600 px-5 py-3 text-sm font-semibold text-white">Enregistrer la clôture</button>
            </form>
        @else
            <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
                @if ($date === $today && $nextClosingDate === $date)
                    La clôture de la journée sera disponible à partir de 22 h.
                @else
                    Clôturez d’abord la journée du {{ $nextClosingDate }} pour poursuivre dans l’ordre.
                @endif
            </p>
        @endif
    </section>
</main>
</body>
</html>
