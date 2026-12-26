<!-- resources/views/auth/register.blade.php -->

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __("Créer une entreprise") }}</title>
    <link rel="icon" href="{{ asset('images/logo.jpeg') }}" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/CreateCompany.css') }}">
</head>
<body>
    <x-langue class="flottant" />
    <div>
        <img src="{{ asset('images/logo.jpeg') }}" alt="">
    </div>
    <div class="container">
        <h1 class="section-title">{{ __("Créer une entreprise") }}</h1>

        {{-- <div class="stepper">
            <div class="step active">
                <div class="step-icon"><i class="fas fa-building"></i></div>
                <p>Création de l'entreprise</p>
            </div>
        </div> --}}

        <!-- Formulaire d'inscription -->
        <div id="registration-form" class="form-step">
            <form id="comptable-form" action="{{ route('create.company') }}" method="POST">
                @csrf

                <label for="company_name">{{ __("Nom de l'entreprise") }}</label>
                <input type="text" id="company_name" name="company_name" value="{{ old('company_name') }}" required>
                @error('company_name')
                    <div>{{ $message }}</div>
                @enderror

                <label for="company_address">{{ __("Adresse de l'entreprise") }}</label>
                <input type="text" id="company_address" name="company_address" value="{{ old('company_address') }}" required>
                @error('company_address')
                    <div>{{ $message }}</div>
                @enderror

                <label for="activity">{{ __("Activité de l'entreprise") }}</label>
                <select id="activity" name="activity" style="width: 100%; padding: 10px; margin-bottom: 12px">
                    @foreach (\App\Support\Activites::entreprises() as $cle => $a)
                        <option value="{{ $cle }}" @selected(old('activity', auth()->user()->activity ?? 'autre') === $cle)>{{ __($a[0]) }}</option>
                    @endforeach
                </select>
                @error('activity')
                    <div>{{ $message }}</div>
                @enderror

                <h3>{{ __("Comptable (facultatif)") }}</h3>
                <label for="email">{{ __("E-mail du comptable") }}</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}">
                @error('email')
                    <div>{{ $message }}</div>
                @enderror

                <p>{{ __("Si le comptable est déjà inscrit, son email suffit. Sinon, remplissez aussi son nom et son téléphone : il recevra un lien pour choisir son mot de passe.") }}</p>

                <label for="fullname">{{ __("Nom du comptable") }}</label>
                <input type="text" id="fullname" name="fullname" value="{{ old('fullname') }}">
                @error('fullname')
                    <div>{{ $message }}</div>
                @enderror

                <label for="phone_number">{{ __("Numéro de téléphone") }}</label>
                <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number') }}">
                @error('phone_number')
                    <div>{{ $message }}</div>
                @enderror
                
                <button type="submit">{{ __("Créer") }}</button>
            </form>
        </div>
    </div>
    
    @if (auth()->user()->role === 'admin')
        <a href="{{ route('home') }}" style="color: #fff" class="back-button">{{ __("Tableau de bord") }}</a>
    @else
        <a href="{{ route('OurService') }}" style="color: #fff" class="back-button">{{ __("Changer d'activité") }}</a>
    @endif
   
</body>
</html>
