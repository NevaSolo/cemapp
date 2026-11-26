@extends('layouts.auth')

@section('title', 'Mot de passe oublié')
@section('subtitle', 'Indiquez votre e-mail pour recevoir un lien de réinitialisation.')

@section('content')
<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="mb-4">
        <label for="email" class="form-label">Adresse e-mail</label>
        <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    </div>
    <button class="btn btn-cem w-100 mb-3" type="submit">Envoyer le lien</button>
    <div class="text-center"><a href="{{ route('login') }}" class="small">Retour à la connexion</a></div>
</form>
@endsection
