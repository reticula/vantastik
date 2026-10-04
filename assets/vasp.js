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
            out('vasp-etat', 'Enregistrement…');
            fileEnvoi = fileEnvoi.then(function () {
                return fetch(ENDPOINT, { method: 'POST', body: corps(op), credentials: 'same-origin' })
                    .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                    .then(function () {
                        out('vasp-etat', 'Enregistré à ' + new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }));
                    })
                    .catch(function () {
                        out('vasp-etat', 'Échec de l\'enregistrement : rechargez la page et réessayez.');
                        if (window.showToast) window.showToast('error', 'La check-list n\'a pas pu être enregistrée.');
                    });
            });
        }
        function envoyerNote(cle) {
            if (notesEnAttente[cle]) clearTimeout(notesEnAttente[cle]);
            out('vasp-etat', 'Modifications en attente…');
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

        var STATUTS = [['', 'À faire'], ['fait', 'Fait'], ['nc', 'Non concerné']];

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
                a.appendChild(document.createTextNode(p.lien.indexOf('/outils/') === 0 ? 'Ouvrir l\'outil' : 'Voir la page'));
                actions.appendChild(a);
            }
            var noteBtn = el('button', 'vasp-item-action' + (d.notes[p.cle] ? ' has-note' : ''));
            noteBtn.type = 'button';
            noteBtn.innerHTML = (icones.note || '') + ' ';
            noteBtn.appendChild(document.createTextNode(d.notes[p.cle] ? 'Note' : 'Ajouter une note'));
            actions.appendChild(noteBtn);
            if (p.perso) {
                var suppr = el('button', 'vasp-item-action vasp-item-suppr');
                suppr.type = 'button';
                suppr.innerHTML = (icones.supprimer || '') + ' ';
                suppr.appendChild(document.createTextNode('Supprimer'));
                suppr.addEventListener('click', function () {
                    if (!confirm('Supprimer le point « ' + p.libelle + ' » ?')) return;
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
            note.placeholder = 'Note (justificatif, contact, date de rendez-vous…)';
            note.setAttribute('aria-label', 'Note : ' + p.libelle);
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

            var choix = el('div', 'wva-segmented vasp-statut');
            STATUTS.forEach(function (s) {
                var b = el('button', 'wva-segment' + (s[0] === statut ? ' active' : ''), s[1]);
                b.type = 'button';
                b.setAttribute('aria-pressed', s[0] === statut ? 'true' : 'false');
                b.addEventListener('click', function () {
                    if (s[0]) d.statuts[p.cle] = s[0]; else delete d.statuts[p.cle];
                    choix.querySelectorAll('.wva-segment').forEach(function (x) {
                        x.classList.toggle('active', x === b);
                        x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
                    });
                    item.classList.remove('is-fait', 'is-nc');
                    if (s[0]) item.classList.add('is-' + s[0]);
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
                var titre = el('h3', 'mt-0 vasp-cat-titre', liste[cat][0]);
                titre.appendChild(el('span', 'vasp-cat-compte'));
                section.appendChild(titre);
                points(cat).forEach(function (p) { section.appendChild(renderPoint(p)); });
                conteneur.appendChild(section);
            });
            resume();
        }

        // ---- Avancement : faits / points concernés (les "non concernés" sont exclus du total)
        function resume() {
            var tous = tousLesPoints();
            var faits = tous.filter(function (p) { return d.statuts[p.cle] === 'fait'; }).length;
            var nc = tous.filter(function (p) { return d.statuts[p.cle] === 'nc'; }).length;
            var concernes = tous.length - nc;
            var pct = concernes ? Math.round(faits / concernes * 100) : 100;
            out('vasp-pct', pct + ' %');
            out('vasp-compte', faits + ' fait' + (faits > 1 ? 's' : '') + ' sur ' + concernes + (nc ? ' · ' + nc + ' non concerné' + (nc > 1 ? 's' : '') : ''));
            var barre = document.querySelector('[data-vasp-barre]');
            if (barre) barre.style.width = pct + '%';

            var cats = document.querySelector('[data-vasp-cats]');
            if (cats) {
                cats.innerHTML = '';
                Object.keys(liste).forEach(function (cat) {
                    var ps = points(cat);
                    var f = ps.filter(function (p) { return d.statuts[p.cle] === 'fait'; }).length;
                    var c = ps.filter(function (p) { return d.statuts[p.cle] !== 'nc'; }).length;
                    var li = el('li', f === c ? 'is-complet' : '');
                    var a = el('a', '', liste[cat][0]);
                    a.href = '#vasp-cat-' + cat;
                    li.appendChild(a);
                    li.appendChild(el('span', 'vasp-cats-compte', f + ' / ' + c));
                    cats.appendChild(li);
                    var compte = document.querySelector('#vasp-cat-' + cat + ' .vasp-cat-compte');
                    if (compte) compte.textContent = f + ' / ' + c;
                });
            }

            var reste = tous.filter(function (p) { return !d.statuts[p.cle]; });
            var resteBloc = document.querySelector('[data-vasp-reste-bloc]');
            var resteListe = document.querySelector('[data-vasp-reste]');
            if (resteListe) {
                resteListe.innerHTML = '';
                reste.slice(0, 8).forEach(function (p) {
                    var li = el('li');
                    var a = el('a', '', p.libelle);
                    a.href = '#vasp-' + p.cle;
                    li.appendChild(a);
                    resteListe.appendChild(li);
                });
                if (reste.length > 8) resteListe.appendChild(el('li', 'field-hint', 'et ' + (reste.length - 8) + ' autre' + (reste.length - 8 > 1 ? 's' : '') + '…'));
                if (!reste.length) resteListe.appendChild(el('li', 'field-hint', 'Tous les points sont traités.'));
            }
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
            render();
            envoyer({ op: 'ajout', cle: id, cat: point.cat, libelle: point.libelle });
            var nouveau = $('vasp-' + id);
            if (nouveau) nouveau.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        if (ajoutBtn) ajoutBtn.addEventListener('click', ajouter);
        if (ajoutLibelle) ajoutLibelle.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); ajouter(); } });

        var imprimer = document.querySelector('[data-vasp-imprimer]');
        if (imprimer) imprimer.addEventListener('click', function () { window.print(); });

        render();
    })();

})();
