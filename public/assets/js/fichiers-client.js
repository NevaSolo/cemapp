/*
 * Formulaire client : photo d'identité et pièces jointes.
 * - aperçu immédiat de la photo ;
 * - pièces multiples cumulables (plusieurs sélections, glisser-déposer), retirables avant envoi ;
 * - les grandes photos (téléphone) sont réduites dans le navigateur avant l'envoi,
 *   pour rester sous les limites du serveur et économiser l'espace disque.
 */
(function () {
    'use strict';

    var MAX_OCTETS = 10 * 1024 * 1024;   // 10 Mo par pièce (identique au serveur)
    var COTE_MAX_PHOTO = 1000;           // px, photo d'identité
    var COTE_MAX_PIECE = 2200;           // px, photos de documents (reste lisible)
    var SEUIL_REDUCTION = 1024 * 1024;   // on ne retouche pas les images de moins de 1 Mo

    var peutRemplacer = typeof DataTransfer !== 'undefined';

    /** Réduit une image JPEG/PNG/WEBP trop grande ; renvoie une promesse de File. */
    function reduire(fichier, coteMax, forcer) {
        var type = fichier.type;
        if (!/^image\/(jpeg|png|webp)$/.test(type) || !peutRemplacer) return Promise.resolve(fichier);
        if (!forcer && fichier.size < SEUIL_REDUCTION) return Promise.resolve(fichier);

        return new Promise(function (resolve) {
            var url = URL.createObjectURL(fichier);
            var img = new Image();
            img.onload = function () {
                URL.revokeObjectURL(url);
                var ratio = Math.min(1, coteMax / Math.max(img.naturalWidth, img.naturalHeight));
                if (ratio === 1 && fichier.size < SEUIL_REDUCTION) return resolve(fichier);

                var canvas = document.createElement('canvas');
                canvas.width = Math.round(img.naturalWidth * ratio);
                canvas.height = Math.round(img.naturalHeight * ratio);
                var ctx = canvas.getContext('2d');
                ctx.fillStyle = '#fff';                       // fond blanc pour les PNG transparents
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(function (blob) {
                    if (!blob || blob.size >= fichier.size) return resolve(fichier);
                    var nom = fichier.name.replace(/\.[^.]+$/, '') + '.jpg';
                    resolve(new File([blob], nom, { type: 'image/jpeg', lastModified: Date.now() }));
                }, 'image/jpeg', 0.85);
            };
            img.onerror = function () { URL.revokeObjectURL(url); resolve(fichier); };
            img.src = url;
        });
    }

    function tailleLisible(o) {
        return o >= 1048576 ? (o / 1048576).toFixed(1).replace('.', ',') + ' Mo' : Math.max(1, Math.round(o / 1024)) + ' Ko';
    }

    function icone(fichier) {
        if (/^image\//.test(fichier.type)) return 'fa-file-image';
        if (fichier.type === 'application/pdf' || /\.pdf$/i.test(fichier.name)) return 'fa-file-pdf';
        if (/\.docx?$/i.test(fichier.name)) return 'fa-file-word';
        return 'fa-file';
    }

    /* ---------------- Photo d'identité ---------------- */
    var photo = document.getElementById('photo');
    var apercu = document.getElementById('photo-apercu');
    var retirerPhoto = document.getElementById('supprimer_photo');

    if (photo && apercu) {
        var contenuInitial = apercu.innerHTML;

        photo.addEventListener('change', function () {
            var f = photo.files[0];
            if (!f) { apercu.innerHTML = contenuInitial; return; }

            reduire(f, COTE_MAX_PHOTO, true).then(function (reduit) {
                if (reduit !== f) {
                    var dt = new DataTransfer();
                    dt.items.add(reduit);
                    photo.files = dt.files;
                }
                var img = document.createElement('img');
                img.alt = 'Aperçu';
                img.src = URL.createObjectURL(reduit);
                apercu.innerHTML = '';
                apercu.appendChild(img);
                apercu.classList.remove('est-invalide', 'est-retiree');
                if (retirerPhoto) retirerPhoto.checked = false;
            });
        });

        if (retirerPhoto) {
            retirerPhoto.addEventListener('change', function () {
                apercu.classList.toggle('est-retiree', retirerPhoto.checked);
            });
        }
    }

    /* ---------------- Pièces existantes : retrait ---------------- */
    document.querySelectorAll('.piece-retirer input').forEach(function (cb) {
        cb.addEventListener('change', function () {
            cb.closest('.piece-carte').classList.toggle('est-retiree', cb.checked);
        });
    });

    /* ---------------- Nouvelles pièces : cumul, glisser-déposer, retrait ---------------- */
    var input = document.getElementById('pieces');
    var liste = document.getElementById('pieces-nouvelles');
    var zone = document.getElementById('zone-depot');
    var alerte = document.getElementById('pieces-alerte');
    if (!input || !liste) return;

    var choisis = [];   // File[]

    function synchroniserInput() {
        if (!peutRemplacer) return;
        var dt = new DataTransfer();
        choisis.forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
    }

    function afficher() {
        liste.innerHTML = '';
        choisis.forEach(function (f, i) {
            var carte = document.createElement('div');
            carte.className = 'piece-carte nouvelle';

            var vignette = document.createElement('div');
            vignette.className = 'piece-vignette';
            if (/^image\//.test(f.type)) {
                var img = document.createElement('img');
                img.alt = '';
                img.src = URL.createObjectURL(f);
                vignette.appendChild(img);
            } else {
                vignette.innerHTML = '<i class="far ' + icone(f) + '"></i>';
            }

            var nom = document.createElement('div');
            nom.className = 'piece-nom';
            nom.title = nom.textContent = f.name;

            var bas = document.createElement('div');
            bas.className = 'd-flex align-items-center justify-content-between';
            bas.innerHTML = '<span class="small text-muted">' + tailleLisible(f.size) + ' · <span class="text-success">nouveau</span></span>';
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'piece-retirer';
            btn.title = 'Retirer';
            btn.innerHTML = '<i class="fas fa-times"></i>';
            btn.addEventListener('click', function () {
                choisis.splice(i, 1);
                synchroniserInput();
                afficher();
            });
            bas.appendChild(btn);

            carte.appendChild(vignette);
            carte.appendChild(nom);
            carte.appendChild(bas);
            liste.appendChild(carte);
        });
    }

    function ajouter(fichiers) {
        var refuses = [];
        var travaux = Array.prototype.map.call(fichiers, function (f) {
            return reduire(f, COTE_MAX_PIECE, false).then(function (r) {
                if (r.size > MAX_OCTETS) { refuses.push(f.name); return null; }
                return r;
            });
        });

        Promise.all(travaux).then(function (res) {
            res.forEach(function (f) {
                if (!f) return;
                var doublon = choisis.some(function (c) { return c.name === f.name && c.size === f.size; });
                if (!doublon) choisis.push(f);
            });
            if (alerte) {
                alerte.textContent = refuses.length
                    ? 'Trop volumineux (plus de 10 Mo), non ajouté : ' + refuses.join(', ')
                    : '';
            }
            synchroniserInput();
            afficher();
        });
    }

    input.addEventListener('change', function () {
        if (!peutRemplacer) return;            // vieux navigateur : sélection native, sans cumul
        var nouveaux = Array.prototype.slice.call(input.files);
        synchroniserInput();                   // remet la sélection cumulée en attendant le traitement
        ajouter(nouveaux);
    });

    if (zone && peutRemplacer) {
        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('survol'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('survol'); });
        });
        zone.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files.length) ajouter(e.dataTransfer.files);
        });
    }
})();
