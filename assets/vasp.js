// Homologation : check-list VASP (/homologation, views/vasp/index.php) : rendu de la liste, statuts, notes,
// points ajoutés et avancement. Chaque modification est envoyée au serveur (une opération à la
// fois, voir vasp_save() dans src/Controllers/VaspController.php) pour le véhicule actif.
(function () {
    'use strict';

    function $(id) { return document.getElementById(id); }

    // URL interne construite côté navigateur : préfixée du dossier d'installation (window.APP_BASE,
    // voir layout.php) — le HTML rendu par PHP l'est déjà par rewrite_base_path(), pas le JS.
    function url(chemin) { return (window.APP_BASE || '') + chemin; }

    function out(name, text) {
        document.querySelectorAll('[data-out="' + name + '"]').forEach(function (el) { el.textContent = text; });
    }

    (function () {
        var source = $('vasp-donnees');
        var conteneur = document.querySelector('[data-vasp-liste]');
        if (!source || !conteneur) return;
        var payload;
        try { payload = JSON.parse(source.textContent); } catch (e) { return; }

        var liste = payload.liste || {};
        var icones = payload.icones || {};
        var d = payload.donnees || {};
        // Un objet PHP vide arrive en tableau JSON ([]) : normalisé en objet.
        function objet(v) { return v && !Array.isArray(v) && typeof v === 'object' ? v : {}; }
        d.statuts = objet(d.statuts);
        d.notes = objet(d.notes);
        d.perso = Array.isArray(d.perso) ? d.perso : [];

        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';

        // ---- Enregistrement : une opération par modification (statut, note, ajout, suppression),
        // appliquée côté serveur sur l'état enregistré (voir vasp_save()) — jamais l'état
        // complet, qui écraserait ce qui a été modifié sur un autre appareil ou onglet. Envoyées
        // l'une après l'autre, dans l'ordre ; les notes attendent une courte pause de frappe.
        var ENDPOINT = url('/homologation/enregistrer');
        var fileEnvoi = Promise.resolve();
        var notesEnAttente = {};

        function corps(op) {
            var fd = new FormData();
            fd.append('_csrf', csrf);
            Object.keys(op).forEach(function (k) { fd.append(k, op[k]); });
            return fd;
        }
        function envoyer(op) {
            out('vasp-etat', __('Enregistrement…'));
            fileEnvoi = fileEnvoi.then(function () {
                return fetch(ENDPOINT, { method: 'POST', body: corps(op), credentials: 'same-origin' })
                    .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                    .then(function () {
                        out('vasp-etat', __('Enregistré à %s', I18N.formatTime(new Date())));
                    })
                    .catch(function () {
                        out('vasp-etat', __('Échec de l\'enregistrement : rechargez la page et réessayez.'));
                        if (window.showToast) window.showToast('error', __('La check-list n\'a pas pu être enregistrée.'));
                    });
            });
        }
        function envoyerNote(cle) {
            if (notesEnAttente[cle]) clearTimeout(notesEnAttente[cle]);
            out('vasp-etat', __('Modifications en attente…'));
            notesEnAttente[cle] = setTimeout(function () {
                delete notesEnAttente[cle];
                envoyer({ op: 'note', cle: cle, valeur: d.notes[cle] || '' });
            }, 700);
        }
        // Départ de la page pendant la pause de frappe d'une note : envoi immédiat, sans attendre
        // de réponse.
        window.addEventListener('pagehide', function () {
            Object.keys(notesEnAttente).forEach(function (cle) {
                clearTimeout(notesEnAttente[cle]);
                delete notesEnAttente[cle];
                if (navigator.sendBeacon) navigator.sendBeacon(ENDPOINT, corps({ op: 'note', cle: cle, valeur: d.notes[cle] || '' }));
            });
        });

        // ---- Points : liste par défaut + points ajoutés, par catégorie
        function points(cat) {
            var defauts = (liste[cat] && liste[cat][1]) || [];
            return defauts.map(function (p) { return { cle: p.cle, libelle: p.libelle, aide: p.aide, lien: p.lien, perso: false }; })
                .concat(d.perso.filter(function (p) { return p.cat === cat; })
                    .map(function (p) { return { cle: p.id, libelle: p.libelle, perso: true }; }));
        }
        function tousLesPoints() {
            return Object.keys(liste).reduce(function (acc, cat) {
                return acc.concat(points(cat).map(function (p) { p.cat = cat; return p; }));
            }, []);
        }

        function el(tag, classe, texte) {
            var e = document.createElement(tag);
            if (classe) e.className = classe;
            if (texte !== undefined) e.textContent = texte;
            return e;
        }

        function iconeCat(cat) { return (icones.cats && icones.cats[cat]) || icones.defaut || ''; }
        var STATUTS =[['', __('À faire')], ['fait', __('Fait')], ['nc', __('Non concerné')]];

        function renderPoint(p) {
            var statut = d.statuts[p.cle] || '';
            var item = el('div', 'vasp-item' + (statut ? ' is-' + statut : ''));
            item.id = 'vasp-' + p.cle;

            var corpsItem = el('div', 'vasp-item-corps');
            corpsItem.appendChild(el('span', 'vasp-item-libelle', p.libelle));
            if (p.aide) corpsItem.appendChild(el('span', 'field-hint', p.aide));

            var actions = el('div', 'vasp-item-actions');
            if (p.lien) {
                var a = el('a', 'vasp-item-action');
                a.href = url(p.lien);
                a.innerHTML = (icones.lien || '') + ' ';
                a.appendChild(document.createTextNode(p.lien.indexOf('/outils/') === 0 ? __('Ouvrir l\'outil') : __('Voir la page')));
                actions.appendChild(a);
            }
            var noteBtn = el('button', 'vasp-item-action' + (d.notes[p.cle] ? ' has-note' : ''));
            noteBtn.type = 'button';
            noteBtn.innerHTML = (icones.note || '') + ' ';
            noteBtn.appendChild(document.createTextNode(d.notes[p.cle] ? __('Note') : __('Ajouter une note')));
            actions.appendChild(noteBtn);
            if (p.perso) {
                var suppr = el('button', 'vasp-item-action vasp-item-suppr');
                suppr.type = 'button';
                suppr.innerHTML = (icones.supprimer || '') + ' ';
                suppr.appendChild(document.createTextNode(__('Supprimer')));
                suppr.addEventListener('click', function () {
                    if (!confirm(__('Supprimer le point « %s » ?', p.libelle))) return;
                    d.perso = d.perso.filter(function (x) { return x.id !== p.cle; });
                    delete d.statuts[p.cle];
                    delete d.notes[p.cle];
                    render();
                    envoyer({ op: 'suppression', cle: p.cle });
                });
                actions.appendChild(suppr);
            }
            corpsItem.appendChild(actions);

            var note = el('textarea', 'vasp-note');
            note.rows = 2;
            note.maxLength = 1000;
            note.placeholder = __('Note (justificatif, contact, date de rendez-vous…)');
            note.setAttribute('aria-label', __('Note : %s', p.libelle));
            note.value = d.notes[p.cle] || '';
            note.hidden = !d.notes[p.cle];
            note.addEventListener('input', function () {
                var v = note.value.trim();
                if (v) d.notes[p.cle] = note.value; else delete d.notes[p.cle];
                noteBtn.classList.toggle('has-note', !!v);
                envoyerNote(p.cle);
            });
            noteBtn.addEventListener('click', function () {
                note.hidden = !note.hidden;
                if (!note.hidden) note.focus();
            });
            corpsItem.appendChild(note);
            item.appendChild(corpsItem);

            var choix = el('div', 'vasp-statut');
            choix.setAttribute('role', 'group');
            choix.setAttribute('aria-label', __('Statut : %s', p.libelle));
            STATUTS.forEach(function (s) {
                var b = el('button', 'vasp-statut-btn' + (s[0] === statut ? ' active' : ''));
                b.setAttribute('data-statut', s[0] || 'afaire');
                b.innerHTML = ((icones.statuts && icones.statuts[s[0]]) || '') + ' ';
                b.appendChild(document.createTextNode(s[1]));
                b.type = 'button';
                b.setAttribute('aria-pressed', s[0] === statut ? 'true' : 'false');
                b.addEventListener('click', function () {
                    if (s[0]) d.statuts[p.cle] = s[0]; else delete d.statuts[p.cle];
                    choix.querySelectorAll('.vasp-statut-btn').forEach(function (x) {
                        x.classList.toggle('active', x === b);
                        x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
                    });
                    item.classList.remove('is-fait', 'is-nc');
                    if (s[0]) item.classList.add('is-' + s[0]);
                    if (s[0] === 'fait') {
                        item.classList.remove('is-pop');
                        void item.offsetWidth;
                        item.classList.add('is-pop');
                    }
                    resume();
                    envoyer({ op: 'statut', cle: p.cle, valeur: s[0] });
                });
                choix.appendChild(b);
            });
            item.appendChild(choix);
            return item;
        }

        function render() {
            conteneur.innerHTML = '';
            Object.keys(liste).forEach(function (cat) {
                var section = el('section', 'card vasp-cat');
                section.id = 'vasp-cat-' + cat;
                var titre = el('h3', 'mt-0 vasp-cat-titre');
                var pastille = el('span', 'vasp-cat-emoji');
                pastille.innerHTML = iconeCat(cat);
                titre.appendChild(pastille);
                titre.appendChild(el('span', 'vasp-cat-nom', liste[cat][0]));
                titre.appendChild(el('span', 'chip chip-primary chip-count vasp-cat-compte'));
                section.appendChild(titre);
                var corpsCat = el('div', 'vasp-cat-corps');
                points(cat).forEach(function (p) { corpsCat.appendChild(renderPoint(p)); });
                section.appendChild(corpsCat);
                conteneur.appendChild(section);
            });
            resume();
        }

        // ---- Avancement : faits / points concernés (les "non concernés" sont exclus du total)
        var HUMEURS = [
            [0, __('Le van attend sa carte grise… on y va ?')],
            [1, __('C\'est parti, premiers points cochés !')],
            [25, __('Ça avance, la clé à molette chauffe.')],
            [50, __('À mi-chemin du col de la paperasse !')],
            [75, __('Plus que la dernière ligne droite !')],
            [90, __('La DREAL se frotte déjà les mains… presque !')],
            [100, __('Tout est coché : cap sur la réception !')]
        ];
        function humeur(pct) {
            var m = HUMEURS[0][1];
            HUMEURS.forEach(function (h) { if (pct >= h[0]) m = h[1]; });
            return m;
        }

        // Confettis : quelques pastilles qui retombent depuis la carte d'avancement (CSS pur,
        // retirées d'elles-mêmes) ; rien si l'utilisateur réduit les animations.
        function confettis() {
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            var cible = document.querySelector('.vasp-side');
            if (!cible) return;
            var couleurs = ['#f5a623', '#4caf50', '#2196f3', '#e91e63', '#9c27b0', '#ffeb3b'];
            for (var i = 0; i < 36; i++) {
                var c = el('i', 'vasp-confetti');
                c.style.left = (Math.random() * 100) + '%';
                c.style.background = couleurs[i % couleurs.length];
                c.style.setProperty('--dx', (Math.random() * 120 - 60) + 'px');
                c.style.setProperty('--rot', (Math.random() * 720 - 360) + 'deg');
                c.style.animationDelay = (Math.random() * .25) + 's';
                c.style.animationDuration = (1.1 + Math.random() * .9) + 's';
                cible.appendChild(c);
                setTimeout(function (n) { n.remove(); }, 2600, c);
            }
        }
        var pctPrecedent = null;

        function resume() {
            var tous = tousLesPoints();
            var faits = tous.filter(function (p) { return d.statuts[p.cle] === 'fait'; }).length;
            var nc = tous.filter(function (p) { return d.statuts[p.cle] === 'nc'; }).length;
            var concernes = tous.length - nc;
            var pct = concernes ? Math.round(faits / concernes * 100) : 100;
            out('vasp-pct', __('%d %%', pct));
            out('vasp-compte', __('%1$s sur %2$d', _n('%d fait', '%d faits', faits), concernes) + (nc ? ' · ' + _n('%d non concerné', '%d non concernés', nc) : ''));
            var anneau = document.querySelector('[data-vasp-anneau]');
            if (anneau) anneau.style.strokeDashoffset = String(326.73 * (1 - pct / 100));
            out('vasp-humeur', humeur(faits || pct < 100 ? pct : 0));
            var tampon = document.querySelector('[data-vasp-tampon]');
            var complet = pct === 100 && faits > 0;
            if (tampon) tampon.hidden = !complet;
            if (complet && pctPrecedent !== null && pctPrecedent < 100) confettis();
            pctPrecedent = complet ? 100 : pct;

            var cats = document.querySelector('[data-vasp-cats]');
            if (cats) {
                cats.innerHTML = '';
                Object.keys(liste).forEach(function (cat) {
                    var ps = points(cat);
                    var f = ps.filter(function (p) { return d.statuts[p.cle] === 'fait'; }).length;
                    var c = ps.filter(function (p) { return d.statuts[p.cle] !== 'nc'; }).length;
                    var li = el('li', f === c ? 'is-complet' : '');
                    var a = el('a', '');
                    a.innerHTML = iconeCat(cat) + ' ';
                    a.appendChild(document.createTextNode(liste[cat][0]));
                    a.href = '#vasp-cat-' + cat;
                    li.appendChild(a);
                    li.appendChild(el('span', 'vasp-cats-compte', f + ' / ' + c));
                    cats.appendChild(li);
                    var compte = document.querySelector('#vasp-cat-' + cat + ' .vasp-cat-compte');
                    if (compte) compte.textContent = f + ' / ' + c;
                    var sec = $('vasp-cat-' + cat);
                    if (sec) {
                        sec.classList.toggle('is-complet', c > 0 && f === c);
                        sec.style.setProperty('--cat-pct', (c ? f / c * 100 : 100) + '%');
                    }
                });
            }

            var reste = tous.filter(function (p) { return !d.statuts[p.cle]; });
            var resteBloc = document.querySelector('[data-vasp-reste-bloc]');
            var resteListe = document.querySelector('[data-vasp-reste]');
            if (resteListe) {
                resteListe.innerHTML = '';
                // Une seule suggestion : le prochain point à traiter, avec un accès direct.
                var p = reste[0];
                if (p) {
                    var li = el('li');
                    var a = el('a', 'vasp-reste-lien');
                    a.href = '#vasp-' + p.cle;
                    var pastille = el('span', 'vasp-reste-ico');
                    pastille.innerHTML = iconeCat(p.cat);
                    a.appendChild(pastille);
                    var texte = el('span', 'vasp-reste-texte');
                    texte.appendChild(el('small', '', liste[p.cat][0]));
                    texte.appendChild(el('strong', '', p.libelle));
                    a.appendChild(texte);
                    var fleche = el('span', 'vasp-reste-go');
                    fleche.innerHTML = icones.suivant || '';
                    a.appendChild(fleche);
                    li.appendChild(a);
                    resteListe.appendChild(li);
                    if (reste.length > 1) resteListe.appendChild(el('li', 'vasp-reste-suite', _n('+ %d autre à traiter', '+ %d autres à traiter', reste.length - 1)));
                } else {
                    resteListe.appendChild(el('li', 'vasp-reste-vide', __('Tous les points sont traités.')));
                }
            }
            out('vasp-reste-nb', String(reste.length));
            if (resteBloc) resteBloc.hidden = false;
        }

        // ---- Ajout d'un point personnel
        var ajoutBtn = document.querySelector('[data-vasp-ajouter]');
        var ajoutLibelle = $('vasp-ajout-libelle');
        var ajoutCat = $('vasp-ajout-cat');
        function ajouter() {
            var libelle = ajoutLibelle.value.trim();
            if (!libelle) { ajoutLibelle.focus(); return; }
            var id = 'p-' + Date.now().toString(36);
            var point = { id: id, cat: ajoutCat.value, libelle: libelle.slice(0, 200) };
            d.perso.push(point);
            ajoutLibelle.value = '';
            var fenetre = ajoutLibelle.closest('dialog');
            if (fenetre && fenetre.open) fenetre.close();
            render();
            envoyer({ op: 'ajout', cle: id, cat: point.cat, libelle: point.libelle });
            var nouveau = $('vasp-' + id);
            if (nouveau) nouveau.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        if (ajoutBtn) ajoutBtn.addEventListener('click', ajouter);
        if (ajoutLibelle) ajoutLibelle.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); ajouter(); } });

        // ---- DREAL : région choisie dans la liste, enregistrée avec la check-list (op "dreal") ;
        // lien vers le site de la DREAL correspondante.
        var dreal = payload.dreal || {};
        var drealSel = $('vasp-dreal-region');
        var drealLien = document.querySelector('[data-vasp-dreal-lien]');
        var drealCarte = document.querySelector('[data-vasp-dreal]');
        // Région choisie : la carte affiche le nom, les coordonnées et le gros lien vers le site, et la liste
        // déroulante disparaît (lien « Changer de DREAL » pour revenir au formulaire d'origine).
        function drealAfficher(code) {
            var r = dreal[code];
            if (drealSel) drealSel.value = r ? code : '';
            if (drealLien) {
                drealLien.hidden = !r;
                if (r) drealLien.href = r[1];
            }
            if (!drealCarte) return;
            var titre = drealCarte.querySelector('[data-vasp-dreal-titre]');
            var fiche = drealCarte.querySelector('[data-vasp-dreal-fiche]');
            var choix = drealCarte.querySelector('[data-vasp-dreal-choix]');
            if (titre) titre.textContent = r ? __('Votre DREAL') + ' : ' + r[0] : __('Votre DREAL');
            drealCarte.classList.toggle('is-choisie', !!r);
            if (fiche) fiche.hidden = !r;
            var infos = drealCarte.querySelector('[data-vasp-dreal-infos]');
            if (infos) infos.hidden = !r;
            if (choix) choix.hidden = !!r;
            var adr = drealCarte.querySelector('[data-dreal-adresse]');
            if (adr && !r) adr.hidden = true;
            if (!r) return;
            function ligne(sel, valeur, remplir) {
                var li = drealCarte.querySelector(sel);
                if (!li) return;
                li.hidden = !valeur;
                if (valeur) remplir(li);
            }
            ligne('[data-dreal-adresse]', r[2], function (li) { li.querySelector('span').textContent = r[2]; });
            ligne('[data-dreal-tel]', r[3], function (li) { var a = li.querySelector('a'); a.textContent = r[3]; a.href = 'tel:' + String(r[3]).replace(/[^+\d]/g, ''); });
            ligne('[data-dreal-email]', r[5], function (li) { var a = li.querySelector('a'); a.textContent = r[5]; a.href = 'mailto:' + r[5]; });
            ligne('[data-dreal-contact]', r[4], function (li) { li.querySelector('a').href = r[4]; });
        }
        var drealChanger = document.querySelector('[data-vasp-dreal-changer]');
        if (drealChanger) drealChanger.addEventListener('click', function () {
            d.dreal = '';
            drealAfficher('');
            envoyer({ op: 'dreal', valeur: '' });
            if (drealSel) drealSel.focus();
        });
        if (drealSel) {
            drealAfficher(typeof d.dreal === 'string' ? d.dreal : '');
            drealSel.addEventListener('change', function () {
                d.dreal = drealSel.value;
                drealAfficher(d.dreal);
                envoyer({ op: 'dreal', valeur: d.dreal });
            });
        }

        // ---- Impression : version dédiée de la liste (voir .vasp-impression dans style.css), construite
        // juste avant l'impression — aussi bien depuis le bouton que depuis Ctrl+P. À l'écran, elle est masquée.
        var zoneImpression = document.querySelector('[data-vasp-impression]');
        var SYMBOLES = { fait: '✓', nc: '—' };
        function preparerImpression() {
            if (!zoneImpression) return;
            var tous = tousLesPoints();
            var faits = tous.filter(function (p) { return d.statuts[p.cle] === 'fait'; }).length;
            var nc = tous.filter(function (p) { return d.statuts[p.cle] === 'nc'; }).length;
            var concernes = tous.length - nc;
            zoneImpression.innerHTML = '';

            var entete = el('header', 'vi-entete');
            entete.appendChild(el('h1', '', __('Check-list d\'homologation VASP')));
            var region = dreal[d.dreal];
            var meta = [payload.vehicule || '', __('Édité le %s', I18N.formatDateLong(new Date()))];
            if (region) meta.push(__('DREAL : %s', region[0]));
            entete.appendChild(el('p', 'vi-meta', meta.filter(Boolean).join('  ·  ')));
            entete.appendChild(el('p', 'vi-bilan', __('%1$s sur %2$d', _n('%d point fait', '%d points faits', faits), concernes)
                + (concernes ? ' (' + __('%d %%', Math.round(faits / concernes * 100)) + ')' : '') + (nc ? ' · ' + _n('%d non concerné', '%d non concernés', nc) : '')));
            zoneImpression.appendChild(entete);

            Object.keys(liste).forEach(function (cat) {
                var ps = points(cat);
                var sec = el('section', 'vi-cat');
                var f = ps.filter(function (p) { return d.statuts[p.cle] === 'fait'; }).length;
                var c = ps.filter(function (p) { return d.statuts[p.cle] !== 'nc'; }).length;
                var titre = el('h2', '', liste[cat][0]);
                titre.appendChild(el('span', '', f + ' / ' + c));
                sec.appendChild(titre);
                ps.forEach(function (p) {
                    var statut = d.statuts[p.cle] || '';
                    var ligne = el('div', 'vi-ligne' + (statut ? ' is-' + statut : ''));
                    ligne.appendChild(el('span', 'vi-case', SYMBOLES[statut] || ''));
                    var corps = el('div', 'vi-corps');
                    corps.appendChild(el('strong', '', p.libelle));
                    if (statut === 'nc') corps.appendChild(el('em', '', ' (' + __('non concerné') + ')'));
                    if (d.notes[p.cle]) corps.appendChild(el('p', 'vi-note', __('Note : %s', d.notes[p.cle])));
                    ligne.appendChild(corps);
                    sec.appendChild(ligne);
                });
                zoneImpression.appendChild(sec);
            });
        }
        window.addEventListener('beforeprint', preparerImpression);
        var imprimer = document.querySelector('[data-vasp-imprimer]');
        if (imprimer) imprimer.addEventListener('click', function () { window.print(); });

        render();
    })();

})();
