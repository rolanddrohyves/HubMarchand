<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assistant IA du marchand - HubMarchand</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
@include('partials.module-navbar')
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <header class="mb-7 flex flex-wrap items-center justify-between gap-5">
        <div class="flex items-center gap-4">
            <div class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-indigo-600 via-violet-600 to-sky-500 text-white shadow-lg shadow-indigo-200">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19 14 .9 2.1L22 17l-2.1.9L19 20l-.9-2.1L16 17l2.1-.9L19 14ZM5 15l.7 1.3L7 17l-1.3.7L5 19l-.7-1.3L3 17l1.3-.7L5 15Z" />
                </svg>
            </div>
            <div>
                <a href="{{ route('accueil') }}" class="text-sm font-medium text-cyan-700 hover:text-cyan-900">← Retour à l’accueil</a>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Assistant IA du marchand</h1>
                <p class="mt-1 text-sm text-slate-600">Des conseils pratiques pour gérer votre boutique au quotidien.</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <div class="hidden rounded-xl border border-emerald-200 bg-white px-4 py-2 sm:block">
                <p class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    Conseils automatiques actifs
                </p>
                <p class="mt-0.5 text-xs text-slate-500">Sans appel à une IA externe</p>
            </div>
            <a href="{{ route('logout') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Déconnexion</a>
        </div>
    </header>

    @if (session('status'))
        <div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
    @endif

    @php($generatedContent = session('generated_content'))
    @if ($generatedContent)
        <section class="mb-6 rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm sm:p-6" aria-label="Description de produit générée">
            <div class="flex items-start gap-3">
                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-700">Proposition de l’assistant</p>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-bold text-slate-950">{{ $generatedContent['name'] }}</h2>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $generatedContent['category'] }}</span>
                    </div>
                    <p class="mt-3 text-sm leading-6 text-slate-700">{{ $generatedContent['description'] }}</p>
                    @if (! empty($generatedContent['variants']))
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($generatedContent['variants'] as $variant)
                                <span class="rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs text-slate-600">{{ $variant }}</span>
                            @endforeach
                        </div>
                    @endif
                    <div class="mt-4 rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Texte pour les moteurs de recherche</p>
                        <p class="mt-1 text-sm leading-6 text-slate-700">{{ $generatedContent['seo'] }}</p>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @php($socialPost = session('social_post'))
    @if ($socialPost)
        <section class="mb-6 rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm sm:p-6" aria-label="Publication préparée">
            <p class="text-xs font-bold uppercase tracking-wider text-indigo-700">Publication prête · {{ $socialPost['channel'] }}</p>
            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $socialPost['text'] }}</p>
        </section>
    @endif

    @if (session('abandoned_message'))
        <section class="mb-6 rounded-2xl border border-blue-100 bg-white p-5 shadow-sm sm:p-6" aria-label="Message de relance préparé">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Message de relance prêt à copier</p>
            <p class="mt-2 text-sm leading-6 text-slate-700">{{ session('abandoned_message') }}</p>
        </section>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.55fr)_minmax(19rem,0.85fr)]">
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm" aria-label="Conversation avec l’assistant">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-50 text-indigo-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.36-6.36-1.42 1.42M7.06 16.94l-1.42 1.42m12.72 0-1.42-1.42M7.06 7.06 5.64 5.64M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="font-bold text-slate-950">Assistant HubMarchand</h2>
                        <p class="text-xs text-slate-500">À votre écoute pour votre boutique</p>
                    </div>
                </div>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Prêt</span>
            </div>

            <div class="space-y-5 bg-slate-50/70 p-5 sm:p-6" aria-live="polite">
                <div class="flex items-start gap-3">
                    <div class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-indigo-600 text-xs font-bold text-white">IA</div>
                    <div class="max-w-2xl rounded-2xl rounded-tl-md border border-slate-200 bg-white px-4 py-3 shadow-sm">
                        <p class="text-sm font-semibold text-slate-900">Bonjour {{ $store->name }} !</p>
                        <p class="mt-1 text-sm leading-6 text-slate-600">Je peux vous aider à vérifier vos produits disponibles, repérer les stocks à surveiller et préparer des contenus pour vos clients. Si je ne sais pas répondre, je transmets votre question à l’équipe HubMarchand.</p>
                    </div>
                </div>

                @if (session('faq_question'))
                    <div class="flex justify-end">
                        <p class="max-w-xl rounded-2xl rounded-tr-md bg-indigo-600 px-4 py-3 text-sm leading-6 text-white shadow-sm">{{ session('faq_question') }}</p>
                    </div>
                @endif

                @if (session('faq_response'))
                    <div class="flex items-start gap-3">
                        <div class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-indigo-600 text-xs font-bold text-white">IA</div>
                        <p class="max-w-2xl rounded-2xl rounded-tl-md border border-slate-200 bg-white px-4 py-3 text-sm leading-6 text-slate-700 shadow-sm">{{ session('faq_response') }}</p>
                    </div>
                @endif
            </div>

            <div class="border-t border-slate-100 p-5 sm:p-6">
                <form method="POST" action="{{ route('copilot.faq') }}" id="assistant-question-form">
                    @csrf
                    <label for="assistant-question" class="sr-only">Votre question</label>
                    <div class="flex items-end gap-3 rounded-2xl border border-slate-300 bg-white p-2 shadow-sm transition focus-within:border-indigo-400 focus-within:ring-4 focus-within:ring-indigo-100">
                        <textarea id="assistant-question" name="question" required maxlength="500" rows="2" placeholder="Posez une question sur votre boutique…" class="min-h-12 min-w-0 flex-1 resize-none border-0 bg-transparent px-3 py-2 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:ring-0">{{ old('question') }}</textarea>
                        <button type="submit" class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                            <span>Envoyer</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </form>
                <div class="mt-4">
                    <p class="mb-2 text-xs font-semibold text-slate-500">Suggestions</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-assistant-prompt="Quels produits sont disponibles ?" class="rounded-full border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">Produits disponibles</button>
                        <button type="button" data-assistant-prompt="Quels produits ont du stock ?" class="rounded-full border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">Vérifier mon stock</button>
                        <button type="button" data-assistant-prompt="Quelles sont les options de livraison ?" class="rounded-full border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">Parler de livraison</button>
                    </div>
                </div>
                <p class="mt-4 text-center text-xs text-slate-400">Les questions courantes reçoivent une réponse automatique. Les autres sont transmises à l’équipe HubMarchand pour une réponse ultérieure.</p>
            </div>
        </section>

        <aside class="space-y-6">
            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Conseils automatiques</p>
                        <h2 class="mt-1 text-lg font-bold text-slate-950">Produits à surveiller</h2>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $recommendations->count() }}</span>
                </div>
                <p class="mt-1 text-sm leading-5 text-slate-500">D’après les ventes récentes et les niveaux de stock.</p>
                <div class="mt-4 space-y-3">
                    @forelse ($recommendations as $recommendation)
                        <article class="rounded-2xl border {{ $recommendation['dead'] ? 'border-amber-200 bg-amber-50/70' : 'border-rose-200 bg-rose-50/70' }} p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="truncate text-sm font-semibold text-slate-900">{{ $recommendation['product']->name }}</h3>
                                    @if ($recommendation['dead'])
                                        <p class="mt-1 text-xs leading-5 text-amber-800">Pas de vente récente. Essayez une offre ou une mise en avant.</p>
                                    @else
                                        <p class="mt-1 text-xs leading-5 text-rose-800">Stock bas : environ {{ $recommendation['days_left'] }} jour(s) restant(s). Réapprovisionnement conseillé : {{ $recommendation['recommended_quantity'] }} unité(s){{ $recommendation['supplier'] ? ' chez '.$recommendation['supplier'] : '' }}.</p>
                                    @endif
                                </div>
                                <span class="shrink-0 rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $recommendation['product']->availableStock() }} en stock</span>
                            </div>
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center">
                            <p class="text-sm font-medium text-slate-700">Tout va bien pour le moment.</p>
                            <p class="mt-1 text-xs text-slate-500">Aucun produit ne nécessite votre attention.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Suivi des commandes</p>
                        <h2 class="mt-1 text-lg font-bold text-slate-950">À relancer</h2>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $abandonedOrders->count() }}</span>
                </div>
                <p class="mt-1 text-sm leading-5 text-slate-500">Commandes en ligne en attente depuis au moins 24 heures.</p>
                <div class="mt-4 space-y-3">
                    @forelse ($abandonedOrders as $order)
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $order->customer_name ?: 'Client sans nom' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $order->reference }} · {{ number_format($order->total_amount, 0, ',', ' ') }} F CFA</p>
                                </div>
                                <form method="POST" action="{{ route('copilot.abandoned-message', $order) }}">
                                    @csrf
                                    <button class="shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Préparer un message</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-5 text-center text-sm text-slate-500">Aucune commande à relancer.</p>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>

    <section class="mt-8">
        <div class="mb-4">
            <p class="text-xs font-bold uppercase tracking-wider text-indigo-700">Outils rapides</p>
            <h2 class="mt-1 text-xl font-bold text-slate-950">Gagner du temps sur vos contenus</h2>
        </div>
        <div class="grid gap-5 lg:grid-cols-2">
            <form method="POST" action="{{ route('copilot.content') }}" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @csrf
                <div class="flex items-start gap-3">
                    <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A1.5 1.5 0 0 1 5.5 4H20v14H5.5A1.5 1.5 0 0 0 4 19.5v-14ZM4 19.5A1.5 1.5 0 0 1 5.5 18H20M8 8h8M8 11h6" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-950">Description de produit</h3>
                        <p class="mt-1 text-sm leading-5 text-slate-500">Préparez un texte de présentation à partir de votre catalogue.</p>
                    </div>
                </div>
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Produit
                        <select name="product_id" required class="rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm font-normal text-slate-900">
                            <option value="">Choisir un produit</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Ton souhaité
                        <select name="tone" class="rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm font-normal text-slate-900">
                            <option value="vendeur">Vendeur</option>
                            <option value="professionnel">Professionnel</option>
                            <option value="luxueux">Élégant</option>
                            <option value="decontracte">Décontracté</option>
                        </select>
                    </label>
                    <button class="sm:col-span-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">Préparer la description</button>
                </div>
            </form>

            <form method="POST" action="{{ route('copilot.social') }}" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @csrf
                <div class="flex items-start gap-3">
                    <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h6m-8 8 2.5-3H18a3 3 0 0 0 3-3V6a3 3 0 0 0-3-3H6a3 3 0 0 0-3 3v8a3 3 0 0 0 3 3h.5L5 20Z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-950">Publication pour les réseaux sociaux</h3>
                        <p class="mt-1 text-sm leading-5 text-slate-500">Préparez un texte prêt à adapter et partager.</p>
                    </div>
                </div>
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Produit
                        <select name="product_id" required class="rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm font-normal text-slate-900">
                            <option value="">Choisir un produit</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1.5 text-xs font-semibold text-slate-600">Réseau social
                        <select name="channel" class="rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm font-normal text-slate-900">
                            <option value="instagram">Instagram</option>
                            <option value="facebook">Facebook</option>
                            <option value="whatsapp">WhatsApp</option>
                        </select>
                    </label>
                    <button class="sm:col-span-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">Préparer la publication</button>
                </div>
            </form>
        </div>
    </section>
</main>
<script>
    const assistantQuestion = document.getElementById('assistant-question');

    document.querySelectorAll('[data-assistant-prompt]').forEach((prompt) => {
        prompt.addEventListener('click', () => {
            assistantQuestion.value = prompt.dataset.assistantPrompt;
            assistantQuestion.focus();
        });
    });
</script>
</body>
</html>
