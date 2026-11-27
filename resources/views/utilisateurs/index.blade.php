@extends('layouts.cem')

@section('title', 'Utilisateurs')
@section('subtitle', 'Comptes ayant accès à l\'application')

@section('actions')
    <a href="{{ route('utilisateurs.create') }}" class="btn btn-cem"><i class="fas fa-user-plus me-1"></i><span class="d-none d-sm-inline">Nouveau compte</span></a>
@endsection

@section('content')
@if ($mdp = session('mot_de_passe'))
    <div class="alert alert-warning d-flex flex-column flex-md-row align-items-md-center gap-3">
        <i class="fas fa-key fa-lg"></i>
        <div class="flex-grow-1">
            <strong>Mot de passe provisoire de {{ $mdp['nom'] }}</strong> ({{ $mdp['email'] }}) :
            <code class="fs-5 user-select-all ms-1" id="mdp-provisoire">{{ $mdp['valeur'] }}</code>
            <div class="small">Il ne sera plus affiché. Transmettez-le en main propre ; la personne pourra le changer depuis son profil.</div>
        </div>
        <button type="button" class="btn btn-sm btn-dark" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('mdp-provisoire').textContent).then(() => this.innerHTML = '<i class=&quot;fas fa-check me-1&quot;></i>Copié')">
            <i class="far fa-copy me-1"></i>Copier
        </button>
    </div>
@endif
<div class="card">
    <div class="table-responsive">
        <table class="table table-app table-hover">
            <thead>
            <tr>
                <th>Nom</th>
                <th>E-mail</th>
                <th>Rôle</th>
                <th>Créé le</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($utilisateurs as $u)
                @php $moi = $u->is(auth()->user()); @endphp
                <tr>
                    <td class="fw-semibold">{{ $u->name }} @if ($moi)<span class="text-muted fw-normal">(vous)</span>@endif</td>
                    <td>{{ $u->email }}</td>
                    <td>
                        @if ($u->is_admin)
                            <span class="badge-soft red"><i class="fas fa-shield-alt me-1"></i>Administrateur</span>
                        @else
                            <span class="badge-soft gray">Agent</span>
                        @endif
                    </td>
                    <td class="text-nowrap">@datefr($u->created_at)</td>
                    <td class="text-end text-nowrap">
                        @unless ($moi)
                            <form class="d-inline" method="POST" action="{{ route('utilisateurs.admin', $u) }}"
                                  data-confirm="{{ $u->is_admin ? 'Retirer les droits d\'administrateur à ' . $u->name . ' ?' : 'Donner les droits d\'administrateur à ' . $u->name . ' ? Il pourra créer et supprimer des comptes.' }}"
                                  data-confirm-ok="{{ $u->is_admin ? 'Retirer' : 'Promouvoir' }}">
                                @csrf
                                <button class="btn btn-sm btn-light" type="submit">
                                    {{ $u->is_admin ? 'Retirer admin' : 'Rendre admin' }}
                                </button>
                            </form>
                            <form class="d-inline" method="POST" action="{{ route('utilisateurs.motdepasse', $u) }}"
                                  data-confirm="Attribuer un nouveau mot de passe provisoire à {{ $u->name }} ? L'ancien ne fonctionnera plus et ses sessions seront fermées."
                                  data-confirm-ok="Réinitialiser">
                                @csrf
                                <button class="btn btn-sm btn-light btn-icon" type="submit" title="Nouveau mot de passe (oubli)"><i class="fas fa-key"></i></button>
                            </form>
                            <form class="d-inline" method="POST" action="{{ route('utilisateurs.destroy', $u) }}"
                                  data-confirm="Supprimer le compte de {{ $u->name }} ? Il ne pourra plus se connecter." data-confirm-ok="Supprimer">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-light btn-icon text-danger" type="submit" title="Supprimer"><i class="far fa-trash-alt"></i></button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
