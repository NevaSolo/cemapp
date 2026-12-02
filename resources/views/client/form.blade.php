@php
    $edition = $client->exists;
    $produit = $produit ?? null;
    $avecGarantie = $produit?->garantie || ($edition && ($client->garantie || $client->etat || $client->detail));
    $produits = \App\Models\ProduitCredit::actifs()->get();
    // En édition : "Montant accordé" et "Mensualité" sont les valeurs d'origine du crédit
    $valeur = fn ($champ, $defaut = null) => old($champ, $edition
        ? match ($champ) {
            'montant_accorde' => $client->montant,
            'mensualite' => $client->mois ?: $client->mensualite,
            'date_debut_echeance', 'date_naissance' => $client->$champ ? \Carbon\Carbon::parse($client->$champ)->toDateString() : null,
            default => $client->$champ,
        }
        : ($client->$champ ?? $defaut));
@endphp
@extends('layouts.cem')

@section('title', $edition ? 'Modifier le client' : 'Nouveau crédit ' . $produit?->nom)
@section('subtitle', $edition ? $client->nom_prenom_titulaire . ' · ' . $client->id_client : 'Les champs marqués * sont obligatoires')

@section('actions')
    <a href="{{ $edition ? route('client.create') : route('registerr') }}" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Retour</a>
@endsection

@section('content')
<form method="POST" action="{{ $edition ? route('client.modifier', $client->id) : route('client.add') }}"
      data-confirm="{{ $edition ? 'Enregistrer les modifications de ce client ?' : 'Enregistrer ce nouveau client et créer son échéancier ?' }}"
      data-confirm-ok="Enregistrer" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($edition) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-xl-8">
            {{-- Identification --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title">Identification du titulaire</h2>
                    <div class="d-flex flex-column flex-md-row gap-4">
                        {{-- Photo d'identité (facultative) --}}
                        <div class="photo-bloc">
                            <div class="photo-cadre @error('photo') est-invalide @enderror" id="photo-apercu">
                                @if ($client->photo)
                                    <img src="{{ route('client.photo', $client) }}?v={{ $client->updated_at?->timestamp }}" alt="Photo d'identité">
                                @else
                                    <i class="fas fa-user"></i>
                                @endif
                            </div>
                            <label for="photo" class="btn btn-sm btn-light w-100 mt-2" id="photo-bouton">
                                <i class="fas fa-camera me-1"></i>{{ $client->photo ? 'Changer' : 'Ajouter une photo' }}
                            </label>
                            <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" class="d-none">
                            @if ($client->photo)
                                <div class="form-check small mt-1">
                                    <input class="form-check-input" type="checkbox" name="supprimer_photo" value="1" id="supprimer_photo">
                                    <label class="form-check-label" for="supprimer_photo">Retirer la photo</label>
                                </div>
                            @endif
                            <div class="form-text text-center">Photo d'identité · facultatif</div>
                            @error('photo')<div class="small text-danger text-center">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3 flex-grow-1 align-content-start">
                            @include('client.partials.input', ['name' => 'id_client', 'label' => 'ID client', 'req' => true, 'col' => 'col-md-4'])
                            @include('client.partials.input', ['name' => 'idp', 'label' => 'IDP', 'req' => true, 'col' => 'col-md-4'])
                            @include('client.partials.input', ['name' => 'numero_compte', 'label' => 'Numéro de compte', 'req' => true, 'col' => 'col-md-4'])
                            @include('client.partials.input', ['name' => 'nom_prenom_titulaire', 'label' => 'Nom et prénom', 'req' => true, 'col' => 'col-md-8'])
                            @include('client.partials.input', ['name' => 'date_naissance', 'label' => 'Date de naissance', 'inputType' => 'date', 'col' => 'col-md-4'])
                            @include('client.partials.input', ['name' => 'adresse_titulaire', 'label' => 'Adresse', 'req' => true, 'col' => 'col-md-8'])
                            @include('client.partials.input', ['name' => 'telephone', 'label' => 'Téléphone', 'col' => 'col-md-4', 'inputType' => 'tel', 'placeholder' => '034 12 345 67'])
                        </div>
                    </div>
                </div>
            </div>

            {{-- Situation professionnelle --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title">Situation professionnelle</h2>
                    <div class="row g-3">
                        @include('client.partials.input', ['name' => 'profession', 'label' => 'Profession', 'req' => true, 'col' => 'col-md-4'])
                        @include('client.partials.input', ['name' => 'entreprise', 'label' => 'Entreprise', 'col' => 'col-md-4'])
                        @include('client.partials.input', ['name' => 'anciennete', 'label' => 'Ancienneté', 'req' => true, 'col' => 'col-md-4', 'placeholder' => 'ex. 3 ans'])
                        @include('client.partials.select', ['name' => 'statut', 'label' => 'Statut', 'col' => 'col-md-6',
                            'options' => ['prive' => 'Privé', 'fonctionnaire' => 'Fonctionnaire', 'entrepreneur' => 'Entrepreneur']])
                        @include('client.partials.select', ['name' => 'encours', 'label' => 'Crédit en cours dans une autre banque', 'col' => 'col-md-6',
                            'options' => ['Aucun' => 'Aucun', 'CEM' => 'CEM', 'SGM' => 'SGM', 'BOA' => 'BOA', 'Acces Banque' => 'Accès Banque', 'SMMEC' => 'SMMEC']])
                    </div>
                </div>
            </div>

            {{-- Caution --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title">Caution</h2>
                    <div class="row g-3">
                        @include('client.partials.input', ['name' => 'nom_prenom_caution', 'label' => 'Nom et prénom de la caution', 'req' => true, 'col' => 'col-md-6'])
                        @include('client.partials.input', ['name' => 'lien', 'label' => 'Lien avec le débiteur', 'col' => 'col-md-6'])
                        @include('client.partials.input', ['name' => 'adresse_caution', 'label' => 'Adresse de la caution', 'req' => true, 'col' => 'col-md-8'])
                        @include('client.partials.input', ['name' => 'telephone_caution', 'label' => 'Téléphone de la caution', 'col' => 'col-md-4', 'inputType' => 'tel', 'placeholder' => '033 12 345 67'])
                    </div>
                </div>
            </div>

            @if ($avecGarantie)
                <div class="card mb-4">
                    <div class="card-body">
                        <h2 class="form-section-title">Garantie</h2>
                        <div class="row g-3">
                            @include('client.partials.input', ['name' => 'garantie', 'label' => 'Garantie', 'col' => 'col-md-6'])
                            <div class="col-md-6">
                                <span class="form-label d-block">État</span>
                                @foreach (['Bonne etat' => 'Bon état', 'moyenne_etat' => 'État moyen', 'mauvaise_etat' => 'Mauvais état'] as $v => $l)
                                    <div class="form-check form-check-inline mt-1">
                                        <input class="form-check-input" type="radio" name="etat" id="etat-{{ $loop->index }}" value="{{ $v }}" @checked($valeur('etat') === $v)>
                                        <label class="form-check-label" for="etat-{{ $loop->index }}">{{ $l }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="col-12">
                                <label for="detail" class="form-label">Détail de la garantie</label>
                                <textarea name="detail" id="detail" rows="3" maxlength="255" class="form-control @error('detail') is-invalid @enderror">{{ $valeur('detail') }}</textarea>
                                @error('detail')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Pièces jointes (facultatives, multiples) --}}
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="form-section-title mb-1">Pièces jointes <span class="text-muted fw-normal small">· facultatif</span></h2>
                    <p class="form-text mt-0 mb-3">Photos des documents, de la garantie, justificatifs… Images, PDF ou Word, {{ \App\Services\FichiersClient::MAX_PIECE_KO / 1024 }} Mo maximum par fichier.</p>

                    @if ($edition && $client->pieces->isNotEmpty())
                        <div class="pieces-grille mb-3">
                            @foreach ($client->pieces as $piece)
                                <div class="piece-carte">
                                    <a href="{{ route('client.piece', $piece) }}" target="_blank" rel="noopener" class="piece-vignette" title="Ouvrir {{ $piece->nom_original }}">
                                        @if ($piece->estImage())
                                            <img src="{{ route('client.piece', $piece) }}" alt="" loading="lazy">
                                        @else
                                            <i class="far {{ $piece->icone() }}"></i>
                                        @endif
                                    </a>
                                    <div class="piece-nom" title="{{ $piece->nom_original }}">{{ $piece->nom_original }}</div>
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="small text-muted">{{ $piece->tailleLisible() }}</span>
                                        <label class="piece-retirer" title="Retirer ce fichier à l'enregistrement">
                                            <input type="checkbox" name="supprimer_pieces[]" value="{{ $piece->id }}" class="d-none">
                                            <i class="far fa-trash-alt"></i>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <label for="pieces" class="zone-depot" id="zone-depot">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <span><strong>Glissez vos fichiers ici</strong> ou <u>parcourez</u> · plusieurs fichiers possibles</span>
                    </label>
                    <input type="file" name="pieces[]" id="pieces" multiple class="d-none"
                           accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx,image/*,application/pdf">
                    <div class="pieces-grille mt-3" id="pieces-nouvelles"></div>
                    <div class="small text-danger mt-2" id="pieces-alerte">
                        @error('pieces'){{ $message }}@enderror
                        @foreach (collect($errors->getMessages())->filter(fn ($m, $k) => str_starts_with($k, 'pieces.'))->flatten()->unique() as $m)
                            <div>{{ $m }}</div>
                        @endforeach
                    </div>
                    @if ($errors->any())
                        <div class="small text-muted mt-1"><i class="fas fa-info-circle me-1"></i>Après une erreur, la photo et les fichiers choisis doivent être sélectionnés à nouveau.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Conditions du crédit --}}
        <div class="col-xl-4">
            <div class="card mb-4 position-sticky" style="top: 90px">
                <div class="card-body">
                    <h2 class="form-section-title">Conditions du crédit</h2>
                    <div class="row g-3">
                        @if ($edition)
                            <div class="col-12">
                                <label for="credit" class="form-label">Produit de crédit <span class="req">*</span></label>
                                <select name="credit" id="credit" class="form-select @error('credit') is-invalid @enderror" data-produit>
                                    @php $creditActuel = old('credit', $client->credit); @endphp
                                    @foreach ($produits as $p)
                                        <option value="{{ $p->nom }}" data-taux="{{ $p->taux_annuel }}" @selected(strcasecmp($creditActuel, $p->nom) === 0)>{{ $p->nom }} · {{ $p->tauxTexte() }}</option>
                                    @endforeach
                                    @unless ($produits->contains(fn ($p) => strcasecmp($p->nom, $client->credit) === 0))
                                        <option value="{{ $client->credit }}" selected>{{ $client->credit }}</option>
                                    @endunless
                                </select>
                                @error('credit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @else
                            <input type="hidden" name="credit" value="{{ $produit?->nom }}">
                            <div class="col-12">
                                <div class="produit-rappel">
                                    <span class="fw-bold">{{ $produit?->nom }}</span>
                                    <span class="badge-soft red">{{ $produit?->tauxTexte() }} / an</span>
                                </div>
                            </div>
                        @endif
                        @include('client.partials.input', ['name' => 'montant_demande', 'label' => 'Montant demandé (Ar)', 'req' => true, 'col' => 'col-12', 'inputType' => 'number', 'step' => '0.01'])
                        @include('client.partials.input', ['name' => 'montant_accorde', 'label' => 'Montant accordé (Ar)', 'req' => true, 'col' => 'col-12', 'inputType' => 'number', 'step' => '0.01'])
                        @include('client.partials.input', ['name' => 'duree', 'label' => 'Durée (mois)', 'req' => true, 'col' => 'col-6', 'inputType' => 'number', 'step' => '1'])
                        @include('client.partials.input', ['name' => 'penalisation', 'label' => 'Pénalité / jour (%)', 'req' => true, 'col' => 'col-6', 'inputType' => 'number', 'step' => '0.001'])
                        <div class="col-12">
                            <label for="taux_interet" class="form-label">Taux d'intérêt annuel (%) @unless ($edition)<span class="req">*</span>@endunless</label>
                            <input type="number" step="0.01" min="0" max="100" name="taux_interet" id="taux_interet" value="{{ $valeur('taux_interet', $produit?->taux_annuel) }}"
                                   class="form-control @error('taux_interet') is-invalid @enderror" data-taux>
                            @error('taux_interet')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Taux du produit, intérêts fixes sur le capital accordé.@if ($edition && $client->taux_interet === null) Ancien crédit sans taux : laissez vide pour garder la mensualité saisie.@endif</div>
                        </div>

                        {{-- Calcul : intérêts, total, mensualité --}}
                        <div class="col-12">
                            <div class="calcul-credit" data-calcul-credit>
                                <div><span>Intérêts</span><strong data-sortie="interets">—</strong></div>
                                <div><span>Total à rembourser</span><strong data-sortie="total">—</strong></div>
                                <div class="calcul-mensualite"><span>Mensualité</span><strong data-sortie="mensualite">—</strong></div>
                            </div>
                        </div>
                        <div class="col-12 @if (! ($edition && $client->taux_interet === null && old('taux_interet') === null)) d-none @endif" data-mensualite-manuelle>
                            <label for="mensualite" class="form-label">Mensualité saisie (Ar) <span class="req">*</span></label>
                            <input type="number" step="0.01" min="0" name="mensualite" id="mensualite" value="{{ $valeur('mensualite') }}"
                                   class="form-control @error('mensualite') is-invalid @enderror">
                            @error('mensualite')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @include('client.partials.input', ['name' => 'date_debut_echeance', 'label' => 'Début d\'échéance', 'req' => true, 'col' => 'col-12', 'inputType' => 'date'])
                        <div class="col-12">
                            <div class="d-flex justify-content-between small bg-light rounded p-2">
                                <span class="text-muted">Fin d'échéance prévue</span>
                                <strong data-date-fin>—</strong>
                            </div>
                            @if ($edition)
                                <div class="form-text">Modifier la date de début ou la durée recalcule l'échéancier ; les mois déjà payés sont conservés.</div>
                            @endif
                        </div>
                    </div>
                    <button type="submit" class="btn btn-cem w-100 mt-4"><i class="fas fa-save me-1"></i>{{ $edition ? 'Enregistrer les modifications' : 'Enregistrer le client' }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/fichiers-client.js') }}?v=1"></script>
@endpush
