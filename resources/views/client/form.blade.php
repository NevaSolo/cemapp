@php
    $edition = $client->exists;
    $avecGarantie = strcasecmp((string) $type, 'Avotra') === 0 || $edition;
    // En édition : "Montant accordé" et "Mensualité" sont les valeurs d'origine du crédit
    $valeur = fn ($champ, $defaut = null) => old($champ, $edition
        ? match ($champ) {
            'montant_accorde' => $client->montant,
            'mensualite' => $client->mois ?: $client->mensualite,
            'date_debut_echeance', 'date_naissance' => $client->$champ ? \Carbon\Carbon::parse($client->$champ)->toDateString() : null,
            default => $client->$champ,
        }
        : $defaut);
@endphp
@extends('layouts.cem')

@section('title', $edition ? 'Modifier le client' : 'Nouveau client ' . $type)
@section('subtitle', $edition ? $client->nom_prenom_titulaire . ' · ' . $client->id_client : 'Les champs marqués * sont obligatoires')

@section('actions')
    <a href="{{ $edition ? route('client.create') : route('registerr') }}" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Retour</a>
@endsection

@section('content')
<form method="POST" action="{{ $edition ? route('client.modifier', $client->id) : route('client.add') }}"
      data-confirm="{{ $edition ? 'Enregistrer les modifications de ce client ?' : 'Enregistrer ce nouveau client et créer son échéancier ?' }}"
      data-confirm-ok="Enregistrer" novalidate>
    @csrf
    @if ($edition) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-xl-8">
            {{-- Identification --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title">Identification du titulaire</h2>
                    <div class="row g-3">
                        @include('client.partials.input', ['name' => 'id_client', 'label' => 'ID client', 'req' => true, 'col' => 'col-md-4'])
                        @include('client.partials.input', ['name' => 'idp', 'label' => 'IDP', 'req' => true, 'col' => 'col-md-4'])
                        @include('client.partials.input', ['name' => 'numero_compte', 'label' => 'Numéro de compte', 'req' => true, 'col' => 'col-md-4'])
                        @include('client.partials.input', ['name' => 'nom_prenom_titulaire', 'label' => 'Nom et prénom', 'req' => true, 'col' => 'col-md-8'])
                        @include('client.partials.input', ['name' => 'date_naissance', 'label' => 'Date de naissance', 'inputType' => 'date', 'col' => 'col-md-4'])
                        @include('client.partials.input', ['name' => 'adresse_titulaire', 'label' => 'Adresse et contact', 'req' => true, 'col' => 'col-12'])
                    </div>
                </div>
            </div>

            {{-- Situation professionnelle --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title">Situation professionnelle</h2>
                    <div class="row g-3">
                        @include('client.partials.input', ['name' => 'profession', 'label' => 'Profession', 'req' => true, 'col' => 'col-md-4'])
                        @include('client.partials.input', ['name' => 'entreprise', 'label' => 'Entreprise', 'col' => 'col-md-4'])
                        @include('client.partials.input', ['name' => 'anciennete', 'label' => 'Ancienneté', 'req' => true, 'col' => 'col-md-4', 'placeholder' => 'ex. 3 ans'])
                        @include('client.partials.select', ['name' => 'statut', 'label' => 'Statut', 'col' => 'col-md-6',
                            'options' => ['prive' => 'Privé', 'fonctionnaire' => 'Fonctionnaire', 'entrepreneur' => 'Entrepreneur']])
                        @include('client.partials.select', ['name' => 'encours', 'label' => 'Crédit en cours dans une autre banque', 'col' => 'col-md-6',
                            'options' => ['Aucun' => 'Aucun', 'CEM' => 'CEM', 'SGM' => 'SGM', 'BOA' => 'BOA', 'Acces Banque' => 'Accès Banque', 'SMMEC' => 'SMMEC']])
                    </div>
                </div>
            </div>

            {{-- Caution --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title">Caution</h2>
                    <div class="row g-3">
                        @include('client.partials.input', ['name' => 'nom_prenom_caution', 'label' => 'Nom et prénom de la caution', 'req' => true, 'col' => 'col-md-6'])
                        @include('client.partials.input', ['name' => 'lien', 'label' => 'Lien avec le débiteur', 'col' => 'col-md-6'])
                        @include('client.partials.input', ['name' => 'adresse_caution', 'label' => 'Adresse et contact de la caution', 'req' => true, 'col' => 'col-12'])
                    </div>
                </div>
            </div>

            @if ($avecGarantie)
                <div class="card mb-4">
                    <div class="card-body">
                        <h2 class="form-section-title">Garantie</h2>
                        <div class="row g-3">
                            @include('client.partials.input', ['name' => 'garantie', 'label' => 'Garantie', 'col' => 'col-md-6'])
                            <div class="col-md-6">
                                <span class="form-label d-block">État</span>
                                @foreach (['Bonne etat' => 'Bon état', 'moyenne_etat' => 'État moyen', 'mauvaise_etat' => 'Mauvais état'] as $v => $l)
                                    <div class="form-check form-check-inline mt-1">
                                        <input class="form-check-input" type="radio" name="etat" id="etat-{{ $loop->index }}" value="{{ $v }}" @checked($valeur('etat') === $v)>
                                        <label class="form-check-label" for="etat-{{ $loop->index }}">{{ $l }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="col-12">
                                <label for="detail" class="form-label">Détail de la garantie</label>
                                <textarea name="detail" id="detail" rows="3" maxlength="255" class="form-control @error('detail') is-invalid @enderror">{{ $valeur('detail') }}</textarea>
                                @error('detail')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Conditions du crédit --}}
        <div class="col-xl-4">
            <div class="card mb-4 position-sticky" style="top: 90px">
                <div class="card-body">
                    <h2 class="form-section-title">Conditions du crédit</h2>
                    <div class="row g-3">
                        @if ($edition)
                            @include('client.partials.select', ['name' => 'credit', 'label' => 'Type de crédit', 'req' => true, 'col' => 'col-12',
                                'options' => ['Safidy' => 'Safidy', 'Avotra' => 'Avotra'] + [$client->credit => $client->credit]])
                        @else
                            <input type="hidden" name="credit" value="{{ $type }}">
                        @endif
                        @include('client.partials.input', ['name' => 'montant_demande', 'label' => 'Montant demandé (Ar)', 'req' => true, 'col' => 'col-12', 'inputType' => 'number', 'step' => '0.01'])
                        @include('client.partials.input', ['name' => 'montant_accorde', 'label' => 'Montant accordé (Ar)', 'req' => true, 'col' => 'col-12', 'inputType' => 'number', 'step' => '0.01'])
                        @include('client.partials.input', ['name' => 'duree', 'label' => 'Durée (mois)', 'req' => true, 'col' => 'col-6', 'inputType' => 'number', 'step' => '1'])
                        @include('client.partials.input', ['name' => 'penalisation', 'label' => 'Pénalité / jour (%)', 'req' => true, 'col' => 'col-6', 'inputType' => 'number', 'step' => '0.001'])
                        <div class="col-12">
                            <label for="mensualite" class="form-label">Mensualité (Ar) <span class="req">*</span></label>
                            <div class="input-group has-validation">
                                <input type="number" step="0.01" min="0" name="mensualite" id="mensualite" value="{{ $valeur('mensualite') }}"
                                       class="form-control @error('mensualite') is-invalid @enderror">
                                <button class="btn btn-outline-secondary" type="button" data-calc-mensualite title="Montant accordé ÷ durée">Calculer</button>
                                @error('mensualite')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        @include('client.partials.input', ['name' => 'date_debut_echeance', 'label' => 'Début d\'échéance', 'req' => true, 'col' => 'col-12', 'inputType' => 'date'])
                        <div class="col-12">
                            <div class="d-flex justify-content-between small bg-light rounded p-2">
                                <span class="text-muted">Fin d'échéance prévue</span>
                                <strong data-date-fin>—</strong>
                            </div>
                            @if ($edition)
                                <div class="form-text">Modifier la date de début ou la durée recalcule l'échéancier ; les mois déjà payés sont conservés.</div>
                            @endif
                        </div>
                    </div>
                    <button type="submit" class="btn btn-cem w-100 mt-4"><i class="fas fa-save me-1"></i>{{ $edition ? 'Enregistrer les modifications' : 'Enregistrer le client' }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
