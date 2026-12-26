@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/login.css') }}">
<div class="container h-100">
    <div class="d-flex justify-content-center h-100">
        <div class="user_card">
            <div class="d-flex justify-content-center">
                <div class="brand_logo_container">
                    <img src="{{ asset('images/logo.jpeg') }}" class="brand_logo" alt="Logo">
                </div>
            </div>
            <div class="d-flex justify-content-center form_container">
                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        </div>
                        <input id="email" type="email" name="email" class="form-control input_user @error('email') is-invalid @enderror" value="{{ $email ?? old('email') }}" required autocomplete="email" placeholder="{{ __("Adresse e-mail") }}">
                        @error('email')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        </div>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password" placeholder="{{ __("Nouveau mot de passe") }}">
                        @error('password')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        </div>
                        <input id="password-confirm" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password" placeholder="{{ __("Confirmer le mot de passe") }}">
                    </div>

                    <div class="d-flex justify-content-center mt-3 forget_container">
                        <button type="submit" class="btn forget_btn">{{ __("Enregistrer") }}</button>
                    </div>
                </form>
            </div>
            <div class="mt-4">
                <div class="d-flex flex-wrap justify-content-center links">
                    <a href="{{ route('login') }}">{{ __("Se connecter") }}</a>
                </div>
                <div class="d-flex flex-wrap justify-content-center links">
                    <span>{{ __("Vous n'avez pas de compte ?") }}</span> <a href="{{ route('register') }}" class="mx-2">{{ __("Créer un compte") }}</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
