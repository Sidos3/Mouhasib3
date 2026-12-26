@props(['du', 'au'])
<form class="filtres" method="GET">
    <div><label for="du">{{ __("Du") }}</label><input type="date" id="du" name="du" value="{{ $du }}"></div>
    <div><label for="au">{{ __("Au") }}</label><input type="date" id="au" name="au" value="{{ $au }}"></div>
    <button class="btn">{{ __("Afficher") }}</button>
    <button type="button" class="btn clair" onclick="window.print()">{{ __("Imprimer / PDF") }}</button>
</form>
