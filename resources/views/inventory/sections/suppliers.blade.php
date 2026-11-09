<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5"><h2 class="text-xl font-bold text-slate-950">Fournisseurs</h2><p class="mt-1 text-sm text-slate-500">Retrouvez les partenaires associés à vos approvisionnements.</p></div>
        @if ($suppliers->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
                <h3 class="font-bold text-slate-900">Aucun fournisseur enregistré</h3>
                <p class="mt-1 text-sm text-slate-500">Ajoutez vos grossistes et partenaires pour préparer vos commandes.</p>
            </div>
        @else
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($suppliers as $supplier)
                    <article class="rounded-xl border border-slate-200 p-4 transition hover:border-cyan-200 hover:shadow-sm">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-sm font-bold text-slate-600">{{ mb_substr($supplier->name, 0, 1) }}</span>
                            <div class="min-w-0">
                                <h3 class="truncate font-bold text-slate-900">{{ $supplier->name }}</h3>
                                @if ($supplier->contact_name)<p class="mt-1 text-sm text-slate-600">{{ $supplier->contact_name }}</p>@endif
                            </div>
                        </div>
                        <div class="mt-4 space-y-1.5 text-sm text-slate-600">
                            @if ($supplier->phone)<p>{{ $supplier->phone }}</p>@endif
                            @if ($supplier->email)<p class="break-all">{{ $supplier->email }}</p>@endif
                            @if ($supplier->address)<p>{{ $supplier->address }}</p>@endif
                            @if (! $supplier->phone && ! $supplier->email && ! $supplier->address)<p class="text-slate-400">Coordonnées non renseignées</p>@endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-5">{{ $suppliers->links() }}</div>
        @endif
    </section>

    <section class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5"><h2 class="text-lg font-bold text-slate-950">Ajouter un fournisseur</h2><p class="mt-1 text-sm text-slate-500">Enregistrez ses coordonnées professionnelles.</p></div>
        <form method="POST" action="{{ route('inventory.suppliers.store') }}" class="grid gap-3" data-modal-title="Ajouter un fournisseur" data-modal-trigger="Nouveau fournisseur" data-modal-key="supplier-create" data-modal-reopen="{{ old('_modal_form') === 'supplier-create' ? 'true' : 'false' }}">
            @csrf
            <input type="hidden" name="_modal_form" value="supplier-create">
            <label class="grid gap-1.5 text-sm font-medium text-slate-700">Nom du fournisseur<input name="name" required value="{{ old('name') }}" placeholder="Ex. Grossiste Dakar" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
            <label class="grid gap-1.5 text-sm font-medium text-slate-700">Personne à contacter<input name="contact_name" value="{{ old('contact_name') }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
            <label class="grid gap-1.5 text-sm font-medium text-slate-700">Téléphone<input name="phone" value="{{ old('phone') }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
            <label class="grid gap-1.5 text-sm font-medium text-slate-700">E-mail<input name="email" type="email" value="{{ old('email') }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
            <label class="grid gap-1.5 text-sm font-medium text-slate-700">Adresse<input name="address" value="{{ old('address') }}" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100"></label>
            <label class="grid gap-1.5 text-sm font-medium text-slate-700">Notes<textarea name="notes" rows="3" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-100">{{ old('notes') }}</textarea></label>
            <button class="rounded-xl bg-cyan-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-cyan-800">Enregistrer le fournisseur</button>
        </form>
    </section>
</div>
