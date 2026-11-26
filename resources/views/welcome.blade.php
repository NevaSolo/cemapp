<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CEM – Suivi des crédits</title>
    <link rel="icon" href="{{ asset('assets/img/Logo.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=5">
</head>
<body class="d-flex align-items-center min-vh-100">
<main class="container text-center py-5" style="max-width: 640px">
    <img src="{{ asset('assets/img/Logo.png') }}" alt="Caisse d'Épargne de Madagascar" class="logo img-fluid mb-4" style="max-width: 320px">
    <h1 class="h3 fw-bold">Suivi des crédits</h1>
    <p class="text-muted mb-4">Caisse d'Épargne de Madagascar · Fianarantsoa</p>
    @auth
        <a href="{{ route('client.create') }}" class="btn btn-cem px-4">Ouvrir le tableau de bord</a>
    @else
        <a href="{{ route('login') }}" class="btn btn-cem px-4">Se connecter</a>
        <p class="small text-muted mt-3 mb-0">Pas de compte ? Demandez-le à un administrateur.</p>
    @endauth
</main>
</body>
</html>
