// Page Outils (views/outils/index.php) : calculateurs d'aménagement, entièrement côté navigateur.
// Chaque carte est un <form data-outil="..."> jamais soumis ; tout est recalculé à chaque saisie.
// Les valeurs des champs marqués data-persist et les lignes des tableaux (bilan énergétique,
// ouvertures d'aération) sont mémorisées dans localStorage, uniquement pour ce navigateur.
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
        { max: 5, haute: 75, basse: 10, libelle: 'moins de 5 m²' },
        { max: 10, haute: 100, basse: 15, libelle: 'entre 5 et 10 m²' },
        { max: 15, haute: 125, basse: 20, libelle: 'entre 10 et 15 m²' },
        { max: 20, haute: 150, basse: 25, libelle: 'entre 15 et 20 m²' }
    ];

    // Bilan : Wh/jour = qté × puissance × heures d'usage × cycle. Le cycle est la part du temps
    // où l'appareil consomme réellement sa puissance nominale — 100 % pour une lampe, mais un
    // réfrigérateur à compresseur branché 24 h/24 ne fait tourner son compresseur qu'une partie
    // du temps (environ 25 à 40 % selon la température extérieure et l'isolation).
    var DEFAULT_ROWS = {
        bilan: [
            { nom: 'Réfrigérateur à compresseur', qte: 1, w: 55, h: 24, cycle: 30 },
            { nom: 'Éclairage LED', qte: 1, w: 12, h: 4, cycle: 100 },
            { nom: 'Pompe à eau', qte: 1, w: 60, h: 0.25, cycle: 100 },
            { nom: 'Recharge téléphones (USB)', qte: 2, w: 15, h: 2, cycle: 100 },
            { nom: 'Ventilateur de toit', qte: 1, w: 30, h: 3, cycle: 100 }
        ],
        aeration: [
            { nom: 'Grille basse', pos: 'basse', qte: 1, d: '', l: '', pct: 100 },
            { nom: 'Lanterneau', pos: 'haute', qte: 1, d: '', l: '', pct: 100 }
        ]
    };

    // ---------------------------------------------------------------- Utilitaires

    function $(id) { return document.getElementById(id); }

    function num(el) {
        if (!el) return NaN;
        var v = parseFloat(String(el.value).replace(',', '.'));
        return isNaN(v) ? NaN : v;
    }

    function fmt(n, dec) {
        if (!isFinite(n)) return '—';
        return n.toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: dec === undefined ? 1 : dec });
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

    var state = { fields: {}, rows: {}, linked: {} };
    try {
        var saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
        if (saved && typeof saved === 'object') {
            state.fields = saved.fields || {};
            state.rows = saved.rows || {};
            state.linked = saved.linked || {};
        }
    } catch (e) {}

    // Ancienne ligne par défaut du réfrigérateur (45 W × 10 h, avant l'ajout du cycle) encore
    // mémorisée telle quelle : remplacée par la nouvelle estimation (55 W, 24 h, 30 %).
    (state.rows.bilan || []).forEach(function (r) {
        if (r.nom === 'Réfrigérateur à compresseur' && String(r.w) === '45' && String(r.h) === '10' && r.cycle === undefined) {
            r.w = 55; r.h = 24; r.cycle = 30;
        }
    });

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
            return '<td><input type="text" data-k="nom" value="' + esc(r.nom) + '" aria-label="Appareil"></td>' +
                '<td class="num"><input type="number" data-k="qte" step="1" min="0" value="' + esc(r.qte) + '" aria-label="Quantité"></td>' +
                '<td class="num"><input type="number" data-k="w" step="any" min="0" value="' + esc(r.w) + '" aria-label="Puissance (W)"></td>' +
                '<td class="num"><input type="number" data-k="h" step="0.25" min="0" max="24" value="' + esc(r.h) + '" aria-label="Heures par jour"></td>' +
                '<td class="num"><input type="number" data-k="cycle" step="5" min="0" max="100" value="' + esc(r.cycle === undefined ? 100 : r.cycle) + '" aria-label="Cycle de fonctionnement (%)"></td>' +
                '<td class="num" data-row-out>—</td>';
        },
        aeration: function (r) {
            return '<td><input type="text" data-k="nom" value="' + esc(r.nom) + '" aria-label="Ouverture"></td>' +
                '<td><select data-k="pos" aria-label="Position">' +
                    '<option value="basse"' + (r.pos === 'basse' ? ' selected' : '') + '>Basse</option>' +
                    '<option value="haute"' + (r.pos === 'haute' ? ' selected' : '') + '>Haute</option>' +
                '</select></td>' +
                '<td class="num"><input type="number" data-k="qte" step="1" min="0" value="' + esc(r.qte) + '" aria-label="Quantité"></td>' +
                '<td class="num"><input type="number" data-k="d" step="any" min="0" value="' + esc(r.d) + '" aria-label="Diamètre ou longueur (mm)"></td>' +
                '<td class="num"><input type="number" data-k="l" step="any" min="0" value="' + esc(r.l) + '" placeholder="rond" aria-label="Largeur (mm)"></td>' +
                '<td class="num"><input type="number" data-k="pct" step="1" min="0" max="100" value="' + esc(r.pct) + '" aria-label="Passage libre (%)"></td>' +
                '<td class="num" data-row-out>—</td>';
        }
    };

    // Même tracé que icon('trash-2') dans helpers.php (lignes générées ici, côté navigateur).
    var ICON_TRASH = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<path d="M10 11v6" /><path d="M14 11v6" /><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" /><path d="M3 6h18" /><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" /></svg>';

    var EMPTY_ROW = {
        bilan: { nom: '', qte: 1, w: '', h: '', cycle: 100 },
        aeration: { nom: '', pos: 'basse', qte: 1, d: '', l: '', pct: 100 }
    };

    function esc(v) {
        return String(v === undefined || v === null ? '' : v)
            .replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    function renderRows(name) {
        var tbody = document.querySelector('[data-rows="' + name + '"]');
        if (!tbody) return;
        var rows = state.rows[name] || DEFAULT_ROWS[name];
        state.rows[name] = rows;
        tbody.innerHTML = '';
        rows.forEach(function (r, i) {
            var tr = document.createElement('tr');
            tr.innerHTML = ROW_TEMPLATES[name](r) +
                '<td class="num"><button type="button" class="btn btn-sm btn-icon" data-remove-row aria-label="Retirer la ligne" title="Retirer la ligne">' + ICON_TRASH + '</button></td>';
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
            var inputs = document.querySelectorAll('[data-rows="' + name + '"] tr:last-child input');
            if (inputs[0]) inputs[0].focus();
        });
    });

    renderRows('bilan');
    renderRows('aeration');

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
    function wireTension(name, inputId, defaut) {
        var select = segmentGroup('[data-tension-group="' + name + '"] .wva-segment', 'data-value', function (v) {
            $(inputId).value = v;
            state.fields[inputId] = v;
            save();
        });
        select($(inputId).value || defaut);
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
    // cas de Surface ↔ diamètre, où le champ non actif est recalculé à chaque frappe sans devoir
    // déclencher d'évènement 'input' (qui romprait le suivi du champ "pilote", voir diaDernier).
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
        display.addEventListener('input', function () {
            if (display.value === '' || display.value === '-') return;
            var v = parseFloat(display.value.replace(',', '.'));
            if (isFinite(v)) { setSliderValue(slider, v); compute(); }
        });
        display.addEventListener('change', function () {
            var min = parseFloat(slider.min), max = parseFloat(slider.max);
            var v = parseFloat(display.value.replace(',', '.'));
            if (!isFinite(v)) v = parseFloat(slider.value);
            v = Math.min(Math.max(v, min), max);
            setSliderValue(slider, v);
            compute();
        });
        display.addEventListener('keydown', function (e) { if (e.key === 'Enter') display.blur(); });
    }

    function syncDisplay(id, value) {
        var el = $(id);
        if (el && document.activeElement !== el) el.value = value;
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
            setWvaTension(parts[1]);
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
            out('wva-out-label', 'Ampères');
            out('wva-out-value', valid(p) ? fmt(i, 2) + ' A' : '—');
            out('wva-out-sub', '@ ' + fmt(u, 0) + 'V');
            out('wva-formule', valid(p) ? 'I = P / U = ' + fmt(p, 0) + ' / ' + fmt(u, 0) + ' = ' + fmt(i, 2) + ' A' : '');
        } else {
            p = u * i;
            out('wva-out-label', 'Watts');
            out('wva-out-value', valid(i) ? fmt(p, 0) + ' W' : '—');
            out('wva-out-sub', '@ ' + fmt(u, 0) + 'V');
            out('wva-formule', valid(i) ? 'P = U × I = ' + fmt(u, 0) + ' × ' + fmt(i, 2) + ' = ' + fmt(p, 0) + ' W' : '');
        }

        out('wva-va-value', valid(p) ? fmt(p, 0) + ' VA' : '—');

        if (!isFinite(p) || p <= 0) { out('wva-autres', ''); return; }
        out('wva-autres', 'Même appareil à d\'autres tensions : ' + [12, 24, 230].map(function (t) {
            return fmt(p / t, 2) + ' A en ' + t + ' V';
        }).join(' · '));
    }

    // ---------------------------------------------------------------- Section de câble

    // Calibres courants classés par famille de fusible, pour l'indication "Type" du résultat.
    var FUSE_TYPES = [
        { max: 30, label: 'Lame standard (ATO/ATC)' },
        { max: 80, label: 'MIDI' },
        { max: Infinity, label: 'ANL / MEGA' }
    ];
    function fuseType(calibre) {
        var t = FUSE_TYPES.find(function (t) { return calibre <= t.max; });
        return t ? t.label : '';
    }

    var cableMode;
    if ($('cable-u')) {
        cableMode = wireMode('cable', {
            a: document.querySelector('[data-cable-input="a"]'),
            w: document.querySelector('[data-cable-input="w"]')
        }, 'a');
        wireTension('cable', 'cable-u', 12);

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
                        window.showToast('success', (data.nom || 'Pièce') + ' ajoutée à vos pièces.', {
                            label: 'Modifier la pièce',
                            url: '/pieces/' + data.id + '/edit'
                        });
                    }
                })
                .catch(function () {
                    if (window.showToast) window.showToast('error', "Impossible d'ajouter la pièce, réessayez.");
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
        if (rougeNom) rougeNom.value = cableNomTxt ? cableNomTxt.replace('%pole%', 'rouge (+)') : '';
        if (noirNom) noirNom.value = cableNomTxt ? cableNomTxt.replace('%pole%', 'noir (−)') : '';
        if (fusibleNom) fusibleNom.value = fusibleNomTxt;
        // La longueur (m) va dans la quantité de la pièce, pas dans son nom (une pièce "6 mm²"
        // avec 3 en quantité, plutôt qu'un nom qui redirait "3 m").
        var rougeQte = document.querySelector('[data-materiel="cable-rouge-quantite"]');
        var noirQte = document.querySelector('[data-materiel="cable-noir-quantite"]');
        if (rougeQte) rougeQte.value = longueurNum || '';
        if (noirQte) noirQte.value = longueurNum || '';
        out('materiel-cable-detail', cableDetailTxt);
        out('materiel-fusible-detail', fusibleDetailTxt);
        out('materiel-rouge-label', longueurTxt ? 'Rouge - ' + longueurTxt : 'Rouge');
        out('materiel-noir-label', longueurTxt ? 'Noir - ' + longueurTxt : 'Noir');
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
            out('cable-section', '—'); out('cable-detail', 'Renseignez tous les champs.');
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
            out('cable-detail', 'Minimum calculé ' + fmt(sMin, 2) + ' mm²');
            out('cable-chute-v', '—'); out('cable-chute-pct', '');
            out('cable-perte', '—'); out('cable-resistance', '—');
            out('cable-banniere', 'Hors tableau : réduisez la longueur ou répartissez sur plusieurs circuits.');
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
        out('cable-detail', 'Minimum calculé ' + fmt(sMin, 2) + ' mm² · admissible ≈ ' + retenue[1] + ' A');
        out('cable-chute-v', fmt(chuteReelle, 2) + ' V');
        out('cable-chute-pct', fmt(chuteReelle / u * 100, 1) + ' % de ' + fmt(u, 0) + ' V');
        out('cable-perte', fmt(perte, 1) + ' W');
        out('cable-resistance', fmt(resistanceOhm * 1000, 1) + ' mΩ');
        out('cable-banniere', 'La section recommandée respecte la chute de tension admise.');

        if (fusibleBlock) fusibleBlock.hidden = !fusible;
        out('cable-fusible-calibre', fusible ? fmt(fusible, 0) + ' A' : '—');
        out('cable-fusible-type', fusible ? fuseType(fusible) : '');

        updateMateriel(
            'Câble batterie %pole% ' + fmt(retenue[0], 2) + ' mm² (' + fmt(u, 0) + ' V, ' + fmt(i, 1) + ' A)',
            fmt(retenue[0], 2) + ' mm² · ' + fmt(l, 1) + ' m',
            true,
            fusible ? 'Fusible ' + fmt(fusible, 0) + ' A – ' + fuseType(fusible) : '',
            fusible ? fmt(fusible, 0) + ' A · ' + fuseType(fusible) : 'Pas de calibre standard pour cette intensité.',
            !!fusible,
            fmt(l, 1) + ' m',
            l
        );
    }

    // ---------------------------------------------------------------- Bilan énergétique

    if ($('bilan-u')) wireTension('bilan-u', 'bilan-u', '12');

    var bilanWh = 0;

    function computeBilan() {
        var u = num($('bilan-u'));
        var rows = state.rows.bilan || [];
        var trs = document.querySelectorAll('[data-rows="bilan"] tr');
        bilanWh = 0;
        rows.forEach(function (r, idx) {
            var qte = rowNum(r, 'qte'), w = rowNum(r, 'w'), h = rowNum(r, 'h'), cycle = rowNum(r, 'cycle');
            if (!isFinite(cycle)) cycle = 100;
            var wh = (isFinite(qte) && isFinite(w) && isFinite(h)) ? qte * w * h * cycle / 100 : NaN;
            if (isFinite(wh)) bilanWh += wh;
            var cell = trs[idx] && trs[idx].querySelector('[data-row-out]');
            if (cell) cell.textContent = fmt(wh, 0);
        });
        out('bilan-wh', fmt(bilanWh, 0) + ' Wh / jour');
        out('bilan-ah', valid(u) ? '≈ ' + fmt(bilanWh / u, 1) + ' Ah / jour en ' + fmt(u) + ' V' : '');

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
        if (!valid(wh, jours, u, dod)) { out('batt-ah', '—'); out('batt-detail', ''); return; }
        var ah = wh * jours / (u * dod);
        out('batt-ah', fmt(Math.ceil(ah), 0) + ' Ah');
        out('batt-detail', fmt(wh * jours / 1000, 2) + ' kWh utiles sur ' + fmt(jours) + ' jour(s), soit ' +
            fmt(wh * jours / dod / 1000, 2) + ' kWh de capacité nominale en ' + fmt(u) + ' V.');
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

        var besoinWc = NaN;
        if (valid(wh) && isFinite(prodParWc) && prodParWc > 0) {
            besoinWc = wh / prodParWc;
            if (taille > 0) {
                var nbPanneaux = Math.ceil(besoinWc / taille);
                besoinWc = nbPanneaux * taille;
                out('sol-besoin', fmt(besoinWc, 0) + ' W');
                out('sol-detail', nbPanneaux + ' × ' + fmt(taille, 0) + ' W');
            } else {
                besoinWc = Math.ceil(besoinWc / 10) * 10;
                out('sol-besoin', fmt(besoinWc, 0) + ' Wc');
                out('sol-detail', '≈ ' + fmt(h, 1) + ' h équivalent plein soleil par jour, soit ' + fmt(prodParWc, 2) + ' Wh produits par Wc installé.');
            }
        } else {
            out('sol-besoin', '—');
            out('sol-detail', 'Indiquez un besoin journalier.');
        }

        if (valid(besoinWc, u)) {
            var courantRegul = besoinWc / u * 1.25;
            var calibreRegul = REGULATEURS.find(function (r) { return r >= courantRegul; });
            out('sol-regulateur', calibreRegul ? fmt(calibreRegul, 0) + ' A' : '> ' + fmt(REGULATEURS[REGULATEURS.length - 1], 0) + ' A');
            out('sol-regulateur-detail', '@ ' + fmt(u, 0) + ' V · besoin ≥ ' + fmt(courantRegul, 1) + ' A');
        } else {
            out('sol-regulateur', '—');
            out('sol-regulateur-detail', '');
        }

        var excedentBox = document.querySelector('[data-state-target="excedent"]');
        var banniere = document.querySelector('[data-outil="solaire"] [data-out="sol-banniere"]');
        var resultat = document.querySelector('[data-outil="solaire"] [data-wva-resultat]');
        if (valid(wc)) {
            var prod = wc * prodParWc;
            out('sol-prod-wh', fmt(prod, 0) + ' Wh');
            out('sol-prod-detail', 'Soleil effectif : ' + fmt(h, 1) + ' h/j');
            if (valid(wh)) {
                var excedent = prod - wh;
                out('sol-excedent', (excedent >= 0 ? '+' : '') + fmt(excedent, 0) + ' Wh');
                setState(excedentBox, excedent >= 0 ? 'ok' : 'danger');
                out('sol-banniere', excedent >= 0
                    ? 'Votre installation actuelle couvre le besoin journalier.'
                    : 'Production insuffisante : il manque ' + fmt(-excedent, 0) + ' Wh / jour.');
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
            out('sol-prod-detail', 'Indiquez la puissance déjà installée pour comparer.');
            out('sol-excedent', '—');
            setState(excedentBox, null);
            out('sol-banniere', '');
            if (banniere) banniere.classList.remove('is-danger');
            if (resultat) resultat.classList.remove('is-danger');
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
            out('cu-detail', 'Renseignez le PTAC et le poids à vide (ou complétez la fiche véhicule).');
            setState(result, null);
            return;
        }
        var zero = function (v) { return isFinite(v) && v > 0 ? v : 0; };
        var charges = zero(amenag) + zero(passagers) * CU_KG_PAR_PERSONNE + zero(eau) + zero(gaz) + zero(bagages);
        var chargeUtile = ptac - vide;
        var marge = chargeUtile - charges;
        out('cu-marge', (marge > 0 ? '+' : '') + fmt(marge, 0) + ' kg');
        out('cu-detail', 'Charge utile ' + fmt(chargeUtile, 0) + ' kg, dont ' + fmt(charges, 0) + ' kg utilisés (' +
            fmt(chargeUtile > 0 ? charges / chargeUtile * 100 : NaN, 0) + ' %). Masse estimée en charge : ' + fmt(vide + charges, 0) + ' kg.');
        setState(result, marge < 0 ? 'danger' : (marge < chargeUtile * 0.1 ? 'warn' : 'ok'));
    }

    // ---------------------------------------------------------------- Aération

    if ($('aer-longueur')) {
        wireTension('aer-pos', 'aer-haute-pos', 'toit');
        wireValueInput('aer-longueur-display', 'aer-longueur');
        wireValueInput('aer-largeur-display', 'aer-largeur');
    }

    // Dimensions hors tout reprises de la fiche véhicule (voir OutilsController::outils_show) :
    // même mécanique que "Reprendre le bilan" (data-from-bilan/data-sync), mais sans recalcul à
    // chaque compute() — contrairement au bilan, ces valeurs ne changent jamais pendant la session,
    // donc le bouton se contente de réappliquer data-vehicule-value posé au rendu PHP.
    function syncVehiculeBtn() {
        document.querySelectorAll('[data-sync-vehicule]').forEach(function (btn) {
            var brise = btn.getAttribute('data-sync-vehicule').split(',').some(function (id) {
                return state.linked['veh-' + id] === false;
            });
            btn.hidden = !brise;
        });
    }
    document.querySelectorAll('[data-from-vehicule]').forEach(function (el) {
        el.addEventListener('input', function () {
            state.linked['veh-' + el.id] = false;
            save();
            syncVehiculeBtn();
        });
    });
    document.querySelectorAll('[data-sync-vehicule]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.getAttribute('data-sync-vehicule').split(',').forEach(function (id) {
                var el = $(id);
                if (!el) return;
                el.value = el.getAttribute('data-vehicule-value');
                updateRangeFill(el);
                state.linked['veh-' + id] = true;
            });
            save();
            compute();
            syncVehiculeBtn();
        });
    });
    syncVehiculeBtn();

    function surfaceOuverture(r) {
        var d = rowNum(r, 'd'), l = rowNum(r, 'l'), qte = rowNum(r, 'qte'), pct = rowNum(r, 'pct');
        if (!isFinite(d) || d <= 0) return NaN;
        if (!isFinite(qte)) qte = 1;
        if (!isFinite(pct)) pct = 100;
        var mm2 = (isFinite(l) && l > 0) ? d * l : Math.PI * d * d / 4;
        return mm2 / 100 * qte * pct / 100;
    }

    // Exigences haute/basse (cm²) pour les dimensions saisies, ou null si incomplètes ou hors
    // tableau — affiche au passage le bloc "Surfaces minimales exigées".
    function exigencesAeration() {
        var l = num($('aer-longueur')), w = num($('aer-largeur'));
        if (!valid(l, w)) {
            out('aer-exigence', '—');
            out('aer-exigence-detail', 'Indiquez la longueur et la largeur hors tout.');
            return null;
        }
        var surface = l * w;
        var palier = AERATION_EXIGENCES.find(function (p) { return surface < p.max || (p.max === 20 && surface <= 20); });
        if (!palier) {
            out('aer-exigence', 'Hors tableau');
            out('aer-exigence-detail', 'Surface projetée de ' + fmt(surface, 2) + ' m² : au-delà de 20 m², consultez directement la norme.');
            return null;
        }
        var laterale = $('aer-haute-pos').value === 'laterale';
        var haute = palier.haute * (laterale ? 2 : 1);
        out('aer-exigence', 'Haute ' + fmt(haute, 0) + ' cm² · Basse ' + fmt(palier.basse, 0) + ' cm²');
        out('aer-exigence-detail', 'Surface projetée ' + fmt(surface, 2) + ' m² (' + palier.libelle + ')' +
            (laterale ? ', aération haute latérale : minimum doublé.' : ', aération haute en toit.'));
        return { haute: haute, basse: palier.basse };
    }

    function computeAeration() {
        if (!$('aer-longueur')) return;
        syncDisplay('aer-longueur-display', round(num($('aer-longueur')), 2));
        syncDisplay('aer-largeur-display', round(num($('aer-largeur')), 2));

        var totals = { basse: 0, haute: 0 };
        var trs = document.querySelectorAll('[data-rows="aeration"] tr');
        (state.rows.aeration || []).forEach(function (r, idx) {
            var s = surfaceOuverture(r);
            if (isFinite(s)) totals[r.pos === 'haute' ? 'haute' : 'basse'] += s;
            var cell = trs[idx] && trs[idx].querySelector('[data-row-out]');
            if (cell) cell.textContent = fmt(s, 1);
        });

        var exigences = exigencesAeration();
        var panel = document.querySelector('[data-outil="aeration"] [data-wva-resultat]');
        var pire = null;

        ['basse', 'haute'].forEach(function (pos) {
            var req = exigences ? exigences[pos] : NaN;
            var box = document.querySelector('[data-outil="aeration"] [data-state-target="' + pos + '"]');
            out('aer-' + pos, fmt(totals[pos], 1) + ' cm²');
            if (!valid(req)) {
                out('aer-' + pos + '-detail', 'Exigence non calculée (voir surfaces minimales ci-dessus).');
                setState(box, null);
                return;
            }
            var ecart = totals[pos] - req;
            out('aer-' + pos + '-detail', ecart >= 0
                ? 'Conforme (minimum ' + fmt(req, 1) + ' cm², marge ' + fmt(ecart, 1) + ' cm²).'
                : 'Il manque ' + fmt(-ecart, 1) + ' cm² pour atteindre ' + fmt(req, 1) + ' cm².');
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

    var diaDernier = state.fields['dia-dernier'] || 's';
    if ($('dia-s')) {
        ['dia-s', 'dia-d'].forEach(function (id) {
            $(id).addEventListener('input', function () {
                diaDernier = id === 'dia-s' ? 's' : 'd';
                state.fields['dia-dernier'] = diaDernier;
                save();
            });
        });
        wireValueInput('dia-s-display', 'dia-s');
        wireValueInput('dia-d-display', 'dia-d');
        wireValueInput('dia-trou-display', 'dia-trou');
    }

    function computeDiametre() {
        if (!$('dia-s')) return;
        var s = num($('dia-s')), d = num($('dia-d')), trou = num($('dia-trou'));
        if (diaDernier === 's') {
            if (valid(s)) { d = Math.sqrt(s * 100 * 4 / Math.PI); $('dia-d').value = round(d, 1); updateRangeFill($('dia-d')); }
        } else if (valid(d)) {
            s = Math.PI * d * d / 4 / 100; $('dia-s').value = round(s, 2); updateRangeFill($('dia-s'));
        }
        syncDisplay('dia-s-display', round(s, 2));
        syncDisplay('dia-d-display', round(d, 1));
        syncDisplay('dia-trou-display', round(trou, 1));
        if (!valid(s, trou)) { out('dia-nb', '—'); out('dia-detail', ''); return; }
        var sTrou = Math.PI * trou * trou / 4 / 100;
        var nb = Math.ceil(s / sTrou - 1e-9);
        out('dia-nb', nb + ' trou' + (nb > 1 ? 's' : '') + ' de Ø ' + fmt(trou, 1) + ' mm');
        out('dia-detail', 'Un trou de Ø ' + fmt(trou, 1) + ' mm = ' + fmt(sTrou, 2) + ' cm² · total obtenu ' + fmt(nb * sTrou, 1) +
            ' cm² (surface nue, avant grille).');
    }

    // ---------------------------------------------------------------- Calculs enregistrés

    // Instantané nommé des champs data-persist (et des lignes state.rows le cas échéant, bilan et
    // aeration) de l'outil courant, mémorisé dans le navigateur comme le reste de cette page —
    // rien n'est envoyé au serveur. Un seul bloc, générique à tous les calculateurs : voir
    // data-outil-save dans views/outils/show.php.
    var saveBlock = document.querySelector('[data-outil-save]');
    if (saveBlock) {
        var saveOutilId = saveBlock.getAttribute('data-outil-save');
        var SAVE_KEY = 'outils:saved:' + saveOutilId;
        var savedList = [];
        try { savedList = JSON.parse(localStorage.getItem(SAVE_KEY) || '[]'); } catch (e) {}

        function persistSaved() {
            try { localStorage.setItem(SAVE_KEY, JSON.stringify(savedList)); } catch (e) {}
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
            var tensionInput = $(saveOutilId + '-u');
            if (tensionInput) {
                document.querySelectorAll('[data-tension-group="' + saveOutilId + '"] .wva-segment').forEach(function (btn) {
                    btn.classList.toggle('active', btn.getAttribute('data-value') === String(tensionInput.value));
                });
            }
            var mode = state.fields['mode-' + saveOutilId];
            if (mode) {
                if (saveOutilId === 'wva' && wvaMode) wvaMode.set(mode);
                if (saveOutilId === 'cable' && cableMode) cableMode.set(mode);
            }
        }

        function formatDate(iso) {
            var d = new Date(iso);
            return isNaN(d) ? '' : d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
        }

        function renderSaved() {
            var countEl = document.getElementById('outil-save-count');
            if (countEl) countEl.textContent = savedList.length;
            var itemsEl = document.getElementById('outil-save-items');
            if (!itemsEl) return;
            itemsEl.innerHTML = '';
            savedList.forEach(function (entry, idx) {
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
                loadBtn.textContent = 'Charger';
                loadBtn.addEventListener('click', function () {
                    applyFields(entry.fields);
                    resyncToolUi();
                    if (entry.rows) {
                        state.rows[saveOutilId] = JSON.parse(JSON.stringify(entry.rows));
                        renderRows(saveOutilId);
                    }
                    save();
                    compute();
                });
                var delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'btn btn-sm btn-icon';
                delBtn.title = 'Supprimer';
                delBtn.setAttribute('aria-label', 'Supprimer « ' + entry.nom + ' »');
                delBtn.innerHTML = ICON_TRASH;
                delBtn.addEventListener('click', function () {
                    savedList.splice(idx, 1);
                    persistSaved();
                    renderSaved();
                });
                actions.appendChild(loadBtn);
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
                savedList.unshift({
                    nom: nom,
                    savedAt: new Date().toISOString(),
                    fields: collectFields(),
                    rows: state.rows[saveOutilId] ? JSON.parse(JSON.stringify(state.rows[saveOutilId])) : null
                });
                persistSaved();
                saveNom.value = '';
                renderSaved();
            });
            saveNom.addEventListener('keydown', function (e) { if (e.key === 'Enter') saveBtn.click(); });
        }
        renderSaved();
    }

    // ---------------------------------------------------------------- Orchestration

    function compute() {
        computeWva();
        computeCable();
        computeBilan();
        computeBatterie();
        computeSolaire();
        computeCharge();
        computeAeration();
        computeDiametre();
    }

    document.querySelectorAll('[data-outil]').forEach(function (form) {
        form.addEventListener('input', compute);
        form.addEventListener('change', compute);
    });

    compute();

    // ---------------------------------------------------------------- Onglets-ancres

    // L'onglet actif suit la thématique visible : la dernière section dont le haut est passé
    // sous les onglets (collés en haut au défilement), ou la dernière si on est tout en bas.
    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-outils-tab]'));
    var sections = tabs.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); });

    function setActiveTab(index) {
        tabs.forEach(function (a, i) { a.classList.toggle('active', i === index); });
    }

    function onScroll() {
        var nav = document.querySelector('.outils-tabs');
        var limite = nav ? nav.getBoundingClientRect().bottom + 24 : 120;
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
