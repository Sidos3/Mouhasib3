@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/register.css') }}">
    <div class="container h-100">
        <div class="d-flex justify-content-center h-100" style="margin-top: 90px;">
            <div class="user_card">
                <div class="d-flex justify-content-center">
                    <div class="brand_logo_container">
                        <a href="{{ route('accueil') }}"><img src="{{ asset('images/logo.jpeg') }}" class="brand_logo" alt="Logo"></a>
                    </div>
                </div>
                <div class="d-flex justify-content-center form_container">
                    <form method="POST" action="{{ route('register') }}">
                        @csrf
                        <input type="hidden" name="activity" value="{{ $activite }}">
                        <p class="text-center" style="background: #fff; border-radius: 10px; padding: 8px 12px">
                            {{ __("Votre activité") }} : <strong>{{ \App\Support\Activites::nom($activite) }}</strong>
                            · <a href="{{ route('accueil') }}#activites" style="color: #005f5f; text-decoration: underline">{{ __("Changer") }}</a>
                        </p>
                        <div class="input-group mb-3">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                            </div>
                            <input type="text" name="username" class="form-control input_user @error('username') is-invalid @enderror" value="{{ old('username') }}" required placeholder="{{ __("Nom d'utilisateur") }}" autofocus>
                            @error('username')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="input-group mb-3">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            </div>
                            <input type="email" name="email" class="form-control input_user @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="{{ __("Adresse e-mail") }}">
                            @error('email')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="input-group mb-3">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-phone"></i></span>
                            </div>
                            <input type="text" name="phone_number" class="form-control input_user @error('phone_number') is-invalid @enderror" value="{{ old('phone_number') }}" required placeholder="{{ __("Numéro de téléphone") }}">
                            @error('phone_number')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="input-group mb-2">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                            </div>
                            <input type="password" name="password" class="form-control input_pass @error('password') is-invalid @enderror" required placeholder="{{ __("Mot de passe") }}">
                            @error('password')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="input-group mb-2">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                            </div>
                            <input type="password" name="password_confirmation" class="form-control input_pass" required placeholder="{{ __("Confirmer le mot de passe") }}">
                        </div>
                        <div class="d-flex justify-content-center mt-3 register_container">
                            <button type="submit" class="btn register_btn">{{ __("S'inscrire") }}</button>
                        </div>
                    </form>
                </div>
                <div class="mt-4">
                    <div class="d-flex flex-wrap justify-content-center links">
                        <span>{{ __("Vous avez déjà un compte ?") }}</span> <a href="{{ route('login') }}" class="mx-2">{{ __("Se connecter") }}</a>
                    </div>
                    <div class="d-flex flex-wrap justify-content-center links">
                        <a href="{{ route('password.request') }}">{{ __("Mot de passe oublié ?") }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
