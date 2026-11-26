@extends('layouts.cem')

@section('title', 'Nouveau compte')
@section('subtitle', 'Donner accès à l\'application à un membre du personnel')

@section('actions')
    <a href="{{ route('utilisateurs.index') }}" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Retour</a>
@endsection

@section('content')
<form method="POST" action="{{ route('utilisateurs.store') }}" class="mx-auto" style="max-width: 980px" id="form-compte" novalidate>
    @csrf
    <div class="row g-4">
        <div class="col-lg-7">
            {{-- Identité --}}
            <div class="card mb-4">
                <div class="card-body p-4">
                    <h2 class="form-section-title">Identité</h2>

                    <div class="mb-3">
                        <label for="name" class="form-label">Nom et prénom <span class="req">*</span></label>
                        <div class="input-group has-validation">
                            <span class="input-group-text"><i class="fas fa-user fa-fw text-muted"></i></span>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                                   placeholder="ex. Rakoto Jean" class="form-control @error('name') is-invalid @enderror">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div>
                        <label for="email" class="form-label">Adresse e-mail <span class="req">*</span></label>
                        <div class="input-group has-validation">
                            <span class="input-group-text"><i class="fas fa-envelope fa-fw text-muted"></i></span>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="off"
                                   placeholder="prenom.nom@cem.mg" class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">Servira d'identifiant de connexion.</div>
                    </div>
                </div>
            </div>

            {{-- Mot de passe --}}
            <div class="card mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h2 class="form-section-title mb-0">Mot de passe</h2>
                        <button type="button" class="btn btn-sm btn-outline-cem" id="btn-generer">
                            <i class="fas fa-magic me-1"></i>Générer
                        </button>
                    </div>

                    <div class="mb-2">
                        <label for="password" class="form-label">Mot de passe <span class="req">*</span></label>
                        <div class="input-group has-validation">
                            <span class="input-group-text"><i class="fas fa-lock fa-fw text-muted"></i></span>
                            <input id="password" name="password" type="password" required autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror">
                            <button class="btn btn-outline-secondary" type="button" id="btn-voir" title="Afficher / masquer" aria-label="Afficher le mot de passe">
                                <i class="fas fa-eye fa-fw"></i>
                            </button>
                            <button class="btn btn-outline-secondary" type="button" id="btn-copier" title="Copier" aria-label="Copier le mot de passe">
                                <i class="far fa-copy fa-fw"></i>
                            </button>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="progress progress-force" style="height: 6px" aria-hidden="true">
                            <div class="progress-bar" id="force-barre" style="width: 0"></div>
                        </div>
                        <div class="d-flex justify-content-between small mt-1">
                            <span class="text-muted">8 caractères minimum</span>
                            <span id="force-texte" class="fw-semibold"></span>
                        </div>
                    </div>

                    <div>
                        <label for="password_confirmation" class="form-label">Confirmer le mot de passe <span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-check fa-fw text-muted" id="icone-confirm"></i></span>
                            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-control">
                        </div>
                        <div class="form-text text-danger d-none" id="confirm-erreur">Les deux mots de passe ne correspondent pas.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            {{-- Rôle --}}
            <div class="card mb-4">
                <div class="card-body p-4">
                    <h2 class="form-section-title">Rôle</h2>
                    @php $admin = (bool) old('is_admin'); @endphp

                    <label class="role-option mb-3">
                        <input type="radio" name="is_admin" value="0" class="form-check-input" @checked(! $admin)>
                        <span class="role-body">
                            <span class="role-title"><i class="fas fa-user-tie me-2"></i>Agent</span>
                            <span class="role-desc">Gère les clients, paiements, observations et statistiques.</span>
                        </span>
                    </label>

                    <label class="role-option">
                        <input type="radio" name="is_admin" value="1" class="form-check-input" @checked($admin)>
                        <span class="role-body">
                            <span class="role-title"><i class="fas fa-user-shield me-2"></i>Administrateur</span>
                            <span class="role-desc">Tout ce que fait un agent, plus la création et la suppression des comptes.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="alert alert-light border small mb-4">
                <i class="fas fa-info-circle text-muted me-1"></i>
                Transmettez le mot de passe à la personne en main propre. Elle pourra le modifier depuis son profil après sa première connexion.
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-cem btn-lg"><i class="fas fa-user-plus me-2"></i>Créer le compte</button>
                <a href="{{ route('utilisateurs.index') }}" class="btn btn-light">Annuler</a>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var mdp = document.getElementById('password');
    var conf = document.getElementById('password_confirmation');
    var barre = document.getElementById('force-barre');
    var texte = document.getElementById('force-texte');

    function force(v) {
        var s = 0;
        if (v.length >= 8) s++;
        if (v.length >= 12) s++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
        if (/\d/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v)) s++;
        return v.length < 8 ? Math.min(s, 1) : s;
    }

    function majForce() {
        var niveaux = [
            ['', '0%', ''], ['Trop court', '20%', '#dc3545'], ['Faible', '40%', '#fd7e14'],
            ['Moyen', '60%', '#e0a800'], ['Bon', '80%', '#20c997'], ['Excellent', '100%', '#198754']
        ];
        var n = mdp.value ? niveaux[Math.max(1, force(mdp.value))] : niveaux[0];
        texte.textContent = n[0];
        texte.style.color = n[2];
        barre.style.width = n[1];
        barre.style.backgroundColor = n[2];
        majConfirm();
    }

    function majConfirm() {
        var different = conf.value !== '' && conf.value !== mdp.value;
        conf.classList.toggle('is-invalid', different);
        conf.classList.toggle('is-valid', conf.value !== '' && !different);
        document.getElementById('confirm-erreur').classList.toggle('d-none', !different);
    }

    mdp.addEventListener('input', majForce);
    conf.addEventListener('input', majConfirm);

    document.getElementById('btn-voir').addEventListener('click', function () {
        var visible = mdp.type === 'text';
        mdp.type = conf.type = visible ? 'password' : 'text';
        this.querySelector('i').className = 'fas fa-fw ' + (visible ? 'fa-eye' : 'fa-eye-slash');
    });

    document.getElementById('btn-generer').addEventListener('click', function () {
        var car = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%*';
        var tab = new Uint32Array(14);
        crypto.getRandomValues(tab);
        var v = Array.from(tab, function (x) { return car[x % car.length]; }).join('');
        mdp.value = conf.value = v;
        mdp.type = conf.type = 'text';
        document.querySelector('#btn-voir i').className = 'fas fa-fw fa-eye-slash';
        majForce();
    });

    document.getElementById('btn-copier').addEventListener('click', function () {
        if (!mdp.value || !navigator.clipboard) return;
        var btn = this;
        navigator.clipboard.writeText(mdp.value).then(function () {
            btn.querySelector('i').className = 'fas fa-check fa-fw text-success';
            setTimeout(function () { btn.querySelector('i').className = 'far fa-copy fa-fw'; }, 1500);
        });
    });

    // Bloque l'envoi si la confirmation ne correspond pas
    document.getElementById('form-compte').addEventListener('submit', function (e) {
        if (conf.value !== mdp.value) {
            e.preventDefault();
            e.stopImmediatePropagation();
            majConfirm();
            conf.focus();
        }
    }, true);
})();
</script>
@endpush
