@extends('layouts.cem')

@section('title', 'Nouveau client')
@section('subtitle', 'Choisissez le produit de crédit')

@section('content')
    <div class="row g-4" style="max-width: 1100px">
        @foreach ($produits as $p)
            <div class="col-sm-6 col-xl-4">
                <a href="{{ route('client.nouveau', $p) }}" class="card produit-carte">
                    <span class="produit-nom">{{ $p->nom }}</span>
                    <span class="produit-taux">{{ $p->tauxTexte() }} <small>par an</small></span>
                    <span class="text-muted small">Intérêts fixes sur le capital accordé</span>
                    @if ($p->description)<span class="mt-1">{{ $p->description }}</span>@endif
                    <span class="mt-auto pt-2">
                        @if ($p->garantie)
                            <span class="badge-soft amber"><i class="fas fa-shield-alt me-1"></i>Garantie exigée</span>
                        @else
                            <span class="badge-soft gray">Sans garantie</span>
                        @endif
                    </span>
                </a>
            </div>
        @endforeach
    </div>

    @if (auth()->user()?->is_admin)
        <p class="small text-muted mt-4"><i class="fas fa-cog me-1"></i>Les taux se modifient dans <a href="{{ route('produits.index') }}">Produits et taux</a>.</p>
    @endif
@endsection
