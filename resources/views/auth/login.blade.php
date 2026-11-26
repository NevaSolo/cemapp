@extends('layouts.auth')

@section('title', 'Se connecter')
@section('subtitle', 'Application de suivi des crédits')

@section('content')
<form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Adresse e-mail</label>
        <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">Mot de passe</label>
        <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password">
    </div>
    <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" name="remember" id="remember_me">
        <label class="form-check-label" for="remember_me">Se souvenir de moi</label>
    </div>
    <button class="btn btn-cem w-100" type="submit">Se connecter</button>
    <p class="text-center small text-muted mt-3 mb-0">Pas de compte ? Demandez-le à un administrateur.</p>
</form>
@endsection
