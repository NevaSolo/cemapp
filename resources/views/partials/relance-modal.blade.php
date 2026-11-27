{{-- Fenêtre « Noter une relance », ouverte par les boutons [data-relance] --}}
<div class="modal fade" id="relanceModal" tabindex="-1" aria-labelledby="relanceModalTitre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="#" class="modal-content" id="relanceForm" novalidate>
            @csrf
            <div class="modal-header">
                <div class="min-w-0">
                    <h5 class="modal-title" id="relanceModalTitre">Noter une relance</h5>
                    <div class="small text-muted text-truncate" id="relanceClient"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <a href="#" class="tel-lien d-none mb-3" id="relanceTel"><i class="fas fa-phone-alt"></i><span></span></a>

                <div class="form-label">Qu'avez-vous fait ?</div>
                <div class="relance-types mb-3">
                    @foreach (\App\Models\Relance::TYPES as $cle => [$libelle, $icone])
                        <label class="relance-type">
                            <input type="radio" name="type" value="{{ $cle }}" @checked($loop->first) required>
                            <span><i class="fas {{ $icone }}"></i>{{ $libelle }}</span>
                        </label>
                    @endforeach
                </div>

                <div class="row g-2 mb-3 d-none" id="relancePromesse">
                    <div class="col-7">
                        <label for="promesse_date" class="form-label">Paiera le <span class="req">*</span></label>
                        <input type="date" name="promesse_date" id="promesse_date" class="form-control" min="{{ today()->toDateString() }}">
                    </div>
                    <div class="col-5">
                        <label for="promesse_montant" class="form-label">Montant (Ar)</label>
                        <input type="number" step="0.01" min="0" name="promesse_montant" id="promesse_montant" class="form-control">
                    </div>
                    <div class="col-12 form-text mt-1">Si le paiement n'est pas enregistré à cette date, le client reviendra dans « Promesses à vérifier ».</div>
                </div>

                <label for="commentaire" class="form-label">Commentaire <span class="text-muted fw-normal">(facultatif)</span></label>
                <textarea name="commentaire" id="commentaire" rows="3" maxlength="1000" class="form-control"
                          placeholder="ex. Salaire versé le 30, passera à l'agence lundi"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-cem"><i class="fas fa-save me-1"></i>Enregistrer la relance</button>
            </div>
        </form>
    </div>
</div>
