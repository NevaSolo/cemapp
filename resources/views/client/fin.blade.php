@extends('layouts.cem')

@section('title', 'Fin de terme')
@section('subtitle', 'Clients ayant terminé de rembourser leur crédit')

@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span class="me-auto">{{ $finTermes->total() }} crédit(s) terminé(s)</span>
        <form class="d-flex gap-2" method="GET" action="{{ route('clients.fin') }}" role="search">
            <input type="search" name="search" value="{{ $recherche }}" class="form-control form-control-sm" style="min-width: 220px"
                   placeholder="ID client, IDP, compte, nom…" aria-label="Rechercher">
            <button class="btn btn-sm btn-cem" type="submit"><i class="fas fa-search"></i><span class="visually-hidden">Rechercher</span></button>
            @if ($recherche)
                <a href="{{ route('clients.fin') }}" class="btn btn-sm btn-light" title="Effacer"><i class="fas fa-times"></i></a>
            @endif
        </form>
    </div>

    @if ($finTermes->isEmpty())
        <div class="empty-state"><i class="fas fa-calendar-check d-block"></i>{{ $recherche ? 'Aucun résultat pour cette recherche.' : 'Aucun crédit terminé pour le moment.' }}</div>
    @else
        <div class="table-responsive">
            <table class="table table-app table-hover">
                <thead>
                <tr>
                    <th>Client</th>
                    <th>Crédit</th>
                    <th class="text-end">Montant accordé</th>
                    <th class="text-end">Mensualité</th>
                    <th>Période</th>
                    <th>Caution</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($finTermes as $f)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $f->nom_prenom_titulaire }}</div>
                            <div class="small text-muted">{{ $f->id_client }} · IDP {{ $f->idp ?: '—' }} · Cpte {{ $f->numero_compte }}</div>
                        </td>
                        <td>{{ $f->credit }}</td>
                        <td class="text-end text-nowrap">@ar($f->montant_accorde ?: $f->montant)</td>
                        <td class="text-end text-nowrap">@ar($f->mensualite)</td>
                        <td class="text-nowrap">@datefr($f->date_debut_echeance) → @datefr($f->date_fin_echeance)<div class="small text-muted">{{ $f->duree }} mois</div></td>
                        <td><div>{{ $f->nom_prenom_caution }}</div><div class="small text-muted">{{ $f->lien }}</div></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-light btn-icon" type="button" data-bs-toggle="collapse" data-bs-target="#fin-{{ $f->id }}" title="Détails"><i class="fas fa-chevron-down"></i></button>
                            <form class="d-inline" method="POST" action="{{ route('delete.fin', $f->id) }}"
                                  data-confirm="Supprimer la fiche « fin de terme » de {{ $f->nom_prenom_titulaire }} ?" data-confirm-ok="Supprimer">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-light btn-icon text-danger" type="submit" title="Supprimer"><i class="far fa-trash-alt"></i></button>
                            </form>
                        </td>
                    </tr>
                    <tr class="collapse" id="fin-{{ $f->id }}">
                        <td colspan="7" class="bg-light">
                            <div class="row g-4 py-2">
                                <div class="col-md-4">
                                    <dl class="kv">
                                        <dt>Date de naissance</dt><dd>@datefr($f->date_naissance)</dd>
                                        <dt>Adresse</dt><dd>{{ $f->adresse_titulaire }}</dd>
                                        <dt>Profession</dt><dd>{{ $f->profession ?: '—' }}</dd>
                                        <dt>Entreprise</dt><dd>{{ $f->entreprise ?: '—' }}</dd>
                                        <dt>Statut</dt><dd>{{ $f->statut ?: '—' }}</dd>
                                    </dl>
                                </div>
                                <div class="col-md-4">
                                    <dl class="kv">
                                        <dt>Montant demandé</dt><dd>@ar($f->montant_demande)</dd>
                                        <dt>Crédit en cours ailleurs</dt><dd>{{ $f->encours ?: '—' }}</dd>
                                        <dt>Ancienneté</dt><dd>{{ $f->anciennete ?: '—' }}</dd>
                                    </dl>
                                </div>
                                <div class="col-md-4">
                                    <dl class="kv">
                                        <dt>Adresse caution</dt><dd>{{ $f->adresse_caution }}</dd>
                                        <dt>Garantie</dt><dd>{{ $f->garantie ?: '—' }}</dd>
                                        <dt>État</dt><dd>{{ $f->etat ?: '—' }}</dd>
                                        <dt>Détail</dt><dd>{{ $f->detail ?: '—' }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($finTermes->hasPages())
            <div class="card-body border-top">{{ $finTermes->links() }}</div>
        @endif
    @endif
</div>
@endsection
