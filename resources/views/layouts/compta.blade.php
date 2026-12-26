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
            @if (($espace ?? null) === 'entreprise')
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
                @if (($espace ?? null) === 'entreprise' && auth()->user()->is_supplier)
                    <a class="btn clair petit" href="{{ route('supplier.dashboard') }}">{{ __("Espace fournisseur") }}</a>
                @elseif (($espace ?? null) === 'fournisseur')
                    @if (auth()->user()->companyDashboard())
                        <a class="btn clair petit" href="{{ route(auth()->user()->companyDashboard()) }}">{{ __("Espace entreprise") }}</a>
                    @else
                        <a class="btn clair petit" href="{{ route('ServiceAdmin') }}">{{ __("Créer une entreprise") }}</a>
                    @endif
                @endif
                <x-langue />
                <span>{{ auth()->user()->username }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="btn clair petit">{{ __("Déconnexion") }}</button>
                </form>
            </div>
        </div>
        @if (($espace ?? null) === 'entreprise')
            <div class="menu">
                <nav aria-label="{{ __("Comptabilité") }}">
                    @foreach ([
                        auth()->user()->companyDashboard() => ['Tableau de bord', '*.dashboard'],
                        'journals.index' => ['Journal', 'journals.*'],
                        'grand-livre.index' => ['Grand livre', 'grand-livre.*'],
                        'balance.index' => ['Balance', 'balance.*'],
                        'compte-resultat.index' => ['Compte de résultat', 'compte-resultat.*'],
                        'comptes.index' => ['Plan comptable', 'comptes.*'],
                    ] as $route => [$texte, $motif])
                        <a href="{{ route($route) }}" @class(['actif' => request()->routeIs($motif)])>{{ __($texte) }}</a>
                    @endforeach
                </nav>
            </div>
        @elseif (($espace ?? null) === 'fournisseur')
            <div class="menu">
                <nav aria-label="{{ __("Espace fournisseur") }}">
                    <a href="{{ route('supplier.dashboard') }}" @class(['actif' => request()->routeIs('supplier.dashboard')])>{{ __("Mes produits") }}</a>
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
</body>
</html>
