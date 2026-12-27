<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Mouhasib</title>
    <link rel="icon" href="{{ asset('images/logo.jpeg') }}">
    <link rel="stylesheet" href="{{ asset('css/compta.css') }}">
</head>
<body>
    <header class="entete">
        <div class="entete-ligne">
            <img src="{{ asset('images/logo.jpeg') }}" alt="">
            <a class="marque" href="{{ route('home') }}">Mouhasib</a>
            @if (isset($currentCompany) && in_array(auth()->user()->role, ['admin', 'comptable', 'vendeur']))
                @if ($accessibleCompanies->count() > 1)
                    <form id="choix-entreprise" method="POST">
                        @csrf
                        <select aria-label="{{ __("Entreprise active") }}" onchange="this.form.action = this.value; this.form.submit()">
                            @foreach ($accessibleCompanies as $c)
                                <option value="{{ route('companies.switch', $c->id) }}" @selected($c->id === $currentCompany->id)>{{ $c->company_name }}</option>
                            @endforeach
                        </select>
                    </form>
                @else
                    <span>{{ $currentCompany->company_name }}</span>
                @endif
            @endif
            <div class="droite">
                <x-langue />
                <span>{{ auth()->user()->username }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="btn clair petit">{{ __("Déconnexion") }}</button>
                </form>
            </div>
        </div>
        @if (isset($currentCompany) && (auth()->user()->role === 'vendeur' || in_array(auth()->user()->role, ['admin', 'comptable']) && request()->routeIs('espace', 'caisse.*', 'articles.*', 'operations.*', 'achats.*', 'depenses.*', 'commandes.*', 'contacts.*', 'cloture.*', 'vendeurs.*')))
            <div class="menu">
                <nav aria-label="{{ __("Gestion") }}">
                    @foreach (array_filter([
                        'espace' => ['Accueil', ['espace'], 'comptable'],
                        'caisse.index' => ['Point de vente', ['caisse.*'], 'vendeur'],
                        'articles.index' => ['Articles et stock', ['articles.*'], 'comptable'],
                        'operations.index' => ['Achats et dépenses', ['operations.*', 'achats.*', 'depenses.*'], 'comptable'],
                        'commandes.index' => ['Commander', ['commandes.*'], 'comptable'],
                        'contacts.index' => ['Clients et dettes', ['contacts.*'], 'vendeur'],
                        'cloture.index' => ['Clôture de caisse', ['cloture.*'], 'comptable'],
                        'vendeurs.index' => ['Vendeurs', ['vendeurs.*'], 'admin'],
                    ], fn ($m) => auth()->user()->role === 'admin' || $m[2] === 'vendeur' || $m[2] === auth()->user()->role) as $route => [$texte, $motifs])
                        <a href="{{ route($route) }}" @class(['actif' => request()->routeIs(...$motifs)])>{{ __($texte) }}</a>
                    @endforeach
                    @if (auth()->user()->role !== 'vendeur')
                        <a href="{{ route(auth()->user()->role === 'admin' ? 'admin.dashboard' : 'comptable.dashboard') }}">{{ __("Comptabilité") }}</a>
                    @endif
                </nav>
            </div>
        @elseif (isset($currentCompany) && in_array(auth()->user()->role, ['admin', 'comptable']))
            <div class="menu">
                <nav aria-label="{{ __("Comptabilité") }}">
                    @foreach ([
                        'espace' => ['Accueil', 'espace'],
                        auth()->user()->role === 'admin' ? 'admin.dashboard' : 'comptable.dashboard' => ['Tableau de bord', '*.dashboard'],
                        'journals.index' => ['Journal', 'journals.*'],
                        'grand-livre.index' => ['Grand livre', 'grand-livre.*'],
                        'balance.index' => ['Balance', 'balance.*'],
                        'compte-resultat.index' => ['Compte de résultat', 'compte-resultat.*'],
                        'comptes.index' => ['Plan comptable', 'comptes.*'],
                    ] as $route => [$texte, $motif])
                        <a href="{{ route($route) }}" @class(['actif' => request()->routeIs($motif)])>{{ __($texte) }}</a>
                    @endforeach
                    @if (auth()->user()->role === 'admin')
                        @php($n = $currentCompany->comptable_user_id ? 0 : $currentCompany->workRequests()->where('status', 'pending')->where('sender', 'comptable')->count())
                        <a href="{{ route('company.comptable') }}" @class(['actif' => request()->routeIs('company.comptable')])>{{ __("Comptable") }} @if ($n)<span class="compteur">{{ $n }}</span>@endif</a>
                    @else
                        @php($n = auth()->user()->offresEnAttente())
                        <a href="{{ route('travail.index') }}">{{ __("Trouver du travail") }} @if ($n)<span class="compteur">{{ $n }}</span>@endif</a>
                    @endif
                </nav>
            </div>
        @elseif (auth()->user()->role === 'comptable')
            <div class="menu">
                <nav aria-label="{{ __("Travail") }}">
                    @if (auth()->user()->managedCompanies()->exists())
                        <a href="{{ route('comptable.dashboard') }}">{{ __("Mes entreprises") }}</a>
                    @endif
                    <a class="actif" href="{{ route('travail.index') }}">{{ __("Trouver du travail") }}</a>
                </nav>
            </div>
        @elseif (auth()->user()->role === 'fournisseur')
            <div class="menu">
                <nav aria-label="{{ __("Espace fournisseur") }}">
                    <a href="{{ route('supplier.dashboard') }}" @class(['actif' => request()->routeIs('supplier.dashboard')])>{{ __("Mes produits") }}</a>
                    @php($n = \App\Models\Commande::where('fournisseur_user_id', auth()->id())->where('status', 'pending')->count())
                    <a href="{{ route('supplier.commandes') }}" @class(['actif' => request()->routeIs('supplier.commandes')])>{{ __("Commandes") }} @if ($n)<span class="compteur">{{ $n }}</span>@endif</a>
                    <a href="{{ route('products.create') }}" @class(['actif' => request()->routeIs('products.create')])>{{ __("Ajouter un produit") }}</a>
                </nav>
            </div>
        @endif
    </header>
    <main>
        @if (session('success'))<div class="alerte ok" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alerte erreur" role="alert">{{ session('error') }}</div>@endif
        @if ($errors->any())
            <div class="alerte erreur" role="alert"><ul>
                @foreach (array_unique($errors->all()) as $e)<li>{{ $e }}</li>@endforeach
            </ul></div>
        @endif
        @yield('content')
    </main>
    <script src="{{ asset('js/graphes.js') }}" defer></script>
</body>
</html>
