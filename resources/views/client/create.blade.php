@extends('layouts.cem')

@section('title', 'Crédits en cours')
@section('subtitle', now()->translatedFormat('l d F Y'))

@section('actions')
    <a href="{{ route('registerr') }}" class="btn btn-cem d-none d-sm-inline-block"><i class="fas fa-plus me-1"></i>Nouveau client</a>
@endsection

@section('content')
    {{-- Indicateurs --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <span class="stat-icon blue"><i class="fas fa-users"></i></span>
                <div><div class="stat-label">Crédits en cours</div><div class="stat-value">{{ $stats['clients'] }}</div></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <span class="stat-icon green"><i class="fas fa-calendar-day"></i></span>
                <div><div class="stat-label">Échéances du jour</div><div class="stat-value">{{ $stats['aujourdhui'] }}</div></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <span class="stat-icon"><i class="fas fa-exclamation-triangle"></i></span>
                <div><div class="stat-label">Clients en retard</div><div class="stat-value">{{ $stats['retard'] }}</div></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <span class="stat-icon amber"><i class="fas fa-coins"></i></span>
                <div class="min-w-0"><div class="stat-label">Reste à recouvrer</div><div class="stat-value text-truncate fs-5">@ar($stats['reste'])</div></div>
            </div>
        </div>
    </div>

    {{-- Échéances du jour / en retard --}}
    @if ($echeancesDuJour->isNotEmpty() || $echeancesEnRetard->isNotEmpty())
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><i class="fas fa-calendar-day text-success me-2"></i>Versements prévus aujourd'hui</div>
                    <ul class="list-group list-group-flush">
                        @forelse ($echeancesDuJour as $e)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <span class="text-truncate"><strong>{{ $e->client?->id_client }}</strong> · {{ $e->client?->nom_prenom_titulaire }}</span>
                                <span class="text-nowrap">@ar($e->client?->mensualite)</span>
                            </li>
                        @empty
                            <li class="list-group-item text-muted">Aucun versement prévu aujourd'hui.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><i class="fas fa-exclamation-triangle text-danger me-2"></i>Échéances en retard</div>
                    <ul class="list-group list-group-flush" style="max-height: 260px; overflow-y: auto;">
                        @forelse ($echeancesEnRetard as $e)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <span class="text-truncate"><strong>{{ $e->client?->id_client }}</strong> · {{ $e->client?->nom_prenom_titulaire }}</span>
                                <span class="badge-soft red text-nowrap">@datefr($e->month_date) · {{ \Carbon\Carbon::parse($e->month_date)->diffInDays(today()) }} j</span>
                            </li>
                        @empty
                            <li class="list-group-item text-muted">Aucun retard. 👍</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- Liste des clients --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center gap-2">
            <span class="me-auto">Liste des clients <span class="text-muted fw-normal">({{ $clients->total() }})</span></span>
            <form class="d-flex flex-wrap gap-2" method="GET" action="{{ route('client.create') }}" role="search">
                <input type="search" name="search" value="{{ $recherche }}" class="form-control form-control-sm" style="min-width: 220px"
                       placeholder="ID client, IDP, compte, nom…" aria-label="Rechercher">
                <select name="credit" class="form-select form-select-sm" style="width: auto" aria-label="Type de crédit" onchange="this.form.submit()">
                    <option value="">Tous les crédits</option>
                    @foreach ($typesCredit as $t)
                        <option value="{{ $t }}" @selected($typeCredit === $t)>{{ $t }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-cem" type="submit"><i class="fas fa-search"></i><span class="visually-hidden">Rechercher</span></button>
                @if ($recherche || $typeCredit)
                    <a href="{{ route('client.create') }}" class="btn btn-sm btn-light" title="Effacer les filtres"><i class="fas fa-times"></i></a>
                @endif
            </form>
        </div>

        @if ($clients->isEmpty())
            <div class="empty-state">
                <i class="fas fa-folder-open d-block"></i>
                @if ($recherche || $typeCredit)
                    Aucun client ne correspond à votre recherche.
                @else
                    Aucun crédit en cours. <a href="{{ route('registerr') }}">Ajouter un client</a>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-app table-hover">
                    <thead>
                    <tr>
                        <th>Client</th>
                        <th>Crédit</th>
                        <th class="text-end">Mensualité</th>
                        <th class="text-end">Reste</th>
                        <th style="min-width: 140px">Progression</th>
                        <th>Prochaine échéance</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($clients as $client)
                        @php
                            $restantes = $client->dates;
                            $prochaine = $restantes->first();
                            $duree = max(1, (int) $client->duree);
                            $payees = max(0, $duree - $restantes->count());
                            $enRetard = $prochaine && \Carbon\Carbon::parse($prochaine->month_date)->lt(today());
                            $estAujourdhui = $prochaine && \Carbon\Carbon::parse($prochaine->month_date)->isToday();
                        @endphp
                        <tr>
                            <td class="min-w-0">
                                <div class="fw-semibold">{{ $client->nom_prenom_titulaire }}</div>
                                <div class="small text-muted">{{ $client->id_client }} · Cpte {{ $client->numero_compte }}</div>
                            </td>
                            <td><span class="badge-soft {{ strcasecmp($client->credit, 'Safidy') === 0 ? 'red' : 'blue' }}">{{ $client->credit }}</span></td>
                            <td class="text-end text-nowrap">
                                @ar($client->mensualite)
                                @if ($client->mois && (float) $client->mensualite > (float) $client->mois)
                                    <div class="small text-danger">dont pénalités @ar((float) $client->mensualite - (float) $client->mois)</div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap fw-semibold">@ar($client->montant_accorde)</td>
                            <td>
                                <div class="d-flex justify-content-between small text-muted mb-1"><span>{{ $payees }}/{{ $duree }}</span><span>{{ round($payees / $duree * 100) }} %</span></div>
                                <div class="progress progress-cem"><div class="progress-bar" style="width: {{ $payees / $duree * 100 }}%"></div></div>
                            </td>
                            <td class="text-nowrap">
                                @if (! $prochaine)
                                    <span class="badge-soft green">Terminé</span>
                                @elseif ($enRetard)
                                    <span class="badge-soft red" title="En retard">@datefr($prochaine->month_date)</span>
                                @elseif ($estAujourdhui)
                                    <span class="badge-soft amber">Aujourd'hui</span>
                                @else
                                    <span class="badge-soft gray">@datefr($prochaine->month_date)</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <form class="d-inline" method="POST" action="{{ route('client.update', $client->id) }}"
                                      data-confirm="Enregistrer le paiement d'une mensualité ({{ \App\Support\Format::ariary($client->mensualite) }}) pour {{ $client->nom_prenom_titulaire }} ?"
                                      data-confirm-ok="Enregistrer le paiement">
                                    @csrf
                                    <button class="btn btn-sm btn-cem" type="submit" @disabled(! $prochaine) title="Enregistrer le paiement d'un mois">
                                        <i class="fas fa-check"></i><span class="d-none d-xxl-inline ms-1">1 mois payé</span>
                                    </button>
                                </form>
                                <form class="d-inline" method="POST" action="{{ route('client.anticiper', $client->id) }}"
                                      data-confirm="Remboursement anticipé pour {{ $client->nom_prenom_titulaire }} : toutes les échéances restantes seront soldées, avec {{ \App\Services\CreditService::TAUX_ANTICIPATION }} % de frais. Continuer ?"
                                      data-confirm-ok="Anticiper">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-cem" type="submit" @disabled(! $prochaine) title="Remboursement anticipé">
                                        <i class="fas fa-forward"></i>
                                    </button>
                                </form>
                                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#details-{{ $client->id }}"
                                        aria-expanded="false" aria-controls="details-{{ $client->id }}" title="Détails">
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </td>
                        </tr>
                        <tr class="collapse" id="details-{{ $client->id }}">
                            <td colspan="7" class="bg-light">
                                <div class="row g-4 py-2">
                                    <div class="col-md-4">
                                        <div class="form-section-title">Compte</div>
                                        <dl class="kv">
                                            <dt>IDP</dt><dd>{{ $client->idp }}</dd>
                                            <dt>Date de naissance</dt><dd>@datefr($client->date_naissance)</dd>
                                            <dt>Adresse</dt><dd>{{ $client->adresse_titulaire }}</dd>
                                            <dt>Profession</dt><dd>{{ $client->profession ?: '—' }}</dd>
                                            <dt>Entreprise</dt><dd>{{ $client->entreprise ?: '—' }}</dd>
                                            <dt>Statut</dt><dd>{{ $client->statut ?: '—' }}</dd>
                                            <dt>Ancienneté</dt><dd>{{ $client->anciennete ?: '—' }}</dd>
                                            <dt>Banque en cours</dt><dd>{{ $client->encours ?: '—' }}</dd>
                                        </dl>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-section-title">Crédit</div>
                                        <dl class="kv">
                                            <dt>Montant demandé</dt><dd>@ar($client->montant_demande)</dd>
                                            <dt>Montant accordé</dt><dd>@ar($client->montant)</dd>
                                            <dt>Mensualité de base</dt><dd>@ar($client->mois ?: $client->mensualite)</dd>
                                            <dt>Début</dt><dd>@datefr($client->date_debut_echeance)</dd>
                                            <dt>Fin</dt><dd>@datefr($client->date_fin_echeance)</dd>
                                            <dt>Durée</dt><dd>{{ $client->duree }} mois</dd>
                                            <dt>Pénalité / jour</dt><dd>{{ $client->penalisation }} %</dd>
                                        </dl>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-section-title">Caution &amp; garantie</div>
                                        <dl class="kv">
                                            <dt>Caution</dt><dd>{{ $client->nom_prenom_caution }}</dd>
                                            <dt>Adresse</dt><dd>{{ $client->adresse_caution }}</dd>
                                            <dt>Lien</dt><dd>{{ $client->lien ?: '—' }}</dd>
                                            <dt>Garantie</dt><dd>{{ $client->garantie ?: '—' }}</dd>
                                            <dt>État</dt><dd>{{ $client->etat ?: '—' }}</dd>
                                            <dt>Détail</dt><dd>{{ $client->detail ?: '—' }}</dd>
                                        </dl>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-section-title">Échéances restantes ({{ $restantes->count() }})</div>
                                        <div class="d-flex flex-wrap gap-1 mb-3">
                                            @forelse ($restantes as $d)
                                                @php $passee = \Carbon\Carbon::parse($d->month_date)->lt(today()); @endphp
                                                <span class="badge-soft {{ $passee ? 'red' : 'gray' }}">@datefr($d->month_date)</span>
                                            @empty
                                                <span class="text-muted">Aucune</span>
                                            @endforelse
                                        </div>
                                        <div class="d-flex gap-2">
                                            <a href="{{ route('client.edit', $client->id) }}" class="btn btn-sm btn-light"><i class="fas fa-edit me-1"></i>Modifier</a>
                                            <a href="{{ route('client.observation', ['search' => $client->id_client]) }}" class="btn btn-sm btn-light"><i class="fas fa-eye me-1"></i>Observations</a>
                                            <form method="POST" action="{{ route('delete.client', $client->id) }}" class="ms-auto"
                                                  data-confirm="Supprimer définitivement {{ $client->nom_prenom_titulaire }} ainsi que ses échéances et observations ?"
                                                  data-confirm-ok="Supprimer">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="far fa-trash-alt me-1"></i>Supprimer</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($clients->hasPages())
                <div class="card-body border-top">{{ $clients->links() }}</div>
            @endif
        @endif
    </div>
@endsection
