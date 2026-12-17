@extends('analytics.reports.layout')

@section('title', 'Clients')

@section('actions')
    @include('partials.export-actions', ['resource' => 'customers'])
@endsection

@section('content')
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Clients enregistrés', $customerSummary['all']],
            ['Acheteurs sur la période', $customerSummary['active']],
            ['Nouveaux clients', $customerSummary['new']],
            ['Montant net attribué', number_format($customerSummary['revenue'], 0, ',', ' ').' '.$currencyLabel],
        ] as [$label, $value])
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-3 text-2xl font-bold text-slate-950">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    <article class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-bold text-slate-950">Activité des clients</h2>
        <p class="mt-1 text-sm text-slate-500">Classement par chiffre d’affaires net sur la période; les clients sans vente restent visibles.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[52rem] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Client</th><th class="px-3 py-3">Téléphone</th><th class="px-3 py-3">Type de client</th><th class="px-3 py-3 text-right">Nombre de ventes</th><th class="px-3 py-3 text-right">Montant net des ventes</th><th class="px-3 py-3">Dernier achat</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="px-3 py-3 font-semibold text-slate-800">{{ $customer->name }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $customer->phone ?: '—' }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $customer->segment ?: 'Standard' }}</td>
                            <td class="px-3 py-3 text-right">{{ number_format($customer->period_sales_count, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3 text-right font-semibold">{{ number_format($customer->period_net_revenue, 0, ',', ' ') }} {{ $currencyLabel }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $customer->last_sale_at ? \Illuminate\Support\Carbon::parse($customer->last_sale_at)->setTimezone($store->timezone ?: config('app.timezone'))->format('d/m/Y') : '—' }}</td>
                            <td class="px-3 py-3 text-right"><a href="{{ route('customers.show', $customer) }}" class="font-semibold text-cyan-700 hover:text-cyan-900">Détail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-10 text-center text-slate-500">Aucun client enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $customers->links() }}</div>
    </article>
@endsection
