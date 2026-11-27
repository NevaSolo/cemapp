@extends('layouts.auth')

@section('title', 'Connexion')
@section('subtitle', 'Identifiez-vous pour accéder au suivi des crédits.')

@section('content')
<form method="POST" action="{{ route('login') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Adresse e-mail</label>
        <div class="input-group input-group-lg auth-input">
            <span class="input-group-text"><i class="fas fa-envelope fa-fw"></i></span>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   placeholder="prenom.nom@cem.mg" class="form-control @error('email') is-invalid @enderror">
        </div>
    </div>

    <div class="mb-2">
        <label for="password" class="form-label">Mot de passe</label>
        <div class="input-group input-group-lg auth-input">
            <span class="input-group-text"><i class="fas fa-lock fa-fw"></i></span>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="form-control @error('password') is-invalid @enderror">
            <button class="btn btn-voir" type="button" data-voir-mdp="password" aria-label="Afficher le mot de passe" title="Afficher / masquer">
                <i class="fas fa-fw fa-eye"></i>
            </button>
        </div>
        <div id="majuscules" class="small text-warning-emphasis mt-1 d-none"><i class="fas fa-exclamation-triangle me-1"></i>Verrouillage majuscules activé</div>
    </div>

    <div class="d-flex align-items-center justify-content-between mb-4 mt-3">
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="remember" id="remember_me" @checked(old('remember'))>
            <label class="form-check-label" for="remember_me">Rester connecté</label>
        </div>
        <button type="button" class="btn btn-link btn-sm p-0 auth-lien" data-bs-toggle="collapse" data-bs-target="#aide-mdp"
                aria-expanded="false" aria-controls="aide-mdp">Mot de passe oublié ?</button>
    </div>
    <div class="collapse" id="aide-mdp">
        <div class="alert alert-light border small mb-4">
            <i class="fas fa-info-circle me-1 text-muted"></i>
            Demandez à un <strong>administrateur</strong> de l'agence : il vous attribuera un mot de passe provisoire,
            que vous pourrez changer ensuite depuis votre profil.
        </div>
    </div>

    <button class="btn btn-cem btn-lg w-100" type="submit" data-chargement="Connexion…">
        <i class="fas fa-sign-in-alt me-2"></i>Se connecter
    </button>

    <div class="auth-note mt-4">
        <i class="fas fa-user-shield"></i>
        <span>Pas encore de compte ? Les comptes sont créés par un <strong>administrateur</strong> de l'agence.</span>
    </div>
</form>
@endsection
