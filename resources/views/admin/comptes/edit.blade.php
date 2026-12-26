@extends('layouts.compta')
@section('title', __("Modifier le compte"))
@section('content')
    <div class="titre"><h1>{{ __("Modifier le compte") }}</h1></div>
    <form class="bloc" method="POST" action="{{ route('comptes.update', $compte) }}">
        @method('PUT')
        <div class="champs">@include('admin.comptes._champs')</div>
        <div class="actions" style="margin-top: 16px">
            <button class="btn">{{ __("Enregistrer") }}</button>
            <a class="btn clair" href="{{ route('comptes.index') }}">{{ __("Annuler") }}</a>
        </div>
    </form>
@endsection
