@extends('analytics.reports.layout')

@section('title', 'Dépenses')

@section('content')
    <section class="grid gap-4 sm:grid-cols-3">
        @foreach ([
            ['Total des dépenses', number_format($expenseSummary['total'], 0, ',', ' ').' '.$currencyLabel],
            ['Nombre d’opérations', number_format($expenseSummary['count'], 0, ',', ' ')],
            ['Dépense moyenne', number_format($expenseSummary['average'], 0, ',', ' ').' '.$currencyLabel],
        ] as [$label, $value])
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-3 text-2xl font-bold text-slate-950">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.3fr)_minmax(18rem,0.7fr)]">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold text-slate-950">Toutes les dépenses</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[35rem] text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Date</th><th class="px-3 py-3">Libellé</th><th class="px-3 py-3">Catégorie</th><th class="px-3 py-3 text-right">Montant</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($expenses as $expense)
                            <tr><td class="px-3 py-3 text-slate-600">{{ $expense->spent_at->format('d/m/Y') }}</td><td class="px-3 py-3 font-semibold">{{ $expense->label }}</td><td class="px-3 py-3 text-slate-600">{{ $expense->category ?: 'Autre' }}</td><td class="px-3 py-3 text-right font-semibold">{{ number_format($expense->amount, 0, ',', ' ') }} {{ $currencyLabel }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-10 text-center text-slate-500">Aucune dépense enregistrée pour cette période.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-5">{{ $expenses->links() }}</div>
        </article>

        <article class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold text-slate-950">Répartition par catégorie</h2>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse ($expenseCategories as $category)
                    @php($share = $expenseSummary['total'] > 0 ? min(100, (int) round(($category->amount / $expenseSummary['total']) * 100)) : 0)
                    <div class="py-3">
                        <div class="flex justify-between gap-3 text-sm"><span class="font-medium text-slate-700">{{ $category->label }}</span><strong>{{ number_format($category->amount, 0, ',', ' ') }} {{ $currencyLabel }}</strong></div>
                        <div class="mt-2 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-amber-500" style="width: {{ $share }}%"></div></div>
                        <p class="mt-1 text-xs text-slate-500">{{ $category->count }} dépense(s) · {{ $share }} %</p>
                    </div>
                @empty
                    <p class="py-6 text-sm text-slate-500">Les catégories apparaîtront ici dès qu’une dépense sera enregistrée.</p>
                @endforelse
            </div>
            <a href="{{ route('analytics.index', ['period' => $period === 'custom' ? 'month' : $period]) }}" class="mt-4 inline-flex text-sm font-semibold text-cyan-700 hover:text-cyan-900">Ajouter une dépense →</a>
        </article>
    </section>
@endsection
