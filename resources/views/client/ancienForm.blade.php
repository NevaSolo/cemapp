@php
    $edition = $ancien->exists;
    $valeur = fn ($champ) => old($champ, in_array($champ, ['date_debut_echeance', 'date_fin_echeance', 'date_naissance'], true)
        ? ($ancien->$champ ? \Carbon\Carbon::parse($ancien->$champ)->toDateString() : null)
        : $ancien->$champ);
@endphp
@extends('layouts.cem')

@section('title', $edition ? 'Modifier un ancien client' : 'Ajouter un ancien client')
@section('subtitle', $edition ? $ancien->nom_prenom_titulaire . ' · ' . $ancien->id_client : 'Crédit déjà accordé, à enregistrer dans l\'historique')

@section('actions')
    <a href="{{ route('client.ancien') }}" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Retour</a>
@endsection

@section('content')
<form method="POST" action="{{ $edition ? route('client.ancienEdit', $ancien->id) : route('client.addAncien') }}" novalidate>
    @csrf
    @if ($edition) @method('PUT') @endif

    <div class="card mb-4">
        <div class="card-body">
            <h2 class="form-section-title">Titulaire</h2>
            <div class="row g-3">
                @include('client.partials.input', ['name' => 'id_client', 'label' => 'ID client', 'req' => true, 'col' => 'col-md-4'])
                @include('client.partials.input', ['name' => 'idp', 'label' => 'IDP', 'col' => 'col-md-4'])
                @include('client.partials.input', ['name' => 'numero_compte', 'label' => 'Numéro de compte', 'req' => true, 'col' => 'col-md-4'])
                @include('client.partials.input', ['name' => 'nom_prenom_titulaire', 'label' => 'Nom et prénom', 'req' => true, 'col' => 'col-md-8'])
                @include('client.partials.input', ['name' => 'date_naissance', 'label' => 'Date de naissance', 'inputType' => 'date', 'col' => 'col-md-4'])
                @include('client.partials.input', ['name' => 'adresse_titulaire', 'label' => 'Adresse et contact', 'req' => true, 'col' => 'col-md-6'])
                @include('client.partials.input', ['name' => 'profession', 'label' => 'Profession', 'col' => 'col-md-3'])
                @include('client.partials.input', ['name' => 'entreprise', 'label' => 'Entreprise', 'col' => 'col-md-3'])
                @include('client.partials.select', ['name' => 'statut', 'label' => 'Statut', 'col' => 'col-md-4',
                    'options' => ['prive' => 'Privé', 'fonctionnaire' => 'Fonctionnaire', 'entrepreneur' => 'Entrepreneur']])
                @include('client.partials.input', ['name' => 'anciennete', 'label' => 'Ancienneté', 'col' => 'col-md-4'])
                @include('client.partials.select', ['name' => 'encours', 'label' => 'Crédit en cours ailleurs', 'col' => 'col-md-4',
                    'options' => ['Aucun' => 'Aucun', 'CEM' => 'CEM', 'SGM' => 'SGM', 'BOA' => 'BOA', 'Acces Banque' => 'Accès Banque', 'SMMEC' => 'SMMEC']])
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h2 class="form-section-title">Caution &amp; garantie</h2>
            <div class="row g-3">
                @include('client.partials.input', ['name' => 'nom_prenom_caution', 'label' => 'Nom et prénom de la caution', 'req' => true, 'col' => 'col-md-4'])
                @include('client.partials.input', ['name' => 'adresse_caution', 'label' => 'Adresse et contact de la caution', 'req' => true, 'col' => 'col-md-4'])
                @include('client.partials.input', ['name' => 'lien', 'label' => 'Lien avec le débiteur', 'col' => 'col-md-4'])
                @include('client.partials.input', ['name' => 'garantie', 'label' => 'Garantie', 'col' => 'col-md-4'])
                @include('client.partials.select', ['name' => 'etat', 'label' => 'État de la garantie', 'col' => 'col-md-4',
                    'options' => ['Bonne etat' => 'Bon état', 'moyenne_etat' => 'État moyen', 'mauvaise_etat' => 'Mauvais état']])
                @include('client.partials.input', ['name' => 'detail', 'label' => 'Détail de la garantie', 'col' => 'col-md-4'])
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h2 class="form-section-title">Crédit</h2>
            <div class="row g-3">
                @include('client.partials.select', ['name' => 'credit', 'label' => 'Type de crédit', 'req' => true, 'col' => 'col-md-3',
                    'options' => \App\Models\ProduitCredit::actifs()->pluck('nom', 'nom')->all() + ($ancien->credit ? [$ancien->credit => $ancien->credit] : [])])
                @include('client.partials.input', ['name' => 'montant_demande', 'label' => 'Montant demandé (Ar)', 'inputType' => 'number', 'step' => '0.01', 'col' => 'col-md-3'])
                @include('client.partials.input', ['name' => 'montant', 'label' => 'Montant accordé (Ar)', 'req' => true, 'inputType' => 'number', 'step' => '0.01', 'col' => 'col-md-3'])
                @include('client.partials.input', ['name' => 'mensualite', 'label' => 'Mensualité (Ar)', 'req' => true, 'inputType' => 'number', 'step' => '0.01', 'col' => 'col-md-3'])
                @include('client.partials.input', ['name' => 'date_debut_echeance', 'label' => 'Début d\'échéance', 'req' => true, 'inputType' => 'date', 'col' => 'col-md-3'])
                @include('client.partials.input', ['name' => 'date_fin_echeance', 'label' => 'Fin d\'échéance', 'req' => true, 'inputType' => 'date', 'col' => 'col-md-3'])
                @include('client.partials.input', ['name' => 'duree', 'label' => 'Durée (mois)', 'req' => true, 'inputType' => 'number', 'step' => '1', 'col' => 'col-md-3'])
                @include('client.partials.select', ['name' => 'observation', 'label' => 'Observation', 'col' => 'col-md-3',
                    'options' => ['En cours' => 'En cours', 'Terminé' => 'Terminé', 'Impayer' => 'Impayé', 'Anticiper' => 'Anticipé']
                        + ($ancien->observation ? [$ancien->observation => $ancien->observation] : [])])
            </div>
        </div>
    </div>

    <div class="text-end">
        <button type="submit" class="btn btn-cem px-4"><i class="fas fa-save me-1"></i>Enregistrer</button>
    </div>
</form>
@endsection
