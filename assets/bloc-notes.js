/**
 * Bloc-notes (views/bloc-notes) : ajout, coche, modification sur place, réordonnancement par
 * glisser-déposer (Pointer Events, comme les autres listes de l'appli) et conversion d'un élément
 * en tâche ou en pièce. Toutes les actions passent par fetch ; les éléments sont rendus côté serveur.
 */
(function () {
    'use strict';

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';

    // Envoi d'images (multipart) : champ « images[] », réponse JSON { html, refus[] }.
    function envoyerImages(url, fichiers) {
        var body = new FormData();
        body.set('_csrf', csrf);
        Array.prototype.forEach.call(fichiers, function (f) { body.append('images[]', f); });
        return fetch((window.APP_BASE || '') + url, { method: 'POST', body: body }).then(function (r) {
            return r.json().then(function (j) { return { ok: r.ok, data: j }; });
        });
    }

    function post(url, data) {
        var body = new URLSearchParams();
        body.set('_csrf', csrf);
        Object.keys(data || {}).forEach(function (k) {
            [].concat(data[k]).forEach(function (v) { body.append(k, v); });
        });
        return fetch((window.APP_BASE || '') + url, { method: 'POST', body: body }).then(function (r) {
            return r.json().then(function (j) { return { ok: r.ok, data: j }; });
        });
    }

    function carte(el) { return el.closest('[data-pb-liste]'); }
    function idListe(el) { return carte(el).getAttribute('data-pb-liste'); }
    function idItem(li) { return li.getAttribute('data-id'); }

    function majFaits(c) {
        var ul = c.querySelector('[data-pb-items-faits]');
        var bloc = c.querySelector('[data-pb-faits]');
        c.querySelector('[data-pb-faits-compte]').textContent = String(ul.children.length);
        bloc.hidden = ul.children.length === 0;
    }

    function enregistrerOrdre(ul) {
        var ids = Array.prototype.map.call(ul.children, idItem);
        post('/bloc-notes/listes/' + idListe(ul) + '/ordre', { 'ids[]': ids });
    }

    // Modification sur place : titre de liste et texte d'élément, enregistrés à la validation du champ.
    document.addEventListener('change', function (e) {
        var t = e.target;
        if (t.matches('[data-pb-titre]')) {
            post('/bloc-notes/listes/' + idListe(t) + '/titre', { titre: t.value });
        } else if (t.matches('[data-pb-texte]')) {
            var li = t.closest('.pb-item');
            post('/bloc-notes/items/' + idItem(li) + '/texte', { texte: t.value }).then(function (r) {
                // Texte vidé : on remet le dernier texte enregistré plutôt que de perdre l'élément.
                if (!r.ok && r.data && r.data.texte) t.value = r.data.texte;
            });
        } else if (t.matches('[data-pb-image-fichier]')) {
            var carteImages = carte(t);
            if (!t.files.length) return;
            envoyerImages('/bloc-notes/listes/' + idListe(carteImages) + '/images', t.files).then(function (r) {
                t.value = '';
                var zone = carteImages.querySelector('[data-pb-images]');
                if (r.data && r.data.html) {
                    zone.insertAdjacentHTML('beforeend', r.data.html);
                    zone.hidden = false;
                }
                var refus = (r.data && r.data.refus) || [];
                if (refus.length && window.showToast) window.showToast('error', refus.join(' '));
            }).catch(function () {
                t.value = '';
                if (window.showToast) window.showToast('error', __('L\'image n\'a pas pu être envoyée, réessayez.'));
            });
        } else if (t.matches('[data-pb-fait]')) {
            var item = t.closest('.pb-item');
            var c = carte(item);
            var fait = t.checked;
            var cible = c.querySelector(fait ? '[data-pb-items-faits]' : '[data-pb-items]');
            item.classList.toggle('is-fait', fait);
            cible.appendChild(item);
            majFaits(c);
            post('/bloc-notes/items/' + idItem(item) + '/fait', { fait: fait ? 1 : 0 });
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.matches('[data-pb-titre], [data-pb-texte]')) {
            e.target.blur();
        }
    });

    // Ajout d'un élément en fin de liste (Entrée) ; le champ reste actif pour enchaîner.
    function ajouterItem(form) {
        var champ = form.querySelector('input');
        var texte = champ.value.trim();
        if (!texte) return;
        var c = carte(form);
        champ.value = '';
        champ.removeAttribute('aria-invalid');
        post('/bloc-notes/listes/' + idListe(c) + '/items', { texte: texte }).then(function (r) {
            if (!r.ok) {
                champ.value = texte;
                champ.setAttribute('aria-invalid', 'true');
                return;
            }
            var ul = c.querySelector('[data-pb-items]');
            ul.insertAdjacentHTML('beforeend', r.data.html);
            if (window.initKebab) window.initKebab(ul.lastElementChild.querySelector('.kebab'));
        });
    }

    document.addEventListener('submit', function (e) {
        if (!e.target.matches('[data-pb-ajout]')) return;
        e.preventDefault();
        ajouterItem(e.target);
    });

    // Le menu « ⋮ » est déplacé dans <body> pendant qu'il est ouvert : on retient l'élément dont on l'ouvre.
    var itemMenu = null;
    var listeMenu = null;

    // Phase de capture : le bouton « ⋮ » arrête la propagation de son clic.
    document.addEventListener('click', function (e) {
        var b = e.target.closest('.kebab-btn');
        if (b) {
            itemMenu = b.closest('.pb-item');
            listeMenu = b.closest('[data-pb-liste]');
        }
    }, true);

    // Clic sur une image : agrandie dans une fenêtre (même visionneuse sombre que la photo du véhicule).
    document.addEventListener('click', function (e) {
        var lien = e.target.closest('[data-pb-image] a');
        if (!lien) return;
        e.preventDefault();
        var dialog = document.getElementById('pb-image-zoom');
        dialog.querySelector('.lightbox-image').src = lien.getAttribute('href');
        dialog.showModal();
    });

    document.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) return;


        if (b.hasAttribute('data-pb-supprimer')) {
            var li = itemMenu;
            var c = carte(li);
            post('/bloc-notes/items/' + idItem(li) + '/delete').then(function (r) {
                if (!r.ok) return;
                li.remove();
                majFaits(c);
            });
        } else if (b.hasAttribute('data-pb-liste-supprimer')) {
            var carteListe = b.closest('[data-pb-liste]') || listeMenu;
            var message = carteListe.querySelector('.pb-item')
                ? __('Supprimer cette liste et tous ses éléments ?')
                : __('Supprimer cette liste ?');
            window.demanderConfirmation(message, function () {
                post('/bloc-notes/listes/' + idListe(carteListe) + '/delete').then(function (r) {
                    if (r.ok) window.location.reload();
                });
            });
        } else if (b.hasAttribute('data-pb-image-ajouter')) {
            b.closest('[data-pb-liste]').querySelector('[data-pb-image-fichier]').click();
        } else if (b.hasAttribute('data-pb-image-supprimer')) {
            var figure = b.closest('[data-pb-image]');
            var zoneImages = figure.parentElement;
            post('/bloc-notes/images/' + figure.getAttribute('data-pb-image') + '/delete').then(function (r) {
                if (!r.ok) return;
                figure.remove();
                if (!zoneImages.querySelector('[data-pb-image]')) zoneImages.hidden = true;
            });
        } else if (b.hasAttribute('data-pb-option')) {
            var cible = b.closest('[data-pb-liste]') || listeMenu;
            var donnees = {};
            donnees[b.getAttribute('data-pb-option')] = b.getAttribute('data-valeur');
            post('/bloc-notes/listes/' + cible.getAttribute('data-pb-liste') + '/options', donnees).then(function (r) {
                if (r.ok) window.location.reload();
            });
        } else if (b.hasAttribute('data-pb-dupliquer')) {
            post('/bloc-notes/listes/' + (b.closest('[data-pb-liste]') || listeMenu).getAttribute('data-pb-liste') + '/dupliquer').then(function (r) {
                if (r.ok) window.location.reload();
            });
        } else if (b.hasAttribute('data-pb-rappel')) {
            listeRappel = b.closest('[data-pb-liste]');
            document.getElementById('pb-rappel-quand').value = listeRappel.getAttribute('data-rappel') || '';
            document.getElementById('pb-rappel').showModal();
        } else if (b.hasAttribute('data-pb-libelles')) {
            listeLibelles = b.closest('[data-pb-liste]') || listeMenu;
            ouvrirLibelles();
        } else if (b.hasAttribute('data-pb-filtre')) {
            var actif = b.getAttribute('aria-pressed') !== 'true';
            b.setAttribute('aria-pressed', actif ? 'true' : 'false');
            b.classList.toggle('is-active', actif);
            filtrer();
        } else if (b.hasAttribute('data-pb-vers')) {
            var item = itemMenu;
            var dialog = document.getElementById(b.getAttribute('data-pb-vers') === 'tache' ? 'pb-vers-tache' : 'pb-vers-piece');
            var form = dialog.querySelector('form');
            form.setAttribute('action', (window.APP_BASE || '') + dialog.getAttribute('data-pb-cible').replace('%d', idItem(item)));
            form.querySelector('.form-title-input').value = item.querySelector('[data-pb-texte]').value;
            dialog.showModal();
        }
    });

    // Les listes déroulantes des fenêtres de conversion sont remplacées par un bouton (le <select> natif est masqué) :
    // le navigateur ne peut pas afficher sa bulle d'erreur sur un champ masqué et bloque l'envoi sans rien dire.
    // On met alors le focus sur le bouton visible et on affiche le message du navigateur.
    document.addEventListener('invalid', function (e) {
        var champ = e.target;
        if (champ.tagName !== 'SELECT' || !champ.hidden || !champ.closest('#pb-vers-tache, #pb-vers-piece')) return;
        var bouton = champ.parentNode.querySelector('.drop-btn');
        if (bouton) bouton.focus();
        if (window.showToast) window.showToast('error', champ.validationMessage);
    }, true);

    // Rappel : fenêtre de saisie de la date, enregistrée puis page rechargée (la puce de la carte se met à jour).
    var listeRappel = null;
    var formRappel = document.querySelector('[data-pb-rappel-form]');

    function enregistrerRappel(valeur) {
        post('/bloc-notes/listes/' + listeRappel.getAttribute('data-pb-liste') + '/options', { rappel: valeur }).then(function (r) {
            if (r.ok) window.location.reload();
        });
    }
    if (formRappel) {
        formRappel.addEventListener('submit', function (e) {
            e.preventDefault();
            enregistrerRappel(document.getElementById('pb-rappel-quand').value);
        });
        formRappel.querySelector('[data-pb-rappel-effacer]').addEventListener('click', function () { enregistrerRappel(''); });
    }

    // Libellés : pastilles à cocher (ceux déjà connus du véhicule) + saisie d'un nouveau.
    var listeLibelles = null;
    var formLibelles = document.querySelector('[data-pb-libelles-form]');

    function libellesDe(carteListe) {
        var brut = carteListe.getAttribute('data-libelles-liste') || '';
        return brut === '' ? [] : brut.split('|');
    }

    function ajouterChoix(zone, libelle, coche) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'chip chip-pick' + (coche ? ' is-active' : '');
        b.setAttribute('aria-pressed', coche ? 'true' : 'false');
        b.setAttribute('data-libelle', libelle);
        b.textContent = libelle;
        b.addEventListener('click', function () {
            var actif = b.getAttribute('aria-pressed') !== 'true';
            b.setAttribute('aria-pressed', actif ? 'true' : 'false');
            b.classList.toggle('is-active', actif);
        });
        zone.appendChild(b);
    }

    function ouvrirLibelles() {
        var zone = formLibelles.querySelector('[data-pb-libelles-choix]');
        zone.textContent = '';
        var courants = libellesDe(listeLibelles);
        var connus = {};
        document.querySelectorAll('[data-pb-filtre]').forEach(function (f) { connus[f.textContent.trim()] = true; });
        courants.forEach(function (l) { connus[l] = true; });
        Object.keys(connus).forEach(function (l) { ajouterChoix(zone, l, courants.indexOf(l) !== -1); });
        document.getElementById('pb-libelle-nouveau').value = '';
        document.getElementById('pb-libelles').showModal();
    }

    if (formLibelles) {
        formLibelles.addEventListener('submit', function (e) {
            e.preventDefault();
            var choisis = Array.prototype.map.call(
                formLibelles.querySelectorAll('[data-libelle][aria-pressed="true"]'),
                function (b) { return b.getAttribute('data-libelle'); }
            );
            var nouveau = document.getElementById('pb-libelle-nouveau').value.trim();
            if (nouveau) choisis.push(nouveau);
            post('/bloc-notes/listes/' + listeLibelles.getAttribute('data-pb-liste') + '/options',
                { libelles_envoyes: 1, 'libelles[]': choisis }).then(function (r) {
                if (r.ok) window.location.reload();
            });
        });
    }

    // Filtre par libellés : une liste reste visible si elle porte tous les libellés choisis.
    function filtrer() {
        var actifs = Array.prototype.map.call(
            document.querySelectorAll('[data-pb-filtre][aria-pressed="true"]'),
            function (b) { return b.getAttribute('data-pb-filtre'); }
        );
        document.querySelectorAll('[data-pb-liste]').forEach(function (c) {
            var siens = (c.getAttribute('data-libelles') || '').split('|');
            c.hidden = !actifs.every(function (l) { return siens.indexOf(l) !== -1; });
        });
    }

    // Réordonnancement : poignée de chaque élément, dans sa liste « à faire » ou « terminés ».
    var dragged = null;

    function apres(ul, y) {
        var proche = null;
        var decalage = -Infinity;
        Array.prototype.forEach.call(ul.children, function (el) {
            if (el === dragged) return;
            var box = el.getBoundingClientRect();
            var d = y - box.top - box.height / 2;
            if (d < 0 && d > decalage) { decalage = d; proche = el; }
        });
        return proche;
    }

    function surDeplacement(e) {
        if (!dragged) return;
        e.preventDefault();
        var ul = dragged.parentNode;
        var suivant = apres(ul, e.clientY);
        if (suivant == null) ul.appendChild(dragged);
        else if (suivant !== dragged) ul.insertBefore(dragged, suivant);
    }

    function surRelache() {
        if (!dragged) return;
        var ul = dragged.parentNode;
        dragged.classList.remove('dragging');
        dragged = null;
        document.removeEventListener('pointermove', surDeplacement);
        document.removeEventListener('pointerup', surRelache);
        document.removeEventListener('pointercancel', surRelache);
        enregistrerOrdre(ul);
    }

    document.addEventListener('pointerdown', function (e) {
        var poignee = e.target.closest('.pb-poignee');
        if (!poignee) return;
        e.preventDefault();
        dragged = poignee.closest('.pb-item');
        dragged.classList.add('dragging');
        document.addEventListener('pointermove', surDeplacement);
        document.addEventListener('pointerup', surRelache);
        document.addEventListener('pointercancel', surRelache);
    });
})();
