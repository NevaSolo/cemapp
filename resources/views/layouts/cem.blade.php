<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif CEM – Suivi des crédits</title>
    <link rel="icon" href="{{ asset('assets/img/Logo.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/fonts/fontawesome-all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=5">
    @stack('styles')
</head>
<body>
<div class="app-shell">
    @include('partials.sidebar')

    <div class="app-main">
        <header class="app-topbar">
            <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Ouvrir le menu">
                <i class="fas fa-bars"></i>
            </button>
            <div class="min-w-0">
                <h1 class="app-title text-truncate">@yield('title', 'Tableau de bord')</h1>
                @hasSection('subtitle')
                    <div class="app-subtitle text-truncate">@yield('subtitle')</div>
                @endif
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
                @yield('actions')
            </div>
        </header>

        <main class="app-content">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>

{{-- Fenêtre de confirmation générique : <form data-confirm="Message ?"> --}}
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="confirmModalTitle">Confirmation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body" id="confirmModalBody">Confirmer cette action ?</div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-cem" id="confirmModalOk">Confirmer</button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('assets/bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/js/app.js') }}?v=2"></script>
@stack('scripts')
</body>
</html>
