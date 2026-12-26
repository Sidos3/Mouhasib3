@extends('layouts.compta')
@section('title', __("Quelle est votre activité ?"))
@section('content')
    <link rel="stylesheet" href="{{ asset('css/accueil.css') }}">
    <div class="centre-titre"><h2>{{ __("Quelle est votre activité ?") }}</h2></div>
    <div class="tuiles">
        @foreach (\App\Support\Activites::LISTE as $cle => [$nom, $description, $icone, $couleur, $role])
            <form method="POST" action="{{ route('activity.choose') }}"
                @if ($role !== 'user') onsubmit="return confirm(@js(__('Ce choix est définitif et ce compte ne pourra pas créer d\'entreprise. Continuer ?')))" @endif>
                @csrf
                <button class="tuile" name="activity" value="{{ $cle }}">
                    <span class="rond c-{{ $couleur }}"><x-icone :nom="$icone" /></span>
                    <strong>{{ __($nom) }}</strong>
                    <small>{{ __($description) }}</small>
                </button>
            </form>
        @endforeach
    </div>
@endsection
