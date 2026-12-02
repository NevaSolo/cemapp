@php
    $liens = [
        ['route' => 'client.create', 'icone' => 'fa-credit-card', 'texte' => 'Crédits en cours', 'actif' => ['client.create', 'client.edit']],
        ['route' => 'client.observation', 'icone' => 'fa-eye', 'texte' => 'Observations', 'actif' => ['client.observation']],
        ['route' => 'clients.fin', 'icone' => 'fa-calendar-check', 'texte' => 'Fin de terme', 'actif' => ['clients.fin']],
        ['route' => 'client.statistique', 'icone' => 'fa-chart-bar', 'texte' => 'Statistiques', 'actif' => ['client.statistique', 'client.search']],
        ['route' => 'client.ancien', 'icone' => 'fa-history', 'texte' => 'Historique clients', 'actif' => ['client.ancien', 'client.ancienRegister', 'client.ancienModifier']],
    ];
@endphp
<aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="sidebar" aria-label="Menu principal">
    <div class="offcanvas-header d-lg-none">
        <span class="fw-bold">Menu</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Fermer"></button>
    </div>
    <div class="app-sidebar-inner">
        <a href="{{ route('client.create') }}" class="app-brand">
            <img src="{{ asset('assets/img/Logo.png') }}" class="logo" alt="Caisse d'Épargne de Madagascar">
        </a>

        <a href="{{ route('registerr') }}" class="btn btn-cem w-100 mb-3">
            <i class="fas fa-plus me-2"></i>Nouveau client
        </a>

        <nav class="nav flex-column app-nav">
            @php $aRelancer = app(\App\Services\Recouvrement::class)->compteurs()['urgent']; @endphp
            <a href="{{ route('relances.index') }}" @class(['nav-link', 'active' => request()->routeIs('relances.*')])>
                <i class="fas fa-phone-alt fa-fw"></i>À relancer
                @if ($aRelancer)<span class="nav-badge">{{ $aRelancer > 99 ? '99+' : $aRelancer }}</span>@endif
            </a>
            @foreach ($liens as $lien)
                <a href="{{ route($lien['route']) }}" @class(['nav-link', 'active' => request()->routeIs(...$lien['actif'])])>
                    <i class="fas {{ $lien['icone'] }} fa-fw"></i>{{ $lien['texte'] }}
                </a>
            @endforeach
            @if (auth()->user()?->is_admin)
                <a href="{{ route('utilisateurs.index') }}" @class(['nav-link', 'active' => request()->routeIs('utilisateurs.*')])>
                    <i class="fas fa-user-shield fa-fw"></i>Utilisateurs
                </a>
                <a href="{{ route('produits.index') }}" @class(['nav-link', 'active' => request()->routeIs('produits.*')])>
                    <i class="fas fa-percent fa-fw"></i>Produits et taux
                </a>
                <a href="{{ route('journal.index') }}" @class(['nav-link', 'active' => request()->routeIs('journal.*')])>
                    <i class="fas fa-clipboard-list fa-fw"></i>Historique des actions
                </a>
            @endif
        </nav>

        <div class="app-user mt-auto">
            @auth
                <a href="{{ route('profil') }}" class="app-user-lien d-flex align-items-center gap-2 mb-2 min-w-0" title="Mon profil et mot de passe">
                    <span class="app-avatar">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate">{{ Auth::user()->name }}</div>
                        <div class="small text-muted text-truncate">{{ Auth::user()->email }}</div>
                    </div>
                    <i class="fas fa-cog ms-auto text-muted"></i>
                </a>
                <a href="{{ route('profil') }}" class="btn btn-light btn-sm w-100 mb-2"><i class="fas fa-user-cog me-1"></i>Mon profil</a>
                <form method="POST" action="{{ route('logout') }}" data-confirm="Voulez-vous vous déconnecter ?" data-confirm-ok="Se déconnecter">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                        <i class="fas fa-sign-out-alt me-1"></i>Se déconnecter
                    </button>
                </form>
            @endauth
        </div>
    </div>
</aside>
