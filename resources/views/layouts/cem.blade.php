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
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=13">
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
                @auth
                    @php $notifs = app(\App\Services\Recouvrement::class)->compteurs(); @endphp
                    <div class="dropdown">
                        <button class="btn btn-light cloche" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                aria-label="Notifications : {{ $notifs['urgent'] }} client(s) à relancer" title="Clients à relancer">
                            <i class="fas fa-bell"></i>
                            @if ($notifs['urgent'] > 0)<span class="cloche-badge">{{ $notifs['urgent'] > 99 ? '99+' : $notifs['urgent'] }}</span>@endif
                        </button>
                        <div class="dropdown-menu dropdown-menu-end cloche-menu shadow">
                            <div class="cloche-entete">Recouvrement · aujourd'hui</div>
                            @foreach (['retard', 'aujourdhui', 'promesses', 'bientot'] as $cle)
                                @php [$libelle, $icone, $couleur] = \App\Services\Recouvrement::ONGLETS[$cle]; @endphp
                                <a class="dropdown-item cloche-ligne" href="{{ route('relances.index', ['onglet' => $cle]) }}">
                                    <span class="cloche-icone {{ $notifs[$cle] ? $couleur : 'gray' }}"><i class="fas {{ $icone }}"></i></span>
                                    <span class="flex-grow-1">{{ $libelle }}</span>
                                    <strong>{{ $notifs[$cle] }}</strong>
                                </a>
                            @endforeach
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item text-center small fw-semibold" href="{{ route('relances.index') }}" style="color: var(--cem)">Ouvrir la liste à relancer</a>
                        </div>
                    </div>
                @endauth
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

@auth @include('partials.relance-modal') @endauth

{{-- Visionneuse de photos : <a href="image" data-galerie="groupe" data-titre="Légende"> --}}
<div class="modal fade" id="galerieModal" tabindex="-1" aria-label="Visionneuse de photos" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content galerie-modal">
            <div class="modal-header border-0">
                <div class="min-w-0">
                    <div class="fw-semibold text-truncate" id="galerieTitre"></div>
                    <div class="small opacity-75" id="galerieCompteur"></div>
                </div>
                <div class="ms-auto d-flex align-items-center gap-1">
                    <a href="#" class="btn btn-sm btn-dark" id="galerieOuvrir" target="_blank" rel="noopener" title="Ouvrir dans un nouvel onglet"><i class="fas fa-external-link-alt"></i></a>
                    <a href="#" class="btn btn-sm btn-dark" id="galerieTelecharger" title="Télécharger"><i class="fas fa-download"></i></a>
                    <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
            </div>
            <div class="modal-body p-0 position-relative text-center">
                <img src="" alt="" id="galerieImage">
                <button type="button" class="galerie-nav prec" id="galeriePrec" aria-label="Photo précédente"><i class="fas fa-chevron-left"></i></button>
                <button type="button" class="galerie-nav suiv" id="galerieSuiv" aria-label="Photo suivante"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('assets/bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/js/app.js') }}?v=5"></script>
@stack('scripts')
</body>
</html>
