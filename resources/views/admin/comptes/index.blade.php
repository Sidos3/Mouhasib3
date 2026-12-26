@extends('layouts.compta')
@section('title', __("Plan comptable"))
@section('content')
    <div class="titre"><h1>{{ __("Plan comptable") }}</h1></div>
    <form class="bloc" method="POST" action="{{ route('comptes.store') }}">
        <h2>{{ __("Ajouter un compte") }}</h2>
        <div class="champs">
            @include('admin.comptes._champs')
            <div><button class="btn">{{ __("Ajouter") }}</button></div>
        </div>
    </form>
    <div class="tableau">
        <table>
            <thead><tr><th>{{ __("Numéro") }}</th><th>{{ __("Nom") }}</th><th>{{ __("Classe") }}</th><th>{{ __("Type") }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($comptes as $c)
                <tr>
                    <td>{{ $c->numero_compte }}</td><td>{{ $c->nom }}</td>
                    <td>{{ $c->classe }} – {{ __(\App\Models\Compte::CLASSES[$c->classe]) }}</td><td>{{ __($c->type) }}</td>
                    <td><div class="actions" style="justify-content: flex-end">
                        <a class="btn clair petit" href="{{ route('comptes.edit', $c) }}">{{ __("Modifier") }}</a>
                        @if (! $c->entries_count)
                            <form method="POST" action="{{ route('comptes.destroy', $c) }}" onsubmit="return confirm(@js(__('Supprimer ce compte ?')))">
                                @csrf @method('DELETE')
                                <button class="btn danger petit">{{ __("Supprimer") }}</button>
                            </form>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="5" class="vide">{{ __("Aucun compte. Ajoutez le premier ci-dessus.") }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
