<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · CEM – Suivi des crédits</title>
    <link rel="icon" href="{{ asset('assets/img/Logo.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/fonts/fontawesome-all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=10">
</head>
<body class="auth-page">
<div class="auth-shell">
    {{-- Panneau de marque --}}
    <aside class="auth-brand">
        <div class="auth-brand-inner">
            <div class="auth-logo-card">
                <img src="{{ asset('assets/img/Logo.png') }}" class="logo" alt="Caisse d'Épargne de Madagascar">
            </div>
            <h2 class="auth-brand-title">Suivi des crédits</h2>
            <p class="auth-brand-sub">Agence de Fianarantsoa</p>
            <ul class="auth-points">
                <li><i class="fas fa-calendar-check"></i><span>Échéances du jour et retards en un coup d'œil</span></li>
                <li><i class="fas fa-money-bill-wave"></i><span>Paiements, pénalités et remboursements anticipés</span></li>
                <li><i class="fas fa-folder-open"></i><span>Dossier client complet : photo, pièces, garanties</span></li>
                <li><i class="fas fa-shield-alt"></i><span>Accès réservé au personnel, actions tracées</span></li>
            </ul>
        </div>
        <p class="auth-brand-foot">© {{ date('Y') }} Caisse d'Épargne de Madagascar</p>
    </aside>

    {{-- Formulaire --}}
    <main class="auth-main">
        <div class="auth-form">
            <a href="{{ url('/') }}" class="auth-logo-mobile"><img src="{{ asset('assets/img/Logo.png') }}" class="logo" alt="Caisse d'Épargne de Madagascar"></a>

            <h1 class="auth-title">@yield('title')</h1>
            <p class="auth-subtitle">@yield('subtitle')</p>

            @if (session('status'))
                <div class="alert alert-success d-flex gap-2"><i class="fas fa-check-circle mt-1"></i><div>{{ session('status') }}</div></div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger d-flex gap-2" role="alert">
                    <i class="fas fa-exclamation-circle mt-1"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
        <p class="auth-help"><i class="fas fa-lock me-1"></i>Connexion sécurisée · usage interne uniquement</p>
    </main>
</div>

<script src="{{ asset('assets/bootstrap/js/bootstrap.min.js') }}"></script>
<script>
// Afficher / masquer le mot de passe, alerte Verr. Maj, bouton "en cours" à l'envoi
document.querySelectorAll('[data-voir-mdp]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var champ = document.getElementById(btn.dataset.voirMdp);
        var visible = champ.type === 'text';
        champ.type = visible ? 'password' : 'text';
        btn.querySelector('i').className = 'fas fa-fw ' + (visible ? 'fa-eye' : 'fa-eye-slash');
        btn.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
        champ.focus();
    });
});
document.querySelectorAll('input[type=password]').forEach(function (champ) {
    var alerte = document.getElementById('majuscules');
    if (!alerte) return;
    ['keyup', 'keydown'].forEach(function (ev) {
        champ.addEventListener(ev, function (e) {
            if (e.getModifierState) alerte.classList.toggle('d-none', !e.getModifierState('CapsLock'));
        });
    });
});
document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () {
        var b = f.querySelector('button[type=submit]');
        if (!b || b.disabled) return;
        setTimeout(function () { b.disabled = true; }, 0);
        if (b.dataset.chargement) b.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + b.dataset.chargement;
    });
});
</script>
</body>
</html>
