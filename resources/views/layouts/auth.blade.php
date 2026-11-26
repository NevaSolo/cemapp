<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · CEM – Suivi des crédits</title>
    <link rel="icon" href="{{ asset('assets/img/Logo.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/fonts/fontawesome-all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=5">
</head>
<body class="d-flex align-items-center min-vh-100 py-4">
<main class="container" style="max-width: 440px">
    <div class="text-center mb-4">
        <a href="{{ url('/') }}"><img src="{{ asset('assets/img/Logo.png') }}" class="logo" alt="Caisse d'Épargne de Madagascar" style="max-width: 200px"></a>
    </div>
    <div class="card">
        <div class="card-body p-4 p-sm-5">
            <h1 class="h4 fw-bold mb-1">@yield('title')</h1>
            <p class="text-muted mb-4">@yield('subtitle')</p>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
    <p class="text-center text-muted small mt-4">Caisse d'Épargne de Madagascar · Fianarantsoa</p>
</main>
</body>
</html>
