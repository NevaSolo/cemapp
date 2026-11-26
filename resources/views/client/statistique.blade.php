@extends('layouts.cem')

@section('title', 'Statistiques des crédits')
@section('subtitle', $annee ? 'Année ' . $annee : 'Toutes les années · graphique sur les 12 derniers mois')

@section('actions')
    <form method="GET" action="{{ route('client.statistique') }}">
        <select name="annee" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Année">
            <option value="">Toutes les années</option>
            @foreach ($annees as $a)
                <option value="{{ $a }}" @selected($annee == $a)>{{ $a }}</option>
            @endforeach
        </select>
    </form>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <span class="stat-icon blue"><i class="fas fa-file-invoice-dollar"></i></span>
                <div><div class="stat-label">Crédits accordés</div><div class="stat-value">{{ $totalCredits }}</div></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card">
                <span class="stat-icon amber"><i class="fas fa-coins"></i></span>
                <div class="min-w-0"><div class="stat-label">Montant total</div><div class="stat-value fs-5 text-truncate">@ar($totalMontant)</div></div>
            </div>
        </div>
        @foreach ($parType->take(2) as $t)
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card">
                    <span class="stat-icon {{ $loop->first ? '' : 'green' }}"><i class="fas fa-tag"></i></span>
                    <div class="min-w-0"><div class="stat-label">{{ $t['type'] }}</div>
                        <div class="stat-value">{{ $t['nombre'] }} <span class="fs-6 text-muted fw-normal">· {{ $totalCredits ? round($t['nombre'] / $totalCredits * 100) : 0 }} %</span></div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header">Nouveaux crédits par mois</div>
                <div class="card-body"><div style="height: 320px"><canvas id="graphMensuel" aria-label="Nombre de crédits par mois" role="img"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header">Répartition par type</div>
                <div class="card-body">
                    @if ($totalCredits)
                        <div style="height: 260px"><canvas id="graphTypes" aria-label="Répartition des crédits par type" role="img"></canvas></div>
                    @else
                        <div class="empty-state">Aucune donnée.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Par type de crédit</div>
                <div class="table-responsive">
                    <table class="table table-app">
                        <thead><tr><th>Crédit</th><th class="text-end">Nombre</th><th class="text-end">Montant total</th></tr></thead>
                        <tbody>
                        @forelse ($parType as $t)
                            <tr><td>{{ $t['type'] }}</td><td class="text-end">{{ $t['nombre'] }}</td><td class="text-end text-nowrap">@ar($t['montant'])</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-muted text-center">Aucune donnée.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Par année</div>
                <div class="table-responsive">
                    <table class="table table-app">
                        <thead><tr><th>Année</th><th class="text-end">Nombre</th><th class="text-end">Montant total</th></tr></thead>
                        <tbody>
                        @forelse ($parAnnee as $a)
                            <tr @class(['table-active' => $annee == $a['annee']])>
                                <td><a href="{{ route('client.statistique', ['annee' => $a['annee']]) }}">{{ $a['annee'] }}</a></td>
                                <td class="text-end">{{ $a['nombre'] }}</td>
                                <td class="text-end text-nowrap">@ar($a['montant'])</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted text-center">Aucune donnée.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Rechercher les crédits accordés sur une période</div>
        <div class="card-body">
            <form method="GET" action="{{ route('client.search') }}" class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="annee_mois">Un mois</label>
                    <input type="month" class="form-control" id="annee_mois" name="annee_mois" value="{{ request('annee_mois') }}">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="annee_mois_jours">Ou un jour</label>
                    <input type="date" class="form-control" id="annee_mois_jours" name="annee_mois_jours" value="{{ request('annee_mois_jours') }}">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="date_debut">Ou du</label>
                    <input type="date" class="form-control" id="date_debut" name="date_debut" value="{{ request('date_debut') }}">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="date_fin">au</label>
                    <input type="date" class="form-control" id="date_fin" name="date_fin" value="{{ request('date_fin') }}">
                </div>
                <div class="col-lg-2">
                    <button class="btn btn-cem w-100" type="submit"><i class="fas fa-search me-1"></i>Rechercher</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/chart.min.js') }}"></script>
<script>
(function () {
    var palette = ['#e50006', '#1a56db', '#15803d', '#b45309', '#7c3aed', '#0e7490'];
    var g = @json($graphique);

    var mensuel = document.getElementById('graphMensuel');
    if (mensuel) {
        new Chart(mensuel, {
            type: 'bar',
            data: {
                labels: g.labels,
                datasets: g.series.map(function (s, i) {
                    return { label: s.label, data: s.data, backgroundColor: palette[i % palette.length], borderWidth: 0 };
                })
            },
            options: {
                maintainAspectRatio: false,
                legend: { position: 'bottom' },
                tooltips: {
                    mode: 'index', intersect: false,
                    callbacks: {
                        footer: function (items) {
                            var m = g.montants[items[0].index] || 0;
                            return 'Montant : ' + m.toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' Ar';
                        }
                    }
                },
                scales: {
                    xAxes: [{ stacked: true, gridLines: { display: false } }],
                    yAxes: [{ stacked: true, ticks: { beginAtZero: true, precision: 0 } }]
                }
            }
        });
    }

    var types = document.getElementById('graphTypes');
    if (types) {
        var parType = @json($parType);
        new Chart(types, {
            type: 'doughnut',
            data: {
                labels: parType.map(function (t) { return t.type; }),
                datasets: [{
                    data: parType.map(function (t) { return t.nombre; }),
                    backgroundColor: parType.map(function (t, i) { return palette[i % palette.length]; }),
                    borderWidth: 2
                }]
            },
            options: { maintainAspectRatio: false, legend: { position: 'bottom' }, cutoutPercentage: 60 }
        });
    }
})();
</script>
@endpush
