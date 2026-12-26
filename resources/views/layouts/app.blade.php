<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="{{ asset('images/logo.jpeg') }}" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.6.1/css/all.css" integrity="sha384-gfdkjb5BdAXd+lj+gudLWI+BXq4IuLW5IT+brZEZsLFm++aCMlF1V92rMkPaX4PP" crossorigin="anonymous">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mouhasib</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            border-top: 8px solid #FFC312;
        }
        /* Plus précis que "body" : certaines pages rechargent Bootstrap ensuite */
        html[dir] body { text-align: start; }
        /* Bootstrap 4 ne gère pas les cases à cocher de droite à gauche */
        [dir=rtl] .custom-control { padding-left: 0; padding-right: 1.5rem; }
        [dir=rtl] .custom-control-label::before, [dir=rtl] .custom-control-label::after { left: auto; right: -1.5rem; }
    </style>
</head>
<body>
    <x-langue class="flottant" />
    @if (session('success'))<div class="alert alert-success text-center mb-0" role="status">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="alert alert-danger text-center mb-0" role="alert">{{ session('error') }}</div>@endif
    @yield('content')
</body>
</html>
