@extends('layouts.cem')

@section('title', 'À relancer')
@section('subtitle', 'Clients à contacter : retards, échéances du jour et des ' . \App\Services\Recouvrement::JOURS_PROCHE . ' prochains jours, promesses de paiement')

@section('content')
    {{-- Onglets --}}
    <div class="relance-onglets mb-3">
        @foreach (\App\Services\Recouvrement::ONGLETS as $cle => [$libelle, $icone, $couleur])
            <a href="{{ route('relances.index', ['onglet' => $cle]) }}" @class(['relance-onglet', 'actif' => $onglet === $cle])>
                <i class="fas {{ $icone }}"></i>
                <span>{{ $libelle }}</span>
                <span class="badge-soft {{ $compteurs[$cle] ? $couleur : 'gray' }}">{{ $compteurs[$cle] }}</span>
            </a>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center gap-2 justify-content-between">
            <span class="fw-semibold">
                @switch($onglet)
                    @case('retard') Clients ayant au moins une échéance dépassée — du plus ancien retard au plus récent @break
                    @case('aujourdhui') Clients dont l'échéance tombe aujourd'hui @break
                    @case('bientot') Échéances des {{ \App\Services\Recouvrement::JOURS_PROCHE }} prochains jours : un rappel avant la date évite le retard @break
                    @case('promesses') Promesses de paiement arrivées à leur date sans paiement enregistré @break
                @endswitch
            </span>
            <form method="GET" action="{{ route('relances.index') }}" class="d-flex gap-2">
                <input type="hidden" name="onglet" value="{{ $onglet }}">
                <input type="search" name="search" value="{{ $recherche }}" class="form-control form-control-sm" placeholder="Nom, ID client, compte…" style="min-width: 220px">
                <button class="btn btn-sm btn-cem" type="submit" title="Rechercher"><i class="fas fa-search"></i></button>
            </form>
        </div>

        @if ($clients->isEmpty())
            <div class="text-center text-muted py-5">
                <i class="fas fa-check-circle fa-2x mb-2 d-block text-success opacity-75"></i>
                Personne à relancer dans cette liste. 👍
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-app table-hover mb-0 align-middle relance-table">
                    <thead>
                    <tr>
                        <th>Client</th>
                        <th>Contacts</th>
                        <th>{{ $onglet === 'promesses' ? 'Promesse' : 'Échéance' }} · à payer</th>
                        <th>Dernière relance</th>
                        <th class="text-end"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($clients as $c)
                        @php
                            $date = \Carbon\Carbon::parse($onglet === 'bientot' ? $c->echeance_proche : $c->prochaine_echeance);
                            $jours = $date->diffInDays(today());
                            $derniere = $c->derniereRelance;
                            $promesse = $c->promesseEnCours;
                        @endphp
                        <tr @class(['relance-faite' => $c->contacteAujourdhui()])>
                            <td class="min-w-0">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar-client">
                                        @if ($c->photo)
                                            <img src="{{ route('client.photo', $c) }}?v={{ $c->updated_at?->timestamp }}" alt="" loading="lazy">
                                        @else
                                            {{ $c->initiales() }}
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('client.create', ['search' => $c->id_client]) }}" class="fw-semibold text-reset text-decoration-none">{{ $c->nom_prenom_titulaire }}</a>
                                        <div class="small text-muted">{{ $c->id_client }} · {{ $c->credit }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap">
                                @if ($c->telephone)
                                    <a href="{{ \App\Support\Telephone::lien($c->telephone) }}" class="tel-lien"><i class="fas fa-phone-alt"></i>{{ $c->telephone }}</a>
                                @else
                                    <span class="small text-muted" title="{{ $c->adresse_titulaire }}"><i class="fas fa-phone-slash me-1"></i>pas de numéro</span>
                                @endif
                                <div class="small text-muted mt-1" title="Caution : {{ $c->nom_prenom_caution }}">
                                    Caution :
                                    @if ($c->telephone_caution)
                                        <a href="{{ \App\Support\Telephone::lien($c->telephone_caution) }}" class="text-muted">{{ $c->telephone_caution }}</a>
                                    @else
                                        {{ \Illuminate\Support\Str::limit($c->nom_prenom_caution, 18) }}
                                    @endif
                                </div>
                            </td>
                            <td class="text-nowrap">
                                @if ($onglet === 'promesses' && $promesse)
                                    <span class="badge-soft red">Promis le @datefr($promesse->promesse_date)</span>
                                    @if ($promesse->promesse_montant)<div class="small text-muted mt-1">@ar($promesse->promesse_montant)</div>@endif
                                @elseif ($onglet === 'retard')
                                    <span class="badge-soft red">@datefr($date) · {{ $jours }} j</span>
                                    @if ($c->nb_retard > 1)<div class="small text-danger mt-1">{{ $c->nb_retard }} échéances impayées</div>@endif
                                @elseif ($onglet === 'aujourdhui')
                                    <span class="badge-soft amber">Aujourd'hui</span>
                                @else
                                    <span class="badge-soft blue">@datefr($date) · dans {{ $jours }} j</span>
                                @endif
                                <div class="mt-1"><span class="fw-semibold">@ar($c->mensualite)</span>
                                    @if ($c->mois && (float) $c->mensualite > (float) $c->mois)
                                        <span class="small text-danger">dont pénalités @ar((float) $c->mensualite - (float) $c->mois)</span>
                                    @endif
                                </div>
                            </td>
                            <td style="min-width: 170px; max-width: 250px">
                                @if ($derniere)
                                    <span class="badge-soft {{ $derniere->couleur() }}"><i class="fas {{ $derniere->icone() }} me-1"></i>{{ $derniere->libelle() }}</span>
                                    <div class="small text-muted mt-1">
                                        {{ $derniere->created_at->isToday() ? "Aujourd'hui " . $derniere->created_at->format('H:i') : $derniere->created_at->format('d/m/Y') }}
                                        · {{ $derniere->user_nom }}
                                    </div>
                                    @if ($derniere->commentaire)<div class="small text-truncate" style="max-width: 230px" title="{{ $derniere->commentaire }}">« {{ $derniere->commentaire }} »</div>@endif
                                    @if ($promesse && $onglet !== 'promesses')
                                        <div class="small mt-1 {{ $promesse->promesseNonTenue() ? 'text-danger' : 'text-warning-emphasis' }}">
                                            <i class="fas fa-handshake me-1"></i>Promesse au @datefr($promesse->promesse_date){{ $promesse->promesseNonTenue() ? ' — non tenue' : '' }}
                                        </div>
                                    @endif
                                @else
                                    <span class="small text-muted">Jamais relancé</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if ($c->contacteAujourdhui())
                                    <span class="small text-success d-block mb-1"><i class="fas fa-check me-1"></i>Contacté aujourd'hui</span>
                                @endif
                                @include('partials.bouton-relance', ['client' => $c, 'texte' => '', 'classe' => 'btn-cem'])
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($clients->hasPages())
                <div class="card-footer bg-white">{{ $clients->links() }}</div>
            @endif
        @endif
    </div>
@endsection
