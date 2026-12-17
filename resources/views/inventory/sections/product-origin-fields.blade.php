@php($originFormIsReopened = old('_form') === $formKey)
@php($selectedSupplierId = $originFormIsReopened ? old('supplier_id') : null)

<fieldset class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2 {{ $fieldSpan ?? '' }}">
    <legend class="px-1 text-sm font-bold text-slate-800">Provenance et fournisseur</legend>
    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Provenance de l’article
        <input name="provenance" required value="{{ $originFormIsReopened ? old('provenance') : '' }}" placeholder="Ex. Marché Sandaga, Dakar" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal">
    </label>
    <label class="grid gap-1.5 text-sm font-medium text-slate-700">Fournisseur déjà enregistré
        <select name="supplier_id" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal">
            <option value="">Choisir un fournisseur existant</option>
            @foreach ($productSuppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((string) $selectedSupplierId === (string) $supplier->id)>{{ $supplier->name }}{{ $supplier->contact_name ? ' · '.$supplier->contact_name : '' }}</option>
            @endforeach
        </select>
        <span class="text-xs font-normal text-slate-500">Ou créez sa fiche ci-dessous.</span>
    </label>
    <div class="grid gap-3 sm:col-span-2 sm:grid-cols-2">
        <label class="grid gap-1.5 text-sm font-medium text-slate-700">Nom du nouveau fournisseur / de la personne
            <input name="supplier_name" value="{{ $originFormIsReopened ? old('supplier_name') : '' }}" placeholder="Obligatoire si aucun fournisseur existant n’est sélectionné" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal">
        </label>
        <label class="grid gap-1.5 text-sm font-medium text-slate-700">Personne à contacter
            <input name="supplier_contact_name" value="{{ $originFormIsReopened ? old('supplier_contact_name') : '' }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal">
        </label>
        <label class="grid gap-1.5 text-sm font-medium text-slate-700">Téléphone
            <input name="supplier_phone" value="{{ $originFormIsReopened ? old('supplier_phone') : '' }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal">
        </label>
        <label class="grid gap-1.5 text-sm font-medium text-slate-700">E-mail
            <input name="supplier_email" type="email" value="{{ $originFormIsReopened ? old('supplier_email') : '' }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal">
        </label>
        <label class="grid gap-1.5 text-sm font-medium text-slate-700 sm:col-span-2">Adresse
            <input name="supplier_address" value="{{ $originFormIsReopened ? old('supplier_address') : '' }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal">
        </label>
    </div>
</fieldset>
