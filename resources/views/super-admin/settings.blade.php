<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres système · HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body style="{{ $brandStyles }}" class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @include('super-admin.partials.nav')
    <main class="super-admin-main mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-cyan-700">Identité de la plateforme</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Paramètres système</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Personnalisez le nom, l’identité visuelle et les coordonnées de HubMarchand.</p>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('super-admin.settings.update') }}" enctype="multipart/form-data" class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            @csrf
            @method('PUT')

            <section class="space-y-5 p-5 sm:p-7" aria-labelledby="identity-heading">
                <div>
                    <h2 id="identity-heading" class="text-lg font-bold text-slate-950">Identité</h2>
                    <p class="mt-1 text-sm text-slate-500">Nom affiché et logo de la plateforme.</p>
                </div>
                <label class="grid gap-1.5 text-sm font-semibold text-slate-700">Nom du système
                    <input name="name" required value="{{ old('name', $settings->name) }}" class="w-full rounded-xl border border-slate-300 px-3 py-3 font-normal text-slate-900 focus:border-cyan-600 focus:outline-none focus:ring-2 focus:ring-cyan-100">
                </label>
                <div class="grid gap-4 sm:grid-cols-[auto_1fr] sm:items-end">
                    @if ($settings->logo_path)
                        <div class="flex h-20 w-20 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 p-2">
                            <img src="{{ asset('storage/'.$settings->logo_path) }}" class="max-h-full max-w-full object-contain" alt="Logo actuel de la plateforme">
                        </div>
                    @endif
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700">Logo du système
                        <input name="logo" type="file" accept=".jpg,.jpeg,.png,.webp,.svg" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700">
                        <span class="text-xs font-normal text-slate-500">PNG, JPG, WEBP ou SVG · 2 Mo maximum</span>
                    </label>
                </div>
            </section>

            <section class="space-y-5 border-t border-slate-200 bg-slate-50/70 p-5 sm:p-7" aria-labelledby="branding-heading">
                <div>
                    <h2 id="branding-heading" class="text-lg font-bold text-slate-950">Couleurs de marque</h2>
                    <p class="mt-1 text-sm text-slate-500">Choisissez les couleurs principales utilisées dans l’interface.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="grid gap-2 text-sm font-semibold text-slate-700">Couleur principale
                        <input name="primary_color" type="color" value="{{ old('primary_color', $settings->primary_color) }}" class="h-14 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1.5">
                    </label>
                    <label class="grid gap-2 text-sm font-semibold text-slate-700">Couleur secondaire
                        <input name="secondary_color" type="color" value="{{ old('secondary_color', $settings->secondary_color) }}" class="h-14 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1.5">
                    </label>
                    <label class="grid gap-2 text-sm font-semibold text-slate-700">Couleur d’accent
                        <input name="accent_color" type="color" value="{{ old('accent_color', $settings->accent_color) }}" class="h-14 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1.5">
                    </label>
                </div>
            </section>

            <section class="space-y-5 border-t border-slate-200 p-5 sm:p-7" aria-labelledby="support-heading">
                <div>
                    <h2 id="support-heading" class="text-lg font-bold text-slate-950">Coordonnées du support</h2>
                    <p class="mt-1 text-sm text-slate-500">Informations de contact destinées aux marchands.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700">Adresse e-mail
                        <input name="support_email" type="email" value="{{ old('support_email', $settings->support_email) }}" placeholder="support@hubmarchand.com" class="w-full rounded-xl border border-slate-300 px-3 py-3 font-normal text-slate-900">
                    </label>
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700">Téléphone
                        <input name="support_phone" value="{{ old('support_phone', $settings->support_phone) }}" placeholder="+221 77 000 00 00" class="w-full rounded-xl border border-slate-300 px-3 py-3 font-normal text-slate-900">
                    </label>
                </div>
            </section>

            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 bg-white p-5 sm:px-7">
                <label class="flex items-start gap-3 text-sm font-semibold text-slate-800">
                    <input name="maintenance_mode" type="checkbox" value="1" @checked(old('maintenance_mode', $settings->maintenance_mode)) class="mt-0.5 rounded border-slate-300 text-rose-700 focus:ring-rose-600">
                    <span>Activer le mode maintenance<span class="mt-0.5 block text-xs font-normal text-slate-500">Limite temporairement l’accès des marchands à la plateforme.</span></span>
                </label>
                <button type="submit" class="rounded-xl bg-cyan-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700">Enregistrer les paramètres</button>
            </div>
        </form>
    </main>
</body>
</html>
