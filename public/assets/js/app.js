/* CEM – scripts communs de l'application */
(function () {
    'use strict';

    // ---------- Confirmation avant envoi : <form data-confirm="Message ?" data-confirm-ok="Supprimer"> ----------
    var modalEl = document.getElementById('confirmModal');
    var modal = modalEl && window.bootstrap ? new bootstrap.Modal(modalEl) : null;
    var formEnAttente = null;

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.matches('form[data-confirm]') || form.dataset.confirmed === '1') {
            return;
        }
        event.preventDefault();

        if (!modal) {
            if (window.confirm(form.dataset.confirm)) {
                form.dataset.confirmed = '1';
                form.submit();
            }
            return;
        }

        formEnAttente = form;
        document.getElementById('confirmModalBody').textContent = form.dataset.confirm;
        var ok = document.getElementById('confirmModalOk');
        ok.textContent = form.dataset.confirmOk || 'Confirmer';
        modal.show();
    });

    var okBtn = document.getElementById('confirmModalOk');
    if (okBtn) {
        okBtn.addEventListener('click', function () {
            if (!formEnAttente) return;
            formEnAttente.dataset.confirmed = '1';
            okBtn.disabled = true;
            formEnAttente.submit();
        });
    }

    // ---------- Évite le double envoi des formulaires ----------
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (event.defaultPrevented) return;
        form.querySelectorAll('button[type="submit"]').forEach(function (b) {
            b.disabled = true;
        });
    });

    // Retour arrière du navigateur : réactive les boutons
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('button[type="submit"]:disabled').forEach(function (b) { b.disabled = false; });
    });

    // ---------- Mensualité suggérée : montant accordé / durée ----------
    document.querySelectorAll('[data-calc-mensualite]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = btn.closest('form');
            var montant = parseFloat(form.querySelector('[name="montant_accorde"]').value.replace(',', '.'));
            var duree = parseInt(form.querySelector('[name="duree"]').value, 10);
            if (montant > 0 && duree > 0) {
                form.querySelector('[name="mensualite"]').value = (Math.ceil(montant / duree * 100) / 100).toFixed(2);
            }
        });
    });

    // ---------- Aperçu de la date de fin d'échéance ----------
    document.querySelectorAll('[data-date-fin]').forEach(function (out) {
        var form = out.closest('form');
        var debut = form.querySelector('[name="date_debut_echeance"]');
        var duree = form.querySelector('[name="duree"]');
        function maj() {
            var n = parseInt(duree.value, 10);
            if (!debut.value || !(n > 0)) { out.textContent = '—'; return; }
            var p = debut.value.split('-').map(Number);
            var cible = new Date(p[0], p[1] - 1 + n, 1);
            var dernierJour = new Date(cible.getFullYear(), cible.getMonth() + 1, 0).getDate();
            cible.setDate(Math.min(p[2], dernierJour));
            out.textContent = cible.toLocaleDateString('fr-FR');
        }
        debut.addEventListener('input', maj);
        duree.addEventListener('input', maj);
        maj();
    });
})();
