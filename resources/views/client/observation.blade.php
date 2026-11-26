@extends('layouts.cem')

@section('title', 'Observations')
@section('subtitle', 'Paiements, impayés et remboursements anticipés')

@section('content')
    @php
        $situations = [
            \App\Services\CreditService::OBS_PAYE => ['Paiement effectué', 'green', 'fa-check-circle', $observationsCount['payer']],
            \App\Services\CreditService::OBS_IMPAYE => ['Impayé', 'red', 'fa-exclamation-circle', $observationsCount['impayes']],
            \App\Services\CreditService::OBS_ANTICIPE => ['Anticipé', 'blue', 'fa-forward', $observationsCount['anticipations']],
        ];
        $badge = function ($s) use ($situations) {
            foreach ($situations as $cle => $info) {
                if (strcasecmp($cle, (string) $s) === 0) return $info;
            }
            return [$s, 'gray', 'fa-circle', 0];
        };
    @endphp

    <div class="row g-3 mb-4">
        @foreach ($situations as $cle => [$libelle, $couleur, $icone, $total])
            <div class="col-md-4">
                <a href="{{ route('client.observation', ['situation' => $cle]) }}" class="card stat-card text-decoration-none text-reset">
                    <span class="stat-icon {{ $couleur === 'red' ? '' : $couleur }}"><i class="fas {{ $icone }}"></i></span>
                    <div><div class="stat-label">{{ $libelle }}</div><div class="stat-value">{{ $total }}</div></div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header">
            <form class="row g-2 align-items-center" method="GET" action="{{ route('client.observation') }}" role="search">
                <div class="col-md-5">
                    <input type="search" name="search" value="{{ $recherche }}" class="form-control form-control-sm" placeholder="ID client, nom, n° de compte, date de naissance…" aria-label="Client">
                </div>
                <div class="col-md-3">
                    <select name="situation" class="form-select form-select-sm" aria-label="Situation">
                        <option value="">Toutes les situations</option>
                        @foreach ($situations as $cle => [$libelle])
                            <option value="{{ $cle }}" @selected(strcasecmp((string) $situation, $cle) === 0)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm" aria-label="Date">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-sm btn-cem flex-fill" type="submit"><i class="fas fa-search me-1"></i>Filtrer</button>
                    @if ($recherche || $situation || $date)
                        <a href="{{ route('client.observation') }}" class="btn btn-sm btn-light" title="Effacer"><i class="fas fa-times"></i></a>
                    @endif
                </div>
            </form>
        </div>

        @if ($observations->isEmpty())
            <div class="empty-state"><i class="fas fa-eye-slash d-block"></i>Aucune observation pour ces critères.</div>
        @else
            <div class="table-responsive">
                <table class="table table-app table-hover">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Situation</th>
                        <th class="text-end">Retard</th>
                        <th class="text-end">Taux</th>
                        <th class="text-end">Montant (pénalité / frais)</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($observations as $o)
                        @php [$libelle, $couleur] = $badge($o->situation); @endphp
                        <tr>
                            <td class="text-nowrap">@datefr($o->date_observation)</td>
                            <td>
                                @if ($o->client)
                                    <div class="fw-semibold">{{ $o->client->nom_prenom_titulaire }}</div>
                                    <div class="small text-muted">{{ $o->client->id_client }}</div>
                                @else
                                    <span class="text-muted">Client supprimé</span>
                                @endif
                            </td>
                            <td><span class="badge-soft {{ $couleur }}">{{ $libelle }}</span></td>
                            <td class="text-end text-nowrap">{{ $o->nb_retard ? $o->nb_retard . ' j' : '—' }}</td>
                            <td class="text-end text-nowrap">{{ (float) $o->pourcentage_penalisation ? rtrim(rtrim(number_format((float) $o->pourcentage_penalisation, 2, ',', ' '), '0'), ',') . ' %' : '—' }}</td>
                            <td class="text-end text-nowrap">{{ (float) $o->penalisation ? \App\Support\Format::ariary($o->penalisation) : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($observations->hasPages())
                <div class="card-body border-top">{{ $observations->links() }}</div>
            @endif
        @endif
    </div>
@endsection
