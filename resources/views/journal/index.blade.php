@extends('layouts.cem')

@section('title', 'Historique des actions')
@section('subtitle', 'Qui a fait quoi, et quand · visible uniquement par les administrateurs')

@section('content')
    {{-- Indicateurs --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <span class="stat-icon blue"><i class="fas fa-clipboard-list"></i></span>
                <div><div class="stat-label">Actions aujourd'hui</div><div class="stat-value">{{ $stats['aujourdhui'] }}</div></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <span class="stat-icon green"><i class="fas fa-money-bill-wave"></i></span>
                <div><div class="stat-label">Paiements aujourd'hui</div><div class="stat-value">{{ $stats['paiements'] }}</div></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <span class="stat-icon amber"><i class="fas fa-user-clock"></i></span>
                <div><div class="stat-label">Utilisateurs actifs aujourd'hui</div><div class="stat-value">{{ $stats['actifs'] }}</div></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <span class="stat-icon"><i class="fas fa-exclamation-triangle"></i></span>
                <div><div class="stat-label">Connexions refusées (7 j)</div><div class="stat-value">{{ $stats['refus'] }}</div></div>
            </div>
        </div>
    </div>

    <div class="card">
        {{-- Filtres --}}
        <div class="card-header bg-white py-3">
            <form method="GET" action="{{ route('journal.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-6 col-xl-3">
                    <label for="q" class="form-label small mb-1">Recherche</label>
                    <input type="search" name="q" id="q" value="{{ $filtres['q'] ?? '' }}" class="form-control" placeholder="Nom de client, ID, utilisateur…">
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label for="utilisateur" class="form-label small mb-1">Utilisateur</label>
                    <select name="utilisateur" id="utilisateur" class="form-select">
                        <option value="">Tous</option>
                        @foreach ($utilisateurs as $u)
                            <option value="{{ $u->id }}" @selected(($filtres['utilisateur'] ?? '') == $u->id)>{{ $u->name }}</option>
                        @endforeach
                        <option value="systeme" @selected(($filtres['utilisateur'] ?? '') === 'systeme')>Système / anonyme</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label for="categorie" class="form-label small mb-1">Type d'action</label>
                    <select name="categorie" id="categorie" class="form-select">
                        <option value="">Toutes</option>
                        @foreach (\App\Models\JournalAction::CATEGORIES as $cle => [$libelle, $codes])
                            <optgroup label="{{ $libelle }}">
                                <option value="{{ $cle }}" @selected(($filtres['categorie'] ?? '') === $cle)>{{ $libelle }} (toutes)</option>
                                @foreach ($codes as $code)
                                    <option value="{{ $code }}" @selected(($filtres['categorie'] ?? '') === $code)>{{ \App\Models\JournalAction::TYPES[$code][0] }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label for="du" class="form-label small mb-1">Du</label>
                    <input type="date" name="du" id="du" value="{{ $filtres['du'] ?? '' }}" class="form-control">
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label for="au" class="form-label small mb-1">Au</label>
                    <input type="date" name="au" id="au" value="{{ $filtres['au'] ?? '' }}" class="form-control">
                </div>
                <div class="col-12 col-md-6 col-xl-1 d-flex gap-2">
                    <button type="submit" class="btn btn-cem flex-fill" title="Filtrer"><i class="fas fa-filter"></i><span class="d-xl-none ms-1">Filtrer</span></button>
                    @if (array_filter($filtres))
                        <a href="{{ route('journal.index') }}" class="btn btn-light" title="Effacer les filtres"><i class="fas fa-times"></i></a>
                    @endif
                </div>
            </form>
        </div>

        @if ($actions->isEmpty())
            <div class="text-center text-muted py-5">
                <i class="fas fa-clipboard-list fa-2x mb-2 d-block opacity-50"></i>
                Aucune action ne correspond à ces critères.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-app table-hover mb-0 journal-table">
                    <thead>
                    <tr>
                        <th style="width: 120px">Date</th>
                        <th style="width: 170px">Utilisateur</th>
                        <th style="width: 200px">Action</th>
                        <th>Description</th>
                        <th class="d-none d-lg-table-cell" style="width: 120px">Adresse IP</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php $jourPrecedent = null; @endphp
                    @foreach ($actions as $a)
                        @php $jour = $a->created_at->toDateString(); @endphp
                        @if ($jour !== $jourPrecedent)
                            <tr class="journal-jour">
                                <td colspan="5">
                                    {{ $a->created_at->isToday() ? 'Aujourd\'hui' : ($a->created_at->isYesterday() ? 'Hier' : ucfirst($a->created_at->locale('fr')->translatedFormat('l j F Y'))) }}
                                </td>
                            </tr>
                            @php $jourPrecedent = $jour; @endphp
                        @endif
                        <tr>
                            <td class="text-nowrap">
                                <span class="fw-semibold">{{ $a->created_at->format('H:i') }}</span>
                                <span class="small text-muted">{{ $a->created_at->format('d/m/Y') }}</span>
                            </td>
                            <td class="min-w-0">
                                @if ($a->user_nom)
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="app-avatar app-avatar-sm">{{ mb_strtoupper(mb_substr($a->user_nom, 0, 1)) }}</span>
                                        <span class="text-truncate">
                                            {{ $a->user_nom }}
                                            @if ($a->user_id === null)<span class="small text-muted d-block">compte supprimé</span>@endif
                                        </span>
                                    </div>
                                @else
                                    <span class="text-muted"><i class="fas fa-cog me-1"></i>{{ $a->action === 'connexion_echouee' ? 'Anonyme' : 'Système' }}</span>
                                @endif
                            </td>
                            <td><span class="badge-soft {{ $a->couleur() }} text-nowrap"><i class="fas {{ $a->icone() }} me-1"></i>{{ $a->libelle() }}</span></td>
                            <td>
                                {{ $a->description }}
                                @if ($a->details)
                                    <button class="btn btn-link btn-sm p-0 ms-1 align-baseline" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#details-{{ $a->id }}" aria-expanded="false" aria-controls="details-{{ $a->id }}">
                                        Détails <i class="fas fa-chevron-down small"></i>
                                    </button>
                                    <div class="collapse" id="details-{{ $a->id }}">
                                        <div class="journal-details mt-2">
                                            @foreach ($a->details['modifications'] ?? [] as $champ => [$avant, $apres])
                                                <div class="journal-modif">
                                                    <span class="text-muted">{{ ucfirst($champ) }}</span>
                                                    <span><del>{{ $avant }}</del> <i class="fas fa-arrow-right mx-1 small text-muted"></i> <strong>{{ $apres }}</strong></span>
                                                </div>
                                            @endforeach
                                            @foreach ($a->details['fichiers'] ?? [] as $quoi => $valeur)
                                                <div class="journal-modif">
                                                    <span class="text-muted"><i class="fas fa-paperclip me-1"></i>{{ $quoi }}</span>
                                                    <span>{{ $valeur }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </td>
                            <td class="d-none d-lg-table-cell small text-muted">{{ $a->ip ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($actions->hasPages())
                <div class="card-footer bg-white d-flex flex-column flex-md-row align-items-center justify-content-between gap-2">
                    <span class="small text-muted">{{ $actions->firstItem() }}–{{ $actions->lastItem() }} sur {{ $actions->total() }} actions</span>
                    {{ $actions->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
