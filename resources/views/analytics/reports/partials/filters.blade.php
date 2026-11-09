<form method="GET" action="{{ route('analytics.reports.show', ['report' => $report]) }}" class="mb-6 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
    <label class="grid gap-1.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
        Période prédéfinie
        <select name="period" onchange="if (this.value !== 'custom') { this.form.elements.from.value = ''; this.form.elements.to.value = ''; this.form.submit(); }" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium normal-case tracking-normal text-slate-800">
            @foreach (['day' => 'Aujourd’hui', 'week' => 'Cette semaine', 'month' => 'Ce mois', 'year' => 'Cette année', 'custom' => 'Dates personnalisées'] as $value => $label)
                <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="grid gap-1.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
        Du
        <input type="date" name="from" value="{{ $customFrom }}" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-medium normal-case tracking-normal text-slate-800">
    </label>
    <label class="grid gap-1.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
        Au
        <input type="date" name="to" value="{{ $customTo }}" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-medium normal-case tracking-normal text-slate-800">
    </label>
    <button class="rounded-xl bg-slate-950 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">Appliquer</button>
</form>

<div class="mb-6 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-cyan-50 px-4 py-3 text-sm text-cyan-950">
    <span class="font-semibold">{{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</span>
    <span class="text-xs text-cyan-800">Les montants sont calculés dans le fuseau horaire de la boutique.</span>
</div>
