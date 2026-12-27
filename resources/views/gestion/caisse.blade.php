@extends('layouts.compta')
@section('title', __("Point de vente"))
@section('content')
    @if ($articles->isEmpty())
        <div class="bloc vide">
            <p>{{ __("Ajoutez d'abord vos articles pour pouvoir vendre.") }}</p>
            @if (auth()->user()->role !== 'vendeur')<a class="btn" href="{{ route('articles.create') }}">{{ __("Ajouter un article") }}</a>@endif
        </div>
    @else
        <div class="alerte attente" id="hors-ligne" role="status" hidden></div>
        <div class="alerte erreur" id="erreur" role="alert" hidden></div>
        <div class="caisse" id="caisse">
            <section>
                <input type="search" id="recherche" autofocus autocomplete="off" placeholder="{{ __("Chercher un article ou scanner un code-barres") }}" aria-label="{{ __("Chercher un article ou scanner un code-barres") }}">
                <div class="puces" id="categories"></div>
                <div class="grille-articles" id="articles"></div>
            </section>
            <form class="bloc panier" method="POST" action="{{ route('caisse.vendre') }}" id="vente">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <h2>{{ __("Panier") }}</h2>
                <div id="lignes"></div>
                <div class="total"><span>{{ __("Total") }}</span><strong id="total" dir="ltr">0,00</strong></div>
                <div class="champs">
                    <div><label for="method">{{ __("Paiement") }}</label><select id="method" name="method">
                        @foreach (\App\Models\Operation::MOYENS as $cle => $nom)<option value="{{ $cle }}">{{ __($nom) }}</option>@endforeach
                    </select></div>
                    <div><label for="recu">{{ __("Argent reçu") }}</label><input type="number" id="recu" name="recu" min="0" step="0.01" placeholder="{{ __("Montant exact") }}"></div>
                </div>
                <p class="etat-paiement" id="etat" role="status"></p>
                <details id="client">
                    <summary>{{ __("Client (obligatoire pour une dette)") }}</summary>
                    <label for="contact_id">{{ __("Client") }}</label>
                    <select id="contact_id" name="contact_id">
                        <option value="">—</option>
                        @foreach ($clients as $c)<option value="{{ $c->id }}">{{ $c->name }}{{ $c->phone ? ' · '.$c->phone : '' }}</option>@endforeach
                    </select>
                    <div class="champs">
                        <div><label for="client_nom">{{ __("Ou nouveau client") }}</label><input id="client_nom" name="client_nom" maxlength="255"></div>
                        <div><label for="client_tel">{{ __("Téléphone") }}</label><input id="client_tel" name="client_tel" maxlength="20" inputmode="tel"></div>
                    </div>
                </details>
                <button class="btn valider" id="valider" disabled>{{ __("Valider la vente") }}</button>
            </form>
        </div>
        <script>
            window.caisse = @js(['articles' => $articles, 'file' => 'ventes-'.$currentCompany->id.'-'.auth()->id(),
                'urls' => ['vendre' => route('caisse.vendre'), 'caisse' => route('caisse.index'), 'sw' => asset('sw.js')], 'textes' => [
                'tout' => __('Tous'), 'vide' => __('Le panier est vide.'), 'rendre' => __('À rendre'), 'dette' => __('Dette du client'),
                'epuise' => __('Épuisé'), 'reste' => __('Reste'), 'retirer' => __('Retirer'), 'quantite' => __('Quantité'), 'aucun' => __('Aucun article trouvé.'),
                'attente' => __('Ventes en attente d\'envoi'), 'auto' => __('Elles partiront seules au retour d\'Internet.'), 'gardee' => __('Vente gardée sur cet appareil'),
                'reconnecter' => __('Reconnectez-vous pour envoyer les ventes.'), 'choisir' => __('Pour une vente ou un achat à crédit, choisissez la personne.'), 'plein' => __('La mémoire de cet appareil est pleine : la vente n\'est pas enregistrée.'),
            ]]);
        </script>
        <script src="{{ asset('js/caisse.js') }}" defer></script>
    @endif
@endsection
