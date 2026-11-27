@extends('layouts.cem')

@section('title', 'Mon profil')
@section('subtitle', 'Vos informations et votre mot de passe')

@section('content')
@php $user = auth()->user(); @endphp
<div class="row g-4" style="max-width: 1100px">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body p-4">
                <h2 class="form-section-title">Mon compte</h2>
                <div class="d-flex align-items-center gap-3 mb-4">
                    <span class="app-avatar" style="width: 56px; height: 56px; font-size: 1.4rem">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <div class="fw-bold fs-5 text-truncate">{{ $user->name }}</div>
                        <div class="text-muted text-truncate">{{ $user->email }}</div>
                    </div>
                </div>
                <dl class="kv mb-0">
                    <dt>Rôle</dt>
                    <dd>
                        @if ($user->is_admin)
                            <span class="badge-soft red"><i class="fas fa-shield-alt me-1"></i>Administrateur</span>
                        @else
                            <span class="badge-soft gray">Agent de crédit</span>
                        @endif
                    </dd>
                    <dt>Compte créé le</dt><dd>@datefr($user->created_at)</dd>
                </dl>
                <div class="alert alert-light border small mt-4 mb-0">
                    <i class="fas fa-info-circle text-muted me-1"></i>
                    Pour changer votre nom ou votre adresse e-mail, adressez-vous à un administrateur.
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-body p-4">
                <h2 class="form-section-title">Changer mon mot de passe</h2>

                @if (session('status') === 'password-updated')
                    <div class="alert alert-success"><i class="fas fa-check-circle me-1"></i>Votre mot de passe a été modifié.</div>
                @endif

                <form method="POST" action="{{ route('user-password.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Mot de passe actuel</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                               class="form-control @error('current_password', 'updatePassword') is-invalid @enderror">
                        @error('current_password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Si vous venez de recevoir un mot de passe provisoire, saisissez-le ici.</div>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Nouveau mot de passe</label>
                        <input id="password" name="password" type="password" autocomplete="new-password"
                               class="form-control @error('password', 'updatePassword') is-invalid @enderror">
                        @error('password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">8 caractères minimum. Évitez votre nom, votre date de naissance ou « 12345678 ».</div>
                    </div>
                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Confirmer le nouveau mot de passe</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-cem"><i class="fas fa-key me-1"></i>Enregistrer le nouveau mot de passe</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
