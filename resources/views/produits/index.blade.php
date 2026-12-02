@extends('layouts.cem')

@section('title', 'Produits et taux')
@section('subtitle', 'Taux annuels des produits de crédit · un changement ne s\'applique qu\'aux nouveaux crédits')

@section('content')
<div class="card" style="max-width: 1100px">
    <div class="table-responsive">
        <table class="table table-app mb-0 align-middle">
            <thead>
            <tr>
                <th>Produit</th>
                <th style="width: 150px">Taux annuel (%)</th>
                <th>Description</th>
                <th class="text-center">Garantie</th>
                <th class="text-center">Proposé</th>
                <th class="text-end">Crédits en cours</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @foreach ($produits as $p)
                <tr>
                    <form method="POST" action="{{ route('produits.update', $p) }}" id="produit-{{ $p->id }}"
                          data-confirm="Enregistrer les réglages de {{ $p->nom }} ? Les crédits déjà accordés gardent leur taux." data-confirm-ok="Enregistrer">
                        @csrf @method('PUT')
                    </form>
                    <td class="fw-bold">{{ $p->nom }}</td>
                    <td><input form="produit-{{ $p->id }}" type="number" step="0.01" min="0" max="100" name="taux_annuel" value="{{ $p->taux_annuel }}" class="form-control form-control-sm" required></td>
                    <td><input form="produit-{{ $p->id }}" type="text" name="description" value="{{ $p->description }}" maxlength="255" class="form-control form-control-sm" placeholder="À qui s'adresse ce produit ?"></td>
                    <td class="text-center"><input form="produit-{{ $p->id }}" type="checkbox" name="garantie" value="1" class="form-check-input" @checked($p->garantie)></td>
                    <td class="text-center"><input form="produit-{{ $p->id }}" type="checkbox" name="actif" value="1" class="form-check-input" @checked($p->actif)></td>
                    <td class="text-end">{{ $enCours[mb_strtolower($p->nom)] ?? 0 }}</td>
                    <td class="text-end"><button form="produit-{{ $p->id }}" type="submit" class="btn btn-sm btn-cem"><i class="fas fa-save"></i></button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<p class="small text-muted mt-3" style="max-width: 1100px">
    Méthode de calcul CEM : intérêts = capital × taux annuel × durée (mois) ÷ 12 ; mensualité = (capital + intérêts) ÷ durée.
    Le taux est enregistré sur chaque crédit au moment de l'octroi. Un produit non « proposé » n'apparaît plus pour les nouveaux crédits.
</p>
@endsection
