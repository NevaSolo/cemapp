@extends('layouts.cem')

@section('title', 'Nouveau client')
@section('subtitle', 'Simulez le crédit puis choisissez le produit')

@php
    $couleurs = ['safidy' => '#e50006', 'avotra-ainga' => '#1a56db', 'mihary' => '#15803d', 'roso' => '#d97706', 'amboara' => '#7c3aed'];
    $icones = ['safidy' => 'fa-user-tie', 'avotra-ainga' => 'fa-store', 'mihary' => 'fa-seedling', 'roso' => 'fa-hand-holding-usd', 'amboara' => 'fa-hands-helping'];
@endphp

@section('content')
    {{-- Simulateur --}}
    <div class="card simulateur mb-4" data-simulateur>
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-lg-4">
                    <div class="simulateur-titre"><i class="fas fa-calculator me-2"></i>Simulation pour le client</div>
                    <div class="small text-muted">Les mensualités de chaque produit se calculent en direct.</div>
                </div>
                <div class="col-sm-6 col-lg-4">
                    <label for="sim-montant" class="form-label">Montant accordé (Ar)</label>
                    <input type="number" id="sim-montant" class="form-control form-control-lg" min="0" step="50000" value="{{ (int) request('montant', 1000000) }}" inputmode="numeric">
                </div>
                <div class="col-sm-6 col-lg-4">
                    <label for="sim-duree" class="form-label">Durée</label>
                    <div class="input-group input-group-lg">
                        <input type="number" id="sim-duree" class="form-control" min="1" max="600" step="1" value="{{ (int) request('duree', 12) }}" inputmode="numeric">
                        <span class="input-group-text">mois</span>
                    </div>
                    <div class="sim-durees mt-2">
                        @foreach ([6, 12, 18, 24, 36] as $d)
                            <button type="button" class="sim-duree" data-duree="{{ $d }}">{{ $d }} mois</button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Produits --}}
    <div class="produits-grille">
        @foreach ($produits as $p)
            <a href="{{ route('client.nouveau', $p) }}" class="card produit-carte" style="--accent: {{ $couleurs[$p->slug] ?? '#6b7280' }}"
               data-produit-carte data-taux="{{ $p->taux_annuel }}" data-href="{{ route('client.nouveau', $p) }}">
                <div class="produit-entete">
                    <span class="produit-icone"><i class="fas {{ $icones[$p->slug] ?? 'fa-coins' }}"></i></span>
                    <div class="min-w-0">
                        <div class="produit-nom">{{ $p->nom }}</div>
                        @if ($p->garantie)
                            <span class="badge-soft amber small"><i class="fas fa-shield-alt me-1"></i>Garantie exigée</span>
                        @else
                            <span class="badge-soft gray small">Sans garantie</span>
                        @endif
                    </div>
                </div>

                <div class="produit-taux">{{ $p->tauxTexte() }} <small>par an</small></div>
                @if ($p->description)<p class="produit-description">{{ $p->description }}</p>@endif

                <div class="produit-simulation">
                    <div class="produit-mensualite"><span>Mensualité</span><strong data-sim="mensualite">—</strong></div>
                    <div><span>Intérêts</span><span data-sim="interets">—</span></div>
                    <div><span>Total</span><span data-sim="total">—</span></div>
                </div>

                <span class="produit-choisir">Choisir {{ $p->nom }} <i class="fas fa-arrow-right ms-1"></i></span>
            </a>
        @endforeach
    </div>

    <p class="small text-muted mt-4 mb-0">
        <i class="fas fa-info-circle me-1"></i>Intérêts fixes sur le capital accordé : capital × taux annuel × durée ÷ 12. Montants hors pénalités de retard.
        @if (auth()->user()?->is_admin)
            · Les taux se modifient dans <a href="{{ route('produits.index') }}">Produits et taux</a>.
        @endif
    </p>
@endsection

@push('scripts')
<script>
(function () {
    var montant = document.getElementById('sim-montant');
    var duree = document.getElementById('sim-duree');
    var cartes = document.querySelectorAll('[data-produit-carte]');
    var ar = function (v) { return Math.round(v).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' Ar'; };

    function maj() {
        var c = parseFloat(montant.value), d = parseInt(duree.value, 10), ok = c > 0 && d > 0;
        document.querySelectorAll('.sim-duree').forEach(function (b) { b.classList.toggle('actif', parseInt(b.dataset.duree, 10) === d); });
        cartes.forEach(function (carte) {
            var t = parseFloat(carte.dataset.taux);
            var interets = ok ? Math.round(c * t / 100 * d / 12) : 0;
            var total = c + interets;
            carte.querySelector('[data-sim="mensualite"]').textContent = ok ? ar(Math.ceil(Math.round(total / d * 1e6) / 1e6)) : '—';
            carte.querySelector('[data-sim="interets"]').textContent = ok ? ar(interets) : '—';
            carte.querySelector('[data-sim="total"]').textContent = ok ? ar(total) : '—';
            // Le formulaire s'ouvre pré-rempli avec ce montant et cette durée
            carte.href = carte.dataset.href + (ok ? '?montant=' + Math.round(c) + '&duree=' + d : '');
        });
    }

    montant.addEventListener('input', maj);
    duree.addEventListener('input', maj);
    document.querySelectorAll('.sim-duree').forEach(function (b) {
        b.addEventListener('click', function () { duree.value = b.dataset.duree; maj(); });
    });
    maj();
})();
</script>
@endpush
