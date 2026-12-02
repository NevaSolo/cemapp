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
    // ---------- Calcul du crédit (méthode CEM : intérêts fixes sur le capital) ----------
    document.querySelectorAll('[data-calcul-credit]').forEach(function (bloc) {
        var form = bloc.closest('form');
        var champ = function (n) { return form.querySelector('[name="' + n + '"]'); };
        var taux = champ('taux_interet'), montant = champ('montant_accorde'), duree = champ('duree');
        var manuelle = form.querySelector('[data-mensualite-manuelle]');
        var produit = form.querySelector('[data-produit]');
        var ar = function (v) { return Math.round(v).toLocaleString('fr-FR').replace(/\u202f|\u00a0/g, ' ') + ' Ar'; };
        var sortie = function (n, v) { bloc.querySelector('[data-sortie="' + n + '"]').textContent = v; };

        var maj = function () {
            var t = parseFloat(taux.value), c = parseFloat(montant.value), d = parseInt(duree.value, 10);
            var avecTaux = taux.value !== '' && !isNaN(t);
            if (manuelle) manuelle.classList.toggle('d-none', avecTaux);
            bloc.classList.toggle('d-none', !avecTaux);
            if (!avecTaux || !(c > 0) || !(d > 0)) { sortie('interets', '—'); sortie('total', '—'); sortie('mensualite', '—'); return; }
            var interets = Math.round(c * t / 100 * d / 12);
            var total = c + interets;
            sortie('interets', ar(interets) + ' (' + d + ' mois à ' + t.toFixed(2).replace('.', ',') + ' %)');
            sortie('total', ar(total));
            sortie('mensualite', ar(Math.ceil(Math.round(total / d * 1e6) / 1e6)));
        };
        [taux, montant, duree].forEach(function (el) { el.addEventListener('input', maj); });
        if (produit) {
            produit.addEventListener('change', function () {
                var o = produit.options[produit.selectedIndex];
                if (o && o.dataset.taux) { taux.value = o.dataset.taux; maj(); }
            });
        }
        maj();
    });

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

    // ---------- Visionneuse de photos : <a href="image" data-galerie="groupe" data-titre="…" data-telecharger="url"> ----------
    var galerieEl = document.getElementById('galerieModal');
    if (galerieEl && window.bootstrap) {
        var galerie = bootstrap.Modal.getOrCreateInstance(galerieEl);
        var gImg = document.getElementById('galerieImage');
        var gTitre = document.getElementById('galerieTitre');
        var gCompteur = document.getElementById('galerieCompteur');
        var gOuvrir = document.getElementById('galerieOuvrir');
        var gTelecharger = document.getElementById('galerieTelecharger');
        var gPrec = document.getElementById('galeriePrec');
        var gSuiv = document.getElementById('galerieSuiv');
        var elements = [];
        var position = 0;

        var montrer = function (i) {
            position = (i + elements.length) % elements.length;
            var a = elements[position];
            gImg.src = a.getAttribute('href');
            gImg.alt = a.dataset.titre || '';
            gTitre.textContent = a.dataset.titre || '';
            gCompteur.textContent = elements.length > 1 ? (position + 1) + ' / ' + elements.length : '';
            gOuvrir.href = a.getAttribute('href');
            gTelecharger.href = a.dataset.telecharger || a.getAttribute('href');
            gTelecharger.setAttribute('download', '');
            var plusieurs = elements.length > 1;
            gPrec.hidden = gSuiv.hidden = !plusieurs;
        };

        document.addEventListener('click', function (e) {
            var a = e.target.closest('a[data-galerie]');
            if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;   // Ctrl+clic : nouvel onglet
            e.preventDefault();
            elements = Array.prototype.slice.call(document.querySelectorAll('a[data-galerie="' + a.dataset.galerie + '"]'));
            montrer(elements.indexOf(a));
            galerie.show();
        });

        gPrec.addEventListener('click', function () { montrer(position - 1); });
        gSuiv.addEventListener('click', function () { montrer(position + 1); });
        gImg.addEventListener('click', function () { if (elements.length > 1) montrer(position + 1); });
        document.addEventListener('keydown', function (e) {
            if (!galerieEl.classList.contains('show') || elements.length < 2) return;
            if (e.key === 'ArrowLeft') montrer(position - 1);
            if (e.key === 'ArrowRight') montrer(position + 1);
        });
        galerieEl.addEventListener('hidden.bs.modal', function () { gImg.src = ''; });
    }

    // ---------- Fenêtre « Noter une relance » : boutons [data-relance] ----------
    var relanceEl = document.getElementById('relanceModal');
    if (relanceEl && window.bootstrap) {
        var relanceModal = bootstrap.Modal.getOrCreateInstance(relanceEl);
        var relanceForm = document.getElementById('relanceForm');
        var blocPromesse = document.getElementById('relancePromesse');
        var datePromesse = document.getElementById('promesse_date');
        var montantPromesse = document.getElementById('promesse_montant');
        var lienTel = document.getElementById('relanceTel');

        var majType = function () {
            var choisi = relanceForm.querySelector('input[name=type]:checked');
            var promesse = choisi && choisi.value === 'promesse';
            blocPromesse.classList.toggle('d-none', !promesse);
            datePromesse.required = promesse;
        };
        relanceForm.querySelectorAll('input[name=type]').forEach(function (r) { r.addEventListener('change', majType); });

        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-relance]');
            if (!b) return;
            relanceForm.reset();
            relanceForm.action = b.dataset.relance;
            document.getElementById('relanceClient').textContent = b.dataset.relanceNom || '';
            montantPromesse.value = b.dataset.relanceMontant || '';
            var tel = b.dataset.relanceTel;
            lienTel.classList.toggle('d-none', !tel);
            if (tel) {
                lienTel.querySelector('span').textContent = 'Appeler ' + tel;
                lienTel.href = 'tel:+261' + tel.replace(/\D/g, '').replace(/^0/, '');
            }
            majType();
            relanceModal.show();
        });

        relanceForm.addEventListener('submit', function (e) {
            if (datePromesse.required && !datePromesse.value) {
                e.preventDefault();
                e.stopImmediatePropagation();
                datePromesse.classList.add('is-invalid');
                datePromesse.focus();
            }
        }, true);
        datePromesse.addEventListener('input', function () { datePromesse.classList.remove('is-invalid'); });
    }
})();
