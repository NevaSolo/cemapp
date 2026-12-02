@extends('layouts.cem')

@section('title', 'Crédits en cours')
@section('subtitle', now()->translatedFormat('l d F Y'))

@section('actions')
    <a href="{{ route('registerr') }}" class="btn btn-cem d-none d-sm-inline-block"><i class="fas fa-plus me-1"></i>Nouveau client</a>
@endsection

@section('content')
    {{-- Résumé du jour (notification à la première ouverture de la journée) --}}
    @if ($resumeDuJour && ($resumeDuJour['urgent'] || $resumeDuJour['bientot']))
        <div class="resume-jour mb-4">
            <div class="resume-icone"><i class="fas fa-bell"></i></div>
            <div class="flex-grow-1">
                <div class="fw-bold">Bonjour {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}, voici les relances du jour</div>
                <div class="resume-chiffres">
                    @if ($resumeDuJour['retard'])<a href="{{ route('relances.index', ['onglet' => 'retard']) }}"><b>{{ $resumeDuJour['retard'] }}</b> client(s) en retard</a>@endif
                    @if ($resumeDuJour['aujourdhui'])<a href="{{ route('relances.index', ['onglet' => 'aujourdhui']) }}"><b>{{ $resumeDuJour['aujourdhui'] }}</b> échéance(s) aujourd'hui</a>@endif
                    @if ($resumeDuJour['promesses'])<a href="{{ route('relances.index', ['onglet' => 'promesses']) }}"><b>{{ $resumeDuJour['promesses'] }}</b> promesse(s) à vérifier</a>@endif
                    @if ($resumeDuJour['bientot'])<a href="{{ route('relances.index', ['onglet' => 'bientot']) }}"><b>{{ $resumeDuJour['bientot'] }}</b> échéance(s) dans les {{ \App\Services\Recouvrement::JOURS_PROCHE }} jours</a>@endif
                </div>
            </div>
            <a href="{{ route('relances.index') }}" class="btn btn-cem text-nowrap"><i class="fas fa-phone-alt me-1"></i>Voir la liste</a>
            <button type="button" class="btn-close ms-1" aria-label="Fermer" onclick="this.closest('.resume-jour').remove()"></button>
        </div>
    @endif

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
                    <div class="card-header"><i class="fas fa-calendar-day text-success me-2"></i>Versements prévus aujourd'hui @if ($echeancesDuJour->count())<span class="text-muted fw-normal">({{ $echeancesDuJour->count() }})</span>@endif</div>
                    <ul class="list-group list-group-flush" style="max-height: 260px; overflow-y: auto;">
                        @forelse ($echeancesDuJour as $e)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <span class="text-truncate"><strong>{{ $e->client?->id_client }}</strong> · {{ $e->client?->nom_prenom_titulaire }}
                                    @if ($e->client?->telephone)<a href="{{ \App\Support\Telephone::lien($e->client->telephone) }}" class="small text-muted ms-1 text-decoration-none"><i class="fas fa-phone-alt"></i> {{ $e->client->telephone }}</a>@endif
                                </span>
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
                    <div class="card-header"><i class="fas fa-exclamation-triangle text-danger me-2"></i>Échéances en retard @if ($echeancesEnRetard->count())<span class="text-muted fw-normal">({{ $echeancesEnRetard->count() }})</span>@endif</div>
                    <ul class="list-group list-group-flush" style="max-height: 260px; overflow-y: auto;">
                        @forelse ($echeancesEnRetard as $e)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <span class="text-truncate"><strong>{{ $e->client?->id_client }}</strong> · {{ $e->client?->nom_prenom_titulaire }}
                                    @if ($e->client?->telephone)<a href="{{ \App\Support\Telephone::lien($e->client->telephone) }}" class="small text-muted ms-1 text-decoration-none"><i class="fas fa-phone-alt"></i> {{ $e->client->telephone }}</a>@endif
                                </span>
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
                        <th style="min-width: 110px">Progression</th>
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
                                <div class="d-flex align-items-center gap-2">
                                    @if ($client->photo)
                                        <a href="{{ route('client.photo', $client) }}?v={{ $client->updated_at?->timestamp }}" class="avatar-client avatar-zoom"
                                           data-galerie="identite-{{ $client->id }}" data-titre="Photo d'identité · {{ $client->nom_prenom_titulaire }}" title="Agrandir la photo">
                                            <img src="{{ route('client.photo', $client) }}?v={{ $client->updated_at?->timestamp }}" alt="Photo de {{ $client->nom_prenom_titulaire }}" loading="lazy">
                                        </a>
                                    @else
                                        <span class="avatar-client" title="Pas de photo d'identité">{{ $client->initiales() }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="fw-semibold">{{ $client->nom_prenom_titulaire }}</div>
                                        <div class="small text-muted">
                                            {{ $client->id_client }} · Cpte {{ $client->numero_compte }}
                                            @if ($client->pieces->isNotEmpty())
                                                · <span title="Pièces jointes"><i class="fas fa-paperclip"></i> {{ $client->pieces->count() }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge-soft {{ ['safidy' => 'red', 'avotra ainga' => 'blue', 'mihary' => 'green', 'roso' => 'amber', 'amboara' => 'gray'][mb_strtolower(trim($client->credit))] ?? 'gray' }}">{{ $client->credit }}</span></td>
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
                                    @if ($client->anticipe)
                                        <span class="badge-soft blue" title="Crédit soldé par remboursement anticipé"><i class="fas fa-forward me-1"></i>Anticipé</span>
                                    @else
                                        <span class="badge-soft green">Terminé</span>
                                    @endif
                                @elseif ($enRetard)
                                    <span class="badge-soft red" title="En retard">@datefr($prochaine->month_date)</span>
                                @elseif ($estAujourdhui)
                                    <span class="badge-soft amber">Aujourd'hui</span>
                                @else
                                    <span class="badge-soft gray">@datefr($prochaine->month_date)</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if (! $prochaine)
                                    <span class="small text-muted me-2" title="Plus aucune échéance à payer">
                                        <i class="fas fa-lock me-1"></i>{{ $client->anticipe ? 'Soldé par anticipation' : 'Crédit soldé' }}
                                    </span>
                                @else
                                <form class="d-inline" method="POST" action="{{ route('client.update', $client->id) }}"
                                      data-confirm="Enregistrer le paiement d'une mensualité ({{ \App\Support\Format::ariary($client->mensualite) }}) pour {{ $client->nom_prenom_titulaire }} ?"
                                      data-confirm-ok="Enregistrer le paiement">
                                    @csrf
                                    <button class="btn btn-sm btn-cem" type="submit" title="Enregistrer le paiement d'un mois">
                                        <i class="fas fa-check"></i><span class="d-none texte-xl ms-1">1 mois payé</span>
                                    </button>
                                </form>
                                <form class="d-inline" method="POST" action="{{ route('client.anticiper', $client->id) }}"
                                      data-confirm="Remboursement anticipé pour {{ $client->nom_prenom_titulaire }} : le client paie maintenant {{ \App\Support\Format::ariary(round((float) $client->montant_accorde * (1 + \App\Services\CreditService::TAUX_ANTICIPATION / 100), 2)) }} (reste {{ \App\Support\Format::ariary($client->montant_accorde) }} + {{ \App\Services\CreditService::TAUX_ANTICIPATION }} % de frais). Le crédit sera soldé et clôturé. Continuer ?"
                                      data-confirm-ok="Anticiper">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-cem" type="submit" title="Remboursement anticipé">
                                        <i class="fas fa-forward"></i>
                                    </button>
                                </form>
                                @endif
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
                                            <dt>Téléphone</dt><dd>@if ($client->telephone)<a href="{{ \App\Support\Telephone::lien($client->telephone) }}">{{ $client->telephone }}</a>@else — @endif</dd>
                                            <dt>Profession</dt><dd>{{ $client->profession ?: '—' }}</dd>
                                            <dt>Entreprise</dt><dd>{{ $client->entreprise ?: '—' }}</dd>
                                            <dt>Statut</dt><dd>{{ $client->statut ? ucfirst($client->statut) : '—' }}</dd>
                                            <dt>Ancienneté</dt><dd>{{ $client->anciennete ?: '—' }}</dd>
                                            <dt>Banque en cours</dt><dd>{{ $client->encours ?: '—' }}</dd>
                                        </dl>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-section-title">Crédit</div>
                                        <dl class="kv">
                                            <dt>Montant demandé</dt><dd>@ar($client->montant_demande)</dd>
                                            <dt>Montant accordé</dt><dd>@ar($client->montant)</dd>
                                            @if ($client->taux_interet !== null)
                                                <dt>Taux d'intérêt</dt><dd>{{ number_format((float) $client->taux_interet, 2, ',', ' ') }} % par an</dd>
                                                <dt>Intérêts</dt><dd>@ar($client->interets)</dd>
                                                <dt>Total à rembourser</dt><dd class="fw-semibold">@ar((float) $client->montant + (float) $client->interets)</dd>
                                            @endif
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
                                            <dt>Téléphone</dt><dd>@if ($client->telephone_caution)<a href="{{ \App\Support\Telephone::lien($client->telephone_caution) }}">{{ $client->telephone_caution }}</a>@else — @endif</dd>
                                            <dt>Lien</dt><dd>{{ $client->lien ?: '—' }}</dd>
                                            <dt>Garantie</dt><dd>{{ $client->garantie ?: '—' }}</dd>
                                            <dt>État</dt><dd>{{ ['Bonne etat' => 'Bon état', 'moyenne_etat' => 'État moyen', 'mauvaise_etat' => 'Mauvais état'][$client->etat] ?? ($client->etat ?: '—') }}</dd>
                                            <dt>Détail</dt><dd>{{ $client->detail ?: '—' }}</dd>
                                        </dl>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-section-title">Photo et pièces jointes ({{ $client->pieces->count() + ($client->photo ? 1 : 0) }})</div>
                                        @if ($client->photo || $client->pieces->isNotEmpty())
                                            @php $galerie = 'client-' . $client->id; @endphp
                                            <div class="galerie mb-3">
                                                @if ($client->photo)
                                                    <a href="{{ route('client.photo', $client) }}?v={{ $client->updated_at?->timestamp }}" class="galerie-item galerie-portrait"
                                                       data-galerie="{{ $galerie }}" data-titre="Photo d'identité · {{ $client->nom_prenom_titulaire }}">
                                                        <img src="{{ route('client.photo', $client) }}?v={{ $client->updated_at?->timestamp }}" alt="Photo d'identité" loading="lazy">
                                                        <span class="galerie-legende"><i class="fas fa-id-badge me-1"></i>Photo d'identité</span>
                                                    </a>
                                                @endif
                                                @foreach ($client->pieces as $piece)
                                                    @if ($piece->estImage())
                                                        <a href="{{ route('client.piece', $piece) }}" class="galerie-item" data-galerie="{{ $galerie }}"
                                                           data-titre="{{ $piece->nom_original }}" data-telecharger="{{ route('client.piece', ['piece' => $piece, 'telecharger' => 1]) }}">
                                                            <img src="{{ route('client.piece', $piece) }}" alt="" loading="lazy">
                                                            <span class="galerie-legende" title="{{ $piece->nom_original }}">{{ $piece->nom_original }}</span>
                                                        </a>
                                                    @else
                                                        <a href="{{ route('client.piece', $piece) }}" target="_blank" rel="noopener" class="galerie-item galerie-fichier"
                                                           title="Ouvrir {{ $piece->nom_original }} · {{ $piece->tailleLisible() }}">
                                                            <i class="far {{ $piece->icone() }}"></i>
                                                            <span class="galerie-legende">{{ $piece->nom_original }}</span>
                                                        </a>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-muted mb-3">Aucune · <a href="{{ route('client.edit', $client->id) }}">en ajouter</a></div>
                                        @endif
                                    </div>
                                    <div class="col-12">
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                            <div class="form-section-title mb-0">Suivi du recouvrement ({{ $client->relances->count() }})</div>
                                            @include('partials.bouton-relance', ['client' => $client])
                                        </div>
                                        @forelse ($client->relances->take(5) as $r)
                                            <div class="relance-histo">
                                                <span class="badge-soft {{ $r->couleur() }} text-nowrap"><i class="fas {{ $r->icone() }} me-1"></i>{{ $r->libelle() }}</span>
                                                <span class="text-muted small text-nowrap">{{ $r->created_at->format('d/m/Y H:i') }} · {{ $r->user_nom }}</span>
                                                @if ($r->type === 'promesse')
                                                    <span class="small {{ $r->promesseNonTenue() ? 'text-danger' : ($r->statut_promesse === 'tenue' ? 'text-success' : '') }}">
                                                        paiera le @datefr($r->promesse_date){{ $r->promesse_montant ? ' · ' . \App\Support\Format::ariary($r->promesse_montant) : '' }}
                                                        — {{ $r->statut_promesse === 'tenue' ? 'tenue ✓' : ($r->promesseNonTenue() ? 'non tenue' : 'en attente') }}
                                                    </span>
                                                @endif
                                                @if ($r->commentaire)<span class="small">« {{ $r->commentaire }} »</span>@endif
                                            </div>
                                        @empty
                                            <div class="text-muted mb-3">Aucune relance notée.</div>
                                        @endforelse
                                        @if ($client->relances->count() > 5)
                                            <a href="{{ route('relances.index', ['onglet' => 'retard', 'search' => $client->id_client]) }}" class="small">Voir les {{ $client->relances->count() }} relances</a>
                                        @endif
                                        <div class="mb-3"></div>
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
                                            <a href="{{ route('client.echeancier', $client->id) }}" class="btn btn-sm btn-light"><i class="fas fa-list-ol me-1"></i>Échéancier</a>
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
