<button type="button" class="btn btn-sm {{ $classe ?? 'btn-outline-cem' }}" title="Noter une relance (appel, visite, promesse…)"
        data-relance="{{ route('relances.store', $client) }}"
        data-relance-nom="{{ $client->nom_prenom_titulaire }} ({{ $client->id_client }})"
        data-relance-tel="{{ $client->telephone }}"
        data-relance-montant="{{ (float) $client->mensualite }}">
    @if (($texte ?? null) === '')
        <i class="fas fa-phone-alt"></i>
    @else
        <i class="fas fa-phone-alt me-1"></i>{{ $texte ?? 'Noter une relance' }}
    @endif
</button>
