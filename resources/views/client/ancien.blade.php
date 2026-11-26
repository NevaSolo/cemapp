@extends('layouts.cem')

@section('title', 'Historique des clients')
@section('subtitle', 'Tous les crédits accordés, en cours ou terminés')

@section('actions')
    <a href="{{ route('client.ancienRegister') }}" class="btn btn-cem"><i class="fas fa-plus me-1"></i><span class="d-none d-sm-inline">Ajouter un ancien client</span></a>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span class="me-auto">{{ $ancienClient->total() }} crédit(s)</span>
        <form class="d-flex gap-2" method="GET" action="{{ route('client.ancien') }}" role="search">
            <input type="search" name="search" value="{{ $recherche }}" class="form-control form-control-sm" style="min-width: 240px"
                   placeholder="ID client, IDP, compte, nom, observation…" aria-label="Rechercher">
            <button class="btn btn-sm btn-cem" type="submit"><i class="fas fa-search"></i><span class="visually-hidden">Rechercher</span></button>
            @if ($recherche)
                <a href="{{ route('client.ancien') }}" class="btn btn-sm btn-light" title="Effacer"><i class="fas fa-times"></i></a>
            @endif
        </form>
    </div>

    @if ($ancienClient->isEmpty())
        <div class="empty-state"><i class="fas fa-folder-open d-block"></i>{{ $recherche ? 'Aucun résultat pour cette recherche.' : 'Aucun client dans l\'historique.' }}</div>
    @else
        <div class="table-responsive">
            <table class="table table-app table-hover">
                <thead>
                <tr>
                    <th>Début</th>
                    <th>Client</th>
                    <th>Caution</th>
                    <th>Crédit</th>
                    <th class="text-end">Montant accordé</th>
                    <th class="text-end">Mensualité</th>
                    <th>Durée</th>
                    <th>Fin</th>
                    <th>Observation</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($ancienClient as $a)
                    @php
                        $couleur = match (mb_strtolower((string) $a->observation)) {
                            'impayer' => 'red', 'anticiper' => 'blue', 'terminé', 'termine' => 'green', 'en cours' => 'amber', default => 'gray',
                        };
                    @endphp
                    <tr>
                        <td class="text-nowrap">@datefr($a->date_debut_echeance)</td>
                        <td>
                            <div class="fw-semibold">{{ $a->nom_prenom_titulaire }}</div>
                            <div class="small text-muted">{{ $a->id_client }} · IDP {{ $a->idp ?: '—' }} · Cpte {{ $a->numero_compte }}</div>
                        </td>
                        <td><div>{{ $a->nom_prenom_caution }}</div><div class="small text-muted">{{ $a->adresse_caution }}</div></td>
                        <td>{{ $a->credit }}</td>
                        <td class="text-end text-nowrap">@ar($a->montant)</td>
                        <td class="text-end text-nowrap">@ar($a->mensualite)</td>
                        <td class="text-nowrap">{{ $a->duree }} mois</td>
                        <td class="text-nowrap">@datefr($a->date_fin_echeance)</td>
                        <td>@if ($a->observation)<span class="badge-soft {{ $couleur }}">{{ $a->observation }}</span>@else — @endif</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('client.ancienModifier', $a->id) }}" class="btn btn-sm btn-light btn-icon" title="Modifier"><i class="fas fa-edit"></i></a>
                            <form class="d-inline" method="POST" action="{{ route('delete.ancien', $a->id) }}"
                                  data-confirm="Supprimer {{ $a->nom_prenom_titulaire }} de l'historique ?" data-confirm-ok="Supprimer">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-light btn-icon text-danger" type="submit" title="Supprimer"><i class="far fa-trash-alt"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($ancienClient->hasPages())
            <div class="card-body border-top">{{ $ancienClient->links() }}</div>
        @endif
    @endif
</div>
@endsection
