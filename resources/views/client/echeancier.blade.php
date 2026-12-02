@extends('layouts.cem')

@section('title', 'Échéancier')
@section('subtitle', $client->nom_prenom_titulaire . ' · ' . $client->id_client . ' · ' . $client->credit)

@section('actions')
    <a href="{{ route('client.create', ['search' => $client->id_client]) }}" class="btn btn-light no-print"><i class="fas fa-arrow-left me-1"></i>Retour</a>
    <button type="button" class="btn btn-cem no-print" onclick="window.print()"><i class="fas fa-print me-1"></i>Imprimer</button>
@endsection

@section('content')
@php
    $avecInterets = $client->taux_interet !== null;
    $payees = collect($lignes)->where('statut', 'payee')->count();
@endphp
<div class="print-only mb-3">
    <img src="{{ asset('assets/img/Logo.png') }}" alt="" style="height: 60px" class="logo">
    <h1 class="h4 fw-bold mt-2 mb-0">Échéancier — {{ $client->nom_prenom_titulaire }}</h1>
    <div class="text-muted">{{ $client->id_client }} · compte {{ $client->numero_compte }} · édité le {{ now()->format('d/m/Y') }}</div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card p-3 h-100"><div class="stat-label">Capital accordé</div><div class="fs-5 fw-bold">@ar($client->montant)</div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3 h-100"><div class="stat-label">Intérêts</div>
        <div class="fs-5 fw-bold">{{ $avecInterets ? \App\Support\Format::ariary($client->interets) : '—' }}</div>
        <div class="small text-muted">{{ $avecInterets ? number_format((float) $client->taux_interet, 2, ',', ' ') . ' % par an, ' . $client->duree . ' mois' : 'ancien crédit sans taux' }}</div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3 h-100"><div class="stat-label">Mensualité</div><div class="fs-5 fw-bold" style="color: var(--cem)">@ar($client->mois ?: $client->mensualite)</div>
        <div class="small text-muted">{{ $client->duree }} échéances, du @datefr($lignes[0]['date'] ?? null) au @datefr(end($lignes)['date'] ?? null)</div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3 h-100"><div class="stat-label">Reste à payer</div><div class="fs-5 fw-bold">@ar($client->montant_accorde)</div>
        <div class="small text-muted">{{ $payees }} / {{ $client->duree }} mois payés{{ $anticipe ? ' · soldé par anticipation' : '' }}</div></div></div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-app mb-0 echeancier-table">
            <thead>
            <tr>
                <th>N°</th>
                <th>Date</th>
                @if ($avecInterets)
                    <th class="text-end">Capital</th>
                    <th class="text-end">Intérêts</th>
                @endif
                <th class="text-end">Mensualité</th>
                @if ($avecInterets)<th class="text-end">Capital restant</th>@endif
                <th>Statut</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($lignes as $l)
                <tr class="{{ $l['statut'] }}">
                    <td>{{ $l['numero'] }}</td>
                    <td>@datefr($l['date'])</td>
                    @if ($avecInterets)
                        <td class="text-end">@ar($l['capital'])</td>
                        <td class="text-end">@ar($l['interets'])</td>
                    @endif
                    <td class="text-end fw-semibold">@ar($l['mensualite'])</td>
                    @if ($avecInterets)<td class="text-end text-muted">@ar($l['capital_restant'])</td>@endif
                    <td>
                        @switch($l['statut'])
                            @case('payee') <span class="badge-soft green"><i class="fas fa-check me-1"></i>Payée</span> @break
                            @case('anticipe') <span class="badge-soft blue">Soldée (anticipation)</span> @break
                            @case('retard') <span class="badge-soft red">En retard</span> @break
                            @default <span class="badge-soft gray">À payer</span>
                        @endswitch
                    </td>
                </tr>
            @endforeach
            </tbody>
            @if ($avecInterets)
                <tfoot>
                <tr class="fw-bold">
                    <td colspan="2">Total</td>
                    <td class="text-end">@ar(collect($lignes)->sum('capital'))</td>
                    <td class="text-end">@ar(collect($lignes)->sum('interets'))</td>
                    <td class="text-end">@ar(collect($lignes)->sum('mensualite'))</td>
                    <td colspan="2"></td>
                </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
<p class="small text-muted mt-3">Montants hors pénalités de retard. En cas de retard, une pénalité de {{ $client->penalisation }} % de la mensualité est ajoutée par jour.</p>
@endsection
