// Page Outils (views/outils/index.php) : calculateurs d'aménagement, entièrement côté navigateur.
// Chaque carte est un <form data-outil="..."> jamais soumis ; tout est recalculé à chaque saisie.
// Les valeurs des champs marqués data-persist et les lignes des tableaux (bilan énergétique,
// ouvertures d'aération) sont mémorisées dans localStorage, uniquement pour ce navigateur.
(function () {
    'use strict';

    var root = document.querySelector('[data-outil]');
    if (!root) return;

    var STORAGE_KEY = 'outils:v1';

    // Résistivité du cuivre (Ω·mm²/m), à 20 °C.
    var RHO_CUIVRE = 0.0178;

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
    // plein soleil), ordres de grandeur pour la France métropolitaine.
    var ENSOLEILLEMENT = {
        nord: { ete: 5.0, mi: 3.0, hiver: 0.9 },
        centre: { ete: 5.5, mi: 3.5, hiver: 1.3 },
        sud: { ete: 6.5, mi: 4.5, hiver: 2.2 }
    };
    var RENDEMENT_SOLAIRE = 0.75;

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
        if (Object.prototype.hasOwnProperty.call(state.fields, el.id)) {
            el.value = state.fields[el.id];
        }
        el.addEventListener('input', function () {
            state.fields[el.id] = el.value;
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

    // ---------------------------------------------------------------- Convertisseur W ↔ A

    var wvaDernier = state.fields['wva-dernier'] || 'p';
    ['wva-p', 'wva-i'].forEach(function (id) {
        $(id).addEventListener('input', function () {
            wvaDernier = id === 'wva-p' ? 'p' : 'i';
            state.fields['wva-dernier'] = wvaDernier;
            save();
        });
    });

    function computeWva() {
        var u = num($('wva-u')), p = num($('wva-p')), i = num($('wva-i'));
        if (!valid(u)) { out('wva-autres', 'Indiquez une tension.'); return; }
        if (wvaDernier === 'p') {
            if (isFinite(p)) { i = p / u; $('wva-i').value = round(i, 2); }
        } else if (isFinite(i)) {
            p = u * i; $('wva-p').value = round(p, 1);
        }
        if (!isFinite(p) || p <= 0) { out('wva-autres', '—'); return; }
        out('wva-autres', [12, 24, 230].map(function (t) {
            return fmt(p / t, 2) + ' A en ' + t + ' V';
        }).join(' · '));
    }

    function round(n, dec) {
        var f = Math.pow(10, dec);
        return Math.round(n * f) / f;
    }

    // ---------------------------------------------------------------- Section de câble

    function computeCable() {
        var i = num($('cable-i')), l = num($('cable-l')), u = num($('cable-u')), chute = num($('cable-chute'));
        if (!valid(i, l, u, chute)) {
            out('cable-section', '—'); out('cable-detail', 'Renseignez tous les champs.'); out('cable-fusible', '');
            return;
        }
        var duMax = u * chute / 100;
        var sMin = 2 * l * i * RHO_CUIVRE / duMax;

        // Fusible : calibre courant juste au-dessus de 1,25 × l'intensité de service.
        var fusible = FUSIBLES.find(function (f) { return f >= i * 1.25; });

        // Section retenue : assez grosse pour la chute de tension ET pour l'intensité admissible
        // (qui doit aussi couvrir le fusible, sinon le câble chauffe avant que le fusible ne saute).
        var besoinCourant = fusible || i;
        var retenue = SECTIONS.find(function (s) { return s[0] >= sMin && s[1] >= besoinCourant; });

        if (!retenue) {
            out('cable-section', '> 120 mm²');
            out('cable-detail', 'Hors tableau : réduisez la longueur ou répartissez sur plusieurs circuits.');
            out('cable-fusible', '');
            return;
        }
        var chuteReelle = 2 * l * i * RHO_CUIVRE / retenue[0];
        out('cable-section', fmt(retenue[0], 2) + ' mm²');
        out('cable-detail', 'Minimum calculé ' + fmt(sMin, 2) + ' mm² · chute réelle ' + fmt(chuteReelle, 2) + ' V (' +
            fmt(chuteReelle / u * 100, 1) + ' %) · admissible ≈ ' + retenue[1] + ' A');
        out('cable-fusible', fusible ? 'Fusible conseillé : ' + fmt(fusible) + ' A, au plus près de la batterie.' : 'Intensité trop élevée pour un fusible standard du tableau.');
    }

    // ---------------------------------------------------------------- Bilan énergétique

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
            if (lie) el.value = Math.round(bilanWh);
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
            champ.focus();
        });
    });

    // ---------------------------------------------------------------- Batterie

    function computeBatterie() {
        var wh = num($('batt-wh')), jours = num($('batt-jours')), u = num($('batt-u')), dod = num($('batt-techno'));
        if (!valid(wh, jours, u, dod)) { out('batt-ah', '—'); out('batt-detail', ''); return; }
        var ah = wh * jours / (u * dod);
        out('batt-ah', fmt(Math.ceil(ah), 0) + ' Ah');
        out('batt-detail', fmt(wh * jours / 1000, 2) + ' kWh utiles sur ' + fmt(jours) + ' jour(s), soit ' +
            fmt(wh * jours / dod / 1000, 2) + ' kWh de capacité nominale en ' + fmt(u) + ' V.');
    }

    // ---------------------------------------------------------------- Solaire

    function computeSolaire() {
        var wh = num($('sol-wh')), wc = num($('sol-wc'));
        var region = ENSOLEILLEMENT[$('sol-region').value] || ENSOLEILLEMENT.centre;
        var h = region[$('sol-saison').value] || region.ete;
        var prodParWc = h * RENDEMENT_SOLAIRE;

        if (valid(wh)) {
            out('sol-besoin', fmt(Math.ceil(wh / prodParWc / 10) * 10, 0) + ' Wc');
            out('sol-detail', '≈ ' + fmt(h, 1) + ' h équivalent plein soleil par jour, soit ' + fmt(prodParWc, 2) + ' Wh produits par Wc installé.');
        } else {
            out('sol-besoin', '—');
            out('sol-detail', 'Indiquez un besoin journalier.');
        }

        if (valid(wc)) {
            var prod = wc * prodParWc;
            out('sol-prod', fmt(wc, 0) + ' Wc produiraient ≈ ' + fmt(prod, 0) + ' Wh / jour' +
                (valid(wh) ? ', soit ' + fmt(prod / wh * 100, 0) + ' % du besoin.' : '.'));
        } else {
            out('sol-prod', '');
        }
    }

    // ---------------------------------------------------------------- Charge utile

    function computeCharge() {
        var ptac = num($('cu-ptac')), vide = num($('cu-vide'));
        var result = document.querySelector('[data-outil="charge"] [data-state-target]');
        if (!valid(ptac, vide)) {
            out('cu-marge', '—');
            out('cu-detail', 'Renseignez le PTAC et le poids à vide (ou complétez la fiche véhicule).');
            setState(result, null);
            return;
        }
        var zero = function (v) { return isFinite(v) && v > 0 ? v : 0; };
        var charges = zero(num($('cu-amenag'))) +
            zero(num($('cu-passagers'))) * zero(num($('cu-kg-pers'))) +
            zero(num($('cu-eau'))) +
            zero(num($('cu-gaz'))) +
            zero(num($('cu-bagages')));
        var chargeUtile = ptac - vide;
        var marge = chargeUtile - charges;
        out('cu-marge', (marge > 0 ? '+' : '') + fmt(marge, 0) + ' kg');
        out('cu-detail', 'Charge utile ' + fmt(chargeUtile, 0) + ' kg, dont ' + fmt(charges, 0) + ' kg utilisés (' +
            fmt(chargeUtile > 0 ? charges / chargeUtile * 100 : NaN, 0) + ' %). Masse estimée en charge : ' + fmt(vide + charges, 0) + ' kg.');
        setState(result, marge < 0 ? 'danger' : (marge < chargeUtile * 0.1 ? 'warn' : 'ok'));
    }

    // ---------------------------------------------------------------- Aération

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
        var totals = { basse: 0, haute: 0 };
        var trs = document.querySelectorAll('[data-rows="aeration"] tr');
        (state.rows.aeration || []).forEach(function (r, idx) {
            var s = surfaceOuverture(r);
            if (isFinite(s)) totals[r.pos === 'haute' ? 'haute' : 'basse'] += s;
            var cell = trs[idx] && trs[idx].querySelector('[data-row-out]');
            if (cell) cell.textContent = fmt(s, 1);
        });

        var exigences = exigencesAeration();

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
            setState(box, ecart >= 0 ? 'ok' : 'danger');
        });
    }

    // ---------------------------------------------------------------- Surface ↔ diamètre

    var diaDernier = state.fields['dia-dernier'] || 's';
    ['dia-s', 'dia-d'].forEach(function (id) {
        $(id).addEventListener('input', function () {
            diaDernier = id === 'dia-s' ? 's' : 'd';
            state.fields['dia-dernier'] = diaDernier;
            save();
        });
    });

    function computeDiametre() {
        var s = num($('dia-s')), d = num($('dia-d')), trou = num($('dia-trou'));
        if (diaDernier === 's') {
            if (valid(s)) { d = Math.sqrt(s * 100 * 4 / Math.PI); $('dia-d').value = round(d, 1); }
        } else if (valid(d)) {
            s = Math.PI * d * d / 4 / 100; $('dia-s').value = round(s, 2);
        }
        if (!valid(s, trou)) { out('dia-nb', '—'); out('dia-detail', ''); return; }
        var sTrou = Math.PI * trou * trou / 4 / 100;
        var nb = Math.ceil(s / sTrou - 1e-9);
        out('dia-nb', nb + ' trou' + (nb > 1 ? 's' : '') + ' de Ø ' + fmt(trou, 1) + ' mm');
        out('dia-detail', 'Un trou de Ø ' + fmt(trou, 1) + ' mm = ' + fmt(sTrou, 2) + ' cm² · total obtenu ' + fmt(nb * sTrou, 1) +
            ' cm² (surface nue, avant grille).');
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
