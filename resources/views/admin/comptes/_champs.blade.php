@csrf
<div><label for="numero_compte">{{ __("Numéro") }}</label><input id="numero_compte" name="numero_compte" inputmode="numeric" maxlength="20" required value="{{ old('numero_compte', $compte->numero_compte) }}"></div>
<div><label for="nom">{{ __("Nom") }}</label><input id="nom" name="nom" maxlength="255" required value="{{ old('nom', $compte->nom) }}"></div>
<div><label for="classe">{{ __("Classe") }}</label>
    <select id="classe" name="classe" required>
        <option value="">{{ __("Choisir") }}</option>
        @foreach (\App\Models\Compte::CLASSES as $n => $nom)
            <option value="{{ $n }}" @selected(old('classe', $compte->classe) == $n)>{{ $n }} – {{ __($nom) }}</option>
        @endforeach
    </select></div>
<div><label for="type">{{ __("Type") }}</label>
    <select id="type" name="type" required>
        <option value="">{{ __("Choisir") }}</option>
        @foreach (\App\Models\Compte::TYPES as $type)
            <option value="{{ $type }}" @selected(old('type', $compte->type) === $type)>{{ __($type) }}</option>
        @endforeach
    </select></div>
