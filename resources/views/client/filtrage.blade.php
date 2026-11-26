@extends('layouts.cem')

@section('title', 'Crédits accordés · ' . $libelle)
@section('subtitle', $clientCount . ' crédit(s) · ' . \App\Support\Format::ariary($totalMontant))

@section('actions')
    <a href="{{ route('client.statistique') }}" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Statistiques</a>
@endsection

@section('content')
<div class="card">
    @if ($clients->isEmpty())
        <div class="empty-state"><i class="fas fa-search d-block"></i>Aucun crédit accordé sur cette période.</div>
    @else
        <div class="table-responsive">
            <table class="table table-app table-hover">
                <thead>
                <tr>
                    <th>Début</th>
                    <th>Client</th>
                    <th>Crédit</th>
                    <th class="text-end">Montant demandé</th>
                    <th class="text-end">Montant accordé</th>
                    <th class="text-end">Mensualité</th>
                    <th>Durée</th>
                    <th>Fin</th>
                    <th>Observation</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($clients as $c)
                    <tr>
                        <td class="text-nowrap">@datefr($c->date_debut_echeance)</td>
                        <td>
                            <div class="fw-semibold">{{ $c->nom_prenom_titulaire }}</div>
                            <div class="small text-muted">{{ $c->id_client }} · Cpte {{ $c->numero_compte }} · {{ $c->adresse_titulaire }}</div>
                        </td>
                        <td>{{ $c->credit }}</td>
                        <td class="text-end text-nowrap">@ar($c->montant_demande)</td>
                        <td class="text-end text-nowrap">@ar($c->montant)</td>
                        <td class="text-end text-nowrap">@ar($c->mensualite)</td>
                        <td class="text-nowrap">{{ $c->duree }} mois</td>
                        <td class="text-nowrap">@datefr($c->date_fin_echeance)</td>
                        <td>{{ $c->observation ?: '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
