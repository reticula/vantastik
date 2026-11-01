// Page Outils (views/outils/index.php) : calculateurs d'aménagement, entièrement côté navigateur.
// Chaque carte est un <form data-outil="..."> jamais soumis ; tout est recalculé à chaque saisie.
// Les valeurs des champs marqués data-persist et les lignes des tableaux (bilan énergétique,
// ouvertures d'aération) sont mémorisées dans localStorage, uniquement pour ce navigateur. Les
// calculs nommés du bloc « Sauvegarder », eux, sont enregistrés en base, par véhicule.
// ---------------------------------------------------------------- Recherche d'un outil
// Champ [data-outils-filtre="<sélecteur du conteneur>"] : masque les éléments [data-outils-element] qui ne contiennent pas le
// texte saisi (insensible à la casse et aux accents), puis les groupes [data-outils-groupe] devenus vides ; [data-outils-vide]
// s'affiche quand plus rien ne correspond. Utilisé par la page d'accueil et par le sélecteur « Changer d'outil ».
(function () {
    'use strict';
    function normaliser(t) {
        return String(t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }
    Array.prototype.forEach.call(document.querySelectorAll('[data-outils-filtre]'), function (champ) {
        var zone = document.querySelector(champ.getAttribute('data-outils-filtre'));
        if (!zone) return;
        function filtrer() {
            var q = normaliser(champ.value).trim();
            var visibles = 0;
            Array.prototype.forEach.call(zone.querySelectorAll('[data-outils-element]'), function (el) {
                var ok = !q || normaliser(el.textContent).indexOf(q) !== -1;
                el.hidden = !ok;
                if (ok) visibles++;
            });
            Array.prototype.forEach.call(zone.querySelectorAll('[data-outils-groupe]'), function (g) {
                g.hidden = !!q && !g.querySelector('[data-outils-element]:not([hidden])');
            });
            var vide = zone.querySelector('[data-outils-vide]');
            if (vide) vide.hidden = visibles > 0 || !q;
        }
        champ.addEventListener('input', filtrer);
        champ.addEventListener('search', filtrer);
    });
})();

// Page d'un outil : la liste des outils voisins défile horizontalement ; l'outil courant est amené au centre.
(function () {
    'use strict';
    var liste = document.querySelector('.outil-nav-voisins');
    var actif = liste && liste.querySelector('a.active');
    if (actif) liste.scrollLeft = actif.offsetLeft - (liste.clientWidth - actif.offsetWidth) / 2;
})();

// Barre flottante d'un outil : les boutons [data-flottant-menu="<id>"] ouvrent / ferment leur panneau ; un seul est ouvert à la fois,
// Échap ou un clic ailleurs le referment.
(function () {
    'use strict';
    var boutons = Array.prototype.slice.call(document.querySelectorAll('[data-flottant-menu]'));
    if (!boutons.length) return;
    function fermer(sauf) {
        boutons.forEach(function (b) {
            var panneau = document.getElementById(b.getAttribute('data-flottant-menu'));
            if (!panneau || panneau === sauf) return;
            panneau.hidden = true;
            b.setAttribute('aria-expanded', 'false');
        });
    }
    boutons.forEach(function (b) {
        var panneau = document.getElementById(b.getAttribute('data-flottant-menu'));
        if (!panneau) return;
        b.addEventListener('click', function (e) {
            e.stopPropagation();
            fermer(panneau);
            panneau.hidden = !panneau.hidden;
            b.setAttribute('aria-expanded', panneau.hidden ? 'false' : 'true');
            if (!panneau.hidden) {
                var champ = panneau.querySelector('input');
                if (champ) champ.focus();
            }
        });
        panneau.addEventListener('click', function (e) { e.stopPropagation(); });
    });
    document.addEventListener('click', function () { fermer(null); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fermer(null); });
})();

// Page d'accueil des outils (views/outils/index.php) : l'onglet actif suit la thématique affichée.
// Hors de l'IIFE ci-dessous, qui s'arrête dès qu'il n'y a pas de calculateur sur la page.
(function () {
    'use strict';

    // ---------------------------------------------------------------- Onglets-ancres

    // L'onglet actif suit la thématique visible : la dernière section dont le haut est passé
    // sous les onglets (collés en haut au défilement), ou la dernière si on est tout en bas.
    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-outils-tab]'));
    if (!tabs.length) return;
    var sections = tabs.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); });

    function setActiveTab(index) {
        // Les onglets existent en double sur grand écran (copie dans l'en-tête) : actifs par thématique, pas par position.
        tabs.forEach(function (a, i) { a.classList.toggle('active', sections[i] === sections[index]); });
    }

    function onScroll() {
        var nav = document.querySelector('.outils-tabs .tabs');
        // Onglets masqués dans la page (copie dans l'en-tête sur grand écran) : repère fixe sous l'en-tête.
        var limite = nav && nav.offsetParent !== null ? nav.getBoundingClientRect().bottom + 24 : 160;
        var index = 0;
        sections.forEach(function (s, i) {
            if (s && s.getBoundingClientRect().top <= limite) index = i;
        });
        if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) {
            index = sections.length - 1;
        }
        setActiveTab(index);
    }

    tabs.forEach(function (a, i) {
        a.addEventListener('click', function (e) {
            if (!sections[i]) return;
            e.preventDefault();
            sections[i].scrollIntoView({ behavior: 'smooth', block: 'start' });
            history.replaceState(null, '', '#' + sections[i].id);
            setActiveTab(i);
        });
    });

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
})();

// ---------------------------------------------------------------- Aperçus

// Dernier résultat principal de chaque outil (la première carte de résultat visible), mémorisé
// sur cet appareil dans localStorage['outils:apercus'] = { id: { l: libellé, v: valeur, t: date } }.
// Enregistré sur la page d'un outil dès que l'utilisateur y a touché à quelque chose (ou s'il
// avait déjà un aperçu, pour le tenir à jour), puis affiché sur la vignette de la page d'accueil
// des outils, avec le badge « Utilisé ».
(function () {
    'use strict';

    var CLE = 'outils:apercus';
    // Langue + unités + formats dans lesquels l'aperçu (texte déjà mis en forme) a été écrit.
    function cleLocale() { return [I18N.lang, I18N.units, I18N.dateFormat].join('/'); }

    function lire() {
        try {
            var v = JSON.parse(localStorage.getItem(CLE) || '{}');
            return v && typeof v === 'object' ? v : {};
        } catch (e) { return {}; }
    }

    function ecrire(apercus) {
        try { localStorage.setItem(CLE, JSON.stringify(apercus)); } catch (e) { /* stockage indisponible */ }
    }

    // Page d'accueil : complète les vignettes.
    var tuiles = document.querySelectorAll('[data-outil-tile]');
    if (tuiles.length) {
        var apercus = lire();
        Array.prototype.forEach.call(tuiles, function (tuile) {
            var a = apercus[tuile.getAttribute('data-outil-tile')];
            // Aperçu mémorisé dans une autre langue ou un autre système d'unités : ignoré.
            if (!a || !a.v || (a.k && a.k !== cleLocale())) return;
            var badge = tuile.querySelector('[data-outil-utilise]');
            if (badge) badge.hidden = false;
            var el = tuile.querySelector('[data-outil-apercu]');
            if (!el) return;
            el.textContent = (a.l ? a.l + ' : ' : '');
            var fort = document.createElement('strong');
            fort.textContent = a.v;
            el.appendChild(fort);
            var quand = a.t ? new Date(a.t) : null;
            el.title = (quand && !isNaN(quand)
                ? __('Dernier calcul sur cet appareil, le %s', I18N.formatDate(quand))
                : __('Dernier calcul sur cet appareil')) +
                ' — ' + (a.l ? a.l + ' : ' : '') + a.v;
            el.hidden = false;
        });
        return;
    }

    // Page d'un outil : suit le résultat principal.
    var root = document.querySelector('[data-outil]');
    if (!root) return;
    var id = root.getAttribute('data-outil');
    var touche = !!lire()[id];
    var minuterie = null;

    function resultatPrincipal() {
        var stats = root.querySelectorAll('.wva-resultat .wva-stat');
        for (var i = 0; i < stats.length; i++) {
            var s = stats[i];
            if (!s.getClientRects().length) continue;
            var valeur = s.querySelector('.wva-stat-value');
            var v = valeur ? valeur.textContent.replace(/\s+/g, ' ').trim() : '';
            if (!v || v === '—') continue;
            var libelle = s.querySelector('.wva-stat-label');
            return { l: libelle ? libelle.textContent.replace(/\s+/g, ' ').trim() : '', v: v };
        }
        return null;
    }

    function capturer() {
        minuterie = null;
        if (!touche) return;
        var r = resultatPrincipal();
        if (!r) return;
        var apercus = lire();
        var ancien = apercus[id];
        if (ancien && ancien.l === r.l && ancien.v === r.v && ancien.k === r.k) return;
        r.t = Date.now();
        r.k = cleLocale();
        apercus[id] = r;
        ecrire(apercus);
    }

    function planifier() {
        if (minuterie) clearTimeout(minuterie);
        minuterie = setTimeout(capturer, 400);
    }

    ['input', 'change', 'click'].forEach(function (type) {
        document.addEventListener(type, function (e) {
            if (e.target && root.contains(e.target) && (type !== 'click' || e.target.closest('button, [role="button"], label'))) {
                touche = true;
                planifier();
            }
        }, true);
    });
    if (window.MutationObserver) {
        new MutationObserver(planifier).observe(root, { subtree: true, childList: true, characterData: true });
    }
    planifier();
})();

(function () {
    'use strict';

    var root = document.querySelector('[data-outil]');
    if (!root) return;

    var STORAGE_KEY = 'outils:v1';

    // Résistivité du cuivre (Ω·mm²/m) à 20 °C, et son coefficient de température (≈ 0,393 %/°C) :
    // un câble qui chauffe (moteur, soleil sur le toit) résiste davantage.
    var RHO_CUIVRE_20 = 0.0178;
    var ALPHA_CUIVRE = 0.00393;
    function rhoCuivre(tempC) {
        return RHO_CUIVRE_20 * (1 + ALPHA_CUIVRE * (tempC - 20));
    }

    // Sections normalisées (mm²) et intensité admissible indicative (A), câble souple isolé PVC
    // à l'air libre — valeurs volontairement prudentes, un câble en gaine ou en faisceau chauffe
    // davantage.
    var SECTIONS = [
        [0.75, 6], [1, 10], [1.5, 15], [2.5, 20], [4, 30], [6, 40], [10, 60], [16, 80],
        [25, 110], [35, 135], [50, 170], [70, 215], [95, 260], [120, 300]
    ];

    // Calibres de fusibles courants (A) : lames automobiles, puis MIDI/MEGA/ANL.
    var FUSIBLES = [1, 2, 3, 5, 7.5, 10, 15, 20, 25, 30, 40, 50, 60, 70, 80, 100, 125, 150, 175, 200, 225, 250, 300];

    // Ensoleillement moyen journalier sur plan horizontal (kWh/m²/jour ≈ heures équivalentes
    // plein soleil), ordres de grandeur par grande zone climatique (pas de découpage officiel).
    // Le tropical varie peu entre "saisons" (surtout une alternance sec/humide, pas d'hiver).
    var ENSOLEILLEMENT = {
        nord: { ete: 5.0, mi: 3.0, hiver: 0.9 },
        centre: { ete: 5.5, mi: 3.5, hiver: 1.3 },
        sud: { ete: 6.5, mi: 4.5, hiver: 2.2 },
        medit: { ete: 6.8, mi: 4.8, hiver: 2.5 },
        desert: { ete: 7.5, mi: 6.5, hiver: 4.5 },
        tropical: { ete: 5.5, mi: 5.5, hiver: 5.0 }
    };
    var RENDEMENT_SOLAIRE = 0.75;
    // Calibres courants de régulateurs de charge (A) : PWM/MPPT bas de gamme jusqu'aux modèles
    // pour grosses installations.
    var REGULATEURS = [5, 10, 15, 20, 30, 40, 50, 60, 80, 100, 120, 150];

    // Surfaces minimales d'aération permanente (cm²) selon la surface projetée au sol (m²),
    // d'après la norme NF EN 721 — "haute" pour une aération en toit, doublée si elle est
    // installée sur une paroi latérale. Au-delà de 20 m², hors tableau.
    var AERATION_EXIGENCES = [
        { max: 5, haute: 75, basse: 10, libelle: function () { return __('moins de %s', ufmt('area', 5, 0)); } },
        { max: 10, haute: 100, basse: 15, libelle: function () { return __('entre %s et %s', ufmtN('area', 5, 0), ufmt('area', 10, 0)); } },
        { max: 15, haute: 125, basse: 20, libelle: function () { return __('entre %s et %s', ufmtN('area', 10, 0), ufmt('area', 15, 0)); } },
        { max: 20, haute: 150, basse: 25, libelle: function () { return __('entre %s et %s', ufmtN('area', 15, 0), ufmt('area', 20, 0)); } }
    ];

    // Bilan : Wh/jour = qté × puissance × heures d'usage × cycle. Le cycle est la part du temps
    // où l'appareil consomme réellement sa puissance nominale — 100 % pour une lampe, mais un
    // réfrigérateur à compresseur branché 24 h/24 ne fait tourner son compresseur qu'une partie
    // du temps (environ 25 à 40 % selon la température extérieure et l'isolation).
    // Plus d'exemples pré-remplis : le bilan part des consommateurs saisis dans Pièces & coûts
    // (voir CONSO_PIECES plus bas), complétés à la main si besoin.
    var DEFAULT_ROWS = { bilan: [], onduleur: [] };

    // Anciens exemples par défaut du bilan (avant la reprise des pièces) : une liste mémorisée qui
    // leur est strictement identique n'a jamais été personnalisée, elle est donc vidée au
    // chargement (voir plus bas) plutôt que de mêler ces exemples aux vrais consommateurs.
    var ANCIENS_EXEMPLES_BILAN = [
        'Réfrigérateur à compresseur|1|55|24|30',
        'Éclairage LED|1|12|4|100',
        'Pompe à eau|1|60|0.25|100',
        'Recharge téléphones (USB)|2|15|2|100',
        'Ventilateur de toit|1|30|3|100'
    ].join('/');

    // Consommateurs électriques issus de Pièces & coûts (id, nom, qte, w), fournis par
    // OutilsController::outils_show() dans #outils-conso-pieces.
    var CONSO_PIECES = [];
    try {
        var consoEl = document.getElementById('outils-conso-pieces');
        if (consoEl) CONSO_PIECES = JSON.parse(consoEl.textContent) || [];
    } catch (e) {}

    // Tailles de batteries courantes (Ah), pour proposer un modèle standard dans "Ajouter aux
    // pièces" de l'outil Capacité de batterie.
    var TAILLES_BATTERIE = {
        lithium: [50, 100, 120, 150, 200, 230, 280, 300],
        plomb: [60, 75, 80, 95, 100, 110, 120, 140, 160, 200, 230]
    };

    // Puissances de panneaux solaires courantes (Wc), mêmes valeurs que le choix "Taille de
    // panneau" de l'outil Panneaux solaires.
    var TAILLES_PANNEAU = [50, 100, 150, 200, 300, 400, 450];

    // Puissances nominales courantes de convertisseurs 12/24/48 V → 230 V (W). La pointe admise
    // (quelques secondes, démarrage d'un moteur) est supposée égale à 2 × la puissance nominale,
    // valeur courante des modèles pur sinus.
    var TAILLES_CONVERTISSEUR = [300, 500, 600, 800, 1000, 1200, 1500, 2000, 2500, 3000, 3500, 4000, 5000];
    var POINTE_CONVERTISSEUR = 2;

    // Coefficient de pointe au démarrage des appareils 230 V (outil Convertisseur) : résistif
    // (bouilloire, plaque, chauffage), électronique (alimentation à découpage, micro-ondes),
    // moteur/compresseur (réfrigérateur, aspirateur, outillage). Ordres de grandeur.
    var DEMARRAGES = { r: 1, e: 2, m: 3 };

    // Recharge : rendement de charge, courant de charge maximal accepté (en fraction de la
    // capacité, "C") et, pour le plomb, courant moyen pendant l'absorption (derniers 20 %)
    // rapporté au courant nominal de la source.
    var RECHARGE = {
        lithium: { rendement: 0.95, cMax: 0.5 },
        plomb: { rendement: 0.85, cMax: 0.2, seuilAbsorption: 80, courantAbsorption: 0.4 }
    };

    // ---------------------------------------------------------------- Utilitaires

    function $(id) { return document.getElementById(id); }

    // URL interne construite côté navigateur : préfixée du dossier d'installation (window.APP_BASE,
    // voir layout.php) — le HTML rendu par PHP l'est déjà par rewrite_base_path(), pas le JS.
    function url(chemin) { return (window.APP_BASE || '') + chemin; }

    // Unités de mesure : les calculs, les curseurs et l'état mémorisé restent toujours en métrique ;
    // seuls l'affichage et la saisie (champs éditables, champs numériques, résultats) passent dans le
    // système choisi dans les réglages. Grandeurs de I18N.unit, plus cm² ↔ in² propre à ces outils.
    var IMP = I18N.imperial();
    var EXTRA_UNITS = { area_cm2: ['cm²', 'in²', 0.15500031], vol_m3: ['m³', 'ft³', 35.3146667] };
    // Décimales minimales en impérial (0,75 in, 6,56 ft...), pour ne pas arrondir à zéro.
    var IMP_DEC = { length_mm: 2, length_m: 2, area: 1, volume: 1, mass: 1, area_cm2: 1, temp: 1, vol_m3: 1 };
    function uLabel(kind) { return EXTRA_UNITS[kind] ? EXTRA_UNITS[kind][IMP ? 1 : 0] : I18N.unit.label(kind); }
    function uVal(kind, metric) {
        if (EXTRA_UNITS[kind]) return IMP ? metric * EXTRA_UNITS[kind][2] : Number(metric);
        return I18N.unit.val(kind, metric);
    }
    function uParse(kind, shown) {
        if (EXTRA_UNITS[kind]) return IMP ? shown / EXTRA_UNITS[kind][2] : Number(shown);
        return I18N.unit.parse(kind, shown);
    }
    function uDec(kind, dec) { return IMP ? Math.max(dec, IMP_DEC[kind] || 0) : dec; }
    // Écart de température (pas de décalage de 32 °) : « 12 °C » / « 21.6 °F ».
    function dTxt(dT, dec) { return fmt(IMP ? dT * 1.8 : dT, dec) + ' ' + (IMP ? '°F' : '°C'); }

    function num(el) {
        if (!el) return NaN;
        var v = parseFloat(String(el.value).replace(',', '.'));
        if (isNaN(v)) return NaN;
        // Champ numérique saisi dans le système choisi (data-unit) : ramené en métrique.
        var kind = el.type === 'number' ? el.getAttribute('data-unit') : null;
        return kind ? uParse(kind, v) : v;
    }

    function fmt(n, dec) {
        if (!isFinite(n)) return '—';
        return I18N.formatNumber(n, dec === undefined ? 1 : dec, { minimumFractionDigits: 0 });
    }

    // Nombre métrique -> « 12,5 m² » / « 134.5 ft² » (nombre seul avec ufmtN).
    function ufmtN(kind, metric, dec) {
        if (!isFinite(metric)) return '—';
        return fmt(uVal(kind, metric), uDec(kind, dec === undefined ? 1 : dec));
    }
    function ufmt(kind, metric, dec) {
        if (!isFinite(metric)) return '—';
        return ufmtN(kind, metric, dec) + ' ' + uLabel(kind);
    }

    // Durée ou quantité décimale : la forme plurielle à utiliser (français : singulier jusqu'à 2 exclu ;
    // autres langues : pluriel sauf pour exactement 1). Passer le résultat comme « n » de _n().
    function plN(x) {
        if (I18N.lang === 'fr') return x >= 2 ? 2 : 1;
        return Math.abs(x - 1) < 1e-9 ? 1 : 2;
    }

    function out(name, text) {
        document.querySelectorAll('[data-out="' + name + '"]').forEach(function (el) { el.textContent = text; });
    }

    function setState(el, state) {
        if (!el) return;
        el.classList.remove('is-ok', 'is-warn', 'is-danger');
        if (state) el.classList.add('is-' + state);
    }

    function valid() {
        for (var i = 0; i < arguments.length; i++) {
            if (!isFinite(arguments[i]) || arguments[i] <= 0) return false;
        }
        return true;
    }

    // ---------------------------------------------------------------- Mémorisation locale

    // bilanPieces : heures/cycle saisis pour chaque consommateur issu des pièces, par id de pièce
    // (nom, quantité et puissance restent ceux de la pièce, toujours relus depuis le serveur).
    var state = { fields: {}, rows: {}, linked: {}, bilanPieces: {} };
    try {
        var saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
        if (saved && typeof saved === 'object') {
            state.fields = saved.fields || {};
            state.rows = saved.rows || {};
            state.linked = saved.linked || {};
            state.bilanPieces = saved.bilanPieces || {};
        }
    } catch (e) {}

    // Ancienne ligne par défaut du réfrigérateur (45 W × 10 h, avant l'ajout du cycle) encore
    // mémorisée telle quelle : remplacée par la nouvelle estimation (55 W, 24 h, 30 %).
    (state.rows.bilan || []).forEach(function (r) {
        if (r.nom === 'Réfrigérateur à compresseur' && String(r.w) === '45' && String(r.h) === '10' && r.cycle === undefined) {
            r.w = 55; r.h = 24; r.cycle = 30;
        }
    });

    // Anciens exemples par défaut jamais modifiés (voir ANCIENS_EXEMPLES_BILAN) : vidés.
    if (state.rows.bilan && state.rows.bilan.map(function (r) {
        return [r.nom, r.qte, r.w, r.h, r.cycle === undefined ? 100 : r.cycle].join('|');
    }).join('/') === ANCIENS_EXEMPLES_BILAN) {
        state.rows.bilan = [];
    }

    function save() {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch (e) {}
    }

    document.querySelectorAll('[data-persist]').forEach(function (el) {
        var isCheckbox = el.type === 'checkbox';
        if (Object.prototype.hasOwnProperty.call(state.fields, el.id)) {
            if (isCheckbox) { el.checked = !!state.fields[el.id]; } else { el.value = state.fields[el.id]; }
        }
        el.addEventListener(isCheckbox ? 'change' : 'input', function () {
            state.fields[el.id] = isCheckbox ? el.checked : el.value;
            save();
        });
    });

    // ---------------------------------------------------------------- Tableaux à lignes

    var ROW_TEMPLATES = {
        bilan: function (r) {
            return '<td><input type="text" data-k="nom" value="' + esc(r.nom) + '" aria-label="' + esc(__('Appareil')) + '"></td>' +
                '<td class="num"><input type="number" data-k="qte" step="1" min="0" value="' + esc(r.qte) + '" aria-label="' + esc(__('Quantité')) + '"></td>' +
                '<td class="num"><input type="number" data-k="w" step="any" min="0" value="' + esc(r.w) + '" aria-label="' + esc(__('Puissance (W)')) + '"></td>' +
                '<td class="num"><input type="number" data-k="h" step="0.25" min="0" max="24" value="' + esc(r.h) + '" aria-label="' + esc(__('Heures par jour')) + '"></td>' +
                '<td class="num"><input type="number" data-k="cycle" step="5" min="0" max="100" value="' + esc(r.cycle === undefined ? 100 : r.cycle) + '" aria-label="' + esc(__('Cycle de fonctionnement (%)')) + '"></td>' +
                '<td class="num" data-row-out>—</td>';
        },
        // Convertisseur 12 V → 230 V : appareils utilisés en même temps (voir DEMARRAGES).
        onduleur: function (r) {
            var dem = r.dem || 'r';
            return '<td><input type="text" data-k="nom" value="' + esc(r.nom) + '" aria-label="' + esc(__('Appareil')) + '"></td>' +
                '<td class="num"><input type="number" data-k="qte" step="1" min="0" value="' + esc(r.qte) + '" aria-label="' + esc(__('Quantité')) + '"></td>' +
                '<td class="num"><input type="number" data-k="w" step="any" min="0" value="' + esc(r.w) + '" aria-label="' + esc(__('Puissance (W)')) + '"></td>' +
                '<td><select data-k="dem" aria-label="' + esc(__('Démarrage')) + '">' +
                    '<option value="r"' + (dem === 'r' ? ' selected' : '') + '>' + esc(__('Résistif ×1')) + '</option>' +
                    '<option value="e"' + (dem === 'e' ? ' selected' : '') + '>' + esc(__('Électronique ×2')) + '</option>' +
                    '<option value="m"' + (dem === 'm' ? ' selected' : '') + '>' + esc(__('Moteur ×3')) + '</option>' +
                '</select></td>' +
                '<td class="num" data-row-out>—</td>';
        }
    };

    // Même tracé que icon('trash-2') dans helpers.php (lignes générées ici, côté navigateur).
    var ICON_TRASH = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<path d="M10 11v6" /><path d="M14 11v6" /><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" /><path d="M3 6h18" /><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" /></svg>';
    // Même tracé que icon('pencil').
    var ICON_PENCIL = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z" /><path d="m15 5 4 4" /></svg>';

    var EMPTY_ROW = {
        bilan: { nom: '', qte: 1, w: '', h: '', cycle: 100 },
        onduleur: { nom: '', qte: 1, w: '', dem: 'r' }
    };

    function esc(v) {
        return String(v === undefined || v === null ? '' : v)
            .replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    function renderRows(name) {
        if (name === 'aeration') { renderOuvertures(); return; }
        var tbody = document.querySelector('[data-rows="' + name + '"]');
        if (!tbody) return;
        var rows = state.rows[name] || DEFAULT_ROWS[name].slice();
        state.rows[name] = rows;
        tbody.innerHTML = '';
        // Bilan : intertitre "Ajoutés ici" seulement s'il y a aussi des lignes issues des pièces
        // au-dessus (voir renderPieceRows()), pour distinguer les deux origines.
        if (name === 'bilan' && CONSO_PIECES.length && rows.length) {
            tbody.insertAdjacentHTML('beforeend', '<tr class="outil-table-group"><td colspan="7">' + esc(__('Ajoutés ici')) + '</td></tr>');
        }
        rows.forEach(function (r, i) {
            var tr = document.createElement('tr');
            tr.setAttribute('data-row', '');
            tr.innerHTML = ROW_TEMPLATES[name](r) +
                '<td class="num"><button type="button" class="btn btn-sm btn-icon" data-remove-row aria-label="' + esc(__('Retirer la ligne')) + '" title="' + esc(__('Retirer la ligne')) + '">' + ICON_TRASH + '</button></td>';
            tr.addEventListener('input', function (e) {
                var k = e.target.getAttribute('data-k');
                if (!k) return;
                rows[i][k] = e.target.value;
                save();
                compute();
            });
            tr.querySelector('[data-remove-row]').addEventListener('click', function () {
                rows.splice(i, 1);
                save();
                renderRows(name);
                compute();
            });
            tbody.appendChild(tr);
        });
    }

    function rowNum(r, k) {
        var v = parseFloat(String(r[k] === undefined ? '' : r[k]).replace(',', '.'));
        return isNaN(v) ? NaN : v;
    }

    document.querySelectorAll('[data-add-row]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var name = btn.getAttribute('data-add-row');
            state.rows[name] = state.rows[name] || DEFAULT_ROWS[name].slice();
            state.rows[name].push(Object.assign({}, EMPTY_ROW[name]));
            save();
            renderRows(name);
            compute();
            var inputs = document.querySelectorAll('[data-rows="' + name + '"] tr[data-row]:last-child input');
            if (inputs[0]) inputs[0].focus();
        });
    });

    // Consommateurs issus de Pièces & coûts : nom, quantité et puissance en lecture seule (ils se
    // modifient sur la fiche de la pièce), seuls heures et cycle se saisissent ici — mémorisés par
    // id de pièce dans state.bilanPieces. Pas de suppression : retirer la consommation (ou la
    // pièce) dans Pièces & coûts, ou mettre 0 h.
    function renderPieceRows() {
        var tbody = document.querySelector('[data-rows="bilan-pieces"]');
        if (!tbody) return;
        tbody.innerHTML = '';
        if (!CONSO_PIECES.length) return;
        tbody.insertAdjacentHTML('beforeend', '<tr class="outil-table-group"><td colspan="7">' + esc(__('Depuis vos pièces')) + '</td></tr>');
        CONSO_PIECES.forEach(function (p) {
            var reglage = state.bilanPieces[p.id] || {};
            var tr = document.createElement('tr');
            tr.setAttribute('data-piece-row', p.id);
            tr.innerHTML = '<td><button type="button" class="row-nom-btn outil-table-piece" data-edit-piece="' + esc(p.id) + '" title="' + esc(__('Modifier « %s »', p.nom)) + '">' + esc(p.nom) + '</button></td>' +
                '<td class="num">' + fmt(p.qte, 2) + '</td>' +
                '<td class="num">' + fmt(p.w, 1) + '</td>' +
                '<td class="num"><input type="number" data-k="h" step="0.25" min="0" max="24" value="' + esc(reglage.h) + '" placeholder="' + esc(__('h / j')) + '" aria-label="' + esc(__('Heures par jour : %s', p.nom)) + '"></td>' +
                '<td class="num"><input type="number" data-k="cycle" step="5" min="0" max="100" value="' + esc(reglage.cycle === undefined ? 100 : reglage.cycle) + '" aria-label="' + esc(__('Cycle de fonctionnement (%) : %s', p.nom)) + '"></td>' +
                '<td class="num" data-row-out>—</td><td></td>';
            // Popover d'édition de la pièce (rendue côté serveur, voir views/outils/show.php) :
            // ouverte ici plutôt que via data-open-popover, qu'assets/app.js ne câble qu'au
            // chargement — avant que ces lignes générées par ce script n'existent.
            tr.querySelector('[data-edit-piece]').addEventListener('click', function () {
                var dialog = document.getElementById('edit-piece-' + p.id);
                if (dialog && typeof dialog.showModal === 'function') {
                    dialog.showModal();
                } else {
                    location.href = url('/pieces/' + encodeURIComponent(p.id) + '/edit');
                }
            });
            tr.addEventListener('input', function (e) {
                var k = e.target.getAttribute('data-k');
                if (!k) return;
                state.bilanPieces[p.id] = state.bilanPieces[p.id] || {};
                state.bilanPieces[p.id][k] = e.target.value;
                save();
                compute();
            });
            tbody.appendChild(tr);
        });
    }

    renderPieceRows();
    renderRows('bilan');
    renderRows('onduleur');

    // ---------------------------------------------------------------- Segments réutilisables
    // Motif commun à "wva" et "cable" : une tension choisie parmi quelques boutons (pas de
    // curseur — les tensions d'un van sont un nombre fini de valeurs), et une bascule entre deux
    // grandeurs (chacune pilotée par son propre curseur, affiché seul, l'autre étant recalculée).

    // select() n'appelle jamais compute() lui-même : au chargement, wireTension()/wireMode()
    // appellent select() avant que la variable qui porte leur résultat (ex. wvaMode) ne soit
    // affectée — un compute() immédiat plantonait alors sur "wvaMode is undefined". Le calcul
    // initial est de toute façon fait une fois pour tout le formulaire à la fin du script ; seuls
    // les clics utilisateur (et le catalogue de consommateurs) déclenchent compute() eux-mêmes.
    function segmentGroup(selector, attr, onSelect) {
        var buttons = document.querySelectorAll(selector);
        function select(value) {
            buttons.forEach(function (btn) {
                btn.classList.toggle('active', btn.getAttribute(attr) === String(value));
            });
            onSelect(value);
        }
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () { select(btn.getAttribute(attr)); compute(); });
        });
        return select;
    }

    // Boutons "à choix unique" (tension, mais aussi région/saison/technologie ci-dessous : le
    // mécanisme est générique) : pilotent un champ caché (id inputId), mémorisé comme les autres
    // champs. Valeur lue en texte brut (pas num()) : certains groupes stockent une chaîne
    // (ex. "centre", "sud"), que parseFloat renverrait toujours à NaN.
    // Registre de tous les groupes câblés, pour resynchroniser leurs boutons actifs après le
    // chargement d'un calcul enregistré (voir resyncToolUi()).
    var GROUPES_SEGMENTS = [];
    function wireTension(name, inputId, defaut) {
        var select = segmentGroup('[data-tension-group="' + name + '"] .wva-segment', 'data-value', function (v) {
            $(inputId).value = v;
            state.fields[inputId] = v;
            save();
        });
        select($(inputId).value || defaut);
        GROUPES_SEGMENTS.push({ name: name, inputId: inputId });
        return select;
    }

    // Bascule entre deux grandeurs : "blocks" associe chaque valeur de mode à l'élément à afficher
    // (les autres sont masqués). Retourne { set, get } pour piloter le mode depuis ailleurs (ex.
    // le catalogue de consommateurs qui force le mode "Watts").
    function wireMode(name, blocks, defaut) {
        var key = 'mode-' + name;
        var mode = state.fields[key] || defaut;
        var select = segmentGroup('[data-mode-group="' + name + '"] .wva-segment', 'data-mode', function (m) {
            mode = m;
            state.fields[key] = m;
            save();
            Object.keys(blocks).forEach(function (k) { blocks[k].hidden = k !== m; });
        });
        select(mode);
        return { set: select, get: function () { return mode; } };
    }

    function round(n, dec) {
        var f = Math.pow(10, dec);
        return Math.round(n * f) / f;
    }

    // Fixe la valeur d'un curseur par programme (catalogue de consommateurs, champ éditable
    // associé, bascule Ampères<->Watts...). Une simple affectation `slider.value = v` ne déclenche
    // aucun évènement 'input' natif, or on en dépend à deux endroits : assets/app.js recalcule le
    // remplissage visuel de la piste (--range-progress) sur cet évènement, et le catalogue de
    // consommateurs (plus bas) repasse sur "Personnalisé" dès qu'un curseur wva-p/wva-i change.
    function setSliderValue(slider, v) {
        slider.value = v;
        slider.dispatchEvent(new Event('input', { bubbles: true }));
    }

    // Recalcule le remplissage visuel (--range-progress, voir assets/app.js) d'un curseur dont la
    // valeur vient d'être posée directement (slider.value = v, sans passer par setSliderValue) —
    // cas de Surface ↔ diamètre, où le curseur masqué (celui qui ne pilote pas) est recalculé à
    // chaque saisie sans déclencher d'évènement 'input' superflu.
    function updateRangeFill(slider) {
        if (!slider) return;
        var min = parseFloat(slider.min) || 0, max = parseFloat(slider.max);
        if (!isFinite(max)) max = 100;
        var pct = max > min ? Math.min(100, Math.max(0, (parseFloat(slider.value) - min) / (max - min) * 100)) : 0;
        slider.style.setProperty('--range-progress', pct + '%');
    }

    // Empêche la saisie de tout caractère qui n'est pas un chiffre (et, si permis, un séparateur
    // décimal ou un signe moins en tête) : le caractère est simplement refusé, jamais inséré puis
    // retiré — d'où beforeinput (avant l'insertion) plutôt qu'input (après).
    function restrictNumericInput(input, allowNegative) {
        var allowed = allowNegative ? /^[0-9.,-]*$/ : /^[0-9.,]*$/;
        input.addEventListener('beforeinput', function (e) {
            if (e.data == null) return; // suppression, coller sans texte, etc. : rien à filtrer
            if (!allowed.test(e.data)) { e.preventDefault(); }
        });
    }

    // Curseur + valeur éditable au clavier (voir .wva-value-input dans assets/style.css) : la
    // frappe pilote le curseur en direct, la perte de focus (ou Entrée) recadre dans [min, max].
    // syncDisplay() est appelée par chaque compute*() pour reprendre la valeur du curseur — mais
    // jamais si le champ est en cours de frappe, sinon on effacerait ce que l'utilisateur tape
    // (ex. le "." final de "2." en train de devenir "2.5").
    function wireValueInput(displayId, sliderId) {
        var display = $(displayId), slider = $(sliderId);
        if (!display || !slider) return;
        restrictNumericInput(display, parseFloat(slider.min) < 0);
        // Grandeur physique : ce qui est tapé est dans le système choisi, le curseur reste en métrique.
        var kind = display.getAttribute('data-unit');
        function saisie() {
            var v = parseFloat(display.value.replace(',', '.'));
            return kind && isFinite(v) ? uParse(kind, v) : v;
        }
        display.addEventListener('input', function () {
            if (display.value === '' || display.value === '-') return;
            var v = saisie();
            if (isFinite(v)) { setSliderValue(slider, v); compute(); }
        });
        display.addEventListener('change', function () {
            var min = parseFloat(slider.min), max = parseFloat(slider.max);
            var v = saisie();
            if (!isFinite(v)) v = parseFloat(slider.value);
            v = Math.min(Math.max(v, min), max);
            setSliderValue(slider, v);
            compute();
        });
        display.addEventListener('keydown', function (e) { if (e.key === 'Enter') display.blur(); });
    }

    function syncDisplay(id, value) {
        var el = $(id);
        if (!el || document.activeElement === el) return;
        // Champ éditable d'une grandeur physique (data-unit) : la valeur métrique est affichée dans
        // le système choisi.
        var kind = el.getAttribute('data-unit');
        if (kind && IMP && value !== '' && isFinite(value)) value = round(uVal(kind, Number(value)), 2);
        el.value = value;
    }

    // ---------------------------------------------------------------- Convertisseur W ↔ A
    // Chaque outil vit maintenant sur sa propre page (/outils/{id}, views/outils/show.php) : selon
    // la page, seul un sous-ensemble de ces éléments existe dans le DOM. On ne câble donc le mode
    // et les boutons de tension que si le champ pivot de l'outil est bien présent.

    var wvaMode;
    if ($('wva-u')) {
        wvaMode = wireMode('wva', {
            p: document.querySelector('[data-wva-input="p"]'),
            i: document.querySelector('[data-wva-input="i"]')
        }, 'p');
        var setWvaTension = wireTension('wva', 'wva-u', 12);

        $('wva-catalogue').addEventListener('change', function () {
            var v = $('wva-catalogue').value;
            if (!v) return;
            var parts = v.split('|');
            setSliderValue($('wva-p'), parts[0]);
            // setSliderValue déclenche 'input' sur wva-p, qui remet le catalogue sur "Personnalisé"
            // (voir le listener wva-p/wva-i juste plus bas) -- ici la sélection vient justement du
            // catalogue, donc on la restaure après coup plutôt que de la laisser s'annuler elle-même.
            $('wva-catalogue').value = v;
            state.fields['wva-p'] = parts[0];
            wvaMode.set('p');
            // Pièces de l'utilisateur : tension inconnue (valeur "W|"), celle choisie reste en place.
            if (parts[1]) setWvaTension(parts[1]);
            compute();
        });

        // Dès que l'utilisateur touche un curseur à la main, la valeur ne correspond plus
        // forcément au consommateur choisi dans le catalogue : on revient sur "Personnalisé".
        ['wva-p', 'wva-i'].forEach(function (id) {
            $(id).addEventListener('input', function () {
                if ($('wva-catalogue').value) $('wva-catalogue').value = '';
            });
        });

        wireValueInput('wva-p-display', 'wva-p');
        wireValueInput('wva-i-display', 'wva-i');
    }

    function computeWva() {
        if (!$('wva-u')) return;
        var u = num($('wva-u'));
        var p = num($('wva-p')), i = num($('wva-i'));
        syncDisplay('wva-p-display', round(p, 0));
        syncDisplay('wva-i-display', round(i, 1));

        var resultat = document.querySelector('[data-outil="wva"] [data-wva-resultat]');
        if (!valid(u)) {
            out('wva-out-value', '—'); out('wva-out-sub', '');
            out('wva-va-value', '—'); out('wva-formule', ''); out('wva-autres', '');
            if (resultat) resultat.hidden = true;
            return;
        }
        if (resultat) resultat.hidden = false;

        if (wvaMode.get() === 'p') {
            i = p / u;
            out('wva-out-label', __('Ampères'));
            out('wva-out-value', valid(p) ? fmt(i, 2) + ' A' : '—');
            out('wva-out-sub', '@ ' + fmt(u, 0) + 'V');
            out('wva-formule', valid(p) ? 'I = P / U = ' + fmt(p, 0) + ' / ' + fmt(u, 0) + ' = ' + fmt(i, 2) + ' A' : '');
        } else {
            p = u * i;
            out('wva-out-label', __('Watts'));
            out('wva-out-value', valid(i) ? fmt(p, 0) + ' W' : '—');
            out('wva-out-sub', '@ ' + fmt(u, 0) + 'V');
            out('wva-formule', valid(i) ? 'P = U × I = ' + fmt(u, 0) + ' × ' + fmt(i, 2) + ' = ' + fmt(p, 0) + ' W' : '');
        }

        out('wva-va-value', valid(p) ? fmt(p, 0) + ' VA' : '—');

        if (!isFinite(p) || p <= 0) { out('wva-autres', ''); return; }
        out('wva-autres', __('Même appareil à d\'autres tensions : %s', [12, 24, 230].map(function (t) {
            return __('%s A en %s V', fmt(p / t, 2), t);
        }).join(' · ')));
    }

    // ---------------------------------------------------------------- Section de câble

    // Calibres courants classés par famille de fusible, pour l'indication "Type" du résultat.
    var FUSE_TYPES = [
        { max: 30, label: function () { return __('Lame standard (ATO/ATC)'); } },
        { max: 80, label: function () { return 'MIDI'; } },
        { max: Infinity, label: function () { return 'ANL / MEGA'; } }
    ];
    function fuseType(calibre) {
        var t = FUSE_TYPES.find(function (t) { return calibre <= t.max; });
        return t ? t.label() : '';
    }

    var cableMode;
    if ($('cable-u')) {
        cableMode = wireMode('cable', {
            a: document.querySelector('[data-cable-input="a"]'),
            w: document.querySelector('[data-cable-input="w"]')
        }, 'a');
        var setCableTension = wireTension('cable', 'cable-u', 12);

        // Arrivée depuis un autre outil (Convertisseur 12 V → 230 V, Calibre de fusible) avec
        // ?i=<ampères>&u=<volts> : pré-remplit l'intensité et la tension, puis nettoie l'URL pour
        // qu'un rechargement de la page ne réécrase pas une saisie faite entre-temps.
        (function () {
            var params = new URLSearchParams(location.search);
            var iParam = parseFloat(params.get('i')), uParam = params.get('u');
            if (!isFinite(iParam) && !uParam) return;
            if (uParam && document.querySelector('[data-tension-group="cable"] .wva-segment[data-value="' + uParam + '"]')) {
                setCableTension(uParam);
            }
            if (isFinite(iParam) && iParam > 0) {
                cableMode.set('a');
                setSliderValue($('cable-i'), iParam);
                state.fields['cable-i'] = $('cable-i').value;
            }
            save();
            history.replaceState(null, '', location.pathname);
        })();

        // Catalogue de consommateurs (même liste que le convertisseur W ↔ A) : reprend la
        // puissance en mode Watts, mais pas la tension — celle du circuit à câbler reste celle
        // choisie (un appareil 230 V sur convertisseur se câble côté batterie, en 12/24/48 V).
        var cableCatalogue = $('cable-catalogue');
        if (cableCatalogue) {
            cableCatalogue.addEventListener('change', function () {
                var v = cableCatalogue.value;
                if (!v) return;
                cableMode.set('w');
                setSliderValue($('cable-w'), v.split('|')[0]);
                // setSliderValue déclenche 'input' sur cable-w, qui remet le catalogue sur
                // "Personnalisé" (listener juste en dessous) : on restaure la sélection.
                cableCatalogue.value = v;
                state.fields['cable-w'] = $('cable-w').value;
                save();
                compute();
            });
            ['cable-i', 'cable-w'].forEach(function (id) {
                $(id).addEventListener('input', function () { cableCatalogue.value = ''; });
            });
            document.querySelectorAll('[data-mode-group="cable"] .wva-segment').forEach(function (btn) {
                btn.addEventListener('click', function () { cableCatalogue.value = ''; });
            });
        }

        wireValueInput('cable-l-display', 'cable-l');
        wireValueInput('cable-chute-display', 'cable-chute');
        wireValueInput('cable-temp-display', 'cable-temp');

        // "Courant" partage un seul champ éditable entre les curseurs Ampères et Watts (voir la
        // bascule juste au-dessus) : il pilote celui des deux actuellement affiché.
        var courantDisplay = $('cable-courant-display');
        if (courantDisplay) {
            restrictNumericInput(courantDisplay, false);
            var courantTarget = function () { return cableMode.get() === 'a' ? $('cable-i') : $('cable-w'); };
            courantDisplay.addEventListener('input', function () {
                if (courantDisplay.value === '' || courantDisplay.value === '-') return;
                var v = parseFloat(courantDisplay.value.replace(',', '.'));
                if (isFinite(v)) { setSliderValue(courantTarget(), v); compute(); }
            });
            courantDisplay.addEventListener('change', function () {
                var slider = courantTarget();
                var min = parseFloat(slider.min), max = parseFloat(slider.max);
                var v = parseFloat(courantDisplay.value.replace(',', '.'));
                if (!isFinite(v)) v = parseFloat(slider.value);
                v = Math.min(Math.max(v, min), max);
                setSliderValue(slider, v);
                compute();
            });
            courantDisplay.addEventListener('keydown', function (e) { if (e.key === 'Enter') courantDisplay.blur(); });
        }
    }

    // "Ajouter aux pièces" (Matériel) : soumis en AJAX plutôt qu'en navigation classique, pour ne
    // pas quitter la page de calcul — un toast confirme l'ajout avec un lien direct vers la fiche
    // de la pièce (voir window.showToast dans assets/app.js et le POST /pieces "ajax" côté
    // serveur, piece_create() dans src/Controllers/PieceController.php).
    document.querySelectorAll('[data-ajax-piece]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;
            fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (window.showToast) {
                        window.showToast('success', __('%s ajoutée à vos pièces.', data.nom || __('Pièce')), {
                            label: __('Modifier la pièce'),
                            url: url('/pieces/' + data.id + '/edit')
                        });
                    }
                })
                .catch(function () {
                    if (window.showToast) window.showToast('error', __("Impossible d'ajouter la pièce, réessayez."));
                })
                .then(function () { if (btn) btn.disabled = false; });
        });
    });

    // Pré-remplit les trois mini-formulaires "Ajouter aux pièces" (Matériel, dans le bloc Résultat)
    // avec le câble (rouge/noir : un pour chaque polarité, même section et longueur) et le fusible
    // calculés ; ces formulaires n'existent que si une catégorie a pu être déduite (voir
    // views/outils/show.php et OutilsController::outils_show), d'où les tests avant usage.
    function updateMateriel(cableNomTxt, cableDetailTxt, cableOk, fusibleNomTxt, fusibleDetailTxt, fusibleOk, longueurTxt, longueurNum) {
        var rougeNom = document.querySelector('[data-materiel="cable-rouge-nom"]');
        var noirNom = document.querySelector('[data-materiel="cable-noir-nom"]');
        var fusibleNom = document.querySelector('[data-materiel="fusible-nom"]');
        // cableNomTxt : { rouge, noir } (noms complets des deux câbles) ou '' s'il n'y a rien à ajouter.
        if (rougeNom) rougeNom.value = cableNomTxt ? cableNomTxt.rouge : '';
        if (noirNom) noirNom.value = cableNomTxt ? cableNomTxt.noir : '';
        if (fusibleNom) fusibleNom.value = fusibleNomTxt;
        // La longueur (m) va dans la quantité de la pièce, pas dans son nom (une pièce "6 mm²"
        // avec 3 en quantité, plutôt qu'un nom qui redirait "3 m").
        var rougeQte = document.querySelector('[data-materiel="cable-rouge-quantite"]');
        var noirQte = document.querySelector('[data-materiel="cable-noir-quantite"]');
        if (rougeQte) rougeQte.value = longueurNum || '';
        if (noirQte) noirQte.value = longueurNum || '';
        out('materiel-cable-detail', cableDetailTxt);
        out('materiel-fusible-detail', fusibleDetailTxt);
        out('materiel-rouge-label', longueurTxt ? __('Rouge - %s', longueurTxt) : __('Rouge'));
        out('materiel-noir-label', longueurTxt ? __('Noir - %s', longueurTxt) : __('Noir'));
        var rougeBtn = document.querySelector('[data-materiel-submit="cable-rouge"]');
        var noirBtn = document.querySelector('[data-materiel-submit="cable-noir"]');
        var fusibleBtn = document.querySelector('[data-materiel-submit="fusible"]');
        if (rougeBtn) rougeBtn.disabled = !cableOk;
        if (noirBtn) noirBtn.disabled = !cableOk;
        if (fusibleBtn) fusibleBtn.disabled = !fusibleOk;
    }

    function computeCable() {
        if (!$('cable-u')) return;
        var u = num($('cable-u')), l = num($('cable-l')), chute = num($('cable-chute')), temp = num($('cable-temp'));
        var iSaisi = num($('cable-i')), w = num($('cable-w'));
        var mode = cableMode.get();
        var i = mode === 'a' ? iSaisi : (valid(u) ? w / u : NaN);
        var allerRetour = $('cable-aller-retour').checked ? 2 : 1;

        syncDisplay('cable-l-display', round(l, 1));
        syncDisplay('cable-courant-display', mode === 'a' ? round(iSaisi, 1) : round(w, 0));
        out('cable-courant-unit', mode === 'a' ? 'A' : 'W');
        out('cable-courant-equiv', valid(u) && isFinite(i) && i > 0
            ? (mode === 'a' ? '= ' + fmt(i * u, 0) + ' W' : '= ' + fmt(i, 1) + ' A')
            : '');
        syncDisplay('cable-chute-display', round(chute, 1));
        syncDisplay('cable-temp-display', round(temp, 0));

        var resultat = document.querySelector('[data-outil="cable"] [data-wva-resultat]');
        var fusibleBlock = document.querySelector('[data-outil="cable"] [data-wva-fusible]');
        var banniere = document.querySelector('[data-outil="cable"] [data-out="cable-banniere"]');
        if (banniere) banniere.classList.remove('is-danger');
        if (resultat) resultat.classList.remove('is-danger');

        if (!valid(i, l, u, chute) || !isFinite(temp)) {
            out('cable-banniere', '');
            out('cable-section', '—'); out('cable-detail', __('Renseignez tous les champs.'));
            out('cable-chute-v', '—'); out('cable-chute-pct', '');
            out('cable-perte', '—'); out('cable-resistance', '—');
            updateMateriel('', '', false, '', '', false);
            if (resultat) resultat.hidden = true;
            return;
        }
        if (resultat) resultat.hidden = false;

        var rho = rhoCuivre(temp);
        var duMax = u * chute / 100;
        var sMin = allerRetour * l * i * rho / duMax;

        // Fusible : calibre courant juste au-dessus de 1,25 × l'intensité de service.
        var fusible = FUSIBLES.find(function (f) { return f >= i * 1.25; });

        // Section retenue : assez grosse pour la chute de tension ET pour l'intensité admissible
        // (qui doit aussi couvrir le fusible, sinon le câble chauffe avant que le fusible ne saute).
        var besoinCourant = fusible || i;
        var retenue = SECTIONS.find(function (s) { return s[0] >= sMin && s[1] >= besoinCourant; });

        if (!retenue) {
            out('cable-section', '> 120 mm²');
            out('cable-detail', __('Minimum calculé %s mm²', fmt(sMin, 2)));
            out('cable-chute-v', '—'); out('cable-chute-pct', '');
            out('cable-perte', '—'); out('cable-resistance', '—');
            out('cable-banniere', __('Hors tableau : réduisez la longueur ou répartissez sur plusieurs circuits.'));
            if (banniere) banniere.classList.add('is-danger');
            if (resultat) resultat.classList.add('is-danger');
            if (fusibleBlock) fusibleBlock.hidden = true;
            updateMateriel('', '', false, '', '', false);
            return;
        }

        var resistanceOhm = allerRetour * l * rho / retenue[0];
        var chuteReelle = i * resistanceOhm;
        var perte = i * chuteReelle;

        out('cable-section', fmt(retenue[0], 2) + ' mm²');
        out('cable-detail', __('Minimum calculé %s mm² · admissible ≈ %s A', fmt(sMin, 2), retenue[1]));
        out('cable-chute-v', fmt(chuteReelle, 2) + ' V');
        out('cable-chute-pct', __('%s %% de %s V', fmt(chuteReelle / u * 100, 1), fmt(u, 0)));
        out('cable-perte', fmt(perte, 1) + ' W');
        out('cable-resistance', fmt(resistanceOhm * 1000, 1) + ' mΩ');
        out('cable-banniere', __('La section recommandée respecte la chute de tension admise.'));

        if (fusibleBlock) fusibleBlock.hidden = !fusible;
        out('cable-fusible-calibre', fusible ? fmt(fusible, 1) + ' A' : '—');
        out('cable-fusible-type', fusible ? fuseType(fusible) : '');

        updateMateriel(
            {
                rouge: __('Câble batterie rouge (+) %s mm² (%s V, %s A)', fmt(retenue[0], 2), fmt(u, 0), fmt(i, 1)),
                noir: __('Câble batterie noir (−) %s mm² (%s V, %s A)', fmt(retenue[0], 2), fmt(u, 0), fmt(i, 1))
            },
            fmt(retenue[0], 2) + ' mm² · ' + ufmt('length_m', l, 1),
            true,
            fusible ? __('Fusible %s A – %s', fmt(fusible, 1), fuseType(fusible)) : '',
            fusible ? __('%s A · %s', fmt(fusible, 1), fuseType(fusible)) : __('Pas de calibre standard pour cette intensité.'),
            !!fusible,
            ufmt('length_m', l, 1),
            l
        );
    }

    // ---------------------------------------------------------------- Bilan énergétique

    if ($('bilan-u')) wireTension('bilan-u', 'bilan-u', '12');

    var bilanWh = 0;

    function computeBilan() {
        var u = num($('bilan-u'));
        var rows = state.rows.bilan || [];
        var trs = document.querySelectorAll('[data-rows="bilan"] tr[data-row]');
        bilanWh = 0;
        function whLigne(qte, w, h, cycle) {
            if (!isFinite(cycle)) cycle = 100;
            return (isFinite(qte) && isFinite(w) && isFinite(h)) ? qte * w * h * cycle / 100 : NaN;
        }
        // Consommateurs issus des pièces (toujours comptés, même hors de la page bilan : batterie
        // et solaire s'y synchronisent), puis lignes ajoutées à la main.
        CONSO_PIECES.forEach(function (p) {
            var reglage = state.bilanPieces[p.id] || {};
            var wh = whLigne(p.qte, p.w, rowNum(reglage, 'h'), rowNum(reglage, 'cycle'));
            if (isFinite(wh)) bilanWh += wh;
            var cell = document.querySelector('[data-piece-row="' + p.id + '"] [data-row-out]');
            if (cell) cell.textContent = fmt(wh, 0);
        });
        rows.forEach(function (r, idx) {
            var wh = whLigne(rowNum(r, 'qte'), rowNum(r, 'w'), rowNum(r, 'h'), rowNum(r, 'cycle'));
            if (isFinite(wh)) bilanWh += wh;
            var cell = trs[idx] && trs[idx].querySelector('[data-row-out]');
            if (cell) cell.textContent = fmt(wh, 0);
        });

        // Rien à lister : message d'invitation à la place du tableau (voir data-bilan-vide).
        var vide = !CONSO_PIECES.length && !rows.length;
        var videEl = document.querySelector('[data-bilan-vide]');
        var tableEl = document.querySelector('[data-bilan-table]');
        if (videEl) videEl.hidden = !vide;
        if (tableEl) tableEl.hidden = vide;
        out('bilan-wh', __('%s Wh / jour', fmt(bilanWh, 0)));
        out('bilan-ah', valid(u) ? __('≈ %s Ah / jour en %s V', fmt(bilanWh / u, 1), fmt(u)) : '');

        // Champ lié au bilan tant que l'utilisateur ne l'a pas modifié à la main ; le lien
        // "Reprendre le bilan" n'apparaît qu'une fois ce lien rompu.
        document.querySelectorAll('[data-from-bilan]').forEach(function (el) {
            var lie = state.linked[el.id] !== false;
            if (lie) { el.value = Math.round(bilanWh); updateRangeFill(el); }
            var btn = document.querySelector('[data-sync="' + el.id + '"]');
            if (btn) btn.hidden = lie;
        });
    }

    document.querySelectorAll('[data-from-bilan]').forEach(function (el) {
        el.addEventListener('input', function () {
            state.linked[el.id] = false;
            save();
            var btn = document.querySelector('[data-sync="' + el.id + '"]');
            if (btn) btn.hidden = false;
        });
    });
    document.querySelectorAll('[data-sync]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var champ = $(btn.getAttribute('data-sync'));
            state.linked[champ.id] = true;
            save();
            compute();
        });
    });

    // Repris automatique depuis la cartouche "Voir le bilan énergétique" (?sync=batt-wh ou
    // ?sync=sol-wh, voir views/outils/show.php) : équivaut à cliquer soi-même sur "Reprendre les
    // données du bilan énergétique" en arrivant sur la page, même si le champ avait été détaché
    // manuellement lors d'une visite précédente.
    (function () {
        var champId = new URLSearchParams(location.search).get('sync');
        if (!champId || !$(champId)) return;
        state.linked[champId] = true;
        save();
        history.replaceState(null, '', location.pathname);
    })();

    // ---------------------------------------------------------------- Batterie

    if ($('batt-u')) {
        wireTension('batt-u', 'batt-u', '12');
        wireTension('batt-techno', 'batt-techno', '0.9');
        wireValueInput('batt-wh-display', 'batt-wh');
        wireValueInput('batt-jours-display', 'batt-jours');
    }

    function computeBatterie() {
        if (!$('batt-wh')) return;
        var wh = num($('batt-wh')), jours = num($('batt-jours')), u = num($('batt-u')), dod = num($('batt-techno'));
        syncDisplay('batt-wh-display', round(wh, 0));
        syncDisplay('batt-jours-display', round(jours, 1));
        if (!valid(wh, jours, u, dod)) {
            out('batt-ah', '—'); out('batt-detail', '');
            updateMaterielBatterie(null);
            return;
        }
        var ah = wh * jours / (u * dod);
        out('batt-ah', fmt(Math.ceil(ah), 0) + ' Ah');
        out('batt-detail', __('%s kWh utiles sur %s, soit %s kWh de capacité nominale en %s V.',
            fmt(wh * jours / 1000, 2), _n('%2$s jour', '%2$s jours', plN(jours), fmt(jours)),
            fmt(wh * jours / dod / 1000, 2), fmt(u)));
        updateMaterielBatterie(Math.ceil(ah), u, dod >= 0.9);
    }

    // Batteries courantes couvrant ahMin : une seule de la plus petite taille suffisante, sinon
    // plusieurs identiques en parallèle. Partagé avec l'outil Temps de recharge, qui reprend cette
    // capacité installée (voir capaciteOutilBatterie()).
    function configBatterie(ahMin, lithium) {
        var tailles = lithium ? TAILLES_BATTERIE.lithium : TAILLES_BATTERIE.plomb;
        var max = tailles[tailles.length - 1];
        var nb = Math.max(1, Math.ceil(ahMin / max));
        var taille = tailles.find(function (t) { return t * nb >= ahMin; }) || max;
        return { nb: nb, taille: taille, total: nb * taille };
    }

    // "Ajouter aux pièces" (outil Capacité de batterie) : arrondit la capacité minimale à une
    // taille de batterie courante (TAILLES_BATTERIE) ; au-delà de la plus grande, plusieurs
    // batteries identiques en parallèle (même tension), la quantité allant dans celle de la pièce.
    function updateMaterielBatterie(ahMin, u, lithium) {
        var nomEl = document.querySelector('[data-materiel="batterie-nom"]');
        var qteEl = document.querySelector('[data-materiel="batterie-quantite"]');
        var btn = document.querySelector('[data-materiel-submit="batterie"]');
        if (!nomEl) return;
        if (!ahMin) {
            nomEl.value = ''; qteEl.value = '';
            out('materiel-batterie-detail', '—');
            if (btn) btn.disabled = true;
            return;
        }
        var config = configBatterie(ahMin, lithium);
        var nb = config.nb, taille = config.taille;
        nomEl.value = lithium ? __('Batterie lithium LiFePO4 %s V %s Ah', fmt(u, 0), taille) : __('Batterie plomb / AGM %s V %s Ah', fmt(u, 0), taille);
        qteEl.value = nb;
        out('materiel-batterie-detail', __('%s — taille courante pour %s Ah minimum',
            nb > 1 ? __('%s × %s Ah en parallèle (%s Ah)', nb, taille, nb * taille) : __('1 × %s Ah', taille), fmt(ahMin, 0)));
        if (btn) btn.disabled = false;
    }

    // ---------------------------------------------------------------- Solaire

    if ($('sol-wh')) {
        wireTension('sol-region', 'sol-region', 'centre');
        wireTension('sol-saison', 'sol-saison', 'ete');
        wireTension('sol-u', 'sol-u', '12');
        wireTension('sol-taille', 'sol-taille', '0');
        wireValueInput('sol-wh-display', 'sol-wh');
        wireValueInput('sol-wc-display', 'sol-wc');
        wireValueInput('sol-heures-display', 'sol-heures');
    }

    function computeSolaire() {
        if (!$('sol-wh')) return;
        var wh = num($('sol-wh')), wc = num($('sol-wc')), u = num($('sol-u'));
        var taille = num($('sol-taille'));
        syncDisplay('sol-wh-display', round(wh, 0));
        syncDisplay('sol-wc-display', round(wc, 0));

        var isCustom = $('sol-region').value === 'custom';
        var saisonBlock = document.querySelector('[data-wva-saison-block]');
        var heuresBlock = document.querySelector('[data-wva-custom-heures]');
        if (saisonBlock) saisonBlock.hidden = isCustom;
        if (heuresBlock) heuresBlock.hidden = !isCustom;

        var h;
        if (isCustom) {
            h = num($('sol-heures'));
            syncDisplay('sol-heures-display', round(h, 1));
        } else {
            var region = ENSOLEILLEMENT[$('sol-region').value] || ENSOLEILLEMENT.centre;
            h = region[$('sol-saison').value] || region.ete;
        }
        var prodParWc = h * RENDEMENT_SOLAIRE;

        // Besoin brut (arrondi à 10 Wc), puis configuration de panneaux réelle qui le couvre (voir
        // configPanneaux()) : c'est elle — la puissance effectivement installée — qui dimensionne
        // le régulateur, dans le résultat comme dans "Ajouter aux pièces", pour qu'il encaisse
        // tout ce que les panneaux produisent.
        var besoinWc = NaN, config = null;
        if (valid(wh) && isFinite(prodParWc) && prodParWc > 0) {
            besoinWc = Math.ceil(wh / prodParWc / 10) * 10;
            config = configPanneaux(besoinWc, taille);
            if (taille > 0) {
                out('sol-besoin', fmt(config.installe, 0) + ' W');
                out('sol-detail', __('%s × %s W', config.nb, fmt(taille, 0)));
            } else {
                out('sol-besoin', fmt(besoinWc, 0) + ' Wc');
                out('sol-detail', __('soit %s × %s Wc · ≈ %s h équivalent plein soleil par jour, %s Wh produits par Wc installé.', config.nb, config.puissance, fmt(h, 1), fmt(prodParWc, 2)));
            }
        } else {
            out('sol-besoin', '—');
            out('sol-detail', __('Indiquez un besoin journalier.'));
        }

        var calibreRegul = null;
        if (config && valid(u)) {
            var courantRegul = config.installe / u * 1.25;
            calibreRegul = REGULATEURS.find(function (r) { return r >= courantRegul; }) || null;
            out('sol-regulateur', calibreRegul ? fmt(calibreRegul, 0) + ' A' : '> ' + fmt(REGULATEURS[REGULATEURS.length - 1], 0) + ' A');
            out('sol-regulateur-detail', __('@ %s V · pour %s Wc installés (≥ %s A)', fmt(u, 0), fmt(config.installe, 0), fmt(courantRegul, 1)));
        } else {
            out('sol-regulateur', '—');
            out('sol-regulateur-detail', '');
        }
        updateMaterielSolaire(config, besoinWc, taille, calibreRegul, u);

        var excedentBox = document.querySelector('[data-state-target="excedent"]');
        var banniere = document.querySelector('[data-outil="solaire"] [data-out="sol-banniere"]');
        var resultat = document.querySelector('[data-outil="solaire"] [data-wva-resultat]');
        if (valid(wc)) {
            var prod = wc * prodParWc;
            out('sol-prod-wh', fmt(prod, 0) + ' Wh');
            out('sol-prod-detail', __('Soleil effectif : %s h/j', fmt(h, 1)));
            if (valid(wh)) {
                var excedent = prod - wh;
                out('sol-excedent', (excedent >= 0 ? '+' : '') + fmt(excedent, 0) + ' Wh');
                setState(excedentBox, excedent >= 0 ? 'ok' : 'danger');
                out('sol-banniere', excedent >= 0
                    ? __('Votre installation actuelle couvre le besoin journalier.')
                    : __('Production insuffisante : il manque %s Wh / jour.', fmt(-excedent, 0)));
                if (banniere) banniere.classList.toggle('is-danger', excedent < 0);
                if (resultat) resultat.classList.toggle('is-danger', excedent < 0);
            } else {
                out('sol-excedent', '—');
                setState(excedentBox, null);
                out('sol-banniere', '');
                if (banniere) banniere.classList.remove('is-danger');
                if (resultat) resultat.classList.remove('is-danger');
            }
        } else {
            out('sol-prod-wh', '—');
            out('sol-prod-detail', __('Indiquez la puissance déjà installée pour comparer.'));
            out('sol-excedent', '—');
            setState(excedentBox, null);
            out('sol-banniere', '');
            if (banniere) banniere.classList.remove('is-danger');
            if (resultat) resultat.classList.remove('is-danger');
        }
    }

    // Panneaux réellement à installer pour couvrir besoinWc : taille choisie dans les paramètres
    // avancés (sol-taille), sinon une puissance courante (TAILLES_PANNEAU) — un seul panneau si
    // possible, sinon plusieurs identiques. Source unique du résultat (installation, régulateur)
    // et de "Ajouter aux pièces".
    function configPanneaux(besoinWc, taille) {
        var nb, puissance;
        if (taille > 0) {
            puissance = taille;
            nb = Math.ceil(besoinWc / taille);
        } else {
            var max = TAILLES_PANNEAU[TAILLES_PANNEAU.length - 1];
            nb = Math.max(1, Math.ceil(besoinWc / max));
            puissance = TAILLES_PANNEAU.find(function (t) { return t * nb >= besoinWc; }) || max;
        }
        return { nb: nb, puissance: puissance, installe: nb * puissance };
    }

    // "Ajouter aux pièces" (outil Panneaux solaires) : panneaux et régulateur de charge, même
    // principe que la batterie (voir updateMaterielBatterie()), repris tels que calculés dans le
    // résultat (configPanneaux(), calibre du régulateur) — la quantité de panneaux va dans celle
    // de la pièce.
    function updateMaterielSolaire(config, besoinWc, taille, calibreRegul, u) {
        var panNom = document.querySelector('[data-materiel="panneaux-nom"]');
        if (!panNom) return;
        var panQte = document.querySelector('[data-materiel="panneaux-quantite"]');
        var panBtn = document.querySelector('[data-materiel-submit="panneaux"]');
        var regNom = document.querySelector('[data-materiel="regulateur-nom"]');
        var regBtn = document.querySelector('[data-materiel-submit="regulateur"]');

        if (config) {
            panNom.value = __('Panneau solaire %s Wc', config.puissance);
            panQte.value = config.nb;
            var panDetail = __('%s × %s Wc (%s Wc)', config.nb, config.puissance, fmt(config.installe, 0));
            out('materiel-panneaux-detail', taille > 0 ? panDetail : __('%s — puissance courante pour %s Wc minimum', panDetail, fmt(besoinWc, 0)));
            if (panBtn) panBtn.disabled = false;
        } else {
            panNom.value = ''; panQte.value = '';
            out('materiel-panneaux-detail', '—');
            if (panBtn) panBtn.disabled = true;
        }

        if (calibreRegul) {
            regNom.value = __('Régulateur de charge MPPT %s A (%s V)', calibreRegul, fmt(u, 0));
            out('materiel-regulateur-detail', __('MPPT %s A, batterie %s V — pour %s Wc installés', calibreRegul, fmt(u, 0), fmt(config.installe, 0)));
            if (regBtn) regBtn.disabled = false;
        } else {
            regNom.value = '';
            out('materiel-regulateur-detail', config ? __('Au-delà du plus gros calibre courant : plusieurs régulateurs à prévoir.') : '—');
            if (regBtn) regBtn.disabled = true;
        }
    }

    // Remplit un élément "Ajouter aux pièces" générique ($materielGroupe dans
    // views/outils/show.php) : nom, quantité, texte de détail, bouton actif seulement si un nom
    // est fourni.
    function setMateriel(cle, nom, quantite, detail) {
        var nomEl = document.querySelector('[data-materiel="' + cle + '-nom"]');
        if (!nomEl) return;
        var qteEl = document.querySelector('[data-materiel="' + cle + '-quantite"]');
        var btn = document.querySelector('[data-materiel-submit="' + cle + '"]');
        nomEl.value = nom || '';
        if (qteEl) qteEl.value = quantite || 1;
        out('materiel-' + cle + '-detail', detail || '—');
        if (btn) btn.disabled = !nom;
    }

    // Comme setMateriel(), mais masque aussi tout le groupe quand il n'y a rien à ajouter (Revêtement
    // isolant : les accessoires diffèrent d'un isolant à l'autre, inutile d'afficher ceux qui ne servent pas).
    function setMaterielMasque(cle, nom, quantite, detail) {
        setMateriel(cle, nom, quantite, detail);
        var g = document.querySelector('[data-materiel-groupe="' + cle + '"]');
        if (g) g.hidden = !nom;
    }

    // Durée lisible : "45 min", "3 h 10", ou en jours au-delà de 48 h.
    function fmtDuree(h) {
        if (!isFinite(h) || h < 0) return '—';
        if (h >= 48) return __('%s jours', fmt(h / 24, 1));
        var totalMin = Math.round(h * 60);
        if (totalMin < 60) return totalMin + ' min';
        var hh = Math.floor(totalMin / 60), mm = totalMin % 60;
        return hh + ' h' + (mm ? ' ' + (mm < 10 ? '0' : '') + mm : '');
    }

    // Catalogue de consommateurs (même liste que W ↔ A et Section de câble) sur un autre outil :
    // à la sélection, onPick(puissance W, nom, tension) puis retour sur "Personnalisé" sauf si
    // keepSelection (la sélection reste alors affichée jusqu'à ce qu'un curseur bouge).
    function wireCatalogue(selectId, onPick, keepSelection) {
        var select = $(selectId);
        if (!select) return null;
        select.addEventListener('change', function () {
            var v = select.value;
            if (!v) return;
            var option = select.options[select.selectedIndex];
            var parts = v.split('|');
            // Libellé sans la puissance finale "(1 000 W)", déjà reprise à part.
            var nom = option.textContent.replace(/\s*\([^()]*W\)\s*$/, '').trim();
            onPick(parseFloat(parts[0]), nom, parts[1] || '');
            if (!keepSelection) select.value = '';
            else select.value = v;
            compute();
        });
        return select;
    }

    // ---------------------------------------------------------------- Temps de recharge

    // Capacité installée proposée par l'outil Capacité de batterie (taille courante, voir
    // configBatterie()), recalculée à partir de ses champs mémorisés — et du bilan si son besoin
    // journalier y est encore lié. null si cet outil n'a rien à proposer.
    function capaciteOutilBatterie() {
        var f = state.fields;
        var wh = state.linked['batt-wh'] !== false ? bilanWh : parseFloat(f['batt-wh']);
        var jours = parseFloat(f['batt-jours']) || 2;
        var u = parseFloat(f['batt-u']) || 12;
        var dod = parseFloat(f['batt-techno']) || 0.9;
        if (!valid(wh, jours, u, dod)) return null;
        return configBatterie(Math.ceil(wh * jours / (u * dod)), dod >= 0.9).total;
    }

    if ($('rech-ah')) {
        // Première visite : tension et technologie reprises de l'outil Capacité de batterie.
        if (state.fields['rech-u'] === undefined && state.fields['batt-u']) $('rech-u').value = state.fields['batt-u'];
        if (state.fields['rech-techno'] === undefined && state.fields['batt-techno']) {
            $('rech-techno').value = parseFloat(state.fields['batt-techno']) >= 0.9 ? 'lithium' : 'plomb';
        }
        wireTension('rech-u', 'rech-u', '12');
        wireTension('rech-techno', 'rech-techno', 'lithium');
        wireTension('rech-booster-a', 'rech-booster-a', '30');
        wireTension('rech-chargeur-a', 'rech-chargeur-a', '20');
        ['rech-ah', 'rech-soc', 'rech-route', 'rech-sol-wc', 'rech-sol-h'].forEach(function (id) {
            wireValueInput(id + '-display', id);
        });

        // Capacité liée à l'outil batterie tant qu'elle n'est pas modifiée à la main (même
        // principe que "Reprendre les données du bilan", voir data-from-bilan).
        $('rech-ah').addEventListener('input', function () {
            state.linked['rech-ah'] = false;
            save();
        });
        document.querySelectorAll('[data-sync-batterie]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                state.linked['rech-ah'] = true;
                save();
                compute();
            });
        });
    }

    // Durée (h) pour apporter le manque de charge avec une source de courant iSource (A) :
    // courant plafonné à ce que la batterie accepte ; en plomb, la partie au-dessus du seuil
    // d'absorption se charge à courant réduit.
    function dureeRecharge(aCharger, capacite, soc, iSource, techno) {
        var p = RECHARGE[techno];
        var iMax = capacite * p.cMax;
        var i = Math.min(iSource, iMax);
        var h;
        if (techno === 'plomb') {
            var bulk = capacite * Math.max(0, p.seuilAbsorption - soc) / 100;
            var absorption = aCharger - bulk;
            h = bulk / p.rendement / i + absorption / p.rendement / (i * p.courantAbsorption);
        } else {
            h = aCharger / p.rendement / i;
        }
        return { h: h, limite: iSource > iMax, iMax: iMax };
    }

    function computeRecharge() {
        if (!$('rech-ah')) return;

        // Synchronisation avec l'outil Capacité de batterie.
        var capOutil = capaciteOutilBatterie();
        var lie = state.linked['rech-ah'] !== false;
        if (lie && capOutil) { $('rech-ah').value = capOutil; updateRangeFill($('rech-ah')); }
        var syncBtn = document.querySelector('[data-sync-batterie]');
        if (syncBtn) syncBtn.hidden = !capOutil || (lie || Math.abs(num($('rech-ah')) - capOutil) < 1);

        var capacite = num($('rech-ah')), u = num($('rech-u')), soc = num($('rech-soc'));
        var techno = $('rech-techno').value === 'plomb' ? 'plomb' : 'lithium';
        var route = num($('rech-route'));
        var wc = num($('rech-sol-wc')), hSol = num($('rech-sol-h'));
        ['rech-ah', 'rech-soc', 'rech-sol-wc'].forEach(function (id) { syncDisplay(id + '-display', round(num($(id)), 0)); });
        syncDisplay('rech-route-display', round(route, 1));
        syncDisplay('rech-sol-h-display', round(hSol, 1));

        var sources = {
            booster: $('rech-booster-on').checked,
            chargeur: $('rech-chargeur-on').checked,
            sol: $('rech-sol-on').checked
        };
        Object.keys(sources).forEach(function (k) {
            var reglages = document.querySelector('[data-rech-reglages="' + k + '"]');
            var carte = document.querySelector('[data-rech-carte="' + k + '"]');
            if (reglages) reglages.hidden = !sources[k];
            if (carte) carte.hidden = !sources[k];
        });

        var iBooster = num($('rech-booster-a')), iChargeur = num($('rech-chargeur-a'));
        setMateriel('booster', sources.booster && valid(iBooster, u) ? __('Chargeur booster DC-DC %s A (%s V)', fmt(iBooster, 0), fmt(u, 0)) : '', 1,
            sources.booster ? __('%s A, batterie %s V', fmt(iBooster, 0), fmt(u, 0)) : __('Source désactivée'));
        setMateriel('chargeur', sources.chargeur && valid(iChargeur, u) ? __('Chargeur de batterie 230 V %s A (%s V)', fmt(iChargeur, 0), fmt(u, 0)) : '', 1,
            sources.chargeur ? __('%s A, batterie %s V', fmt(iChargeur, 0), fmt(u, 0)) : __('Source désactivée'));

        if (!valid(capacite, u) || !isFinite(soc)) {
            out('rech-a-charger', '—'); out('rech-a-charger-detail', __('Indiquez la capacité de la batterie.'));
            ['booster', 'chargeur', 'sol'].forEach(function (k) { out('rech-t-' + k, '—'); out('rech-t-' + k + '-detail', ''); });
            out('rech-banniere', '');
            return;
        }

        var aCharger = capacite * (100 - soc) / 100;
        out('rech-a-charger', fmt(aCharger, 0) + ' Ah');
        out('rech-a-charger-detail', __('de %s %% à 100 %% · %s kWh', fmt(soc, 0), fmt(aCharger * u / 1000, 2)));

        var plafonds = [], plusRapide = null;
        function retenir(nom, h) { if (isFinite(h) && (!plusRapide || h < plusRapide.h)) plusRapide = { nom: nom, h: h }; }

        if (sources.booster && valid(iBooster)) {
            var b = dureeRecharge(aCharger, capacite, soc, iBooster, techno);
            out('rech-t-booster', fmtDuree(b.h));
            out('rech-t-booster-detail', __('à %s A', fmt(Math.min(iBooster, b.iMax), 0)) +
                (valid(route) ? ' · ' + __('≈ %s à %s h de route', _n('%2$s jour', '%2$s jours', plN(b.h / route), fmt(b.h / route, 1)), fmt(route, 1)) : ''));
            if (b.limite) plafonds.push('booster');
            retenir('booster', b.h);
        }
        if (sources.chargeur && valid(iChargeur)) {
            var c = dureeRecharge(aCharger, capacite, soc, iChargeur, techno);
            out('rech-t-chargeur', fmtDuree(c.h));
            out('rech-t-chargeur-detail', __('à %s A', fmt(Math.min(iChargeur, c.iMax), 0)));
            if (c.limite) plafonds.push('chargeur');
            retenir('chargeur', c.h);
        }
        if (sources.sol) {
            var ahJour = valid(wc, hSol) ? wc * hSol * RENDEMENT_SOLAIRE / u : NaN;
            if (valid(ahJour)) {
                var jours = aCharger / RECHARGE[techno].rendement / ahJour;
                out('rech-t-sol', _n('%2$s jour', '%2$s jours', plN(jours), fmt(jours, 1)));
                out('rech-t-sol-detail', __('≈ %s Ah / jour (%s Wc × %s h)', fmt(ahJour, 0), fmt(wc, 0), fmt(hSol, 1)));
                // Comparé aux autres sources en heures de soleil effectives, pas en heures d'horloge.
            } else {
                out('rech-t-sol', '—');
                out('rech-t-sol-detail', __('Indiquez la puissance installée.'));
            }
        }

        if (!sources.booster && !sources.chargeur && !sources.sol) {
            out('rech-banniere', __('Activez au moins une source de recharge.'));
        } else if (plafonds.length) {
            var plafond = fmt(capacite * RECHARGE[techno].cMax, 0);
            out('rech-banniere', techno === 'lithium'
                ? __('Courant plafonné à %s A : au-delà, la batterie ne l\'accepte pas (0,5 C en lithium).', plafond)
                : __('Courant plafonné à %s A : au-delà, la batterie ne l\'accepte pas (0,2 C en plomb).', plafond));
        } else if (plusRapide) {
            out('rech-banniere', plusRapide.nom === 'booster'
                ? __('Recharge la plus rapide : le booster DC-DC, en %s.', fmtDuree(plusRapide.h))
                : __('Recharge la plus rapide : le chargeur 230 V, en %s.', fmtDuree(plusRapide.h)));
        } else {
            out('rech-banniere', '');
        }
    }

    // ---------------------------------------------------------------- Convertisseur 12 V → 230 V

    // Type de démarrage deviné d'après le nom d'un appareil ajouté depuis le catalogue (modifiable
    // ensuite dans le tableau).
    function devinerDemarrage(nom) {
        if (/frigo|réfrig|refrig|congél|congel|compress|aspira|lave|pompe|ventil|perceuse|scie|meuleuse|moteur|clim|fridge|freezer|vacuum|washing|pump|fan|drill|saw|grinder|motor|air.?con/i.test(nom)) return 'm';
        if (/ordinateur|portable|télé|tele|tv|micro-ondes|écran|ecran|console|internet|satellite|chargeur|usb|computer|laptop|television|microwave|screen|charger/i.test(nom)) return 'e';
        return 'r';
    }

    if ($('ond-u')) {
        wireTension('ond-u', 'ond-u', '12');
        wireValueInput('ond-rendement-display', 'ond-rendement');
        wireValueInput('ond-marge-display', 'ond-marge');
        wireCatalogue('ond-catalogue', function (w, nom) {
            state.rows.onduleur = state.rows.onduleur || [];
            state.rows.onduleur.push({ nom: nom, qte: 1, w: w, dem: devinerDemarrage(nom) });
            save();
            renderRows('onduleur');
        });
    }

    function computeOnduleur() {
        if (!$('ond-u')) return;
        var u = num($('ond-u')), rendement = num($('ond-rendement')) / 100, marge = num($('ond-marge')) / 100;
        syncDisplay('ond-rendement-display', round(rendement * 100, 0));
        syncDisplay('ond-marge-display', round(marge * 100, 0));

        var rows = state.rows.onduleur || [];
        var trs = document.querySelectorAll('[data-rows="onduleur"] tr[data-row]');
        var continu = 0, surplusDemarrage = 0, plusGros = null;
        rows.forEach(function (r, idx) {
            var qte = rowNum(r, 'qte'), w = rowNum(r, 'w');
            var total = isFinite(qte) && isFinite(w) ? qte * w : NaN;
            var cell = trs[idx] && trs[idx].querySelector('[data-row-out]');
            if (cell) cell.textContent = fmt(total, 0);
            if (!isFinite(total) || total <= 0) return;
            continu += total;
            // Un seul appareil démarre à la fois : la pointe est la puissance continue plus le
            // surplus de démarrage du plus exigeant.
            var surplus = total * ((DEMARRAGES[r.dem] || 1) - 1);
            if (surplus > surplusDemarrage) { surplusDemarrage = surplus; plusGros = r.nom || __('un appareil'); }
        });

        var vide = !rows.length;
        var videEl = document.querySelector('[data-ond-vide]');
        var tableEl = document.querySelector('[data-ond-table]');
        if (videEl) videEl.hidden = !vide;
        if (tableEl) tableEl.hidden = vide;

        var resultat = document.querySelector('[data-outil="onduleur"] [data-wva-resultat]');
        var banniere = document.querySelector('[data-outil="onduleur"] [data-out="ond-banniere"]');
        if (banniere) banniere.classList.remove('is-danger');
        if (resultat) resultat.classList.remove('is-danger');
        var lien = document.querySelector('[data-ond-lien-cable]');

        if (!valid(continu, u, rendement)) {
            ['ond-taille', 'ond-continu', 'ond-pointe', 'ond-courant'].forEach(function (k) { out(k, '—'); out(k + '-detail', ''); });
            out('ond-banniere', '');
            setMateriel('onduleur', ''); setMateriel('ond-fusible', '');
            if (lien) lien.setAttribute('href', url('/outils/cable'));
            out('ond-lien-cable-sub', __('Section de câble pour le courant calculé ici.'));
            return;
        }

        var pointe = continu + surplusDemarrage;
        var taille = TAILLES_CONVERTISSEUR.find(function (t) {
            return t >= continu * (1 + marge) && t * POINTE_CONVERTISSEUR >= pointe;
        });
        var iContinu = continu / (u * rendement);
        var iPointe = pointe / (u * rendement);

        out('ond-continu', fmt(continu, 0) + ' W');
        out('ond-continu-detail', _n('%d appareil en même temps', '%d appareils en même temps', rows.length));
        out('ond-pointe', fmt(pointe, 0) + ' W');
        out('ond-pointe-detail', surplusDemarrage > 0 ? __('au démarrage de %s', plusGros) : __('appareils résistifs : pas de pointe'));
        out('ond-courant', fmt(iContinu, 0) + ' A');
        out('ond-courant-detail', __('pointe ≈ %s A · rendement %s %%', fmt(iPointe, 0), fmt(rendement * 100, 0)));

        if (!taille) {
            out('ond-taille', '> ' + fmt(TAILLES_CONVERTISSEUR[TAILLES_CONVERTISSEUR.length - 1], 0) + ' W');
            out('ond-taille-detail', __('Au-delà des tailles courantes'));
            out('ond-banniere', __('Puissance trop élevée pour un convertisseur courant : réduisez les appareils utilisés en même temps.'));
            if (banniere) banniere.classList.add('is-danger');
            if (resultat) resultat.classList.add('is-danger');
            setMateriel('onduleur', ''); setMateriel('ond-fusible', '');
            return;
        }

        // Fusible et câble dimensionnés sur la puissance nominale du convertisseur (ce qu'il peut
        // tirer de la batterie si l'on y branche plus tard davantage d'appareils), pas sur l'usage
        // actuel.
        var iNominal = taille / (u * rendement);
        var fusible = FUSIBLES.find(function (f) { return f >= iNominal * 1.25; });
        out('ond-taille', fmt(taille, 0) + ' W');
        out('ond-taille-detail', __('pur sinus · pointe admise ≈ %s W', fmt(taille * POINTE_CONVERTISSEUR, 0)));
        out('ond-banniere', iNominal > 150 && u < 24
            ? __('Plus de 150 A côté batterie à pleine puissance : câbles très gros et pertes importantes, un système 24 V serait plus adapté.')
            : __('Convertisseur pur sinus de %s W conseillé.', fmt(taille, 0)));

        setMateriel('onduleur', __('Convertisseur pur sinus %s W (%s V)', fmt(taille, 0), fmt(u, 0)), 1,
            __('%s W pur sinus, entrée %s V', fmt(taille, 0), fmt(u, 0)));
        setMateriel('ond-fusible', fusible ? __('Fusible %s A – %s', fmt(fusible, 1), fuseType(fusible)) : '', 1,
            fusible ? __('%s A · %s (%s A à pleine puissance)', fmt(fusible, 1), fuseType(fusible), fmt(iNominal, 0)) : __('Au-delà des calibres courants'));

        if (lien) lien.setAttribute('href', url('/outils/cable?i=' + round(iNominal, 1) + '&u=' + u));
        out('ond-lien-cable-sub', __('%s A à pleine puissance du convertisseur (%s W en %s V).', fmt(iNominal, 0), fmt(taille, 0), fmt(u, 0)));
    }

    // ---------------------------------------------------------------- Calibre de fusible

    var fusCatalogue = null;
    if ($('fus-u')) {
        wireTension('fus-u', 'fus-u', '12');
        wireTension('fus-section', 'fus-section', '6');
        wireValueInput('fus-i-display', 'fus-i');
        // Consommateur du catalogue : sa puissance convertie en intensité à la tension choisie.
        fusCatalogue = wireCatalogue('fus-catalogue', function (w) {
            var u = num($('fus-u'));
            if (!valid(w, u)) return;
            setSliderValue($('fus-i'), round(w / u, 1));
            state.fields['fus-i'] = $('fus-i').value;
            save();
        }, true);
        // Le curseur bouge (y compris via setSliderValue juste au-dessus, avant que la sélection
        // ne soit réaffichée par wireCatalogue) : retour sur "Personnalisé".
        $('fus-i').addEventListener('input', function () { if (fusCatalogue) fusCatalogue.value = ''; });
    }

    function computeFusible() {
        if (!$('fus-u')) return;
        var u = num($('fus-u')), i = num($('fus-i')), section = parseFloat($('fus-section').value) || 0;
        syncDisplay('fus-i-display', round(i, 1));
        out('fus-i-equiv', valid(i, u) ? __('= %s W à %s V', fmt(i * u, 0), fmt(u, 0)) : '');

        var resultat = document.querySelector('[data-outil="fusible"] [data-wva-resultat]');
        var banniere = document.querySelector('[data-outil="fusible"] [data-out="fus-banniere"]');
        var carteCable = document.querySelector('[data-state-target="fus-cable"]');
        if (banniere) banniere.classList.remove('is-danger');
        if (resultat) resultat.classList.remove('is-danger');
        setState(carteCable, null);
        var lien = document.querySelector('[data-fus-lien-cable]');
        if (lien) lien.setAttribute('href', url(valid(i, u) ? '/outils/cable?i=' + round(i, 1) + '&u=' + u : '/outils/cable'));

        if (!valid(i)) {
            ['fus-calibre', 'fus-type', 'fus-cable', 'fus-section-min'].forEach(function (k) { out(k, '—'); });
            out('fus-calibre-detail', __('Indiquez l\'intensité du circuit.')); out('fus-cable-detail', '');
            out('fus-banniere', '');
            setMateriel('fus', '');
            return;
        }

        var calibre = FUSIBLES.find(function (f) { return f >= i * 1.25; });
        if (!calibre) {
            out('fus-calibre', '> ' + FUSIBLES[FUSIBLES.length - 1] + ' A');
            out('fus-calibre-detail', __('Au-delà des calibres courants'));
            ['fus-type', 'fus-cable', 'fus-section-min'].forEach(function (k) { out(k, '—'); });
            out('fus-cable-detail', '');
            out('fus-banniere', __('Intensité trop élevée : répartissez la charge sur plusieurs circuits protégés séparément.'));
            if (banniere) banniere.classList.add('is-danger');
            if (resultat) resultat.classList.add('is-danger');
            setMateriel('fus', '');
            return;
        }

        var sectionMin = SECTIONS.find(function (s) { return s[1] >= calibre; });
        out('fus-calibre', fmt(calibre, 1) + ' A');
        out('fus-calibre-detail', __('%s A × 1,25 = %s A', fmt(i, 1), fmt(i * 1.25, 1)));
        out('fus-type', fuseType(calibre));
        out('fus-section-min', sectionMin ? fmt(sectionMin[0], 2) + ' mm²' : '> 120 mm²');
        setMateriel('fus', __('Fusible %s A – %s', fmt(calibre, 1), fuseType(calibre)), 1, __('%s A · %s', fmt(calibre, 1), fuseType(calibre)));

        var cable = section > 0 ? SECTIONS.find(function (s) { return s[0] === section; }) : null;
        if (!cable) {
            out('fus-cable', '—');
            out('fus-cable-detail', __('Section non renseignée'));
            out('fus-banniere', __('Calibre %s A : le câble doit faire au moins %s mm².', fmt(calibre, 1), sectionMin ? fmt(sectionMin[0], 2) : '120'));
            return;
        }

        var admissible = cable[1];
        var calibreMax = FUSIBLES.filter(function (f) { return f <= admissible; }).pop();
        if (admissible >= calibre) {
            out('fus-cable', __('Protégé'));
            out('fus-cable-detail', __('%s mm² ≈ %s A admissibles · calibre max %s A', fmt(section, 2), admissible, fmt(calibreMax, 1)));
            setState(carteCable, 'ok');
            out('fus-banniere', __('Le câble de %s mm² est protégé par un fusible de %s A.', fmt(section, 2), fmt(calibre, 1)));
        } else {
            out('fus-cable', __('Sous-dimensionné'));
            out('fus-cable-detail', __('%s mm² ≈ %s A admissibles seulement', fmt(section, 2), admissible));
            setState(carteCable, 'danger');
            var fc = fmt(calibre, 1), fs = fmt(section, 2);
            var fm = sectionMin ? fmt(sectionMin[0], 2) : '';
            if (sectionMin && calibreMax) {
                out('fus-banniere', __('Un fusible de %s A ne protège pas un câble de %s mm² : passez à %s mm², ou limitez ce circuit à %s A (fusible %s A).', fc, fs, fm, fmt(calibreMax / 1.25, 1), fmt(calibreMax, 1)));
            } else if (sectionMin) {
                out('fus-banniere', __('Un fusible de %s A ne protège pas un câble de %s mm² : passez à %s mm².', fc, fs, fm));
            } else if (calibreMax) {
                out('fus-banniere', __('Un fusible de %s A ne protège pas un câble de %s mm² : passez à une section supérieure, ou limitez ce circuit à %s A (fusible %s A).', fc, fs, fmt(calibreMax / 1.25, 1), fmt(calibreMax, 1)));
            } else {
                out('fus-banniere', __('Un fusible de %s A ne protège pas un câble de %s mm² : passez à une section supérieure.', fc, fs));
            }
            if (banniere) banniere.classList.add('is-danger');
            if (resultat) resultat.classList.add('is-danger');
        }
    }

    // ---------------------------------------------------------------- Charge utile

    var CU_KG_PAR_PERSONNE = 75;

    if ($('cu-amenag')) {
        wireTension('cu-passagers', 'cu-passagers', '0');
        ['cu-amenag', 'cu-eau', 'cu-gaz', 'cu-bagages'].forEach(function (id) {
            wireValueInput(id + '-display', id);
        });
    }

    function computeCharge() {
        if (!$('cu-ptac')) return;
        var ptac = num($('cu-ptac')), vide = num($('cu-vide')), amenag = num($('cu-amenag'));
        var passagers = num($('cu-passagers'));
        var eau = num($('cu-eau')), gaz = num($('cu-gaz')), bagages = num($('cu-bagages'));
        syncDisplay('cu-amenag-display', round(amenag, 1));
        syncDisplay('cu-eau-display', round(eau, 0));
        syncDisplay('cu-gaz-display', round(gaz, 1));
        syncDisplay('cu-bagages-display', round(bagages, 0));

        var result = document.querySelector('[data-outil="charge"] [data-state-target]');
        if (!valid(ptac, vide)) {
            out('cu-marge', '—');
            out('cu-detail', __('Renseignez le PTAC et le poids à vide (ou complétez la fiche véhicule).'));
            setState(result, null);
            return;
        }
        var zero = function (v) { return isFinite(v) && v > 0 ? v : 0; };
        var charges = zero(amenag) + zero(passagers) * CU_KG_PAR_PERSONNE + zero(eau) + zero(gaz) + zero(bagages);
        var chargeUtile = ptac - vide;
        var marge = chargeUtile - charges;
        out('cu-marge', (marge > 0 ? '+' : '') + ufmt('mass', marge, 0));
        out('cu-detail', __('Charge utile %s, dont %s utilisés (%s %%). Masse estimée en charge : %s.',
            ufmt('mass', chargeUtile, 0), ufmt('mass', charges, 0),
            fmt(chargeUtile > 0 ? charges / chargeUtile * 100 : NaN, 0), ufmt('mass', vide + charges, 0)));
        setState(result, marge < 0 ? 'danger' : (marge < chargeUtile * 0.1 ? 'warn' : 'ok'));
    }

    // ---------------------------------------------------------------- Aération

    if ($('aer-longueur')) {
        wireTension('aer-pos', 'aer-haute-pos', 'toit');
        wireValueInput('aer-longueur-display', 'aer-longueur');
        wireValueInput('aer-largeur-display', 'aer-largeur');
        // Premier passage au format "une carte par ouverture" : on garde les anciennes lignes qui
        // ont de vraies dimensions (les placeholders vides de l'ancien tableau n'avaient aucun effet
        // sur le calcul) ; sans rien à reprendre, on part d'une aération basse et d'une haute.
        if (state.fields['aeration-format'] !== 2) {
            var reprises = (state.rows.aeration || []).filter(function (r) { return surfaceBrute(r) > 0; }).map(normaliserOuverture);
            state.rows.aeration = reprises.length ? reprises : ouverturesParDefaut();
            state.fields['aeration-format'] = 2;
            save();
        }
    }

    // Dimensions hors tout reprises de la fiche véhicule (voir OutilsController::outils_show) : le
    // bouton réapplique data-vehicule-value posé au rendu PHP. Les valeurs saisies à la main sont
    // mémorisées comme n'importe quel champ data-persist. Comme "Reprendre les données du bilan"
    // (batterie, solaire), il n'apparaît que si l'utilisateur s'en est écarté — et jamais si la
    // fiche véhicule n'a pas de dimensions à reprendre. Appelée à chaque compute().
    function majBoutonsVehicule() {
        document.querySelectorAll('[data-sync-vehicule]').forEach(function (btn) {
            var ecart = btn.getAttribute('data-sync-vehicule').split(',').some(function (id) {
                var el = $(id);
                if (!el) return false;
                var ref = parseFloat(el.getAttribute('data-vehicule-value'));
                // Tolérance d'un demi-pas : le curseur arrondit la valeur de la fiche à son pas
                // (ex. 2,03 m → 2,05 m avec step 0.05), sans que ce soit un vrai écart.
                var tolerance = (parseFloat(el.step) || 0) / 2 + 1e-6;
                return isFinite(ref) && ref > 0 && Math.abs(num(el) - ref) > tolerance;
            });
            btn.hidden = !ecart;
        });
    }

    document.querySelectorAll('[data-sync-vehicule]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.getAttribute('data-sync-vehicule').split(',').forEach(function (id) {
                var el = $(id);
                if (!el) return;
                el.value = el.getAttribute('data-vehicule-value');
                updateRangeFill(el);
                delete state.fields[id]; // plus de valeur mémorisée : la fiche véhicule reprend la main
            });
            save();
            compute();
        });
    });

    // Surface brute d'une ouverture (cm²) : rectangle d × l, ou disque de diamètre d si elle est
    // ronde (largeur ignorée). Une ligne sans indicateur "rond" (ancien format) est ronde quand sa
    // largeur est vide.
    function surfaceBrute(r) {
        var d = rowNum(r, 'd'), l = rowNum(r, 'l');
        if (!isFinite(d) || d <= 0) return NaN;
        return ((!r.rond && isFinite(l) && l > 0) ? d * l : Math.PI * d * d / 4) / 100;
    }

    // Surface utile (cm²) de toutes les ouvertures d'une ligne : brute × quantité × passage libre.
    function surfaceOuverture(r) {
        var brute = surfaceBrute(r), qte = rowNum(r, 'qte'), pct = rowNum(r, 'pct');
        if (!isFinite(brute)) return NaN;
        if (!isFinite(qte)) qte = 1;
        if (!isFinite(pct)) pct = 100;
        return brute * qte * pct / 100;
    }

    // Ouvertures proposées au premier affichage : une aération basse et une haute.
    function ouverturesParDefaut() {
        return [
            { pos: 'basse', rond: false, d: 200, l: 100, pct: 100, qte: 1 },
            { pos: 'haute', rond: false, d: 400, l: 400, pct: 100, qte: 1 }
        ];
    }

    // Complète une ligne (ancien format, instantané enregistré...) pour que tous ses champs soient
    // utilisables par les curseurs : la largeur est conservée même quand l'ouverture est ronde,
    // pour la retrouver en repassant en rectangulaire.
    function normaliserOuverture(r) {
        var d = rowNum(r, 'd'), l = rowNum(r, 'l'), pct = rowNum(r, 'pct'), qte = rowNum(r, 'qte');
        r.pos = r.pos === 'haute' ? 'haute' : 'basse';
        r.rond = r.rond === undefined ? !(l > 0) : !!r.rond;
        r.d = d > 0 ? d : 200;
        r.l = l > 0 ? l : 100;
        r.pct = isFinite(pct) ? Math.min(Math.max(pct, 0), 100) : 100;
        r.qte = qte >= 1 ? qte : 1;
        return r;
    }

    // Un bloc "titre + valeur éditable + curseur" pour la carte d'une ouverture.
    // kind (facultatif) : grandeur physique du curseur (affichée dans le système d'unités choisi, le
    // curseur lui-même restant en métrique).
    function blocCurseurOuverture(id, titre, unite, max, valeur, classes, blocAttr, titreAttr, kind) {
        var u = kind ? uLabel(kind) : unite;
        var affiche = kind && IMP ? round(uVal(kind, valeur), 2) : valeur;
        var dataUnit = kind && IMP ? ' data-unit="' + kind + '"' : '';
        var zero = kind ? ufmtN(kind, 0, 1) : '0', haut = kind ? ufmtN(kind, max, 1) : max;
        return '<div class="wva-block' + classes + '"' + blocAttr + '>' +
            '<div class="wva-block-header"><span class="wva-block-title"' + titreAttr + '>' + titre + '</span>' +
            '<span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="' + id + '-display" value="' + esc(affiche) + '"' + dataUnit + '> ' + u + '</span></div>' +
            '<input type="range" id="' + id + '" min="0" max="' + max + '" step="1" value="' + esc(valeur) + '" class="wva-slider">' +
            '<div class="wva-slider-scale"><span>' + zero + ' ' + u + '</span><span>' + haut + ' ' + u + '</span></div></div>';
    }

    // Une carte-formulaire par ouverture, modifiable sur place : position, rond/rectangulaire,
    // dimensions et passage libre. Chaque champ met à jour la ligne correspondante de
    // state.rows.aeration ; les valeurs affichées et la surface sont rafraîchies par computeAeration().
    function renderOuvertures() {
        var box = document.querySelector('[data-aer-list]');
        if (!box) return;
        var rows = state.rows.aeration = state.rows.aeration || [];
        rows.forEach(normaliserOuverture);
        box.innerHTML = '';
        rows.forEach(function (r, i) {
            var p = 'aer-o' + i + '-';
            var carte = document.createElement('div');
            carte.className = 'aer-card';
            carte.setAttribute('data-aer-card', '');
            carte.innerHTML =
                '<div class="aer-card-head">' +
                    '<div class="wva-segmented wva-segmented-compact" data-aer-pos>' +
                        '<button type="button" class="wva-segment' + (r.pos === 'basse' ? ' active' : '') + '" data-value="basse">' + esc(__('Basse')) + '</button>' +
                        '<button type="button" class="wva-segment' + (r.pos === 'haute' ? ' active' : '') + '" data-value="haute">' + esc(__('Haute')) + '</button>' +
                    '</div>' +
                    '<label class="aer-rond">' + esc(__('Rond')) + ' <span class="toggle-switch"><input type="checkbox" data-aer-rond' + (r.rond ? ' checked' : '') + ' aria-label="' + esc(__('Ouverture ronde')) + '">' +
                        '<span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span></label>' +
                    '<div class="aer-card-surface"><span class="wva-stat-label">' + esc(__('Surface')) + '</span><span class="aer-card-surface-value" data-aer-surface>—</span></div>' +
                    '<button type="button" class="btn btn-sm btn-icon" data-aer-remove aria-label="' + esc(__('Retirer l\'ouverture')) + '" title="' + esc(__('Retirer l\'ouverture')) + '">' + ICON_TRASH + '</button>' +
                '</div>' +
                '<div class="wva-block-row">' +
                    blocCurseurOuverture(p + 'd', r.rond ? __('Diamètre') : __('Longueur'), 'mm', 800, r.d, '', '', ' data-aer-d-label', 'length_mm') +
                    blocCurseurOuverture(p + 'l', __('Largeur'), 'mm', 800, r.l, '', ' data-aer-l-block', '', 'length_mm') +
                    blocCurseurOuverture(p + 'pct', __('Passage libre'), '%', 100, r.pct, '', '', '') +
                '</div>';
            box.appendChild(carte);

            ['d', 'l', 'pct'].forEach(function (k) {
                var slider = $(p + k);
                wireValueInput(p + k + '-display', p + k);
                slider.addEventListener('input', function () {
                    r[k] = parseFloat(slider.value);
                    save();
                });
                updateRangeFill(slider);
            });
            carte.querySelectorAll('[data-aer-pos] .wva-segment').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    r.pos = btn.getAttribute('data-value');
                    carte.querySelectorAll('[data-aer-pos] .wva-segment').forEach(function (b) { b.classList.toggle('active', b === btn); });
                    save();
                    compute();
                });
            });
            carte.querySelector('[data-aer-rond]').addEventListener('change', function (e) {
                r.rond = e.target.checked;
                r.l = parseFloat($(p + 'l').value);
                save();
            });
            carte.querySelector('[data-aer-remove]').addEventListener('click', function () {
                rows.splice(i, 1);
                save();
                renderOuvertures();
                compute();
            });
        });
    }

    var aerAddBtn = document.querySelector('[data-aer-add]');
    if (aerAddBtn) {
        aerAddBtn.addEventListener('click', function () {
            state.rows.aeration.push({ pos: 'basse', rond: false, d: 200, l: 100, pct: 100, qte: 1 });
            save();
            renderOuvertures();
            compute();
        });
        renderOuvertures();
    }

    // Exigences haute/basse (cm²) pour les dimensions saisies, ou null si incomplètes ou hors
    // tableau — affiche au passage le bloc "Surfaces minimales exigées".
    function exigencesAeration() {
        var l = num($('aer-longueur')), w = num($('aer-largeur'));
        if (!valid(l, w)) {
            out('aer-exigence', '—');
            out('aer-exigence-detail', __('Indiquez la longueur et la largeur hors tout.'));
            return null;
        }
        var surface = l * w;
        var palier = AERATION_EXIGENCES.find(function (p) { return surface < p.max || (p.max === 20 && surface <= 20); });
        if (!palier) {
            out('aer-exigence', __('Hors tableau'));
            out('aer-exigence-detail', __('Surface projetée de %s : au-delà de %s, consultez directement la norme.', ufmt('area', surface, 2), ufmt('area', 20, 0)));
            return null;
        }
        var laterale = $('aer-haute-pos').value === 'laterale';
        var haute = palier.haute * (laterale ? 2 : 1);
        out('aer-exigence', __('Haute %s · Basse %s', ufmt('area_cm2', haute, 0), ufmt('area_cm2', palier.basse, 0)));
        out('aer-exigence-detail', laterale
            ? __('Surface projetée %s (%s), aération haute latérale : minimum doublé.', ufmt('area', surface, 2), palier.libelle())
            : __('Surface projetée %s (%s), aération haute en toit.', ufmt('area', surface, 2), palier.libelle()));
        return { haute: haute, basse: palier.basse };
    }

    function computeAeration() {
        if (!$('aer-longueur')) return;
        syncDisplay('aer-longueur-display', round(num($('aer-longueur')), 2));
        syncDisplay('aer-largeur-display', round(num($('aer-largeur')), 2));

        var totals = { basse: 0, haute: 0 };
        var cartes = document.querySelectorAll('[data-aer-card]');
        (state.rows.aeration || []).forEach(function (r, i) {
            var s = surfaceOuverture(r);
            if (isFinite(s)) totals[r.pos === 'haute' ? 'haute' : 'basse'] += s;
            var carte = cartes[i];
            if (!carte) return;
            var p = 'aer-o' + i + '-';
            ['d', 'l', 'pct'].forEach(function (k) { syncDisplay(p + k + '-display', round(num($(p + k)), 0)); });
            var blocL = carte.querySelector('[data-aer-l-block]');
            if (blocL) blocL.hidden = !!r.rond;
            var titreD = carte.querySelector('[data-aer-d-label]');
            if (titreD) titreD.textContent = r.rond ? __('Diamètre') : __('Longueur');
            carte.querySelector('[data-aer-surface]').textContent = isFinite(s) ? ufmt('area_cm2', s, 1) : '—';
        });

        var exigences = exigencesAeration();
        var panel = document.querySelector('[data-outil="aeration"] [data-wva-resultat]');
        var pire = null;

        ['basse', 'haute'].forEach(function (pos) {
            var req = exigences ? exigences[pos] : NaN;
            var box = document.querySelector('[data-outil="aeration"] [data-state-target="' + pos + '"]');
            out('aer-' + pos, ufmt('area_cm2', totals[pos], 1));
            if (!valid(req)) {
                out('aer-' + pos + '-detail', __('Exigence non calculée (voir surfaces minimales ci-dessus).'));
                setState(box, null);
                return;
            }
            var ecart = totals[pos] - req;
            out('aer-' + pos + '-detail', ecart >= 0
                ? __('Conforme (minimum %s, marge %s).', ufmt('area_cm2', req, 1), ufmt('area_cm2', ecart, 1))
                : __('Il manque %s pour atteindre %s.', ufmt('area_cm2', -ecart, 1), ufmt('area_cm2', req, 1)));
            var etat = ecart >= 0 ? 'ok' : 'danger';
            setState(box, etat);
            if (etat === 'danger') pire = 'danger';
        });

        // Dès qu'une des deux aérations est non conforme, tout le panneau (bordure, fond, icône)
        // passe en alerte — seule la carte individuelle qui reste correcte garde son vert (voir
        // .wva-stat.is-ok .wva-stat-value dans assets/style.css, qui doit l'emporter sur la teinte
        // du panneau).
        setState(panel, pire);
    }

    // ---------------------------------------------------------------- Surface ↔ diamètre

    // Un seul des deux curseurs est affiché, l'autre grandeur en est déduite : la bascule "Je connais"
    // dit lequel pilote (mode mémorisé sous mode-diametre, comme pour wva/cable).
    var diaMode;
    if ($('dia-s')) {
        diaMode = wireMode('diametre', {
            s: document.querySelector('[data-dia-block-s]'),
            d: document.querySelector('[data-dia-block-d]')
        }, 's');
        wireValueInput('dia-s-display', 'dia-s');
        wireValueInput('dia-d-display', 'dia-d');
        wireValueInput('dia-trou-display', 'dia-trou');
        // Tailles de scies cloches courantes : raccourcis vers le curseur "Diamètre de trou disponible".
        document.querySelectorAll('[data-dia-cloches] .wva-segment').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setSliderValue($('dia-trou'), btn.getAttribute('data-value'));
                compute();
            });
        });
    }

    function computeDiametre() {
        if (!$('dia-s')) return;
        var s = num($('dia-s')), d = num($('dia-d')), trou = num($('dia-trou'));
        if (diaMode.get() === 's') {
            if (valid(s)) { d = Math.sqrt(s * 100 * 4 / Math.PI); $('dia-d').value = round(d, 1); updateRangeFill($('dia-d')); }
        } else if (valid(d)) {
            s = Math.PI * d * d / 4 / 100; $('dia-s').value = round(s, 2); updateRangeFill($('dia-s'));
        }
        syncDisplay('dia-s-display', round(s, 2));
        syncDisplay('dia-d-display', round(d, 1));
        syncDisplay('dia-trou-display', round(trou, 1));
        document.querySelectorAll('[data-dia-cloches] .wva-segment').forEach(function (btn) {
            btn.classList.toggle('active', Number(btn.getAttribute('data-value')) === trou);
        });
        if (!valid(s, trou)) { out('dia-nb', '—'); out('dia-detail', ''); return; }
        var sTrou = Math.PI * trou * trou / 4 / 100;
        var nb = Math.ceil(s / sTrou - 1e-9);
        out('dia-nb', _n('%d trou de Ø %s', '%d trous de Ø %s', nb, ufmt('length_mm', trou, 1)));
        out('dia-detail', __('Surface cible %s (≈ Ø %s). Un trou de Ø %s = %s · total obtenu %s (surface nue, avant grille).',
            ufmt('area_cm2', s, 2), ufmt('length_mm', d, 1), ufmt('length_mm', trou, 1), ufmt('area_cm2', sTrou, 2), ufmt('area_cm2', nb * sTrou, 1)));
    }

    // ---------------------------------------------------------------- Feutrine & colle

    if ($('fe-l')) {
        ['fe-l', 'fe-w', 'fe-h', 'fe-deduit', 'fe-nervures', 'fe-marge', 'fe-rouleau', 'fe-rendement'].forEach(function (id) {
            wireValueInput(id + '-display', id);
        });
        wireTension('fe-pas', 'fe-pas', '2');
        wireTension('fe-boite', 'fe-boite', '0.5');
    }

    // Même démarche que le calculateur Heode : surface des zones choisies (parois 2·L·h, plafond
    // L·l, portes estimées à la moitié de la cloison arrière, cloison cabine l·h), + nervures et
    // courbures, + marge de sécurité, arrondie au multiple de vente. La colle néoprène se calcule
    // sur la surface avec nervures et marge, en nombre de bombes/boîtes selon leur rendement (m²).
    function computeFeutrine() {
        if (!$('fe-l')) return;
        var l = num($('fe-l')), w = num($('fe-w')), h = num($('fe-h'));
        [['fe-l', 2], ['fe-w', 2], ['fe-h', 2], ['fe-deduit', 1], ['fe-nervures', 0], ['fe-marge', 0], ['fe-rouleau', 2], ['fe-rendement', 1]].forEach(function (c) {
            syncDisplay(c[0] + '-display', round(num($(c[0])), c[1]));
        });
        var deduit = num($('fe-deduit')), pctNerv = num($('fe-nervures')), pctMarge = num($('fe-marge'));
        var rouleau = num($('fe-rouleau')), pas = num($('fe-pas')), rendement = num($('fe-rendement')), boite = num($('fe-boite'));

        var zones = [
            { id: 'fe-z-parois', nom: __('parois'), m2: 2 * l * h },
            { id: 'fe-z-plafond', nom: __('plafond'), m2: l * w },
            { id: 'fe-z-portes', nom: __('portes'), m2: 0.5 * h * w },
            { id: 'fe-z-cloison', nom: __('cloison cabine'), m2: h * w }
        ].filter(function (z) { return $(z.id).checked && isFinite(z.m2) && z.m2 > 0; });
        var base = zones.reduce(function (s, z) { return s + z.m2; }, 0);
        var net = Math.max(base - (isFinite(deduit) ? deduit : 0), 0);

        if (!(net > 0)) {
            out('fe-surface', '—'); out('fe-surface-detail', __('Renseignez les dimensions et au moins une zone.'));
            out('fe-felt', '—'); out('fe-felt-detail', '');
            out('fe-glue', '—'); out('fe-glue-detail', '');
            ['base', 'nerv', 'marge', 'total', 'arrondi'].forEach(function (k) { out('fe-d-' + k, '—'); });
            setMateriel('fe-feutrine', ''); setMateriel('fe-colle', '');
            return;
        }
        var nervures = net * (isFinite(pctNerv) ? pctNerv : 0) / 100;
        var marge = (net + nervures) * (isFinite(pctMarge) ? pctMarge : 0) / 100;
        var total = net + nervures + marge;
        var multiple = pas > 0 ? pas : 1;
        var feutre = Math.ceil(total / multiple - 1e-9) * multiple;

        out('fe-surface', ufmt('area', net, 1));
        out('fe-surface-detail', zones.map(function (z) { return z.nom + ' ' + ufmtN('area', z.m2, 1); }).join(' · ') +
            (deduit > 0 ? ' · ' + __('− %s déduits', ufmtN('area', deduit, 1)) : ''));
        out('fe-felt', ufmt('area', feutre, 0));
        out('fe-felt-detail', valid(rouleau) ? __('≈ %s linéaires en rouleau de %s', ufmt('length_m', feutre / rouleau, 1), ufmt('length_m', rouleau, 2)) : '');
        if (valid(rendement, boite)) {
            var nb = Math.ceil(total / rendement - 1e-9);
            out('fe-glue', boite <= 0.75 ? _n('%d bombe', '%d bombes', nb) : _n('%d boîte', '%d boîtes', nb));
            out('fe-glue-detail', __('de %s L (%s L au total) · %s chacune en double encollage', fmt(boite, 2), fmt(nb * boite, 2), ufmt('area', rendement, 1)));
        } else {
            out('fe-glue', '—'); out('fe-glue-detail', __('Indiquez un rendement de colle.'));
        }
        out('fe-d-base', ufmt('area', net, 1));
        out('fe-d-nerv-pct', fmt(isFinite(pctNerv) ? pctNerv : 0, 0));
        out('fe-d-nerv', '+ ' + ufmt('area', nervures, 1));
        out('fe-d-marge-pct', fmt(isFinite(pctMarge) ? pctMarge : 0, 0));
        out('fe-d-marge', '+ ' + ufmt('area', marge, 1));
        out('fe-d-total', ufmt('area', total, 1));
        out('fe-d-pas', ufmtN('area', multiple, 0));
        out('fe-d-arrondi', ufmt('area', feutre, 0));

        // Ajouter aux pièces : feutrine au m², colle en nombre de bombes ou boîtes.
        setMateriel('fe-feutrine', __('Feutrine ultra-extensible (au m²)'), feutre, ufmt('area', feutre, 0) + (valid(rouleau) ? ' · ' + __('rouleau de %s de large', ufmt('length_m', rouleau, 2)) : ''));
        if (valid(rendement, boite)) {
            var nbColle = Math.ceil(total / rendement - 1e-9);
            setMateriel('fe-colle', boite <= 0.75 ? __('Colle néoprène en bombe de %s L', fmt(boite, 2)) : __('Colle néoprène en boîte de %s L', fmt(boite, 2)), nbColle,
                __('%s × %s L · %s chacune en double encollage', nbColle, fmt(boite, 2), ufmt('area', rendement, 1)));
        } else {
            setMateriel('fe-colle', '');
        }
    }

    // ---------------------------------------------------------------- Revêtement isolant

    if ($('iso-l')) {
        ['iso-l', 'iso-w', 'iso-h', 'iso-deduit', 'iso-chutes', 'iso-ep', 'iso-cond', 'iso-conso', 'iso-pot', 'iso-renf'].forEach(function (id) {
            wireValueInput(id + '-display', id);
        });
        wireTension('iso-mat', 'iso-mat', 'armaflex');
        wireTension('iso-ep-a', 'iso-ep-a', '19');
        wireTension('iso-ep-r', 'iso-ep-r', '6');
        wireTension('iso-couches', 'iso-couches', '3');
    }

    // Armaflex : surfaces par rouleau (1 m de large) selon l'épaisseur, données Heode. Les autres
    // isolants ont une épaisseur et un conditionnement libres, préremplis avec des valeurs courantes
    // (liège en panneaux 1 × 0,5 m, laine de mouton en rouleau, XPS en panneau 1,25 × 0,6 m).
    var ARMAFLEX_ROULEAUX = { 6: 15, 10: 10, 13: 8, 16: 7, 19: 6, 25: 4, 32: 3 };
    var ISOLANTS = {
        projete: { nom: __('Liège projeté'), lambda: 0.05, unite: _x('pot', 'conditionnement'), unites: _x('pots', 'conditionnement'), hint: __('Liège projeté au pistolet en 2 à 3 couches fines (environ 1 mm chacune) : épouse toutes les formes, supprime les ponts thermiques, mais isole peu (λ ≈ 0,047 à 0,058) et demande compresseur et pistolet.') },
        armaflex: { nom: 'Armaflex', lambda: 0.033, unite: _x('rouleau', 'conditionnement'), unites: _x('rouleaux', 'conditionnement'), hint: __('Mousse élastomère auto-adhésive (λ 0,033 W/(m·K)) : se colle directement sur la tôle nettoyée, jointoyée au ruban adhésif.') },
        liege: { nom: __('Liège expansé'), lambda: 0.040, unite: _x('colis', 'conditionnement'), unites: _x('colis', 'conditionnement pluriel'), ep: 30, cond: 3, colle: true, hint: __('Liège expansé en panneaux (λ ≈ 0,040) : bon déphasage l\'été, plus lourd (environ 120 kg/m³) ; à coller à la colle néoprène.') },
        mouton: { nom: __('Laine de mouton'), lambda: 0.040, unite: _x('rouleau', 'conditionnement'), unites: _x('rouleaux', 'conditionnement'), ep: 40, cond: 6, colle: false, hint: __('Laine de mouton (λ ≈ 0,038 à 0,042) : légère, régule l\'humidité ; se cale dans les cavités, sans collage.') },
        xps: { nom: __('Polystyrène extrudé (XPS)'), lambda: 0.032, unite: _x('panneau', 'conditionnement'), unites: _x('panneaux', 'conditionnement'), ep: 20, cond: 0.75, colle: true, hint: __('Polystyrène extrudé (λ ≈ 0,032) : le plus performant à épaisseur égale, mais sans régulation d\'humidité ; panneaux rigides à coller.') }
    };
    var isoMatPrec = null;

    // Ajouter aux pièces : l'isolant, puis seulement les accessoires qui s'appliquent (ruban et
    // nettoyant pour l'Armaflex, colle néoprène pour liège et XPS). null = rien à ajouter.
    function majMaterielIsolant(m) {
        setMaterielMasque('iso-isolant', m ? m.isolant : '', m ? m.qte : 1, m ? m.detail : '');
        setMaterielMasque('iso-isolant2', m && m.isolant2 ? m.isolant2 : '', m ? m.qte2 : 1, m && m.isolant2 ? m.detail2 : '');
        setMaterielMasque('iso-ruban', m && m.ruban ? __('Ruban adhésif Armaflex 15 m') : '', m ? m.ruban : 1, m && m.ruban ? __('%s × 15 m', m.ruban) : '');
        setMaterielMasque('iso-nettoyant', m && m.nettoyant ? __('Nettoyant Armaflex Cleaner 1 L') : '', m ? m.nettoyant : 1, m && m.nettoyant ? __('%s × 1 L', m.nettoyant) : '');
        setMaterielMasque('iso-colle', m && m.colle ? __('Colle néoprène en bombe de 0,5 L') : '', m ? m.colle : 1, m && m.colle ? __('%s × 0,5 L · 2 m² chacune en double encollage', m.colle) : '');
    }

    function computeIsolant() {
        if (!$('iso-l')) return;
        var mat = $('iso-mat').value in ISOLANTS ? $('iso-mat').value : 'armaflex';
        var iso = ISOLANTS[mat];
        var arma = mat === 'armaflex';
        var projete = mat === 'projete';
        // Changement d'isolant : épaisseur et conditionnement repassent aux valeurs courantes du
        // nouveau matériau (pas au premier calcul, qui doit garder les valeurs mémorisées).
        // isoMatPrec est mis à jour avant : setSliderValue déclenche un 'input', donc un nouveau calcul.
        var changement = isoMatPrec !== null && isoMatPrec !== mat && !arma && !projete;
        isoMatPrec = mat;
        if (changement) {
            setSliderValue($('iso-ep'), iso.ep);
            setSliderValue($('iso-cond'), iso.cond);
        }
        document.querySelectorAll('[data-iso-arma]').forEach(function (el) { el.hidden = !arma; });
        document.querySelectorAll('[data-iso-autre]').forEach(function (el) { el.hidden = arma || projete; });
        document.querySelectorAll('[data-iso-projete]').forEach(function (el) { el.hidden = !projete; });
        out('iso-mat-hint', iso.hint);
        out('iso-cond-hint', __('Surface unitaire : celle d\'un rouleau, colis ou panneau, valeur indicative à reprendre de la fiche de votre produit.'));

        [['iso-l', 2], ['iso-w', 2], ['iso-h', 2], ['iso-deduit', 1], ['iso-chutes', 0], ['iso-ep', 0], ['iso-cond', 2], ['iso-conso', 1], ['iso-pot', 0], ['iso-renf', 0]].forEach(function (c) {
            syncDisplay(c[0] + '-display', round(num($(c[0])), c[1]));
        });
        var l = num($('iso-l')), w = num($('iso-w')), h = num($('iso-h'));
        var deduit = num($('iso-deduit')), pctChutes = num($('iso-chutes'));
        if (!isFinite(pctChutes)) pctChutes = 0;
        var couches = parseFloat($('iso-couches').value), conso = num($('iso-conso')), pot = num($('iso-pot'));
        // Liège projeté : environ 1 mm d'épaisseur par couche.
        var ep = arma ? parseFloat($('iso-ep-a').value) : projete ? couches : num($('iso-ep'));
        var cond = arma ? ARMAFLEX_ROULEAUX[ep] : num($('iso-cond'));
        // Armaflex : une partie de la surface (renforts, nervures, traverses) reçoit une épaisseur plus fine.
        var pctRenf = arma ? num($('iso-renf')) : 0;
        if (!isFinite(pctRenf) || pctRenf < 0) pctRenf = 0;
        var epR = parseFloat($('iso-ep-r').value), condR = ARMAFLEX_ROULEAUX[epR];
        document.querySelectorAll('[data-iso-d2]').forEach(function (el) { el.hidden = true; });

        var zones = [
            { id: 'iso-z-parois', nom: __('parois'), m2: 2 * l * h },
            { id: 'iso-z-plafond', nom: __('plafond'), m2: l * w },
            { id: 'iso-z-portes', nom: __('portes'), m2: 0.5 * h * w },
            { id: 'iso-z-cloison', nom: __('cloison cabine'), m2: h * w },
            { id: 'iso-z-plancher', nom: __('plancher'), m2: l * w }
        ].filter(function (z) { return $(z.id).checked && isFinite(z.m2) && z.m2 > 0; });
        var base = zones.reduce(function (s, z) { return s + z.m2; }, 0);
        var net = Math.max(base - (isFinite(deduit) ? deduit : 0), 0);

        // Résistance thermique R = e / λ : indépendante des quantités, affichée dès que l'épaisseur est connue.
        if (valid(ep)) {
            out('iso-r', fmt(ep / 1000 / iso.lambda, 2) + ' m²·K/W');
            out('iso-r-detail', __('λ %s W/(m·K) · %s', fmt(iso.lambda, 3), ufmt('length_mm', ep, 0)) +
                (arma && pctRenf > 0 ? ' · ' + __('renforts %s : R %s', ufmt('length_mm', epR, 0), fmt(epR / 1000 / iso.lambda, 2)) : ''));
        } else {
            out('iso-r', '—'); out('iso-r-detail', '');
        }

        if (!(net > 0)) {
            out('iso-surface', '—'); out('iso-surface-detail', __('Renseignez les dimensions et au moins une zone.'));
            out('iso-prod', '—'); out('iso-prod-detail', '');
            out('iso-acc', '—'); out('iso-acc-detail', '');
            ['base', 'chutes', 'total', 'unites'].forEach(function (k) { out('iso-d-' + k, '—'); });
            majMaterielIsolant(null);
            return;
        }
        var chutes = net * pctChutes / 100;
        var total = net + chutes;

        out('iso-surface', ufmt('area', net, 1));
        out('iso-surface-detail', zones.map(function (z) { return z.nom + ' ' + ufmtN('area', z.m2, 1); }).join(' · ') +
            (deduit > 0 ? ' · ' + __('− %s déduits', ufmtN('area', deduit, 1)) : ''));
        out('iso-d-base', ufmt('area', net, 1));
        out('iso-d-chutes-pct', fmt(pctChutes, 0));
        out('iso-d-chutes', '+ ' + ufmt('area', chutes, 1));
        out('iso-d-total', ufmt('area', total, 1));

        if (projete) {
            // Heode / Vancore : environ 1 kg par m² et par couche, pot de 12 kg, +10 % pour les
            // surfaces irrégulières (déjà couvert par les chutes et découpes).
            if (!valid(couches, conso, pot)) {
                out('iso-prod', '—'); out('iso-prod-detail', __('Indiquez les couches, la consommation et le pot.'));
                out('iso-acc', '—'); out('iso-acc-detail', ''); out('iso-d-unites', '—');
                majMaterielIsolant(null);
                return;
            }
            var kg = total * couches * conso;
            var pots = Math.ceil(kg / pot - 1e-9);
            out('iso-prod-label', __('Liège projeté à commander'));
            out('iso-prod', _n('%d pot de %s', '%d pots de %s', pots, ufmt('mass', pot, 0)));
            out('iso-prod-detail', __('%s nécessaires (%s couches × %s kg/m²) · %s commandés', ufmt('mass', kg, 1), fmt(couches, 0), fmt(conso, 1), ufmt('mass', pots * pot, 0)));
            out('iso-d-unites-label', __('Liège nécessaire (%s couches × %s kg/m²)', fmt(couches, 0), fmt(conso, 1)));
            out('iso-d-unites', __('%s → %s × %s = %s', ufmt('mass', kg, 1), pots, ufmtN('mass', pot, 0), ufmt('mass', pots * pot, 0)));
            out('iso-acc', __('Outillage'));
            out('iso-acc-detail', __('Pistolet à liège (buse 6 mm), compresseur de 50 à 100 L (3,5 à 4 bar) et malaxeur ; séchage à prévoir entre les couches'));
            majMaterielIsolant({ isolant: __('Liège projeté, pot de %s', ufmt('mass', pot, 0)), qte: pots, detail: __('%s × %s (%s nécessaires)', pots, ufmt('mass', pot, 0), ufmt('mass', kg, 1)) });
            return;
        }
        if (!valid(cond)) {
            out('iso-prod', '—'); out('iso-prod-detail', __('Indiquez la surface d\'un conditionnement.'));
            out('iso-acc', '—'); out('iso-acc-detail', ''); out('iso-d-unites', '—');
            majMaterielIsolant(null);
            return;
        }
        var totalR = arma && valid(condR) ? total * pctRenf / 100 : 0;
        var totalP = total - totalR;
        var nb = Math.ceil(totalP / cond - 1e-9);
        var nbR = totalR > 0 ? Math.ceil(totalR / condR - 1e-9) : 0;
        var nbTot = nb + nbR;
        var libelle = nbTot > 1 ? iso.unites : iso.unite;
        out('iso-prod-label', arma ? __('Armaflex à commander') : __('à commander'));
        if (nbR > 0) {
            out('iso-prod', __('%s + %s %s', nb, nbR, libelle));
            out('iso-prod-detail', __('parois %s : %s × %s · renforts %s : %s × %s', ufmt('length_mm', ep, 0), nb, ufmt('area', cond, 0), ufmt('length_mm', epR, 0), nbR, ufmt('area', condR, 0)));
            out('iso-d-parois-label', __('dont parois (%s)', ufmt('length_mm', ep, 0)));
            out('iso-d-parois', ufmt('area', totalP, 1));
            out('iso-d-renf-label', __('dont renforts (%s, %s %%)', ufmt('length_mm', epR, 0), fmt(pctRenf, 0)));
            out('iso-d-renf', ufmt('area', totalR, 1));
            out('iso-d-unites-label', __('Parois %s (%s) : %s de %s', ufmt('length_mm', ep, 0), ufmt('area', totalP, 1), nb > 1 ? iso.unites : iso.unite, ufmt('area', cond, 0)));
            out('iso-d-unites', __('%s × %s = %s', nb, ufmtN('area', cond, 0), ufmt('area', nb * cond, 0)));
            out('iso-d-unites2-label', __('Renforts %s (%s) : %s de %s', ufmt('length_mm', epR, 0), ufmt('area', totalR, 1), nbR > 1 ? iso.unites : iso.unite, ufmt('area', condR, 0)));
            out('iso-d-unites2', __('%s × %s = %s', nbR, ufmtN('area', condR, 0), ufmt('area', nbR * condR, 0)));
            document.querySelectorAll('[data-iso-d2]').forEach(function (el) { el.hidden = false; });
        } else {
            out('iso-prod', nb + ' ' + libelle);
            out('iso-prod-detail', __('de %s · %s · %s au total', ufmt('area', cond, 2), ufmt('length_mm', ep, 0), ufmt('area', nb * cond, 1)));
            out('iso-d-unites-label', __('Arrondi : %s de %s', libelle, ufmt('area', cond, 2)));
            out('iso-d-unites', __('%s × %s = %s', nb, ufmtN('area', cond, 2), ufmt('area', nb * cond, 1)));
        }

        if (arma) {
            // Heode : 1 rouleau de ruban adhésif (15 m) par rouleau d'Armaflex ; nettoyant
            // Armaflex Cleaner indispensable avant collage, 1 L pour un L1H1 à un L3H2 (≈ 30 m²).
            var bidons = Math.max(1, Math.ceil(total / 30 - 1e-9));
            out('iso-acc', __('%s · %s L cleaner', _n('%d ruban', '%d rubans', nbTot), bidons));
            out('iso-acc-detail', __('Ruban adhésif de 15 m (1 par rouleau) et nettoyant Armaflex Cleaner de 1 L pour dégraisser la tôle'));
            majMaterielIsolant({ isolant: __('Armaflex %s, rouleau de %s (1 m de large)', ufmt('length_mm', ep, 0), ufmt('area', cond, 0)), qte: nb, detail: __('%s × %s · %s', nb, ufmt('area', cond, 0), ufmt('length_mm', ep, 0)),
                ruban: nbTot, nettoyant: bidons,
                isolant2: nbR > 0 ? __('Armaflex %s (renforts), rouleau de %s (1 m de large)', ufmt('length_mm', epR, 0), ufmt('area', condR, 0)) : '', qte2: nbR, detail2: __('%s × %s · %s', nbR, ufmt('area', condR, 0), ufmt('length_mm', epR, 0)) });
        } else if (iso.colle) {
            // Même hypothèse que Feutrine & colle : bombe de 0,5 L pour 2 m² en double encollage.
            var bombes = Math.ceil(total / 2 - 1e-9);
            out('iso-acc', _n('%d bombe de colle', '%d bombes de colle', bombes));
            out('iso-acc-detail', __('Colle néoprène de 0,5 L, 2 m² chacune en double encollage'));
            majMaterielIsolant({ isolant: __('%s %s, %s de %s', iso.nom, ufmt('length_mm', ep, 0), iso.unite, ufmt('area', cond, 2)), qte: nb, detail: __('%s × %s · %s', nb, ufmt('area', cond, 2), ufmt('length_mm', ep, 0)), colle: bombes });
        } else {
            out('iso-acc', __('Aucun'));
            out('iso-acc-detail', __('Isolant à caler dans les cavités ; prévoyez un maintien (filet, panneau de finition)'));
            majMaterielIsolant({ isolant: __('%s %s, %s de %s', iso.nom, ufmt('length_mm', ep, 0), iso.unite, ufmt('area', cond, 2)), qte: nb, detail: __('%s × %s · %s', nb, ufmt('area', cond, 2), ufmt('length_mm', ep, 0)) });
        }
    }

    // ---------------------------------------------------------------- Autonomie gaz

    if ($('gz-kg')) {
        ['gz-kg', 'gz-nb', 'gz-cuis-min', 'gz-cuis-kw', 'gz-eau', 'gz-chauf-h', 'gz-frigo-h', 'gz-reste', 'gz-cuis-gkw', 'gz-chauf-gh', 'gz-eau-gl', 'gz-frigo-gj'].forEach(function (id) {
            wireValueInput(id + '-display', id);
        });
        // Formats de bouteille courants : raccourcis vers le curseur de contenance.
        document.querySelectorAll('[data-gz-bouteilles] .wva-segment').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setSliderValue($('gz-kg'), btn.getAttribute('data-value'));
                compute();
            });
        });
    }

    // Consommation journalière = cuisine (minutes × kW × g/h par kW) + eau chaude (litres × g/L) +
    // chauffage (heures × g/h) + frigo au gaz (heures / 24 × g par jour), puis gaz disponible
    // (contenance × nombre de bouteilles × niveau restant) / consommation = jours d'autonomie.
    function computeGaz() {
        if (!$('gz-kg')) return;
        [['gz-kg', 2], ['gz-nb', 0], ['gz-cuis-min', 0], ['gz-cuis-kw', 1], ['gz-eau', 0], ['gz-chauf-h', 1], ['gz-frigo-h', 0], ['gz-reste', 0], ['gz-cuis-gkw', 0], ['gz-chauf-gh', 0], ['gz-eau-gl', 0], ['gz-frigo-gj', 0]].forEach(function (c) {
            syncDisplay(c[0] + '-display', round(num($(c[0])), c[1]));
        });
        var kg = num($('gz-kg')), nb = num($('gz-nb')), reste = num($('gz-reste'));
        document.querySelectorAll('[data-gz-bouteilles] .wva-segment').forEach(function (btn) {
            btn.classList.toggle('active', Number(btn.getAttribute('data-value')) === kg);
        });
        function v(id) { var n = num($(id)); return isFinite(n) && n > 0 ? n : 0; }
        var cuis = v('gz-cuis-min') / 60 * v('gz-cuis-kw') * v('gz-cuis-gkw');
        var eau = v('gz-eau') * v('gz-eau-gl');
        var chauf = v('gz-chauf-h') * v('gz-chauf-gh');
        var frigo = v('gz-frigo-h') / 24 * v('gz-frigo-gj');
        var total = cuis + eau + chauf + frigo;
        var g = function (n) { return fmt(n, 0) + ' g'; };
        out('gz-d-cuis', g(cuis)); out('gz-d-eau', g(eau)); out('gz-d-chauf', g(chauf)); out('gz-d-frigo', g(frigo));
        out('gz-d-total', g(total));

        var dispo = (isFinite(kg) ? kg : 0) * (isFinite(nb) ? nb : 0) * (isFinite(reste) ? reste : 100) / 100;
        if (!(total > 0) || !(dispo > 0)) {
            out('gz-jours', '—'); out('gz-jours-detail', total > 0 ? __('Indiquez la contenance et le nombre de bouteilles.') : __('Renseignez au moins un usage.'));
            out('gz-conso', total > 0 ? __('%s / jour', g(total)) : '—'); out('gz-conso-detail', '');
            out('gz-mois', '—'); out('gz-mois-detail', '');
            return;
        }
        var jours = dispo * 1000 / total;
        out('gz-jours', _n('%2$s jour', '%2$s jours', plN(jours), fmt(jours, 1)));
        out('gz-jours-detail', __('%s de gaz', ufmt('mass', dispo, 2)) + (jours >= 60 ? ' · ' + __('environ %s mois', fmt(jours / 30, 1)) : (jours >= 14 ? ' · ' + __('environ %s semaines', fmt(jours / 7, 1)) : '')));
        out('gz-conso', __('%s / jour', g(total)));
        out('gz-conso-detail', __('≈ %s par mois', ufmt('mass', total * 30 / 1000, 1)));
        var parMois = total * 30 / 1000 / kg;
        out('gz-mois', isFinite(parMois) && kg > 0 ? fmt(parMois, 1) : '—');
        out('gz-mois-detail', kg > 0 ? __('de %s (30 jours)', ufmt('mass', kg, 2)) : '');
    }

    // ---------------------------------------------------------------- Éclairage, chauffage, ventilation

    // Raccourcis de valeur (éclairement visé, résistance de l'isolant) : chaque groupe
    // data-set-slider="<id du curseur>" pose la valeur de son bouton sur ce curseur.
    document.querySelectorAll('[data-set-slider] .wva-segment').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cible = $(btn.parentNode.getAttribute('data-set-slider'));
            if (!cible) return;
            setSliderValue(cible, btn.getAttribute('data-value'));
            compute();
        });
    });

    function majBoutonsValeur() {
        document.querySelectorAll('[data-set-slider]').forEach(function (groupe) {
            var cible = $(groupe.getAttribute('data-set-slider'));
            var v = num(cible);
            groupe.querySelectorAll('.wva-segment').forEach(function (b) {
                b.classList.toggle('active', Math.abs(Number(b.getAttribute('data-value')) - v) < 1e-9);
            });
        });
    }

    // Affiche la valeur des curseurs [[id, décimales], ...] dans leurs champs éditables.
    function syncCurseurs(liste) {
        liste.forEach(function (c) { syncDisplay(c[0] + '-display', round(num($(c[0])), c[1])); });
    }

    // Valeur d'un curseur, 0 si vide ou invalide.
    function val(id) { var n = num($(id)); return isFinite(n) ? n : 0; }

    // Pression de vapeur saturante (hPa, formule de Magnus) et humidité absolue (g/m³) à T (°C), HR (%).
    function pressionSaturante(t) { return 6.112 * Math.exp(17.62 * t / (243.12 + t)); }
    function humiditeAbsolue(t, hr) { return 216.7 * (hr / 100) * pressionSaturante(t) / (273.15 + t); }
    function pointDeRosee(t, hr) {
        var g = Math.log((hr / 100) * pressionSaturante(t) / 6.112);
        return 243.12 * g / (17.62 - g);
    }
    // Coefficient de transmission surfacique (W/m²·K) d'une paroi isolée de résistance r : les
    // résistances superficielles intérieure et extérieure ajoutent 0,17 m²·K/W.
    function coeffU(r) { return 1 / (r + 0.17); }

    // --- Éclairage

    if ($('ecl-l')) {
        ['ecl-l', 'ecl-w', 'ecl-lux', 'ecl-spot', 'ecl-spotw', 'ecl-bflux', 'ecl-bpuis', 'ecl-broul', 'ecl-heures', 'ecl-cu'].forEach(function (id) { wireValueInput(id + '-display', id); });
        wireTension('ecl-u', 'ecl-u', '12');
        wireTension('ecl-type', 'ecl-type', 'spot');
    }

    // Méthode du flux : flux nécessaire = éclairement × surface ÷ facteur d'utilisation. Spots : nombre
    // = flux ÷ flux d'un spot, puissance = nombre × puissance d'un spot. Bandeau : longueur = flux ÷ flux
    // par mètre (vendu en rouleaux), puissance = longueur × W/m. Énergie = puissance × heures.
    function computeEclairage() {
        if (!$('ecl-l')) return;
        syncCurseurs([['ecl-l', 2], ['ecl-w', 2], ['ecl-lux', 0], ['ecl-spot', 0], ['ecl-spotw', 1], ['ecl-bflux', 0], ['ecl-bpuis', 1], ['ecl-broul', 1], ['ecl-heures', 1], ['ecl-cu', 0]]);
        var bandeau = $('ecl-type').value === 'bandeau';
        document.querySelectorAll('[data-ecl-pour]').forEach(function (el) { el.hidden = (el.getAttribute('data-ecl-pour') === 'bandeau') !== bandeau; });
        out('ecl-lum-label', bandeau ? __('Bandeau LED') : __('Spots'));
        out('ecl-type-hint', bandeau
            ? __('Un bandeau LED 12 V courant donne de 600 à 1 200 lm/m pour 5 à 14 W/m : reprenez les valeurs de sa fiche.')
            : __('Un spot LED 12 V courant donne de 150 à 400 lm pour 2 à 5 W : reprenez les valeurs de sa fiche.'));
        var surface = val('ecl-l') * val('ecl-w'), lux = val('ecl-lux'), cu = val('ecl-cu') / 100;
        var heures = val('ecl-heures'), u = val('ecl-u') || 12;
        var vide = function (detail) {
            out('ecl-spots', '—'); out('ecl-spots-detail', detail || ''); out('ecl-w', '—'); out('ecl-w-detail', '');
            setMateriel('ecl-spots', '');
        };
        if (!(surface > 0) || !(lux > 0) || !(cu > 0)) {
            out('ecl-flux', '—'); out('ecl-flux-detail', __('Renseignez la zone et l\'éclairement visé.'));
            vide();
            return;
        }
        var flux = lux * surface / cu;
        out('ecl-flux', fmt(flux, 0) + ' lm');
        out('ecl-flux-detail', __('%s lux sur %s · facteur d\'utilisation %s %%', fmt(lux, 0), ufmt('area', surface, 1), fmt(cu * 100, 0)));

        var watts, nomPiece, qtePiece, detailPiece;
        if (bandeau) {
            var fluxM = val('ecl-bflux'), wM = val('ecl-bpuis'), roul = val('ecl-broul');
            if (!(fluxM > 0) || !(wM > 0)) { vide(__('Indiquez le flux et la puissance du bandeau.')); return; }
            var longueur = flux / fluxM;
            watts = longueur * wM;
            out('ecl-spots', ufmt('length_m', longueur, 1));
            var rouleaux = roul > 0 ? Math.ceil(longueur / roul - 1e-9) : 0;
            var troncons = Math.ceil(longueur / 5 - 1e-9);
            out('ecl-spots-detail', (rouleaux ? _n('≈ %d rouleau de %s', '≈ %d rouleaux de %s', rouleaux, ufmt('length_m', roul, 1)) : '') +
                (u === 12 && longueur > 5 ? ' · ' + __('à alimenter en %s tronçons de %s max (chute de tension)', troncons, ufmt('length_m', 5, 1)) : ''));
            nomPiece = __('Bandeau LED %s V %s lm/m (rouleau de %s)', fmt(u, 0), fmt(fluxM, 0), ufmt('length_m', roul, 1));
            qtePiece = rouleaux; detailPiece = __('%s nécessaires · ≈ %s W', ufmt('length_m', longueur, 1), fmt(watts, 0));
        } else {
            var spot = val('ecl-spot'), spotW = val('ecl-spotw');
            if (!(spot > 0) || !(spotW > 0)) { vide(__('Indiquez le flux et la puissance d\'un spot.')); return; }
            var nb = Math.ceil(flux / spot - 1e-9);
            watts = nb * spotW;
            out('ecl-spots', _n('%d spot', '%d spots', nb));
            out('ecl-spots-detail', __('de %s lm (%s W chacun) · %s lm au total', fmt(spot, 0), fmt(spotW, 1), fmt(nb * spot, 0)));
            nomPiece = __('Spot LED %s lm (%s V)', fmt(spot, 0), fmt(u, 0));
            qtePiece = nb; detailPiece = __('%s × %s lm · ≈ %s W', nb, fmt(spot, 0), fmt(watts, 0));
        }
        out('ecl-w', fmt(watts, 0) + ' W');
        var wh = watts * heures;
        out('ecl-w-detail', heures > 0 ? __('%s Wh/jour (%s h) · %s Ah/jour sous %s V', fmt(wh, 0), fmt(heures, 1), fmt(wh / u, 1), fmt(u, 0)) : __('Indiquez les heures d\'allumage pour obtenir l\'énergie par jour.'));
        setMateriel('ecl-spots', nomPiece, qtePiece, detailPiece);
    }

    // --- Chauffage

    if ($('cha-l')) {
        ['cha-l', 'cha-w', 'cha-h', 'cha-r', 'cha-tint', 'cha-text', 'cha-fen', 'cha-heures', 'cha-pont', 'cha-n', 'cha-ufen', 'cha-charge', 'cha-marge'].forEach(function (id) { wireValueInput(id + '-display', id); });
    }

    var CHAUFFAGES = [2, 4, 6]; // puissances courantes (kW) : chauffage d'air 2 kW, combiné 4 ou 6 kW

    function computeChauffage() {
        if (!$('cha-l')) return;
        syncCurseurs([['cha-l', 2], ['cha-w', 2], ['cha-h', 2], ['cha-r', 2], ['cha-tint', 1], ['cha-text', 1], ['cha-fen', 1], ['cha-heures', 1], ['cha-pont', 0], ['cha-n', 1], ['cha-ufen', 1], ['cha-charge', 0], ['cha-marge', 0]]);
        var l = val('cha-l'), w = val('cha-w'), h = val('cha-h');
        var dT = val('cha-tint') - val('cha-text');
        var panneau = document.querySelector('[data-outil="chauffage"] [data-wva-resultat]');
        if (panneau) panneau.classList.remove('is-danger');
        if (!(l > 0 && w > 0 && h > 0)) {
            out('cha-pertes', '—'); out('cha-pertes-detail', __('Renseignez les dimensions.'));
            out('cha-conseil', '—'); out('cha-conseil-detail', ''); out('cha-conso', '—'); out('cha-conso-detail', '');
            ['env', 'fen', 'air', 'total', 'marge', 'puissance'].forEach(function (k) { out('cha-d-' + k, '—'); });
            return;
        }
        if (!(dT > 0)) {
            out('cha-pertes', '0 W'); out('cha-pertes-detail', __('La température extérieure est supérieure à celle visée : pas de chauffage nécessaire.'));
            out('cha-conseil', '—'); out('cha-conseil-detail', ''); out('cha-conso', '—'); out('cha-conso-detail', '');
            ['env', 'fen', 'air', 'total', 'marge', 'puissance'].forEach(function (k) { out('cha-d-' + k, '—'); });
            return;
        }
        var surfaceTotale = 2 * (l * w + l * h + w * h);
        var surfaceFen = Math.min(val('cha-fen'), surfaceTotale);
        var surfaceOpaque = surfaceTotale - surfaceFen;
        var hEnv = coeffU(val('cha-r')) * surfaceOpaque * (1 + val('cha-pont') / 100);
        var hFen = val('cha-ufen') * surfaceFen;
        var hAir = 0.34 * l * w * h * val('cha-n');
        var pEnv = hEnv * dT, pFen = hFen * dT, pAir = hAir * dT;
        var pertes = pEnv + pFen + pAir;
        var marge = pertes * val('cha-marge') / 100;
        var puissance = pertes + marge;

        var watts = function (n) { return fmt(n, 0) + ' W'; };
        out('cha-d-env', watts(pEnv)); out('cha-d-fen', watts(pFen)); out('cha-d-air', watts(pAir));
        out('cha-d-total', watts(pertes));
        out('cha-d-marge-pct', fmt(val('cha-marge'), 0)); out('cha-d-marge', '+ ' + watts(marge));
        out('cha-d-puissance', watts(puissance));

        out('cha-pertes', watts(pertes));
        out('cha-pertes-detail', __('%s W/K · écart de %s · enveloppe de %s', fmt(hEnv + hFen + hAir, 1), dTxt(dT, 0), ufmt('area', surfaceTotale, 1)));
        var kw = puissance / 1000;
        var palier = CHAUFFAGES.filter(function (p) { return p >= kw; })[0];
        if (palier) {
            out('cha-conseil', fmt(palier, 0) + ' kW');
            out('cha-conseil-detail', __('Besoin de %s kW avec la marge : prenez le palier courant au-dessus.', fmt(kw, 2)));
        } else {
            out('cha-conseil', '> ' + fmt(CHAUFFAGES[CHAUFFAGES.length - 1], 0) + ' kW');
            out('cha-conseil-detail', __('Besoin de %s kW : isolez davantage ou prévoyez deux appareils.', fmt(kw, 2)));
            if (panneau) panneau.classList.add('is-danger');
        }
        var kwh = pertes * val('cha-charge') / 100 * val('cha-heures') / 1000;
        if (kwh > 0) {
            out('cha-conso', __('≈ %s/jour', ufmt('volume', kwh / (9.96 * 0.85), 1)));
            out('cha-conso-detail', __('de diesel, ou ≈ %s de gaz · %s kWh de chaleur par jour', ufmt('mass', kwh / (12.8 * 0.85), 2), fmt(kwh, 1)));
        } else {
            out('cha-conso', '—'); out('cha-conso-detail', __('Indiquez les heures de chauffage et la charge moyenne.'));
        }
    }

    // --- Réserve d'eau

    if ($('eau-pers')) {
        ['eau-pers', 'eau-jours', 'eau-boire', 'eau-hyg', 'eau-douches', 'eau-ldouche', 'eau-cap', 'eau-marge', 'eau-wc', 'eau-grises'].forEach(function (id) { wireValueInput(id + '-display', id); });
    }

    var RESERVOIRS = [10, 20, 25, 30, 40, 60, 80, 100, 120, 150, 200]; // formats courants (L)

    function computeEau() {
        if (!$('eau-pers')) return;
        syncCurseurs([['eau-pers', 0], ['eau-jours', 0], ['eau-boire', 1], ['eau-hyg', 1], ['eau-douches', 1], ['eau-ldouche', 0], ['eau-cap', 0], ['eau-marge', 0], ['eau-wc', 1], ['eau-grises', 0]]);
        var pers = val('eau-pers'), jours = val('eau-jours');
        var parPers = val('eau-boire') + val('eau-hyg') + val('eau-wc') + val('eau-douches') * val('eau-ldouche');
        var quotidien = pers * parPers;
        if (!(quotidien > 0) || !(jours > 0)) {
            ['conso', 'propre', 'grises', 'poids'].forEach(function (k) { out('eau-' + k, '—'); out('eau-' + k + '-detail', ''); });
            out('eau-conso-detail', __('Renseignez les personnes, l\'autonomie et la consommation.'));
            setMateriel('eau-propre', ''); setMateriel('eau-grises', '');
            return;
        }
        var palier = function (litres) { return RESERVOIRS.filter(function (r) { return r >= litres; })[0]; };
        var propre = quotidien * jours * (1 + val('eau-marge') / 100);
        var grisesJour = pers * (val('eau-hyg') + val('eau-douches') * val('eau-ldouche')) * val('eau-grises') / 100;
        var grises = grisesJour * jours;
        out('eau-conso', __('%s/jour', ufmt('volume', quotidien, 0)));
        out('eau-conso-detail', __('≈ %s par personne', ufmt('volume', parPers, 1)));

        var conseil = function (r) {
            return r ? __('réservoir de %s conseillé', ufmt('volume', r, 0))
                : __('au-delà de %s : plusieurs réservoirs', ufmt('volume', RESERVOIRS[RESERVOIRS.length - 1], 0));
        };
        var rp = palier(propre);
        out('eau-propre', ufmt('volume', propre, 0));
        var detailPropre = conseil(rp);
        var cap = val('eau-cap');
        if (cap > 0) detailPropre += ' · ' + __('votre réservoir de %s tient %s', ufmt('volume', cap, 0), _n('%2$s jour', '%2$s jours', plN(cap / quotidien), fmt(cap / quotidien, 1)));
        out('eau-propre-detail', detailPropre);

        var rg = palier(grises);
        out('eau-grises', ufmt('volume', grises, 0));
        out('eau-grises-detail', grises > 0 ? conseil(rg) + ' · ' + __('%s par jour', ufmt('volume', grisesJour, 0)) : __('Aucun rejet d\'eau grise.'));
        out('eau-poids', ufmt('mass', propre, 0));
        out('eau-poids-detail', __('réservoir plein (1 L = 1 kg)'));

        setMateriel('eau-propre', rp ? __('Réservoir d\'eau propre %s', ufmt('volume', rp, 0)) : '', 1, __('%s à emporter pour %s', ufmt('volume', propre, 0), _n('%2$s jour', '%2$s jours', plN(jours), fmt(jours, 0))));
        setMateriel('eau-grises', grises > 0 && rg ? __('Réservoir d\'eaux grises %s', ufmt('volume', rg, 0)) : '', 1, __('%s à stocker', ufmt('volume', grises, 0)));
    }

    // --- Disjoncteur différentiel

    if ($('dif-autres')) {
        ['dif-autres', 'dif-simult'].forEach(function (id) { wireValueInput(id + '-display', id); });
        wireTension('dif-quai', 'dif-quai', '10');
    }

    var CALIBRES = [6, 10, 16, 20, 25, 32]; // disjoncteurs divisionnaires courants (A)
    var SECTIONS_230V = { 6: 1.5, 10: 1.5, 16: 1.5, 20: 2.5, 25: 4, 32: 6 }; // NF C 15-100 : section mini par calibre (mm²)

    function computeDifferentiel() {
        if (!$('dif-autres')) return;
        syncCurseurs([['dif-autres', 0], ['dif-simult', 0]]);
        var panneau = document.querySelector('[data-outil="differentiel"] [data-wva-resultat]');
        var banniere = document.querySelector('[data-outil="differentiel"] .wva-banniere');
        [panneau, banniere].forEach(function (el) { if (el) el.classList.remove('is-danger'); });
        out('dif-banniere', '');
        var watts = val('dif-autres');
        document.querySelectorAll('[data-dif-w]').forEach(function (cb) { if (cb.checked) watts += Number(cb.getAttribute('data-dif-w')); });
        watts = watts * val('dif-simult') / 100;
        if (!(watts > 0)) {
            out('dif-courant', '—'); out('dif-courant-detail', __('Cochez au moins un appareil.'));
            ['mcb', 'diff', 'cable'].forEach(function (k) { out('dif-' + k, '—'); out('dif-' + k + '-detail', ''); });
            setMateriel('dif-disj', '');
            return;
        }
        var i = watts / 230, quai = val('dif-quai');
        out('dif-courant', fmt(i, 1) + ' A');
        out('dif-courant-detail', __('%s W à 230 V', fmt(watts, 0)) + (quai > 0 ? ' · ' + __('prise de quai de %s A', fmt(quai, 0)) : ''));
        var calibre = CALIBRES.filter(function (c) { return c >= i; })[0];
        if (!calibre) {
            out('dif-mcb', '> 32 A'); out('dif-mcb-detail', __('Courant trop élevé pour un circuit unique : répartissez les appareils sur plusieurs circuits.'));
            out('dif-diff', '—'); out('dif-diff-detail', ''); out('dif-cable', '—'); out('dif-cable-detail', '');
            if (banniere) banniere.classList.add('is-danger');
            if (panneau) panneau.classList.add('is-danger');
            out('dif-banniere', __('Au-delà de 32 A, ce n\'est plus un circuit de van : divisez en plusieurs circuits protégés.'));
            setMateriel('dif-disj', '');
            return;
        }
        var courbe = $('dif-ond').checked ? 'B' : 'C';
        out('dif-mcb', __('%s A, courbe %s', calibre, courbe));
        out('dif-mcb-detail', courbe === 'B' ? __('Courbe B : un convertisseur fournit un faible courant de court-circuit, la courbe C pourrait ne pas déclencher.') : __('Courbe C : usage général (moteurs, chargeurs, compresseur de frigo).'));
        var calDiff = calibre <= 25 ? 25 : 40;
        out('dif-diff', '30 mA · ' + __('type A'));
        out('dif-diff-detail', __('calibre %s A au moins · type A recommandé avec chargeur ou convertisseur électroniques', calDiff));
        var section = SECTIONS_230V[calibre];
        out('dif-cable', fmt(section, 1) + ' mm²');
        out('dif-cable-detail', __('section minimale pour un disjoncteur de %s A (cuivre, hors chute de tension)', calibre));

        if (quai > 0 && i > quai) {
            if (banniere) banniere.classList.add('is-danger');
            if (panneau) panneau.classList.add('is-danger');
            out('dif-banniere', __('Ces appareils (%s A) dépassent la prise de quai (%s A) : la borne coupera. Réduisez les appareils simultanés ou choisissez une borne plus puissante.', fmt(i, 1), fmt(quai, 0)));
        } else if (quai > 0 && i > quai * 0.8) {
            out('dif-banniere', __('Vous approchez la limite de la prise de quai (%s A).', fmt(quai, 0)));
        }
        setMateriel('dif-disj', __('Disjoncteur différentiel %s A courbe %s 30 mA type A', calibre, courbe), 1, __('%s A · courbe %s · 30 mA · type A · pouvoir de coupure 3 kA', calibre, courbe));
    }

    // --- Ventilation et condensation

    if ($('ven-l')) {
        ['ven-l', 'ven-w', 'ven-h', 'ven-r', 'ven-pers', 'ven-tint', 'ven-hr', 'ven-text', 'ven-hrext', 'ven-dispo'].forEach(function (id) { wireValueInput(id + '-display', id); });
        wireTension('ven-sit', 'ven-sit', 'nuit');
    }

    function computeVentilation() {
        if (!$('ven-l')) return;
        syncCurseurs([['ven-l', 2], ['ven-w', 2], ['ven-h', 2], ['ven-r', 2], ['ven-pers', 0], ['ven-tint', 1], ['ven-hr', 0], ['ven-text', 1], ['ven-hrext', 0], ['ven-dispo', 0]]);
        var panneau = document.querySelector('[data-outil="ventilation"] [data-wva-resultat]');
        var banniere = document.querySelector('[data-outil="ventilation"] .wva-banniere');
        var carteDebit = document.querySelector('[data-ven-carte-debit]'), carteParoi = document.querySelector('[data-ven-carte-paroi]');
        [panneau, banniere].forEach(function (el) { if (el) el.classList.remove('is-danger'); });
        setState(carteDebit, null); setState(carteParoi, null);
        out('ven-banniere', '');

        var tint = val('ven-tint'), hr = val('ven-hr'), text = val('ven-text'), hrExt = val('ven-hrext');
        var volume = val('ven-l') * val('ven-w') * val('ven-h');
        var vapeur = val('ven-pers') * ($('ven-sit').value === 'jour' ? 55 : 40) + ($('ven-cuis').checked ? 180 : 0) + ($('ven-linge').checked ? 250 : 0);
        out('ven-vapeur', fmt(vapeur, 0) + ' g/h');
        out('ven-vapeur-detail', _n('%d personne', '%d personnes', Math.round(val('ven-pers'))) + ($('ven-cuis').checked ? ' ' + __('+ cuisine') : '') + ($('ven-linge').checked ? ' ' + __('+ linge') : ''));

        // Point de rosée de l'air intérieur et température de la face intérieure des parois :
        // il y a condensation dès que la paroi est plus froide que le point de rosée.
        var rosee = pointDeRosee(tint, hr);
        out('ven-rosee', ufmt('temp', rosee, 1));
        out('ven-rosee-detail', __('air à %s et %s %% d\'humidité', ufmt('temp', tint, 1), fmt(hr, 0)));
        var tParoi = tint - coeffU(val('ven-r')) * (tint - text) * 0.13;
        var marge = tParoi - rosee;
        out('ven-paroi', ufmt('temp', tParoi, 1));
        var messages = [];
        var danger = false;
        if (marge < 0) {
            setState(carteParoi, 'danger'); danger = true;
            out('ven-paroi-detail', __('Condensation : %s sous le point de rosée', dTxt(-marge, 1)));
            messages.push(__('Risque de condensation sur les parois : isolez davantage ou réduisez l\'humidité de l\'air.'));
        } else if (marge < 2) {
            setState(carteParoi, 'warn');
            out('ven-paroi-detail', __('Marge faible : %s au-dessus du point de rosée', dTxt(marge, 1)));
        } else {
            setState(carteParoi, 'ok');
            out('ven-paroi-detail', __('Marge de %s au-dessus du point de rosée', dTxt(marge, 1)));
        }

        // Débit d'air extérieur à renouveler pour évacuer la vapeur produite : vapeur ÷ (humidité absolue
        // visée à l'intérieur − humidité absolue de l'air entrant).
        var ecart = humiditeAbsolue(tint, hr) - humiditeAbsolue(text, hrExt);
        var dispo = val('ven-dispo');
        if (!(ecart > 0.3)) {
            out('ven-debit', '—');
            out('ven-debit-detail', __('L\'air extérieur est aussi chargé en humidité que l\'intérieur visé : aérer n\'évacue plus rien.'));
            setState(carteDebit, 'danger'); danger = true;
            messages.push(__('L\'air extérieur est trop humide pour assécher l\'intérieur par aération : chauffez ou utilisez un déshumidificateur.'));
        } else {
            var debit = vapeur / ecart;
            out('ven-debit', fmt(debit, 0) + ' m³/h');
            out('ven-debit-detail', (volume > 0 ? _n('≈ %2$s renouvellement par heure (volume de %3$s)', '≈ %2$s renouvellements par heure (volume de %3$s)', plN(debit / volume), fmt(debit / volume, 1), ufmt('vol_m3', volume, 1)) : __('Indiquez les dimensions pour obtenir les renouvellements par heure.')));
            if (dispo > 0) {
                if (dispo >= debit) {
                    setState(carteDebit, 'ok');
                    messages.push(__('Votre ventilation (%s m³/h) suffit pour ce besoin.', fmt(dispo, 0)));
                } else {
                    setState(carteDebit, 'danger'); danger = true;
                    messages.push(__('Votre ventilation (%s m³/h) est insuffisante : il manque %s m³/h.', fmt(dispo, 0), fmt(debit - dispo, 0)));
                }
            }
        }
        out('ven-banniere', messages.join(' '));
        if (danger) {
            if (banniere) banniere.classList.add('is-danger');
            if (panneau) panneau.classList.add('is-danger');
        }
    }

    // ---------------------------------------------------------------- Calculs enregistrés

    // Instantané nommé des champs data-persist (et des lignes state.rows le cas échéant, bilan et
    // aeration) de l'outil courant, enregistré en base pour le véhicule actif (table
    // outils_sauvegardes, voir outils_sauvegarde_create() dans OutilsController.php). Un seul bloc,
    // générique à tous les calculateurs : voir data-outil-save dans views/outils/show.php.
    var saveBlock = document.querySelector('[data-outil-save]');
    if (saveBlock) {
        var saveOutilId = saveBlock.getAttribute('data-outil-save');
        // Ancien stockage (navigateur), importé en base plus bas puis vidé.
        var SAVE_KEY = 'outils:saved:' + saveOutilId;
        var savedList = [];
        try { savedList = JSON.parse(document.getElementById('outils-sauvegardes').textContent || '[]'); } catch (e) {}
        var saveCsrfMeta = document.querySelector('meta[name="csrf-token"]');
        var saveCsrf = saveCsrfMeta ? saveCsrfMeta.getAttribute('content') : '';

        function postSauvegarde(chemin, params) {
            var body = new URLSearchParams(params || {});
            body.set('_csrf', saveCsrf);
            return fetch(url(chemin), { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status)); })
                .then(function (j) { return j && j.ok ? j : Promise.reject(new Error('refusé')); });
        }

        function triParDate() {
            savedList.sort(function (a, b) { return (Date.parse(b.savedAt) || 0) - (Date.parse(a.savedAt) || 0) || b.id - a.id; });
        }

        function collectFields() {
            var fields = {};
            document.querySelectorAll('[data-outil="' + saveOutilId + '"] [data-persist]').forEach(function (el) {
                fields[el.id] = el.type === 'checkbox' ? el.checked : el.value;
            });
            // wva/cable : la bascule Watts↔Ampères n'a pas de champ data-persist propre, son état
            // vit uniquement dans state.fields (voir wireMode()) — à inclure explicitement, sinon
            // un calcul enregistré en mode "Ampères → Watts" rechargerait toujours en Watts.
            var modeKey = 'mode-' + saveOutilId;
            if (state.fields[modeKey] !== undefined) fields[modeKey] = state.fields[modeKey];
            return fields;
        }

        function applyFields(fields) {
            Object.keys(fields || {}).forEach(function (id) {
                state.fields[id] = fields[id];
                var el = $(id);
                if (!el) return; // ex. "mode-wva" : pas un élément du DOM, juste un état
                if (el.type === 'checkbox') { el.checked = fields[id]; } else if (el.type === 'range') { setSliderValue(el, fields[id]); } else { el.value = fields[id]; }
            });
        }

        // Après applyFields(), les champs sous-jacents (tension, mode) sont à jour mais les
        // boutons segmentés (.wva-segment) et les blocs Watts/Ampères affichés-masqués ne le sont
        // pas : eux ne se mettent à jour que via les sélecteurs des boutons (clic), jamais en
        // modifiant directement une valeur. On les rejoue ici pour resynchroniser l'affichage.
        function resyncToolUi() {
            // Tous les groupes de boutons à choix unique (tension, technologie, région, calibres…),
            // d'après la valeur de leur champ caché — pas seulement la tension de l'outil.
            GROUPES_SEGMENTS.forEach(function (g) {
                var input = $(g.inputId);
                if (!input) return;
                document.querySelectorAll('[data-tension-group="' + g.name + '"] .wva-segment').forEach(function (btn) {
                    btn.classList.toggle('active', btn.getAttribute('data-value') === String(input.value));
                });
            });
            var mode = state.fields['mode-' + saveOutilId];
            if (mode) {
                if (saveOutilId === 'wva' && wvaMode) wvaMode.set(mode);
                if (saveOutilId === 'cable' && cableMode) cableMode.set(mode);
                if (saveOutilId === 'diametre' && diaMode) diaMode.set(mode);
            }
        }

        function formatDate(iso) {
            var d = new Date(iso);
            return isNaN(d) ? '' : I18N.formatDate(d);
        }

        function renderSaved() {
            var countEl = document.getElementById('outil-save-count');
            if (countEl) countEl.textContent = savedList.length;
            var itemsEl = document.getElementById('outil-save-items');
            if (!itemsEl) return;
            itemsEl.innerHTML = '';
            savedList.forEach(function (entry) {
                var row = document.createElement('div');
                row.className = 'outil-save-item';
                var label = document.createElement('span');
                label.className = 'outil-save-item-label';
                label.textContent = entry.nom;
                var date = document.createElement('span');
                date.className = 'outil-save-item-date';
                date.textContent = formatDate(entry.savedAt);
                label.appendChild(date);
                var actions = document.createElement('div');
                actions.className = 'outil-save-item-actions';
                var loadBtn = document.createElement('button');
                loadBtn.type = 'button';
                loadBtn.className = 'btn btn-sm';
                loadBtn.textContent = __('Charger');
                loadBtn.addEventListener('click', function () {
                    applyFields(entry.fields);
                    resyncToolUi();
                    if (entry.rows) {
                        state.rows[saveOutilId] = JSON.parse(JSON.stringify(entry.rows));
                        renderRows(saveOutilId);
                    }
                    if (entry.bilanPieces) {
                        state.bilanPieces = JSON.parse(JSON.stringify(entry.bilanPieces));
                        renderPieceRows();
                    }
                    save();
                    compute();
                });
                var delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'btn btn-sm btn-icon';
                delBtn.title = __('Supprimer');
                delBtn.setAttribute('aria-label', __('Supprimer « %s »', entry.nom));
                delBtn.innerHTML = ICON_TRASH;
                delBtn.addEventListener('click', function () {
                    postSauvegarde('/outils/sauvegardes/' + entry.id + '/supprimer').then(function () {
                        savedList = savedList.filter(function (e) { return e.id !== entry.id; });
                        renderSaved();
                    }).catch(function () { alert(__('Suppression impossible : vérifiez votre connexion et réessayez.')); });
                });
                // Renommer : le libellé laisse place à un champ, validé par Entrée ou en quittant le
                // champ, annulé par Échap (ou si le nom est vide ou inchangé).
                var renBtn = document.createElement('button');
                renBtn.type = 'button';
                renBtn.className = 'btn btn-sm btn-icon';
                renBtn.title = __('Renommer');
                renBtn.setAttribute('aria-label', __('Renommer « %s »', entry.nom));
                renBtn.innerHTML = ICON_PENCIL;
                renBtn.addEventListener('click', function () {
                    var champ = document.createElement('input');
                    champ.type = 'text';
                    champ.maxLength = 60;
                    champ.value = entry.nom;
                    champ.className = 'outil-save-item-input';
                    champ.setAttribute('aria-label', __('Nouveau nom'));
                    row.replaceChild(champ, label);
                    renBtn.disabled = true;
                    champ.focus();
                    champ.select();
                    var fini = false;
                    function terminer(valider) {
                        if (fini) return;
                        fini = true;
                        var nom = champ.value.trim();
                        if (!valider || nom === '' || nom === entry.nom) { renderSaved(); return; }
                        champ.disabled = true;
                        postSauvegarde('/outils/sauvegardes/' + entry.id + '/renommer', { nom: nom }).then(function (j) {
                            entry.nom = j.nom || nom;
                            renderSaved();
                        }).catch(function () {
                            alert(__('Renommage impossible : vérifiez votre connexion et réessayez.'));
                            renderSaved();
                        });
                    }
                    champ.addEventListener('keydown', function (e) {
                        if (e.key === 'Enter') { e.preventDefault(); terminer(true); }
                        if (e.key === 'Escape') { e.preventDefault(); terminer(false); }
                    });
                    champ.addEventListener('blur', function () { terminer(true); });
                });
                actions.appendChild(loadBtn);
                actions.appendChild(renBtn);
                actions.appendChild(delBtn);
                row.appendChild(label);
                row.appendChild(actions);
                itemsEl.appendChild(row);
            });
        }

        var saveBtn = document.getElementById('outil-save-btn');
        var saveNom = document.getElementById('outil-save-nom');
        if (saveBtn && saveNom) {
            saveBtn.addEventListener('click', function () {
                var nom = saveNom.value.trim();
                if (!nom) { saveNom.focus(); return; }
                var instantane = {
                    fields: collectFields(),
                    rows: state.rows[saveOutilId] ? JSON.parse(JSON.stringify(state.rows[saveOutilId])) : null,
                    // Bilan : heures/cycle des consommateurs issus des pièces (voir renderPieceRows()).
                    bilanPieces: saveOutilId === 'bilan' ? JSON.parse(JSON.stringify(state.bilanPieces)) : null
                };
                saveBtn.disabled = true;
                postSauvegarde('/outils/' + saveOutilId + '/sauvegardes', { nom: nom, donnees: JSON.stringify(instantane) }).then(function (j) {
                    savedList.unshift({ id: j.id, nom: nom, savedAt: j.savedAt, fields: instantane.fields, rows: instantane.rows, bilanPieces: instantane.bilanPieces });
                    saveNom.value = '';
                    renderSaved();
                    var panneauSauver = saveBtn.closest('.outil-flottant-panneau');
                    if (panneauSauver) {
                        panneauSauver.hidden = true;
                        var declencheur = document.querySelector('[data-flottant-menu="' + panneauSauver.id + '"]');
                        if (declencheur) declencheur.setAttribute('aria-expanded', 'false');
                    }
                }).catch(function () {
                    alert(__('Enregistrement impossible : vérifiez votre connexion et réessayez.'));
                }).then(function () { saveBtn.disabled = false; });
            });
            saveNom.addEventListener('keydown', function (e) { if (e.key === 'Enter') saveBtn.click(); });
        }
        renderSaved();

        // Calculs enregistrés avant le passage à la base : importés un par un (du plus ancien au plus
        // récent, date d'origine conservée) sur le véhicule affiché, puis retirés du navigateur. Ce qui
        // n'a pas pu partir y est remis, pour une nouvelle tentative à la prochaine visite.
        var aImporter = [];
        try { aImporter = JSON.parse(localStorage.getItem(SAVE_KEY) || '[]'); } catch (e) {}
        if (Array.isArray(aImporter) && aImporter.length) {
            try { localStorage.removeItem(SAVE_KEY); } catch (e) {}
            var file = aImporter.slice().reverse();
            var importerSuivant = function () {
                var e = file[0];
                if (!e) return;
                postSauvegarde('/outils/' + saveOutilId + '/sauvegardes', {
                    nom: e.nom,
                    donnees: JSON.stringify({ fields: e.fields || {}, rows: e.rows || null, bilanPieces: e.bilanPieces || null }),
                    saved_at: e.savedAt || ''
                }).then(function (j) {
                    file.shift();
                    savedList.push({ id: j.id, nom: e.nom, savedAt: j.savedAt, fields: e.fields || {}, rows: e.rows || null, bilanPieces: e.bilanPieces || null });
                    triParDate();
                    renderSaved();
                    importerSuivant();
                }).catch(function () {
                    try { localStorage.setItem(SAVE_KEY, JSON.stringify(file.slice().reverse())); } catch (err) {}
                });
            };
            importerSuivant();
        }
    }

    // ---------------------------------------------------------------- Curseurs à échelle progressive

    // Les curseurs à grande plage dont les petites valeurs sont les plus courantes dans un van (puissances, courants, capacités)
    // reçoivent un curseur visible à échelle progressive : sa position (0-1000) vaut la racine cubique de la valeur rapportée au
    // maximum, si bien que les petites valeurs occupent la plus grande part de la piste. Le champ d'origine (même id), masqué,
    // reste la source du calcul, de la mémorisation et du catalogue ; le curseur visible le pilote, et compute() le replace
    // d'après lui (chargement, catalogue, calcul enregistré, saisie dans le champ). Repères : valeurs marquées sous la piste.
    var PAS_PROGRESSIFS = {
        w: function (v) { return v < 100 ? 1 : (v < 1000 ? 5 : 10); },
        a: function (v) { return v < 10 ? 0.1 : (v < 100 ? 0.5 : 1); }
    };
    var PROGRESSIFS = {
        'wva-p': { unite: 'W', pas: 'w', reperes: [0, 100, 1000, 5000] },
        'wva-i': { unite: 'A', pas: 'a', reperes: [0, 10, 100, 500] },
        'cable-i': { unite: 'A', pas: 'a', reperes: [0, 10, 50, 300] },
        'cable-w': { unite: 'W', pas: 'w', reperes: [0, 100, 1000, 5000] },
        'fus-i': { unite: 'A', pas: 'a', reperes: [0, 10, 50, 300] },
        'dif-autres': { unite: 'W', pas: 'w', reperes: [0, 100, 500, 3000] },
        'batt-wh': { unite: 'Wh', pas: 'w', reperes: [0, 500, 2000, 10000] },
        'sol-wh': { unite: 'Wh', pas: 'w', reperes: [0, 500, 2000, 10000] },
        'sol-wc': { unite: 'Wc', pas: 'w', reperes: [0, 100, 400, 2000] },
        'rech-ah': { unite: 'Ah', pas: 'w', reperes: [0, 100, 300, 1000] },
        'rech-sol-wc': { unite: 'Wc', pas: 'w', reperes: [0, 100, 400, 1500] }
    };
    var curseursProgressifs = [];
    function maxProgressif(p) {
        var m = parseFloat(p.reel.max);
        return isFinite(m) && m > 0 ? m : p.max0;
    }
    function progressifVersValeur(p, pos) {
        var v = maxProgressif(p) * Math.pow(pos / 1000, 3);
        var pas = PAS_PROGRESSIFS[p.pas](v);
        return Math.min(maxProgressif(p), round(Math.round(v / pas) * pas, 1));
    }
    function valeurVersProgressif(p, v) {
        var max = maxProgressif(p);
        return Math.round(1000 * Math.cbrt(Math.max(0, Math.min(max, v)) / max));
    }
    function syncCurseursProgressifs() {
        curseursProgressifs.forEach(function (p) {
            var v = parseFloat(p.reel.value);
            if (!isFinite(v)) return;
            p.prox.setAttribute('aria-valuetext', fmt(v, 1) + ' ' + p.unite);
            if (Math.abs(progressifVersValeur(p, parseFloat(p.prox.value)) - v) < 0.05) return;
            p.prox.value = valeurVersProgressif(p, v);
            updateRangeFill(p.prox);
        });
    }
    Object.keys(PROGRESSIFS).forEach(function (id) {
        var reel = $(id);
        if (!reel || reel.type !== 'range') return;
        var def = PROGRESSIFS[id];
        var p = { reel: reel, unite: def.unite, pas: def.pas, max0: parseFloat(reel.max) || 100 };
        var bloc = reel.closest('.wva-block');
        var titre = bloc && bloc.querySelector('.wva-block-title');
        var prox = document.createElement('input');
        prox.type = 'range';
        prox.className = 'wva-slider';
        prox.min = 0; prox.max = 1000; prox.step = 1; prox.value = 0;
        prox.setAttribute('data-cb-curseur', id);
        if (titre) prox.setAttribute('aria-label', titre.textContent.trim());
        reel.step = 'any';
        reel.classList.add('cb-reel');
        reel.hidden = true;
        reel.parentNode.insertBefore(prox, reel.nextSibling);
        var echelle = prox.nextElementSibling;
        if (echelle && echelle.classList.contains('wva-slider-scale')) {
            echelle.classList.add('cb-echelle');
            echelle.innerHTML = def.reperes.map(function (r, i) {
                var fin = i === def.reperes.length - 1;
                var x = Math.round(1000 * Math.cbrt(r / def.reperes[def.reperes.length - 1])) / 10;
                return '<span class="' + (i === 0 ? 'is-debut' : (fin ? 'is-fin' : '')) + '" style="--x: ' + x + '%">' +
                    esc(fmt(r, 0)) + (i === 0 || fin ? ' ' + esc(def.unite) : '') + '</span>';
            }).join('');
        }
        p.prox = prox;
        prox.addEventListener('input', function () {
            setSliderValue(reel, progressifVersValeur(p, parseFloat(prox.value)));
        });
        curseursProgressifs.push(p);
    });

    // ---------------------------------------------------------------- Orchestration

    function compute() {
        syncCurseursProgressifs();
        computeWva();
        computeCable();
        computeBilan();
        computeBatterie();
        computeSolaire();
        computeCharge();
        computeAeration();
        computeDiametre();
        computeRecharge();
        computeOnduleur();
        computeFusible();
        computeFeutrine();
        computeIsolant();
        computeGaz();
        computeEclairage();
        computeChauffage();
        computeVentilation();
        computeEau();
        computeDifferentiel();
        majBoutonsValeur();
        majBoutonsVehicule();
    }

    document.querySelectorAll('[data-outil]').forEach(function (form) {
        form.addEventListener('input', compute);
        form.addEventListener('change', compute);
    });

    compute();
})();
