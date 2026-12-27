<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mouhasib · {{ __("La comptabilité simple pour votre activité") }}</title>
    <meta name="description" content="{{ __("Suivez vos ventes, vos dépenses et vos bénéfices en arabe et en français, même sans être comptable.") }}">
    <link rel="icon" href="{{ asset('images/logo.jpeg') }}">
    <link rel="stylesheet" href="{{ asset('css/compta.css') }}">
    <link rel="stylesheet" href="{{ asset('css/accueil.css') }}">
</head>
<body class="accueil">
    <header class="entete">
        <div class="entete-ligne">
            <img src="{{ asset('images/logo.jpeg') }}" alt="">
            <a class="marque" href="{{ route('accueil') }}">Mouhasib</a>
            <nav class="liens">
                <a href="#activites">{{ __("Activités") }}</a>
                <a href="#programme">{{ __("Le programme") }}</a>
                <a href="#etapes">{{ __("Comment ça marche ?") }}</a>
            </nav>
            <div class="droite">
                <x-langue />
                <a class="btn clair petit" href="{{ route('login') }}">{{ __("Se connecter") }}</a>
            </div>
        </div>
    </header>

    <section class="intro">
        <div class="intro-ligne">
            <div>
                <h1>{{ __("La comptabilité simple pour votre activité") }}</h1>
                <p>{{ __("Suivez vos ventes, vos dépenses et vos bénéfices en arabe et en français, même sans être comptable.") }}</p>
                <div class="actions">
                    <a class="btn grand" href="#activites">{{ __("Choisir mon activité") }}</a>
                    <a class="btn grand clair" href="#programme">{{ __("Découvrir le programme") }}</a>
                </div>
            </div>
            <div class="apercu">
                <x-cercle :titre="__('Exemple : dépenses du mois')" argent legende="MRU" :parts="[
                    ['label' => __('Achats'), 'valeur' => 4200000],
                    ['label' => __('Salaires'), 'valeur' => 2100000],
                    ['label' => __('Loyer'), 'valeur' => 1200000],
                    ['label' => __('Électricité'), 'valeur' => 500000],
                ]" />
            </div>
        </div>
    </section>

    <main>
        <section id="activites">
            <div class="centre-titre">
                <h2>{{ __("Quelle est votre activité ?") }}</h2>
                <p>{{ __("Choisissez votre activité, puis créez votre compte.") }}</p>
            </div>
            @if (session('error'))<div class="alerte erreur" role="alert">{{ session('error') }}</div>@endif
            <div class="tuiles">
                @foreach (\App\Support\Activites::LISTE as $cle => [$nom, $description, $icone, $couleur])
                    <a class="tuile" href="{{ route('register', ['activite' => $cle]) }}">
                        <span class="rond c-{{ $couleur }}"><x-icone :nom="$icone" /></span>
                        <strong>{{ __($nom) }}</strong>
                        <small>{{ __($description) }}</small>
                    </a>
                @endforeach
            </div>
        </section>

        <section id="programme">
            <div class="centre-titre"><h2>{{ __("Ce que fait le programme") }}</h2></div>
            <div class="atouts">
                @foreach ([
                    ['graphe', 1, "Vos bénéfices d'un coup d'œil", 'Des graphiques clairs : ventes, dépenses, bénéfice et trésorerie.'],
                    ['livre', 3, 'Une comptabilité complète', 'Journal, grand livre, balance et compte de résultat, calculés automatiquement.'],
                    ['gens', 5, 'Trouvez un comptable', 'Invitez le vôtre, ou choisissez parmi ceux qui cherchent du travail.'],
                    ['immeuble', 1, 'Plusieurs entreprises', 'Gérez-les avec un seul compte. Les données de chacune restent séparées.'],
                    ['caisse', 2, 'Vente rapide', 'Vendez en quelques touches ou avec un code-barres, et imprimez le reçu.'],
                    ['boite', 3, 'Stock et péremption', 'Soyez prévenu quand un article se termine ou va périmer.'],
                    ['gens', 4, 'Carnet de dettes', 'Qui vous doit, combien et depuis quand, avec rappel par WhatsApp.'],
                    ['camion', 5, 'Commander aux fournisseurs', 'Commandez en ligne ; à la réception, le stock et les comptes se mettent à jour.'],
                    ['langue', 2, 'Arabe et français', "Changez de langue quand vous voulez, sur toutes les pages."],
                    ['camion', 4, 'Un espace fournisseur', 'Produits, prix, quantités et valeur du stock.'],
                ] as [$icone, $couleur, $titre, $texte])
                    <div class="atout">
                        <span class="rond c-{{ $couleur }}"><x-icone :nom="$icone" /></span>
                        <div><strong>{{ __($titre) }}</strong><p>{{ __($texte) }}</p></div>
                    </div>
                @endforeach
            </div>
            <div class="bientot">
                <strong>{{ __("Bientôt") }}</strong>
                <ul>
                    @foreach (['livre' => 'Factures', 'plus' => 'Saisie par la voix et la photo'] as $icone => $nom)
                        <li><x-icone :nom="$icone" /> {{ __($nom) }}</li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section id="etapes">
            <div class="centre-titre"><h2>{{ __("Comment ça marche ?") }}</h2></div>
            <ol class="etapes">
                <li><strong>{{ __("Choisissez votre activité") }}</strong><p>{{ __("Commerce, restaurant, pharmacie, services…") }}</p></li>
                <li><strong>{{ __("Créez votre compte") }}</strong><p>{{ __("Puis confirmez votre adresse e-mail.") }}</p></li>
                <li><strong>{{ __("Ajoutez votre entreprise") }}</strong><p>{{ __("Avec ou sans comptable, et commencez.") }}</p></li>
            </ol>
            <p class="centre-titre"><a class="btn grand" href="#activites">{{ __("Choisir mon activité") }}</a></p>
        </section>
    </main>
    <footer class="pied">Mouhasib · {{ now()->year }}</footer>
    <script src="{{ asset('js/graphes.js') }}" defer></script>
</body>
</html>
