/*
 * Page Menuiserie : interface du calepinage (onglets Découpes, Panneaux, Calepinage).
 *
 * - Les deux tableaux (panneaux, découpes) s'enregistrent tout seuls, par lot, après une courte
 *   pause de saisie (voir saveKind) ; les lignes gardent leur id pour être mises à jour sur place.
 * - Le calcul tourne dans un Web Worker (calepinage-worker.js), avec repli dans la page si le
 *   worker n'est pas disponible. Le cœur de calcul est dans calepinage-core.js.
 * - Un calepinage enregistré garde sa disposition ; si les panneaux ou les découpes changent
 *   ensuite, il est signalé comme périmé (empreinte des entrées, voir CalepinageCore.empreinte).
 */
(function () {
    'use strict';

    var Core = window.CalepinageCore;
    var app = document.getElementById('cal-app');
    var etatEl = document.getElementById('cal-etat');
    if (!app || !etatEl || !Core) return;

    var S = JSON.parse(etatEl.textContent);
    var ICON = S.icones || {};
    var BASE = window.APP_BASE || '';
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var CSRF = csrfMeta ? csrfMeta.getAttribute('content') : '';
    var scriptEl = document.currentScript || document.querySelector('script[src*="calepinage.js"]');
    var WORKER_URL = scriptEl ? scriptEl.src.replace('calepinage.js', 'calepinage-worker.js') : null;

    // Unités : les cotes sont toujours stockées et calculées en mm ; en système impérial elles sont affichées et saisies en pouces.
    var IMP = I18N.imperial();
    var UL = I18N.unit.label('length_mm');
    // Dimensions proposées d'office à un nouveau panneau (96 × 48 in = 8 × 4 pieds).
    var DEF_L = IMP ? 2438.4 : 2500, DEF_W = IMP ? 1219.2 : 1250, DEF_LABEL = IMP ? '96 × 48 in' : '2500 × 1250 mm';

    // Formats de panneaux courants (longueur × largeur en mm, remarque) et épaisseurs courantes (mm).
    var FORMATS = IMP ? [
        ['96 × 48 in', 2438.4, 1219.2, __('8 × 4 pieds')], ['120 × 60 in', 3048, 1524, __('10 × 5 pieds')],
        ['60 × 60 in', 1524, 1524, __('bouleau 5 × 5 pieds')], ['48 × 24 in', 1219.2, 609.6, __('demi-panneau')]
    ] : [
        ['2500 × 1250', 2500, 1250, __('contreplaqué, OSB')], ['2440 × 1220', 2440, 1220, __('8 × 4 pieds')], ['3050 × 1525', 3050, 1525, __('10 × 5 pieds')],
        ['3100 × 1530', 3100, 1530, ''],
        ['3000 × 1500', 3000, 1500, ''], ['2800 × 2070', 2800, 2070, __('MDF, mélaminé')], ['2500 × 1220', 2500, 1220, ''],
        ['2050 × 1250', 2050, 1250, ''], ['2000 × 1000', 2000, 1000, ''], ['1525 × 1525', 1525, 1525, __('bouleau 5 × 5 pieds')], ['1220 × 610', 1220, 610, __('demi-panneau')]
    ];
    var EPAISSEURS = IMP ? [0.125, 0.25, 0.375, 0.5, 0.625, 0.75, 1] : [3, 4, 5, 6, 8, 10, 12, 15, 18, 19, 21, 22, 25, 30];

    /** Clé « LxL » du format courant qui correspond à ces cotes (dans un sens ou dans l'autre), ou '' si personnalisé. */
    function formatKey(l, w) {
        for (var i = 0; i < FORMATS.length; i++) {
            var a = FORMATS[i][1], b = FORMATS[i][2];
            if ((Math.abs(a - l) < 0.6 && Math.abs(b - w) < 0.6) || (Math.abs(a - w) < 0.6 && Math.abs(b - l) < 0.6)) return a + 'x' + b;
        }
        return '';
    }

    // ------------------------------------------------------------------------------------------
    // Utilitaires
    // ------------------------------------------------------------------------------------------

    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function fmt(v, d) {
        var dd = d == null ? 1 : d;
        return I18N.formatNumber(v, dd, { minimumFractionDigits: 0, maximumFractionDigits: dd });
    }
    /** Nombre pour un champ de saisie : virgule décimale en français, point en anglais. */
    function numStr(v) { return I18N.lang === 'fr' ? String(v).replace('.', ',') : String(v); }
    /** Lit un nombre saisi : « 1 250,5 », « 1,250.5 », « 12 1/2 » (fraction) ; null si vide ou invalide. */
    function parseNum(s) {
        var t0 = String(s == null ? '' : s).trim();
        var fr = /^(?:(\d+)\s+)?(\d+)\s*\/\s*(\d+)$/.exec(t0);
        if (fr && +fr[3] > 0) return (fr[1] ? +fr[1] : 0) + (+fr[2]) / (+fr[3]);
        var t = t0.replace(/\s/g, '');
        if (t === '') return null;
        t = I18N.lang !== 'fr' && /^\d{1,3}(,\d{3})+(\.\d+)?$/.test(t) ? t.replace(/,/g, '') : t.replace(',', '.');
        var n = Number(t);
        return isFinite(n) ? n : null;
    }
    // Cotes : saisie et affichage dans l'unité choisie (mm ou pouces), stockage en mm.
    function r3(x) { return Math.round(x * 1000) / 1000; }
    /** Valeur d'une cote (mm) pour un champ de saisie. */
    function dimIn(mm) { return IMP ? numStr(r3(mm / 25.4)) : numStr(mm); }
    /** Idem pour une liste de suggestions : le nombre tel quel en métrique. */
    function dispVal(mm) { return IMP ? dimIn(mm) : mm; }
    /** Cote saisie (unité d'affichage) -> mm, ou null. */
    function parseDim(s) { var n = parseNum(s); return n == null ? null : (IMP ? Math.round(n * 25.4 * 10) / 10 : n); }
    /** Cote (mm) affichée sans unité / avec unité / paire « L × l unité ». */
    function fmtDim(v) { return IMP ? fmt(v / 25.4, 2) : fmt(v, 1); }
    /** Masse (kg) pour un champ de saisie, dans l'unité du système choisi. */
    function massIn(kg) { return numStr(Math.round(I18N.unit.val('mass', kg) * 100) / 100); }
    /** Masse saisie (unité d'affichage) -> kg, ou null. */
    function parseMass(s) { var n = parseNum(s); return n == null ? null : Math.round(I18N.unit.parse('mass', n) * 100) / 100; }
    /** Pourcentage : « 12 % » en français, « 12% » en anglais. */
    function pc(v, d) { return fmt(v, d) + (I18N.lang === 'fr' ? ' %' : '%'); }
    /** Montant en euros : « 12,50 € » en français, « €12.50 » en anglais. */
    function eur(v) { return I18N.lang === 'fr' ? fmt(v, 2) + ' €' : '€' + fmt(v, 2); }
    /** Paire de cotes sans unité en métrique (« 2500 × 1250 »), avec l'unité en pouces. */
    function fmtPair(w, h) { return fmtDim(w) + ' × ' + fmtDim(h) + (IMP ? ' ' + UL : ''); }
    /** Nom d'une découpe sans panneau : le texte par défaut du calcul (« Découpe ») est traduit, un nom saisi reste tel quel. */
    function nomErr(e) { return e.nom === 'Découpe' ? __('Découpe') : e.nom; }
    /** Libellé d'une disposition : les deux libellés du calcul sont enregistrés en français et traduits à l'affichage. */
    var LABELS_I18N = { 'Meilleur résultat de la recherche': __('Meilleur résultat de la recherche'), 'Autre disposition de même qualité': __('Autre disposition de même qualité') };
    function labelText(l) { return l ? (LABELS_I18N[l] || l) : __('enregistrée'); }
    function fmtLen(v) { return fmtDim(v) + ' ' + UL; }
    function fmtDims(w, h) { return fmtDim(w) + ' × ' + fmtDim(h) + ' ' + UL; }
    /** Cote arrondie (texte du plan). */
    function rd(v) { return IMP ? fmt(v / 25.4, 1) : String(Math.round(v)); }
    /** Grandeur métrique -> texte « valeur unité » dans le système choisi, décimales maximales d. */
    function ufmt(kind, metric, d) { return fmt(I18N.unit.val(kind, metric), d) + ' ' + I18N.unit.label(kind); }
    /** Surface en mm² -> « x m² » / « x ft² ». */
    function fmtArea(mm2, d) { return ufmt('area', mm2 / 1e6, d == null ? 2 : d); }
    function show(el, on) { el.hidden = !on; }

    /** Fenêtre comme les autres popovers du site : en-tête avec titre et croix, corps en formulaire .form-sheet, actions collées en bas. */
    function popoverHtml(titre, contenu, actions, attrsForm) {
        return '<div class="popover-header"><h3>' + titre + '</h3>'
            + '<button type="button" class="popover-close" data-close-popover title="' + esc(__('Fermer')) + '">' + ICON['x-circle'] + '</button></div>'
            + '<div class="popover-body"><form ' + (attrsForm == null ? 'method="dialog"' : attrsForm) + ' class="form-sheet cal-form">' + contenu
            + '<div class="form-actions form-actions-end">' + actions + '</div></form></div>';
    }
    /** Croix et clic sur le fond ferment la fenêtre (comme les popovers du reste du site). */
    function popoverInit(dlg) {
        dlg.querySelector('[data-close-popover]').addEventListener('click', function () { dlg.close(); });
        // Le fond ne ferme que si l'appui y a aussi commencé (pas en relâchant une sélection de texte dehors).
        var appuiSurFond = false;
        dlg.addEventListener('mousedown', function (e) { appuiSurFond = e.target === dlg; });
        dlg.addEventListener('click', function (e) { if (e.target === dlg && appuiSurFond) dlg.close(); appuiSurFond = false; });
    }
    function toast(type, msg) { if (window.showToast) window.showToast(type, msg); }
    function lsGet(k) { try { return window.localStorage.getItem(k); } catch (e) { return null; } }
    function lsSet(k, v) { try { window.localStorage.setItem(k, v); } catch (e) { /* stockage indisponible : sans effet */ } }

    function post(url, data) {
        var b = new URLSearchParams();
        b.set('_csrf', CSRF);
        Object.keys(data || {}).forEach(function (k) { b.set(k, data[k]); });
        return fetch(BASE + url, { method: 'POST', body: b, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); });
    }

    var uidCounter = 0;
    function newKey() { return 'r' + (++uidCounter); }

    // ------------------------------------------------------------------------------------------
    // Modèle des lignes
    // ------------------------------------------------------------------------------------------

    /** Suivi des débits : pièces restant à débiter d'une ligne, et panneaux encore disponibles (acheté − déjà consommé). */
    function resteDecoupe(r) { return Math.max(0, (r.quantite || 0) - (r.quantite_faite || 0)); }
    function dispoPanneau(p) { return Math.max(0, (p.quantite || 0) - (p.consomme || 0)); }

    // Libellés : 3 caractères tirés au hasard (sans I ni O, qu'on confond avec 1 et 0), uniques dans chaque tableau.
    var CODE_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ', codesReady = false, codesCrees = {};
    function randCode() {
        var c = '', i;
        for (i = 0; i < 3; i++) c += CODE_CHARS.charAt(Math.floor(Math.random() * CODE_CHARS.length));
        return c;
    }
    function genCode(kind) {
        var c, n = 0;
        do { c = randCode(); n++; } while (n < 500 && (S[kind] || []).some(function (r) { return r.code === c; }));
        return c;
    }
    function nettoyerCode(v) { return String(v || '').toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 3); }
    function codeDoublon(kind, row, code) { return S[kind].some(function (r) { return r !== row && r.code === code; }); }

    function newPanneau(o) {
        var r = Object.assign({ _k: newKey(), id: null, piece_id: null, piece_statut: null, nom: '', materiau: '', epaisseur_mm: null,
            longueur_mm: 0, largeur_mm: 0, quantite: 1, prix_unitaire: null, poids_kg: null, est_chute: 0, utilise: 1, consomme: 0 }, o || {});
        return r;
    }
    function newDecoupe(o) {
        var r = Object.assign({ _k: newKey(), id: null, meuble: '', nom: '', longueur_mm: 0, largeur_mm: 0, quantite: 1,
            materiau: '', epaisseur_mm: null, rotation_autorisee: 1, chants: 0, forme: null, code: '', quantite_faite: 0 }, o || {});
        if (!r.code && codesReady) r.code = genCode('decoupes');
        return r;
    }
    S.panneaux = S.panneaux.map(newPanneau);
    S.decoupes = S.decoupes.map(newDecoupe);
    // Lignes déjà enregistrées sans libellé : on leur en donne un (enregistré en fin de chargement).
    ['decoupes'].forEach(function (k) { S[k].forEach(function (r) { if (!r.code) { r.code = genCode(k); codesCrees[k] = true; } }); });
    codesReady = true;

    function panneauVide(r) { return !r.piece_id && !String(r.nom).trim() && !String(r.materiau).trim() && !(r.longueur_mm > 0) && !(r.largeur_mm > 0); }
    function decoupeVide(r) { return !String(r.nom).trim() && !String(r.meuble).trim() && !String(r.materiau).trim() && !(r.longueur_mm > 0) && !(r.largeur_mm > 0); }

    // ------------------------------------------------------------------------------------------
    // Enregistrement automatique
    // ------------------------------------------------------------------------------------------

    var KINDS = {
        panneaux: { url: '/menuiserie/panneaux', rows: function () { return S.panneaux; }, vide: panneauVide,
            fields: ['id', 'piece_id', 'nom', 'materiau', 'epaisseur_mm', 'longueur_mm', 'largeur_mm', 'quantite', 'prix_unitaire', 'poids_kg', 'est_chute', 'utilise', 'consomme'] },
        decoupes: { url: '/menuiserie/decoupes', rows: function () { return S.decoupes; }, vide: decoupeVide,
            fields: ['id', 'meuble', 'nom', 'longueur_mm', 'largeur_mm', 'quantite', 'materiau', 'epaisseur_mm', 'rotation_autorisee', 'chants', 'forme', 'code', 'quantite_faite'] }
    };
    var timers = {}, saving = {}, pending = {};

    /** Aide d'un onglet : bouton flottant en bas à droite (comme la barre de la timeline des Tâches), le texte s'ouvre au-dessus. */
    function introHtml(detail) {
        return '<div class="float-bar cal-flottant-aide cal-noprint" role="toolbar" aria-label="' + esc(__('Aide')) + '" data-bulle="' + esc(__('Un doute ? « Comment ça marche ? » explique cet écran')) + '" data-bulle-cote="droite">'
            + '<button type="button" class="float-btn" data-cal-aide aria-expanded="false">' + ICON['help-circle'] + ' <span>' + __('Comment ça marche ?') + '</span></button>'
            + '<div class="cal-aide-panneau" hidden>' + detail + '</div></div>';
    }

    /** Le bouton « Passer au calepinage » n'est actif que s'il y a au moins un panneau et une pièce. */
    function majEtapes() {
        var np = S.panneaux.filter(function (r) { return !panneauVide(r); }).length;
        var nd = S.decoupes.filter(function (r) { return !decoupeVide(r); }).length;
        var pret = np > 0 && nd > 0;
        var cta = app.querySelector('#cal-vers-calepinage');
        if (cta) {
            cta.disabled = !pret;
            cta.title = pret ? '' : __('Ajoutez d\'abord au moins un panneau et une pièce.');
        }
    }

    function scheduleSave(kind) {
        majEtapes();
        clearTimeout(timers[kind]);
        timers[kind] = setTimeout(function () { saveKind(kind); }, 700);
    }

    function saveKind(kind, quiet) {
        clearTimeout(timers[kind]);
        timers[kind] = null;
        if (saving[kind]) { pending[kind] = true; return Promise.resolve(); }
        var K = KINDS[kind];
        var sent = K.rows().filter(function (r) { return !K.vide(r); });
        var payload = sent.map(function (r) {
            var o = {};
            K.fields.forEach(function (f) { o[f] = r[f]; });
            return o;
        });
        saving[kind] = true;
        return post(K.url, { donnees: JSON.stringify(payload) }).then(function (res) {
            if (!res || !res.ok) throw new Error('refus');
            res.rows.forEach(function (srv, i) {
                var r = sent[i];
                if (!r) return;
                r.id = srv.id;
                if (kind === 'panneaux') {
                    r.piece_id = srv.piece_id; r.piece_statut = srv.piece_statut;
                    if (srv.piece_id) { r.nom = srv.nom; r.quantite = srv.quantite; r.prix_unitaire = srv.prix_unitaire; r.poids_kg = srv.poids_kg; }
                }
            });
            if (!quiet) toast('success', kind === 'panneaux' ? __('Panneaux enregistrés.') : __('Découpes enregistrées.'));
        }).catch(function () {
            toast('error', __('L\'enregistrement a échoué. Vérifiez votre connexion puis modifiez une cellule pour réessayer.'));
        }).then(function () {
            saving[kind] = false;
            if (pending[kind]) { pending[kind] = false; return saveKind(kind); }
        });
    }

    function flushAll() {
        Object.keys(KINDS).forEach(function (k) { if (timers[k]) saveKind(k); });
    }
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') flushAll(); });
    window.addEventListener('pagehide', flushAll);

    // ------------------------------------------------------------------------------------------
    // Grille éditable
    // ------------------------------------------------------------------------------------------

    function makeGrid(host, cfg) {
        function cell(r, c) {
            if (c.type === 'custom') return c.render(r);
            var ro = c.readonly ? c.readonly(r) : false;
            var v = r[c.key];
            if (c.type === 'select') {
                var cur = c.value(r);
                return '<select data-k="' + c.key + '" aria-label="' + esc(c.label) + '">' + c.options(r).map(function (o) {
                    return '<option value="' + esc(o[0]) + '"' + (o[2] ? ' class="' + o[2] + '"' : '') + (o[0] === cur ? ' selected' : '') + '>' + esc(o[1]) + '</option>';
                }).join('') + '</select>';
            }
            if (c.type === 'check') {
                return '<input type="checkbox" data-k="' + c.key + '"' + (v ? ' checked' : '') + (ro ? ' disabled' : '') + ' aria-label="' + esc(c.label) + '">';
            }
            var shown = v == null || v === '' || (c.blank0 && Number(v) === 0) ? '' : (c.dim && IMP ? dimIn(v) : c.mass ? massIn(v) : typeof v === 'number' ? numStr(v) : v);
            var input = '<input type="text" data-k="' + c.key + '" value="' + esc(shown) + '"'
                + (c.type === 'text' ? ' autocomplete="off"' : ' inputmode="decimal"')
                + (c.upper ? ' maxlength="' + (c.maxlen || 3) + '" class="cal-code-in" spellcheck="false"' : '')
                + (c.list ? ' list="' + c.list + '"' : '')
                + (c.ph ? ' placeholder="' + esc(c.ph) + '"' : '')
                + (ro ? ' readonly tabindex="-1" title="' + esc(c.roTitle || '') + '"' : '')
                + ' aria-label="' + esc(c.label) + '">';
            // Un <input> en display:flex casserait l'alignement des colonnes (largeur th/td désynchronisée) :
            // l'alignement saisie + suffixe se fait dans un conteneur flex imbriqué, pas sur la cellule elle-même.
            return c.suffix ? '<span class="cal-cell-suffix">' + input + c.suffix(r) + '</span>' : input;
        }

        function render() {
            // Lignes regroupées : l'en-tête des colonnes se répète au-dessus de chaque groupe (sous son bandeau).
            var nVisibles = cfg.visible ? cfg.rows.filter(cfg.visible).length : cfg.rows.length;
            var grouped = !!(cfg.groupBy && nVisibles), hdr = '';
            cfg.columns.forEach(function (c) {
                hdr += '<th class="' + (c.cls || '') + '">' + esc(c.label)
                    + (c.help ? ' <button type="button" class="cal-tip" data-tip="' + esc(c.help) + '" aria-label="' + esc(__('Aide : %s', c.label)) + '">' + ICON['help-circle'] + '</button>' : '') + '</th>';
            });
            hdr += '<th class="cal-col-act"></th>';
            var h = '<div class="table-scroll"><table class="cal-grid">' + (grouped ? '' : '<thead><tr>' + hdr + '</tr></thead>') + '<tbody>';
            function rowHtml(r, i, grp) {
                var rc = cfg.rowClass ? cfg.rowClass(r) : '';
                var t = '<tr data-i="' + i + '" class="' + rc + '">';
                cfg.columns.forEach(function (c) { t += '<td class="' + (c.cls || '') + '">' + cell(r, c) + '</td>'; });
                return t + '<td class="cal-col-act"><button type="button" class="cal-icon-btn" data-del title="' + esc(__('Supprimer cette ligne')) + '" aria-label="' + esc(__('Supprimer cette ligne')) + '">' + ICON['trash-2'] + '</button></td></tr>';
            }
            if (cfg.groupBy && nVisibles) {
                // Lignes regroupées (ex. par panneau) : un bandeau par groupe, puis ses lignes, sans toucher à l'ordre des données.
                var gm = {}, groupes = [];
                cfg.rows.forEach(function (r, i) {
                    if (cfg.visible && !cfg.visible(r)) return;
                    var g = cfg.groupBy(r);
                    if (!gm[g.key]) { gm[g.key] = { g: g, idx: [], rows: [] }; groupes.push(gm[g.key]); }
                    gm[g.key].idx.push(i); gm[g.key].rows.push(r);
                });
                groupes.sort(function (a, b) { return (a.g.ordre || 0) - (b.g.ordre || 0); });
                groupes.forEach(function (x) {
                    h += '<tr class="cal-grp-head"><td colspan="' + (cfg.columns.length + 1) + '">'
                        + (cfg.groupHead ? cfg.groupHead(x) : '<strong class="chip chip-primary">' + esc(x.g.label) + '</strong>' + (cfg.groupSummary ? ' <small>' + esc(cfg.groupSummary(x.rows)) + '</small>' : ''))
                        + '</td></tr><tr class="cal-grp-cols">' + hdr + '</tr>';
                    x.idx.forEach(function (i) { h += rowHtml(cfg.rows[i], i, x.g); });
                });
            } else {
                cfg.rows.forEach(function (r, i) { if (!cfg.visible || cfg.visible(r)) h += rowHtml(r, i, null); });
            }
            if (!nVisibles) {
                h += '<tr><td colspan="' + (cfg.columns.length + 1) + '" class="cal-empty">' + (cfg.rows.length && cfg.emptyFiltre ? cfg.emptyFiltre : (cfg.empty || __('Aucune ligne.'))) + '</td></tr>';
            }
            h += '</tbody>' + (cfg.footer ? '<tfoot>' + cfg.footer() + '</tfoot>' : '') + '</table></div>';
            host.innerHTML = h;
        }

        function rowOf(el) {
            var tr = el.closest('tr[data-i]');
            return tr ? { tr: tr, i: +tr.dataset.i, r: cfg.rows[+tr.dataset.i] } : null;
        }
        function colOf(el) {
            var k = el.getAttribute('data-k');
            return cfg.columns.filter(function (c) { return c.key === k; })[0];
        }

        function apply(r, c, raw) {
            if (c.type === 'check') r[c.key] = raw ? 1 : 0;
            else if (c.type === 'text' || c.type === 'custom') r[c.key] = raw;
            else {
                var n = c.dim ? parseDim(raw) : c.mass ? parseMass(raw) : parseNum(raw);
                if (c.type === 'int') r[c.key] = n == null ? (c.nullable ? null : (c.zero ? 0 : 1)) : Math.max(0, Math.round(n));
                else r[c.key] = n == null ? (c.nullable ? null : 0) : Math.max(0, n);
                if (c.max && r[c.key] != null) r[c.key] = Math.min(r[c.key], c.max(r));
            }
        }

        host.addEventListener('input', function (e) {
            var el = e.target;
            if (!el.matches('input[data-k]') || el.type === 'checkbox') return;
            var ro = rowOf(el), c = colOf(el);
            if (!ro || !c) return;
            if (c.upper) { var cl = nettoyerCode(el.value); if (cl !== el.value) el.value = cl; }
            apply(ro.r, c, el.value);
            // La frappe met le modèle à jour, mais l'enregistrement et les recalculs n'ont lieu qu'à la validation du champ (perte de focus ou Entrée).
        });
        host.addEventListener('change', function (e) {
            var el = e.target;
            if (el.matches('select[data-k]')) {
                var rs = rowOf(el), cs = colOf(el);
                if (rs && cs && cs.onSelect) {
                    cs.onSelect(rs.r, el.value);
                    render();
                    if (cfg.onChange) cfg.onChange(cs.key, rs.r, null);
                }
                return;
            }
            if (el.matches('input[type="text"][data-k]')) {
                // Libellé : jamais vide (un nouveau est tiré), jamais en double (on revient à l'ancien).
                var rl = rowOf(el), cl = colOf(el);
                if (rl && cl && cl.upper) {
                    var kind = cfg.kind, v = nettoyerCode(el.value);
                    if (!v) { v = genCode(kind); }
                    else if (codeDoublon(kind, rl.r, v)) { toast('error', __('Ce libellé est déjà utilisé.')); v = el.defaultValue; }
                    rl.r[cl.key] = v; el.value = v; el.defaultValue = v;
                    if (cfg.onChange) cfg.onChange(cl.key, rl.r, rl.tr);
                } else if (rl && cl) {
                    apply(rl.r, cl, el.value);
                    if (cl.max && el.value !== '' && parseNum(el.value) !== rl.r[cl.key]) el.value = numStr(rl.r[cl.key]);   // valeur plafonnée : le champ la montre
                    if (cfg.onChange) cfg.onChange(cl.key, rl.r, rl.tr);
                }
                return;
            }
            if (!el.matches('input[type="checkbox"][data-k]')) return;
            var ro = rowOf(el), c = colOf(el);
            if (!ro || !c) return;
            apply(ro.r, c, el.checked);
            if (cfg.onChange) cfg.onChange(c.key, ro.r, ro.tr);
        });
        host.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-del]');
            if (!btn) return;
            var ro = rowOf(btn);
            if (!ro) return;
            cfg.rows.splice(ro.i, 1);
            render();
            if (cfg.onChange) cfg.onChange('_del', null);
        });
        host.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' || !e.target.matches('input[data-k]') || e.target.type === 'checkbox') return;
            e.preventDefault();
            var ro = rowOf(e.target), k = e.target.getAttribute('data-k');
            if (!ro) return;
            var trs = Array.prototype.slice.call(host.querySelectorAll('tr[data-i]')), pos = trs.indexOf(ro.tr), nextTr;
            if (pos === trs.length - 1 && cfg.addRow) { cfg.addRow(); nextTr = host.querySelector('tr[data-i="' + (cfg.rows.length - 1) + '"]'); }
            else nextTr = trs[pos + 1];
            var next = nextTr && nextTr.querySelector('input[data-k="' + k + '"]');
            if (next) { next.focus(); next.select(); } else e.target.blur();   // dernière ligne : Entrée valide le champ
        });
        host.addEventListener('paste', function (e) {
            var el = e.target;
            if (!cfg.onPaste || !el.matches('input[data-k]')) return;
            var text = (e.clipboardData || window.clipboardData).getData('text');
            if (!/[\t\n]/.test(text.replace(/\n$/, ''))) return;
            var ro = rowOf(el);
            if (!ro) return;
            e.preventDefault();
            cfg.onPaste(text, ro.i, el.getAttribute('data-k'));
            render();
            if (cfg.onChange) cfg.onChange('_paste', null);
        });

        function footer() {
            var tf = host.querySelector('tfoot');
            if (tf && cfg.footer) tf.innerHTML = cfg.footer();
        }

        render();
        return { render: render, footer: footer };
    }

    // Info-bulles d'aide des en-têtes : survol, focus clavier ou toucher.
    var tipEl = null;
    function hideTip() { if (tipEl) { tipEl.remove(); tipEl = null; } }
    function showTip(btn) {
        hideTip();
        tipEl = document.createElement('div');
        tipEl.className = 'cal-tip-pop';
        tipEl.setAttribute('role', 'tooltip');
        tipEl.textContent = btn.getAttribute('data-tip');
        document.body.appendChild(tipEl);
        var r = btn.getBoundingClientRect(), w = tipEl.offsetWidth;
        tipEl.style.left = Math.max(8, Math.min(window.innerWidth - w - 8, r.left + r.width / 2 - w / 2)) + 'px';
        tipEl.style.top = (r.bottom + 8) + 'px';
    }
    app.addEventListener('mouseover', function (e) { var b = e.target.closest('.cal-tip'); if (b) showTip(b); });
    app.addEventListener('mouseout', function (e) { if (e.target.closest('.cal-tip')) hideTip(); });
    app.addEventListener('focusin', function (e) { var b = e.target.closest('.cal-tip'); if (b) showTip(b); });
    app.addEventListener('focusout', hideTip);
    app.addEventListener('click', function (e) { var b = e.target.closest('.cal-tip'); if (b) { e.preventDefault(); showTip(b); } });
    document.addEventListener('scroll', hideTip, true);

    // ------------------------------------------------------------------------------------------
    // Onglet Découpes
    // ------------------------------------------------------------------------------------------

    var paneDecoupes = app.querySelector('[data-pane="decoupes"]');
    var paneDecoupesGrid;

    function matList() { return uniq(S.panneaux.map(function (p) { return p.materiau || p.nom; })); }
    function uniq(a) {
        var seen = {}, out = [];
        a.forEach(function (x) { var t = String(x || '').trim(); if (t && !seen[t.toLowerCase()]) { seen[t.toLowerCase()] = 1; out.push(t); } });
        return out;
    }
    function datalist(id, values) {
        return '<datalist id="' + id + '">' + values.map(function (v) { return '<option value="' + esc(v) + '">'; }).join('') + '</datalist>';
    }

    /** Panneaux distincts (matériau + épaisseur) de l'onglet Panneaux : les choix de la liste « Panneau » des découpes. */
    function groupesPanneaux() {
        var seen = {}, out = [];
        S.panneaux.forEach(function (p) {
            var mat = String(p.materiau || p.nom || '').trim();
            if (!mat || p.utilise === 0) return;
            var ep = p.epaisseur_mm > 0 ? p.epaisseur_mm : null, key = Core.groupKey(mat, ep);
            if (!seen[key]) {
                seen[key] = { key: key, materiau: mat, ep: ep, label: mat + (ep ? ' · ' + fmtLen(ep) : ''), pleins: 0, chutes: 0 };
                out.push(seen[key]);
            }
            // Ce qui reste en stock pour ce panneau : panneaux entiers et chutes (une chute porte la matière et l'épaisseur de son panneau d'origine).
            seen[key][p.est_chute ? 'chutes' : 'pleins'] += dispoPanneau(p);
        });
        return out;
    }

    /** Stock d'un choix de la liste « Panneau » : « 2 panneaux, 1 chute », ou « épuisé ». */
    function stockTexte(g) {
        var t = [];
        if (g.pleins > 0) t.push(_n('%d panneau', '%d panneaux', g.pleins));
        if (g.chutes > 0) t.push(_n('%d chute', '%d chutes', g.chutes));
        return ' — ' + (t.length ? t.join(', ') : __('épuisé'));
    }

    /** Le seul panneau disponible, s'il n'y en a qu'un : il est proposé d'office aux nouvelles pièces. */
    function panneauParDefaut() {
        var g = groupesPanneaux();
        return g.length === 1 ? g[0] : null;
    }

    function cleDecoupe(r) {
        return !String(r.materiau || '').trim() && !(r.epaisseur_mm > 0) ? '' : Core.groupKey(r.materiau, r.epaisseur_mm);
    }
    /** Libellé d'une matière/épaisseur saisie qui ne correspond à aucun panneau. */
    function horsPanneauLabel(r) {
        return String(r.materiau || '—') + (r.epaisseur_mm > 0 ? ' · ' + fmtLen(r.epaisseur_mm) : '') + ' ' + __('(aucun panneau)');
    }
    /** « 12 pièces » (nombre formaté). */
    function nPieces(n) { return _n('%2$s pièce', '%2$s pièces', n, fmt(n, 0)); }
    function initDecoupes() {
        paneDecoupes.innerHTML =
            introHtml(__('Listez les pièces à débiter : une ligne par pièce (ou par lot de pièces identiques).') + ' '
            + __('Choisissez pour chaque pièce le <strong>panneau</strong> dans lequel elle sera débitée (liste des panneaux de l\'étape 1).') + ' '
            + __('Vous pouvez coller des lignes copiées depuis un tableur (Ctrl+V dans une cellule) : les colonnes sont prises dans l\'ordre Meuble, Pièce, Longueur, Largeur, Qté, Matériau, Épaisseur, Pivotement.') + ' '
            + (IMP ? __('Les cotes sont en pouces (décimales ou fractions, ex. 12 1/2) ; la longueur suit le sens du fil du panneau.') : __('Les cotes sont en millimètres ; la longueur suit le sens du fil du panneau.')))
            + '<div id="cal-decoupes-alert"></div>'
            + '<div class="card"><div class="liste-statuts cal-filtre" id="cal-decoupes-filtre" role="group" aria-label="' + esc(__('Afficher')) + '"></div><div id="cal-decoupes-grid"></div>'
            + '<div class="cal-actions"><button type="button" class="btn" id="cal-add-decoupe">' + ICON.plus + ' ' + __('Ajouter une pièce') + '</button>'
            + '<button type="button" class="btn" id="cal-gen">' + ICON['pencil-ruler'] + ' ' + __('Générer un meuble') + '</button>'
            + '<button type="button" class="btn" id="cal-import">' + ICON.upload + ' ' + __('Importer un fichier (CSV, Excel, DXF…)') + '</button>'
            + '<button type="button" class="btn" id="cal-clear-decoupes">' + ICON['trash-2'] + ' ' + __('Tout supprimer') + '</button></div></div>'
            + '<div class="cal-etape-suite"><div><strong>' + __('Panneaux et pièces prêts ?') + '</strong><p>' + __('Le calepinage place les pièces sur les panneaux pour limiter les chutes.') + '</p></div>'
            + '<button type="button" class="btn btn-primary btn-lg" id="cal-vers-calepinage" disabled>' + __('Passer au calepinage') + ' ' + ICON.play + '</button></div>'
            + '<h3 class="cal-facultatif">' + __('Facultatif : poids des meubles et passage') + '</h3>'
            + '<div class="cal-duo"><div id="cal-masses"></div><div id="cal-passage"></div></div>'
            + '<div id="cal-decoupes-lists"></div>';
        refreshDecoupeLists();
        paneDecoupesGrid = makeGrid(paneDecoupes.querySelector('#cal-decoupes-grid'), {
            rows: S.decoupes,
            empty: __('Aucune pièce pour l\'instant. Ajoutez une ligne ou collez vos cotes depuis un tableur.'),
            kind: 'decoupes',
            columns: [
                { key: 'meuble', label: __('Meuble'), type: 'text', list: 'cal-meubles', ph: __('ex. Cuisine'), cls: 'cal-w-meuble' },
                { key: 'nom', label: __('Pièce'), type: 'text', ph: __('ex. Côté gauche'), cls: 'cal-w-nom' },
                { key: 'code', label: __('Libellé'), type: 'text', upper: true, maxlen: 3, cls: 'cal-w-code',
                    help: __('Repère de 3 caractères (ex. TZK), tiré au hasard et modifiable : il identifie la pièce sur le plan du calepinage et sur les étiquettes.') },
                { key: 'quantite', label: __('Qté'), type: 'int', cls: 'cal-w-qte' },
                { key: 'quantite_faite', label: __('Faites'), type: 'custom', cls: 'cal-w-fait',
                    help: __('Nombre de pièces déjà débitées. Elles sortent du calcul du calepinage (seul le reste à débiter est placé) mais restent comptées pour le poids, les chants et les étiquettes. « Débit réalisé » dans le calepinage les renseigne pièce par pièce ; le bouton ci-contre marque toute la ligne (↺ pour revenir en arrière).'),
                    render: faitCellHtml },
                { key: 'longueur_mm', label: __('Long. (%s)', UL), help: __('Dans le sens du fil du bois.'), type: 'num', dim: true, blank0: true, cls: 'cal-w-num' },
                { key: 'largeur_mm', label: __('Larg. (%s)', UL), type: 'num', dim: true, blank0: true, cls: 'cal-w-num' },
                { key: 'panneau', label: __('Panneau'), type: 'select', cls: 'cal-w-pan',
                    help: __('Choisissez le panneau dans lequel cette pièce sera débitée, parmi ceux de l\'étape 1 (Panneaux) : sa matière et son épaisseur sont reprises. Pour ajouter un choix, créez le panneau à l\'étape 1.'),
                    options: function (r) {
                        var opts = [['', groupesPanneaux().length ? __('— Choisir un panneau —') : __('— Aucun panneau défini —')]];
                        var cles = {};
                        groupesPanneaux().forEach(function (g) { cles[g.key] = 1; opts.push([g.key, g.label + stockTexte(g), g.pleins + g.chutes > 0 ? '' : 'is-epuise']); });
                        var cur = cleDecoupe(r);
                        // Matière/épaisseur déjà saisies (import, ancienne saisie) qui ne correspondent à aucun panneau : conservées et signalées.
                        if (cur && !cles[cur]) opts.push([cur, horsPanneauLabel(r)]);
                        return opts;
                    },
                    value: cleDecoupe,
                    onSelect: function (r, v) {
                        var g = groupesPanneaux().filter(function (x) { return x.key === v; })[0];
                        if (g) { r.materiau = g.materiau; r.epaisseur_mm = g.ep; }
                        else if (v === '') { r.materiau = ''; r.epaisseur_mm = null; }
                    } },
                { key: 'forme', label: __('Forme'), type: 'custom', cls: 'cal-w-forme',
                    help: __('Pièce non rectangulaire : angle coupé, arrondi, encoche (pièce en L), trapèze. Longueur et largeur restent celles du rectangle qui l\'englobe : c\'est la place réservée dans le panneau, la forme est dessinée sur le plan.'),
                    render: function (r) {
                        var pts = r.forme ? formePoints(r.forme, r.longueur_mm || 1, r.largeur_mm || 1) : null;
                        return '<button type="button" class="cal-forme-btn" data-forme title="' + esc(__('Choisir la forme de la pièce')) + '">' + formeMini(pts, r.longueur_mm || 1, r.largeur_mm || 1) + '<span>' + esc(formeLibelle(r.forme)) + '</span></button>';
                    } },
                { key: 'chants', label: __('Chants'), type: 'select', cls: 'cal-w-chant',
                    help: IMP ? __('Côtés de la pièce à recouvrir d\'un chant (bande de bordure). « Long » : côté de la longueur ; « large » : côté de la largeur. Le total en pieds est calculé pour acheter la bonne quantité.')
                        : __('Côtés de la pièce à recouvrir d\'un chant (bande de bordure). « Long » : côté de la longueur ; « large » : côté de la largeur. Le total en mètres est calculé pour acheter la bonne quantité.'),
                    options: function () { return CHANTS.map(function (c) { return [String(c[0]), c[1]]; }); },
                    value: function (r) { return String(r.chants | 0); },
                    onSelect: function (r, v) { r.chants = parseInt(v, 10) || 0; } },
                { key: 'rotation_autorisee', label: __('Pivot.'), help: __('Cochée : la pièce peut être tournée de 90° dans le panneau pour mieux l\'utiliser. Décochez-la si le sens du fil du bois compte (placage, motif).'), type: 'check', cls: 'cal-w-chk' }
            ],
            groupBy: function (r) {
                var cle = cleDecoupe(r), liste = groupesPanneaux(), k = -1;
                liste.forEach(function (g, i) { if (g.key === cle) k = i; });
                var ordre = k >= 0 ? k : (cle ? 998 : 999);
                var label = k >= 0 ? liste[k].label : (cle ? horsPanneauLabel(r) : __('Aucun panneau choisi'));
                return { key: cle || '_aucun', label: label, ordre: ordre, ok: k >= 0, vide: !cle };
            },
            groupSummary: function (rows) {
                var n = 0, area = 0;
                rows.forEach(function (r) { n += r.quantite; area += r.quantite * aireDecoupe(r); });
                var ch = 0;
                rows.forEach(function (r) { ch += chantMetres(r); });
                return nPieces(n) + ' · ' + fmtArea(area) + (ch > 0 ? ' · ' + __('%s de chant', ufmt('length_m', ch, 1)) : '');
            },
            groupHead: function (x) {
                var resume = '<span class="cal-grp-resume">' + esc(cfg_decoupesResume(x.rows)) + '</span>';
                if (x.g.vide) {
                    return '<div class="cal-grp"><span class="chip">' + __('Aucun panneau choisi') + '</span>'
                        + '<span class="cal-grp-lien is-warn">' + __('Choisissez-le dans la colonne « Panneau » de chaque ligne.') + '</span>' + resume + '</div>';
                }
                if (!x.g.ok) {
                    return '<div class="cal-grp"><span class="chip chip-warm">' + esc(x.g.label) + '</span>'
                        + '<a class="cal-grp-lien is-warn" href="/menuiserie?onglet=panneaux" data-goto="panneaux">' + ICON['alert-triangle'] + ' ' + __('Pas de panneau correspondant à l\'étape 1 : l\'ajouter') + '</a>' + resume + '</div>';
                }
                // Panneaux de l'étape 1 qui portent ce matériau et cette épaisseur.
                var qte = 0, formats = [], vus = {};
                S.panneaux.forEach(function (pn) {
                    if (pn.utilise === 0) return;
                    var mat = String(pn.materiau || pn.nom || '').trim();
                    if (!mat || Core.groupKey(mat, pn.epaisseur_mm > 0 ? pn.epaisseur_mm : null) !== x.g.key) return;
                    qte += dispoPanneau(pn);
                    var f = fmtDims(pn.longueur_mm, pn.largeur_mm);
                    if (!vus[f]) { vus[f] = 1; formats.push(f); }
                });
                return '<div class="cal-grp"><span class="chip chip-solid">' + esc(x.g.label) + '</span>'
                    + '<a class="cal-grp-lien" href="/menuiserie?onglet=panneaux" data-goto="panneaux">' + ICON['link'] + ' ' + __('Débitées dans le panneau de l\'étape 1') + ' : ' + esc(formats.join(', ')) + (qte > 0 ? ' · ' + esc(__('%s en stock', fmt(qte, 0))) : '') + '</a>'
                    + resume + '</div>';
            },
            visible: function (r) { return filtreDecoupes === 'toutes' || (filtreDecoupes === 'faites') === (resteDecoupe(r) === 0); },
            emptyFiltre: __('Aucune pièce à afficher avec ce filtre.'),
            rowClass: function (r) { return (decoupeSansPanneau(r) ? 'cal-row-warn' : '') + (r.quantite > 0 && resteDecoupe(r) === 0 ? ' is-done' : ''); },
            footer: function () {
                var n = 0, area = 0;
                var ch = 0;
                var faites = 0;
                S.decoupes.forEach(function (r) { n += r.quantite; faites += Math.min(r.quantite_faite || 0, r.quantite); area += r.quantite * aireDecoupe(r); ch += chantMetres(r); });
                return '<tr><td colspan="12" class="cal-foot">' + nPieces(n) + (faites > 0 ? ' (' + __('dont %s débitées', fmt(faites, 0)) + ')' : '') + ' · ' + __('%s de matière utile', fmtArea(area)) + (ch > 0 ? ' · ' + __('%s de chant à poser', ufmt('length_m', ch, 1)) : '') + '</td></tr>';
            },
            addRow: addDecoupe,
            onChange: function (key, row, tr) {
                scheduleSave('decoupes');
                if (key === 'quantite' || key === 'quantite_faite') {
                    if (tr) {
                        tr.classList.toggle('is-done', row.quantite > 0 && resteDecoupe(row) === 0);
                        var sf = tr.querySelector('.cal-fait-cell');
                        if (sf) sf.outerHTML = faitCellHtml(row);
                    }
                    refreshDecoupeAlert(false);
                    majFiltreDecoupes();
                }
                if (key === 'panneau' || key === 'longueur_mm' || key === 'largeur_mm') {
                    if (tr) tr.classList.toggle('cal-row-warn', decoupeSansPanneau(row));
                    refreshDecoupeLists();
                    refreshDecoupeAlert(false);
                } else if (key === '_del' || key === '_paste') {
                    refreshDecoupeLists();
                    refreshDecoupeAlert(false);
                }
                if (paneDecoupesGrid) paneDecoupesGrid.footer();
                schedMasses();
            },
            onPaste: pasteDecoupes
        });
        majFiltreDecoupes();
        refreshDecoupeAlert(false);
        renderMasses();
        initOuverturesConstructeur();
        renderPassage();
        paneDecoupes.querySelector('#cal-decoupes-filtre').addEventListener('click', function (e) {
            var b = e.target.closest('[data-filtre]');
            if (!b) return;
            filtreDecoupes = b.getAttribute('data-filtre');
            lsSet('cal-filtre-decoupes', filtreDecoupes);
            majFiltreDecoupes();
            paneDecoupesGrid.render();
        });
        paneDecoupes.querySelector('#cal-decoupes-grid').addEventListener('click', function (e) {
            var b = e.target.closest('[data-fait-toggle]'), tr = b && b.closest('tr[data-i]'), row = tr && S.decoupes[+tr.getAttribute('data-i')];
            if (!row) return;
            row.quantite_faite = resteDecoupe(row) > 0 ? row.quantite : 0;
            paneDecoupesGrid.render();
            scheduleSave('decoupes'); refreshDecoupeAlert(false); majFiltreDecoupes();
        });
        paneDecoupes.querySelector('#cal-gen').addEventListener('click', openGenerateur);
        paneDecoupes.querySelector('#cal-vers-calepinage').addEventListener('click', function () { selectTab('calepinage', true); });
        paneDecoupes.querySelector('#cal-decoupes-grid').addEventListener('click', function (e) {
            var b = e.target.closest('[data-forme]'), tr = b && b.closest('tr[data-i]');
            if (tr && S.decoupes[+tr.getAttribute('data-i')]) openForme(S.decoupes[+tr.getAttribute('data-i')]);
        });
        paneDecoupes.querySelector('#cal-add-decoupe').addEventListener('click', function () {
            addDecoupe();
            var last = paneDecoupes.querySelector('tr[data-i="' + (S.decoupes.length - 1) + '"] input[data-k="meuble"]');
            if (last) last.focus();
        });
        paneDecoupes.querySelector('#cal-import').addEventListener('click', openImport);
        paneDecoupes.querySelector('#cal-clear-decoupes').addEventListener('click', function () {
            if (!S.decoupes.length || !window.confirm(__('Supprimer toutes les pièces de la liste ?'))) return;
            S.decoupes.length = 0;
            paneDecoupesGrid.render();
            refreshDecoupeAlert(false);
            scheduleSave('decoupes');
        });
    }

    // ------------------------------------------------------------------------------------------
    // Poids des meubles -> Pièces & coûts (Répartition des masses)
    // ------------------------------------------------------------------------------------------

    var massesTimer = null, massesZones = {}, massesExcl = true;
    function schedMasses() { clearTimeout(massesTimer); massesTimer = setTimeout(function () { renderMasses(); renderPassage(); }, 400); }

    /** Poids estimé par meuble : surface × épaisseur × densité du matériau, sur les pièces dont l'épaisseur est connue. */
    function poidsMeubles() {
        var map = {}, ordre = [];
        S.decoupes.forEach(function (r) {
            if (!(r.longueur_mm > 0 && r.largeur_mm > 0 && r.quantite > 0)) return;
            var nom = String(r.meuble || '').trim(), m = map[nom];
            if (!m) { m = map[nom] = { nom: nom, n: 0, aire: 0, kg: 0, sansEp: 0 }; ordre.push(nom); }
            var aire = r.quantite * aireDecoupe(r);
            m.n += r.quantite; m.aire += aire;
            if (r.epaisseur_mm > 0) m.kg += aire * r.epaisseur_mm / 1e9 * Core.densiteBois(r.materiau || r.nom);
            else m.sansEp += r.quantite;
        });
        return ordre.map(function (k) { return map[k]; });
    }

    /** Mini schéma du van (mêmes classes que van_schema_mini() côté serveur) : zones données mises en évidence, lecture seule. */
    function vanSchemaMiniSvg(ids) {
        var zones = S.zones || [], titre = zones.filter(function (z) { return ids.indexOf(z.id) >= 0; }).map(function (z) { return z.label; }).join(', ');
        var h = '<svg class="van-schema-mini" viewBox="0 0 620 332" aria-label="' + esc(titre) + '" role="img"><title>' + esc(titre) + '</title><g transform="translate(0,332) rotate(-90)">' + (S.vanSchemaShell || '');
        zones.forEach(function (z) {
            var on = ids.indexOf(z.id) >= 0;
            h += '<rect x="' + z.x + '" y="' + z.y + '" width="' + z.w + '" height="' + z.h + '" rx="10" style="fill:' + (on ? 'var(--primary)' : 'color-mix(in srgb, var(--text) 5%, var(--surface))') + ';stroke:' + (on ? 'var(--primary)' : 'color-mix(in srgb, var(--text) 18%, var(--surface))') + '" stroke-width="' + (on ? 3 : 1) + '"/>';
        });
        return h + '</g></svg>';
    }
    /** Sélecteur de zones à cocher, superposé au schéma (mêmes classes que van_schema_picker() côté serveur, formulaire Pièce). */
    function vanSchemaPickerHtml(ids) {
        var zones = S.zones || [];
        var h = '<div class="van-schema van-schema-picker"><svg viewBox="0 0 332 620" aria-hidden="true">' + (S.vanSchemaShell || '') + '</svg>';
        zones.forEach(function (z) {
            h += '<label class="van-schema-zone-label" style="left:' + (z.x / 332 * 100) + '%;top:' + (z.y / 620 * 100) + '%;width:' + (z.w / 332 * 100) + '%;height:' + (z.h / 620 * 100) + '%">'
                + '<input type="checkbox" class="van-schema-zone" value="' + esc(z.id) + '"' + (ids.indexOf(z.id) >= 0 ? ' checked' : '') + ' title="' + esc(z.label) + '"></label>';
        });
        return h + '</div>';
    }
    /** Fenêtre « Zone du van » d'un meuble : coche une ou plusieurs zones sur le schéma (le poids se répartit également entre elles). */
    function openZoneDialog(nomMeuble, ids, onValider) {
        var dlg = document.createElement('dialog');
        dlg.className = 'popover cal-popover cal-popover-petit';
        dlg.innerHTML = popoverHtml(__('Zone du van') + (nomMeuble ? ' — ' + esc(nomMeuble) : ''),
            '<p class="field-hint">' + __('Cochez une ou plusieurs zones (vu de dessus) ; si plusieurs sont cochées, le poids est réparti également entre elles.') + '</p>'
            + '<div class="van-location-schema">' + vanSchemaPickerHtml(ids) + '</div>',
            '<button type="button" class="btn" data-cancel>' + __('Annuler') + '</button><button type="button" class="btn btn-primary" data-ok>' + __('Valider') + '</button>');
        document.body.appendChild(dlg);
        popoverInit(dlg);
        dlg.addEventListener('close', function () { dlg.remove(); });
        dlg.querySelector('[data-cancel]').addEventListener('click', function () { dlg.close(); });
        dlg.querySelector('[data-ok]').addEventListener('click', function () {
            var checked = Array.prototype.map.call(dlg.querySelectorAll('.van-schema-zone:checked'), function (c) { return c.value; });
            dlg.close();
            onValider(checked);
        });
        dlg.showModal();
    }

    function renderMasses() {
        var host = paneDecoupes.querySelector('#cal-masses');
        if (!host) return;
        var ms = poidsMeubles(), zones = S.zones || [], envoyes = S.meublesEnvoyes || {};
        if (!ms.length) { host.innerHTML = ''; return; }
        var h = '<div class="card"><div class="card-head"><h3>' + __('Poids des meubles') + '</h3></div>'
            + '<p class="text-muted cal-intro">' + __('Poids estimé des pièces à débiter (surface × épaisseur × densité du matériau). Choisissez la zone du van où chaque meuble sera installé, puis envoyez-le vers <a href="/pieces">Pièces &amp; coûts</a> : il apparaît dans la <a href="/repartition-masses">Répartition des masses</a>. Un meuble déjà envoyé est mis à jour tout seul quand ses découpes changent ; sans zone choisie, il en est exclu (onglet « Exclues »).') + '</p>'
            + '<div class="table-scroll"><table class="cal-table"><thead><tr><th>' + __('Meuble') + '</th><th class="num">' + __('Pièces') + '</th><th class="num">' + __('Surface (%s)', I18N.unit.label('area')) + '</th><th class="num">' + __('Poids (%s)', I18N.unit.label('mass')) + '</th><th>' + __('Zone du van') + '</th><th></th></tr></thead><tbody>';
        ms.forEach(function (m, i) {
            var env = envoyes[m.nom], zone = massesZones[m.nom] !== undefined ? massesZones[m.nom] : (env ? String(env.zones || '').split(',').filter(Boolean) : []);
            var kg = Math.round(m.kg * 10) / 10;
            h += '<tr data-m="' + i + '"><td>' + esc(m.nom || __('Sans meuble')) + (m.sansEp ? ' <span class="text-muted" title="' + esc(__('Pièces sans panneau (donc sans épaisseur) : non comptées dans le poids.')) + '">' + esc(__('(%s sans épaisseur)', m.sansEp)) + '</span>' : '') + '</td>'
                + '<td class="num">' + fmt(m.n, 0) + '</td><td class="num">' + fmt(I18N.unit.val('area', m.aire / 1e6), 2) + '</td><td class="num">' + (kg > 0 ? fmt(I18N.unit.val('mass', kg), 1) : '—') + '</td>'
                + (function () {
                    var txt = zone.length ? zones.filter(function (z) { return zone.indexOf(z.id) >= 0; }).map(function (z) { return z.label; }).join(', ') : __('— Aucune zone —');
                    return '<td><button type="button" class="cal-zone-btn" data-act="zone" title="' + esc(txt) + '">' + vanSchemaMiniSvg(zone) + '<span>' + esc(txt) + '</span></button></td>';
                })()
                + '<td><button type="button" class="btn btn-sm cal-mass-send"' + (kg > 0 ? '' : ' disabled') + '>' + ICON.upload + ' ' + (env ? __('Mettre à jour') : _x('Envoyer', 'poids du meuble')) + '</button></td></tr>';
        });
        h += '</tbody></table></div><label class="check check-sm mt-3"><input type="checkbox" id="cal-mass-excl"' + (massesExcl ? ' checked' : '') + '> ' + __('Exclure du poids les panneaux liés dans Pièces &amp; coûts (évite de compter deux fois la même matière)') + '</label></div>';
        host.innerHTML = h;
        host.querySelector('#cal-mass-excl').addEventListener('change', function () { massesExcl = this.checked; });
        // La zone s'enregistre dès qu'elle est choisie (comme les autres champs) ; le bouton remet à jour le poids.
        Array.prototype.forEach.call(host.querySelectorAll('[data-act="zone"]'), function (b) {
            b.addEventListener('click', function () {
                var tr = b.closest('tr'), m = ms[+tr.getAttribute('data-m')];
                openZoneDialog(m.nom, massesZones[m.nom] !== undefined ? massesZones[m.nom] : (envoyes[m.nom] ? String(envoyes[m.nom].zones || '').split(',').filter(Boolean) : []), function (ids) {
                    massesZones[m.nom] = ids;
                    renderMasses();
                    var tr2 = host.querySelector('tr[data-m="' + tr.getAttribute('data-m') + '"]');
                    if (tr2 && m.kg > 0 && (envoyes[m.nom] || ids.length)) tr2.querySelector('.cal-mass-send').click();
                });
            });
        });
        Array.prototype.forEach.call(host.querySelectorAll('.cal-mass-send'), function (b) {
            b.addEventListener('click', function () {
                var tr = b.closest('tr'), m = ms[+tr.getAttribute('data-m')], zoneIds = massesZones[m.nom] || [], zone = zoneIds.join(','), auto = b.getAttribute('data-auto') === '1';
                b.disabled = true;
                post('/menuiserie/masse', { meuble: m.nom, poids: String(Math.round(m.kg * 100) / 100), zones: zone, exclure_panneaux: !auto && host.querySelector('#cal-mass-excl').checked ? '1' : '0' })
                    .then(function (r) {
                        if (!r || !r.ok) throw new Error('x');
                        envoyes[m.nom] = { id: r.piece_id, poids: m.kg, zones: r.zones };
                        S.meublesEnvoyes = envoyes;
                        var mn = m.nom || __('sans nom'), mw = ufmt('mass', m.kg, 1);
                        window.showToast('success', (r.cree ? __('Meuble « %s » envoyé : %s', mn, mw) : auto ? __('Meuble « %s » mis à jour automatiquement : %s', mn, mw) : __('Meuble « %s » mis à jour : %s', mn, mw)) + (zoneIds.length ? '' : ' ' + __('(sans zone : exclu de la Répartition des masses tant qu\'aucune n\'est choisie)')) + '.', { url: BASE + '/repartition-masses', label: __('Répartition des masses') });
                        renderMasses();
                    }).catch(function () { b.disabled = false; toast('error', __('Envoi impossible.')); });
            });
        });
        // Un meuble déjà envoyé suit ses découpes : si son poids a changé, sa pièce est mise à jour sans action.
        Array.prototype.forEach.call(host.querySelectorAll('tr[data-m]'), function (tr) {
            var m = ms[+tr.getAttribute('data-m')], env = envoyes[m.nom], b = tr.querySelector('.cal-mass-send');
            if (env && m.kg > 0 && Math.abs((env.poids || 0) - m.kg) > 0.01) { b.setAttribute('data-auto', '1'); b.click(); }
        });
    }
    function addDecoupe() {
        var last = S.decoupes[S.decoupes.length - 1];
        var def = panneauParDefaut();
        S.decoupes.push(newDecoupe(last ? { meuble: last.meuble, materiau: last.materiau, epaisseur_mm: last.epaisseur_mm } : (def ? { materiau: def.materiau, epaisseur_mm: def.ep } : {})));
        paneDecoupesGrid.render();
    }

    // Suivi des pièces : filtre « À débiter / Débitées / Toutes » et colonne « Faites ».
    var filtreDecoupes = lsGet('cal-filtre-decoupes') || 'toutes';
    if (['toutes', 'restantes', 'faites'].indexOf(filtreDecoupes) < 0) filtreDecoupes = 'toutes';
    /** Cellule « Faites » : nombre fait / total, pastille d'état, bouton qui marque (ou démarque) toute la ligne. */
    function faitCellHtml(r) {
        var fini = r.quantite > 0 && resteDecoupe(r) === 0, entamee = !fini && (r.quantite_faite || 0) > 0;
        return '<span class="cal-fait-cell"><span class="cal-fait-nb">' + fmt(r.quantite_faite || 0, 0) + ' / ' + fmt(r.quantite, 0) + '</span>'
            + (fini ? ' <span class="chip chip-success">' + ICON.check + ' ' + __('débitée') + '</span>' : (entamee ? ' <span class="chip chip-warm">' + __('en cours') + '</span>' : ''))
            + ' <button type="button" class="btn btn-icon btn-sm" data-fait-toggle title="' + esc(fini ? __('Remettre à débiter') : __('Marquer comme débitée')) + '" aria-label="' + esc(fini ? __('Remettre à débiter') : __('Marquer comme débitée')) + '">' + (fini ? ICON['undo-2'] : ICON.check) + '</button></span>';
    }
    function majFiltreDecoupes() {
        var host = paneDecoupes.querySelector('#cal-decoupes-filtre');
        if (!host) return;
        var nTous = 0, nFaites = 0;
        S.decoupes.forEach(function (r) { if (decoupeVide(r)) return; nTous++; if (r.quantite > 0 && resteDecoupe(r) === 0) nFaites++; });
        host.hidden = nFaites === 0 && filtreDecoupes === 'toutes';
        function chip(cle, libelle, n) {
            var actif = filtreDecoupes === cle;
            return '<button type="button" class="liste-chip' + (actif ? ' is-actif' : '') + (n === 0 && !actif ? ' is-vide' : '') + '" data-filtre="' + cle + '" aria-pressed="' + (actif ? 'true' : 'false') + '">'
                + (cle === 'toutes' ? '' : '<span class="liste-chip-point"></span>') + esc(libelle) + ' <b class="chip chip-count">' + n + '</b></button>';
        }
        host.innerHTML = chip('toutes', __('Toutes'), nTous) + chip('restantes', __('À débiter'), nTous - nFaites) + chip('faites', __('Débitées'), nFaites);
    }

    function refreshDecoupeLists() {
        var host = paneDecoupes.querySelector('#cal-decoupes-lists');
        var eps = uniq(S.panneaux.map(function (p) { return p.epaisseur_mm > 0 ? dispVal(p.epaisseur_mm) : p.epaisseur_mm; }).concat(S.decoupes.map(function (d) { return d.epaisseur_mm > 0 ? dispVal(d.epaisseur_mm) : d.epaisseur_mm; })).concat(EPAISSEURS));
        host.innerHTML = datalist('cal-meubles', uniq(S.decoupes.map(function (d) { return d.meuble; })))
            + datalist('cal-mats', matList()) + datalist('cal-eps', eps);
    }

    function cfg_decoupesResume(rows) {
        var n = 0, area = 0, ch = 0;
        rows.forEach(function (r) { n += r.quantite; area += r.quantite * aireDecoupe(r); ch += chantMetres(r); });
        return nPieces(n) + ' · ' + fmtArea(area) + (ch > 0 ? ' · ' + __('%s de chant', ufmt('length_m', ch, 1)) : '');
    }

    function decoupeSansPanneau(r) {
        if (!(r.longueur_mm > 0 && r.largeur_mm > 0) || resteDecoupe(r) === 0) return false;
        return Core.buildProblem(S.panneaux, [r]).erreurs.length > 0;
    }

    function refreshDecoupeAlert(rerender) {
        var host = paneDecoupes.querySelector('#cal-decoupes-alert');
        var err = Core.buildProblem(S.panneaux, S.decoupes.filter(function (r) { return resteDecoupe(r) > 0; })).erreurs;
        if (!err.length) { host.innerHTML = ''; if (rerender && paneDecoupesGrid) paneDecoupesGrid.render(); return; }
        var noms = {};
        err.forEach(function (e) { noms[(e.materiau || __('sans matériau')) + (e.epaisseur_mm ? ' ' + fmtLen(e.epaisseur_mm) : '')] = 1; });
        host.innerHTML = '<div class="cal-banner cal-banner-warn">' + ICON['alert-triangle'] + '<div><strong>' + esc(_n('%d ligne sans panneau correspondant', '%d lignes sans panneau correspondant', err.length)) + '</strong> ' + __('(lignes surlignées)') + ' : ' + esc(Object.keys(noms).join(' ; '))
            + '. ' + __('Ajoutez le panneau à l\'<a href="/menuiserie?onglet=panneaux" data-goto="panneaux">étape 1 (Panneaux)</a> avec le même matériau et la même épaisseur.') + '</div></div>';
        if (rerender && paneDecoupesGrid) paneDecoupesGrid.render();
    }

    function pasteDecoupes(text, rowIndex, startKey) {
        var cols = ['meuble', 'nom', 'longueur_mm', 'largeur_mm', 'quantite', 'materiau', 'epaisseur_mm', 'rotation_autorisee'];
        var numeric = { longueur_mm: 1, largeur_mm: 1, quantite: 1, epaisseur_mm: 1 };
        var start = Math.max(0, cols.indexOf(startKey));
        var lines = text.replace(/\r/g, '').split('\n');
        if (lines.length && lines[lines.length - 1] === '') lines.pop();
        var table = lines.map(function (l) { return l.split('\t'); });
        // Ligne d'en-tête collée avec les données : une cellule non numérique là où on attend un nombre.
        var first = table[0] || [];
        var header = first.some(function (v, j) {
            var key = cols[start + j];
            return key && numeric[key] && String(v).trim() !== '' && parseNum(v) == null;
        });
        if (header) table.shift();
        table.forEach(function (cells, li) {
            var idx = rowIndex + li;
            while (S.decoupes.length <= idx) S.decoupes.push(newDecoupe());
            var r = S.decoupes[idx];
            cells.forEach(function (v, j) {
                var key = cols[start + j];
                if (!key) return;
                v = v.trim();
                if (key === 'rotation_autorisee') r[key] = /^(0|non|no|false|n)$/i.test(v) ? 0 : 1;
                else if (key === 'quantite') { var q = parseNum(v); r[key] = q != null && q >= 1 ? Math.round(q) : 1; }
                else if (numeric[key]) r[key] = parseDim(v);
                else r[key] = v;
            });
            if (r.longueur_mm == null) r.longueur_mm = 0;
            if (r.largeur_mm == null) r.largeur_mm = 0;
            var d0 = panneauParDefaut();
            if (d0 && !String(r.materiau || '').trim() && !(r.epaisseur_mm > 0)) { r.materiau = d0.materiau; r.epaisseur_mm = d0.ep; }
        });
    }

    // Import d'un fichier (CSV, Excel, LibreOffice) -----------------------------------------------

    function colLetter(i) {
        var s = '';
        for (i += 1; i > 0; i = Math.floor((i - 1) / 26)) s = String.fromCharCode(65 + (i - 1) % 26) + s;
        return s;
    }

    function openImport() {
        var Imp = window.CalepinageImport;
        if (!Imp) { toast('error', __('Le module d\'import n\'est pas chargé : rechargez la page.')); return; }
        var dlg = document.createElement('dialog');
        dlg.className = 'popover cal-popover';
        var st = { feuilles: [], fi: 0, mp: { map: {}, inverse: false }, entete: true, result: null };
        dlg.innerHTML = popoverHtml(__('Importer des découpes depuis un fichier'),
            '<p class="text-muted form-lead">' + __('Fichier CSV, TSV, Excel (.xlsx, .xls), LibreOffice (.ods), export OpenCutList (CSV) ou dessin DXF : une ligne par pièce (pour un DXF, une pièce par rectangle).') + ' '
            + __('Les colonnes sont devinées d\'après leurs titres (longueur, largeur, quantité, matériau, épaisseur, nom, meuble…) ; vous pouvez les corriger avant d\'importer.') + '</p>'
            + '<input type="file" id="cal-imp-file" accept=".csv,.tsv,.txt,.xlsx,.xlsm,.xls,.ods,.dxf">'
            + '<div id="cal-imp-err" class="cal-banner cal-banner-error" hidden></div>'
            + '<div id="cal-imp-warn" class="cal-banner cal-banner-warn" hidden></div>'
            + '<div id="cal-imp-body" hidden>'
            + '<div class="cal-imp-opts">'
            + '<label id="cal-imp-sheet-wrap" hidden>' + __('Feuille') + '<select id="cal-imp-sheet"></select></label>'
            + '<label class="cal-check"><input type="checkbox" id="cal-imp-head" checked> ' + __('La 1re ligne contient les titres') + '</label>'
            + '<label>' + __('Unité des cotes') + '<select id="cal-imp-unit"><option value="mm">' + __('millimètres') + '</option><option value="cm">' + __('centimètres') + '</option><option value="m">' + __('mètres') + '</option><option value="in">' + __('pouces') + '</option></select></label>'
            + '<label>' + __('Matériau par défaut') + '<input type="text" id="cal-imp-mat" list="cal-mats" placeholder="' + esc(__('si pas de colonne')) + '"></label>'
            + '<label>' + __('Épaisseur par défaut (%s)', UL) + '<input type="text" inputmode="decimal" id="cal-imp-ep" size="5" placeholder="' + esc(__('si pas de colonne')) + '"></label>'
            + '<label>' + __('Meuble par défaut') + '<input type="text" id="cal-imp-meuble" list="cal-meubles" placeholder="' + esc(__('si pas de colonne')) + '"></label>'
            + '<label>' + __('Ajout') + '<select id="cal-imp-mode"><option value="ajouter">' + __('Ajouter aux découpes existantes') + '</option><option value="remplacer">' + __('Remplacer les découpes existantes') + '</option></select></label>'
            + '</div><h3 class="cal-imp-h">' + __('Correspondance des colonnes') + '</h3><div class="cal-imp-map" id="cal-imp-map"></div>'
            + '<h3 class="cal-imp-h">' + __('Aperçu') + '</h3><div id="cal-imp-preview"></div></div>',
            '<button type="button" class="btn" data-cancel>' + __('Annuler') + '</button>'
            + '<button type="button" class="btn btn-primary" data-ok disabled>' + __('Importer') + '</button>');
        document.body.appendChild(dlg);
        popoverInit(dlg);
        var $ = function (id) { return dlg.querySelector('#' + id); };
        var okBtn = dlg.querySelector('[data-ok]');
        // Cotes sans unité dans le fichier : lues dans l'unité d'affichage (un fichier qui annonce sa propre unité la garde).
        $('cal-imp-unit').value = IMP ? 'in' : 'mm';

        function lignes() { return st.feuilles[st.fi] ? st.feuilles[st.fi].lignes : []; }

        function buildMap() {
            var ncol = lignes().reduce(function (m, r) { return Math.max(m, r.length); }, 0), head = lignes()[0] || [];
            var h = '';
            Imp.FIELDS.forEach(function (f) {
                var cur = st.mp.map[f.key];
                h += '<label>' + esc(f.label) + '<select data-field="' + f.key + '"><option value="">' + __('— aucune —') + '</option>';
                for (var i = 0; i < ncol; i++) {
                    var t = st.entete && head[i] !== undefined && String(head[i]).trim() !== '' ? ' : ' + String(head[i]).slice(0, 26) : '';
                    h += '<option value="' + i + '"' + (cur === i ? ' selected' : '') + '>' + esc(__('Colonne %s', colLetter(i))) + esc(t) + '</option>';
                }
                h += '</select></label>';
            });
            h += '<label class="cal-check" id="cal-imp-inv-wrap"' + (st.mp.map.rotation_autorisee === undefined ? ' hidden' : '') + '><input type="checkbox" id="cal-imp-inv"' + (st.mp.inverse ? ' checked' : '') + '> ' + __('La colonne indique un fil imposé (« oui » = ne pas pivoter)') + '</label>';
            $('cal-imp-map').innerHTML = h;
        }

        function guess() {
            var head = lignes()[0] || [];
            st.mp = Imp.guessMapping(head);
            st.entete = Imp.looksLikeHeader(head, st.mp);
            if (!st.entete) {
                // Sans titres : on suppose l'ordre Pièce, Longueur, Largeur, Quantité.
                st.mp = { map: {}, inverse: false };
                if (head.length >= 3) st.mp.map = { nom: 0, longueur_mm: 1, largeur_mm: 2 };
                if (head.length >= 4) st.mp.map.quantite = 3;
            }
            $('cal-imp-head').checked = st.entete;
            // Unité annoncée par un titre de colonne (« Longueur (mm) ») : elle prime sur le système d'unités des réglages.
            if (st.entete && !(st.feuilles[st.fi] || {}).unite) {
                var du = Imp.detectUnit(head, st.mp);
                if (du) $('cal-imp-unit').value = du;
            }
        }

        function preview() {
            var res = Imp.buildRows(lignes(), st.mp, {
                entete: st.entete, unite: $('cal-imp-unit').value, materiau: $('cal-imp-mat').value.trim(),
                epaisseur: parseDim($('cal-imp-ep').value), meuble: $('cal-imp-meuble').value.trim()
            });
            st.result = res;
            var uh = IMP ? ' (' + UL + ')' : '';
            var h = '<p><strong>' + esc(_n('%d pièce à importer', '%d pièces à importer', res.lignes.length)) + '</strong>'
                + (res.ignorees.length ? ' · <span class="cal-need">' + esc(_n('%d ligne ignorée', '%d lignes ignorées', res.ignorees.length))
                + ' (' + esc(res.ignorees.slice(0, 6).map(function (x) { return __('ligne %s', x.ligne); }).join(', ')) + (res.ignorees.length > 6 ? '…' : '') + ' : ' + esc(res.ignorees[0].raison) + ')</span>' : '') + '</p>';
            if (st.mp.map.longueur_mm === undefined || st.mp.map.largeur_mm === undefined) h += '<p class="cal-need">' + __('Indiquez les colonnes de la longueur et de la largeur.') + '</p>';
            if (res.lignes.length) {
                h += '<div class="table-scroll"><table class="cal-table"><thead><tr><th>' + __('Meuble') + '</th><th>' + __('Libellé') + '</th><th>' + __('Pièce') + '</th><th class="num">' + __('Longueur') + uh + '</th><th class="num">' + __('Largeur') + uh + '</th><th class="num">' + __('Qté') + '</th><th>' + __('Matériau') + '</th><th class="num">' + __('Ép.') + uh + '</th><th>' + __('Pivot.') + '</th></tr></thead><tbody>'
                    + res.lignes.slice(0, 6).map(function (r) {
                        return '<tr><td>' + esc(r.meuble) + '</td><td>' + esc(r.nom) + '</td><td class="num">' + fmtDim(r.longueur_mm) + '</td><td class="num">' + fmtDim(r.largeur_mm) + '</td><td class="num">' + r.quantite
                            + '</td><td>' + esc(r.materiau) + '</td><td class="num">' + (r.epaisseur_mm ? fmtDim(r.epaisseur_mm) : '') + '</td><td>' + (r.rotation_autorisee ? __('oui') : __('non')) + '</td></tr>';
                    }).join('') + '</tbody></table></div>' + (res.lignes.length > 6 ? '<p class="text-muted">' + esc(_n('… et %d autre.', '… et %d autres.', res.lignes.length - 6)) + '</p>' : '');
            }
            $('cal-imp-preview').innerHTML = h;
            okBtn.disabled = !res.lignes.length;
        }

        // Unité et remarque propres à la feuille (DXF : unité du dessin, formes non rectangulaires…).
        function appliquerFeuille() {
            var f = st.feuilles[st.fi] || {};
            $('cal-imp-unit').value = f.unite || (IMP ? 'in' : 'mm');
            var w = $('cal-imp-warn');
            w.hidden = !f.avertissement;
            w.innerHTML = f.avertissement ? ICON['alert-triangle'] + '<div>' + esc(f.avertissement) + '</div>' : '';
        }

        function afterLoad() {
            var sel = $('cal-imp-sheet');
            sel.innerHTML = st.feuilles.map(function (f, i) { return '<option value="' + i + '">' + esc(__('%s (%d lignes)', f.nom, f.lignes.length)) + '</option>'; }).join('');
            $('cal-imp-sheet-wrap').hidden = st.feuilles.length < 2;
            st.fi = 0;
            appliquerFeuille();
            guess(); buildMap(); preview();
            $('cal-imp-body').hidden = false;
        }

        $('cal-imp-file').addEventListener('change', function () {
            var file = this.files && this.files[0];
            if (!file) return;
            $('cal-imp-err').hidden = true;
            $('cal-imp-body').hidden = true;
            Imp.loadFile(file).then(function (r) {
                if (!r.feuilles.length) throw new Error('vide');
                st.feuilles = r.feuilles;
                afterLoad();
            }).catch(function (err) {
                $('cal-imp-err').hidden = false;
                $('cal-imp-err').innerHTML = ICON['alert-triangle'] + '<div>' + (err && err.message === 'dxf-binaire'
                    ? __('Ce DXF est au format binaire : réenregistrez-le au format DXF texte (ASCII).')
                    : __('Impossible de lire ce fichier (vide ou format non reconnu). Essayez un export CSV.')) + '</div>';
            });
        });
        $('cal-imp-sheet').addEventListener('change', function () { st.fi = +this.value; appliquerFeuille(); guess(); buildMap(); preview(); });
        $('cal-imp-head').addEventListener('change', function () {
            st.entete = this.checked;
            if (st.entete) st.mp = Imp.guessMapping(lignes()[0] || []);
            buildMap(); preview();
        });
        ['cal-imp-unit', 'cal-imp-mat', 'cal-imp-ep', 'cal-imp-meuble'].forEach(function (id) { $(id).addEventListener('input', preview); $(id).addEventListener('change', preview); });
        dlg.addEventListener('change', function (e) {
            var s = e.target.closest('select[data-field]');
            if (s) {
                if (s.value === '') delete st.mp.map[s.getAttribute('data-field')]; else st.mp.map[s.getAttribute('data-field')] = +s.value;
                if (s.getAttribute('data-field') === 'rotation_autorisee') { var w = $('cal-imp-inv-wrap'); if (w) w.hidden = s.value === ''; }
                preview();
            } else if (e.target.id === 'cal-imp-inv') { st.mp.inverse = e.target.checked; preview(); }
        });
        dlg.addEventListener('close', function () { dlg.remove(); });
        dlg.querySelector('[data-cancel]').addEventListener('click', function () { dlg.close(); });
        okBtn.addEventListener('click', function () {
            if (!st.result || !st.result.lignes.length) return;
            if ($('cal-imp-mode').value === 'remplacer') S.decoupes.length = 0;
            else while (S.decoupes.length && decoupeVide(S.decoupes[S.decoupes.length - 1])) S.decoupes.pop();
            var d1 = panneauParDefaut();
            st.result.lignes.forEach(function (r) {
                if (d1 && !String(r.materiau || '').trim() && !(r.epaisseur_mm > 0)) { r.materiau = d1.materiau; r.epaisseur_mm = d1.ep; }
                S.decoupes.push(newDecoupe(r));
            });
            paneDecoupesGrid.render();
            refreshDecoupeLists();
            refreshDecoupeAlert(false);
            saveKind('decoupes', true);
            toast('success', _n('%d pièce importée.', '%d pièces importées.', st.result.lignes.length));
            dlg.close();
        });
        dlg.showModal();
    }


    // ------------------------------------------------------------------------------------------
    // Onglet Panneaux
    // ------------------------------------------------------------------------------------------

    var panePanneaux = app.querySelector('[data-pane="panneaux"]');
    var panePanneauxGrid;

    function initPanneaux() {
        panePanneaux.innerHTML =
            '<details class="cal-etape-aide"><summary>' + __('Bon à savoir') + '</summary><p>'
            + __('Les panneaux dont vous disposez, ou que vous comptez acheter. Reprenez-les depuis <a href="/pieces">Pièces &amp; coûts</a> : leur quantité et leur prix y restent gérés, vous n\'ajoutez ici que les dimensions.') + ' '
            + __('Cochez « Chute » pour un morceau récupéré.') + ' '
            + __('Le fil du bois est supposé suivre la longueur du panneau : c\'est la case « Pivot. » de chaque pièce, à l\'étape 2, qui décide si elle peut être tournée.')
            + '</p></details>'
            + '<div class="card"><div id="cal-panneaux-grid"></div>'
            + '<div class="cal-actions">'
            + '<button type="button" class="btn btn-primary" id="cal-from-pieces">' + ICON['link'] + ' ' + __('Reprendre depuis Pièces &amp; coûts') + '</button>'
            + '<button type="button" class="btn" id="cal-add-panneau">' + ICON.plus + ' ' + __('Ajouter un panneau') + '</button></div>'
            + '<div id="cal-panneaux-lists"></div></div>';
        panePanneaux.querySelector('#cal-panneaux-lists').innerHTML = panneauxLists();
        panePanneauxGrid = makeGrid(panePanneaux.querySelector('#cal-panneaux-grid'), {
            rows: S.panneaux,
            empty: __('Aucun panneau. Reprenez-les depuis Pièces &amp; coûts ou ajoutez-en un.'),
            kind: 'panneaux',
            columns: [
                { key: 'nom', label: __('Panneau'), type: 'custom', cls: 'cal-w-nom', render: function (r) {
                    if (r.piece_id) {
                        return '<a class="cal-piece-link" href="' + BASE + '/pieces/' + r.piece_id + '/edit" title="' + esc(__('Modifier la pièce liée dans Pièces & coûts')) + '">' + ICON['link'] + ' ' + esc(r.nom) + '</a>'
                            + (r.piece_statut && !I18N.vocab.is(r.piece_statut, 'delivered') ? ' <span class="chip">' + esc(r.piece_statut) + '</span>' : '');
                    }
                    return '<input type="text" data-k="nom" value="' + esc(r.nom) + '" placeholder="' + esc(__('ex. CP bouleau %s', IMP ? '3/4 in' : '18 mm')) + '" autocomplete="off" aria-label="' + esc(__('Panneau')) + '">';
                } },
                { key: 'materiau', label: __('Matériau'), help: __('Nom de la matière : il apparaît dans la liste « Panneau » de l\'étape 2, avec l\'épaisseur, pour rattacher les pièces à leurs panneaux.'), type: 'text', list: 'cal-mats-p', ph: __('ex. Contreplaqué bouleau'), cls: 'cal-w-mat' },
                { key: 'epaisseur_mm', label: __('Ép. (%s)', UL), type: 'num', dim: true, nullable: true, blank0: true, list: 'cal-eps-std', cls: 'cal-w-dim' },
                { key: 'format', label: __('Format'), type: 'select', cls: 'cal-w-fmt', help: __('Tailles de panneaux courantes : choisissez-en une pour remplir la longueur et la largeur, ou saisissez vos propres cotes (la liste passe alors sur « Personnalisé »).'),
                    options: function () { return [['', __('Personnalisé')]].concat(FORMATS.map(function (f) { return [f[1] + 'x' + f[2], f[0] + (f[3] ? ' — ' + f[3] : '')]; })); },
                    value: function (r) { return formatKey(r.longueur_mm, r.largeur_mm); },
                    onSelect: function (r, v) { var f = FORMATS.filter(function (x) { return x[1] + 'x' + x[2] === v; })[0]; if (f) { r.longueur_mm = f[1]; r.largeur_mm = f[2]; } } },
                { key: 'longueur_mm', label: __('Long. (%s)', UL), help: __('Dans le sens du fil du bois.'), type: 'num', dim: true, blank0: true, cls: 'cal-w-dim' },
                { key: 'largeur_mm', label: __('Larg. (%s)', UL), type: 'num', dim: true, blank0: true, cls: 'cal-w-dim' },
                { key: 'quantite', label: __('Qté'), type: 'int', cls: 'cal-w-qte', readonly: function (r) { return !!r.piece_id; }, roTitle: __('Quantité de la pièce liée : à modifier dans Pièces & coûts') },
                { key: 'consomme', label: __('Utilisés'), type: 'num', zero: true, blank0: true, cls: 'cal-w-cons',
                    help: __('Nombre de panneaux déjà découpés. Le calcul ne compte que ce qui reste (Qté − Utilisés). « Débit réalisé » dans le calepinage le renseigne tout seul et ajoute les chutes obtenues.'),
                    suffix: function (r) { return dispoSuffixe(r); } },
                { key: 'prix_unitaire', label: __('Prix (€)'), help: __('Prix d\'un panneau, utilisé pour comparer le coût des dispositions.'), type: 'num', nullable: true, blank0: true, cls: 'cal-w-num', readonly: function (r) { return !!r.piece_id; }, roTitle: __('Prix de la pièce liée : à modifier dans Pièces & coûts') },
                { key: 'poids_kg', label: __('Poids (%s)', I18N.unit.label('mass')), type: 'num', mass: true, nullable: true, blank0: true, cls: 'cal-w-num',
                    help: __('Poids réel d\'un panneau entier, si vous le connaissez (sinon le poids est estimé par matériau et épaisseur, voir le détail de chaque panneau dans le calepinage).'),
                    readonly: function (r) { return !!r.piece_id; }, roTitle: __('Poids de la pièce liée : à modifier dans Pièces & coûts') },
                { key: 'est_chute', label: __('Chute'), help: __('À cocher pour un morceau restant d\'un chantier précédent plutôt qu\'un panneau entier. Une chute sert quand elle évite d\'entamer un panneau ou d\'en acheter un ; elle ne sert pas pour une toute petite pièce que les panneaux accueillent sans problème. Elle ne compte pas comme panneau à acheter.'), type: 'check', cls: 'cal-w-chk' },
                { key: 'utilise', label: __('Utiliser'), help: __('Décochez pour ignorer ce panneau dans le calcul sans le supprimer du tableau (par exemple un panneau pas encore acheté).'), type: 'check', cls: 'cal-w-chk' }
            ],
            addRow: addPanneau,
            rowClass: function (r) { return r.quantite > 0 && dispoPanneau(r) === 0 ? 'is-done' : ''; },
            onChange: function (key, row, tr) {
                scheduleSave('panneaux');
                if (tr && (key === 'quantite' || key === 'consomme')) {
                    tr.classList.toggle('is-done', row.quantite > 0 && dispoPanneau(row) === 0);
                    var ds = tr.querySelector('.cal-dispo');
                    if (ds) ds.outerHTML = dispoSuffixe(row);
                    majFiltreDecoupes();
                    if (paneDecoupesGrid) paneDecoupesGrid.render();
                }
                if (tr && (key === 'longueur_mm' || key === 'largeur_mm')) {
                    var fs = tr.querySelector('select[data-k="format"]');
                    if (fs) fs.value = formatKey(row.longueur_mm, row.largeur_mm);
                }
                if (key === '_del' || key === '_paste' || key === 'materiau') {
                    panePanneaux.querySelector('#cal-panneaux-lists').innerHTML = panneauxLists();
                }
                if (paneDecoupesGrid) { refreshDecoupeLists(); refreshDecoupeAlert(true); }
            }
        });
        panePanneaux.querySelector('#cal-add-panneau').addEventListener('click', function () {
            addPanneau();
            var last = panePanneaux.querySelector('tbody tr:last-child input[data-k="nom"]');
            if (last) last.focus();
        });
        panePanneaux.querySelector('#cal-from-pieces').addEventListener('click', openFromPieces);
    }

    function dispoSuffixe(r) {
        var d = dispoPanneau(r), epuise = r.quantite > 0 && d === 0;
        return '<span class="cal-dispo">' + (epuise ? '<span class="chip chip-danger">' + __('épuisé') + '</span>' : '<span class="chip chip-success">' + esc(__('%s dispo.', fmt(d, 0))) + '</span>') + '</span>';
    }

    function panneauxLists() {
        return datalist('cal-mats-p', matList()) + datalist('cal-eps-std', EPAISSEURS);
    }

    function addPanneau() {
        S.panneaux.push(newPanneau({ longueur_mm: DEF_L, largeur_mm: DEF_W }));
        panePanneauxGrid.render();
    }

    // Reprise depuis Pièces & coûts -------------------------------------------------------------

    function openFromPieces() {
        var dlg = document.createElement('dialog');
        dlg.className = 'popover cal-popover';
        var linked = {};
        S.panneaux.forEach(function (p) { if (p.piece_id) linked[p.piece_id] = true; });
        var cands = S.pieces.map(function (p) {
            var d = Core.parseDimensions(p.nom + ' ' + p.notes, IMP);
            return { p: p, d: d, likely: Core.ressemblePanneau(p.nom, p.categorie), linked: !!linked[p.id] };
        });

        function listHtml() {
            var q = Core.norm(dlg.querySelector('#cal-fp-q').value);
            var only = dlg.querySelector('#cal-fp-only').checked;
            var h = '';
            cands.forEach(function (c, i) {
                if (only && !c.likely && !c.checked) return;
                if (q && Core.norm(c.p.nom + ' ' + c.p.categorie).indexOf(q) < 0) return;
                var L = c.d.longueur_mm, W = c.d.largeur_mm;
                var def = !(L && W);
                h += '<tr data-i="' + i + '"' + (c.linked ? ' class="is-linked"' : '') + '>'
                    + '<td><input type="checkbox" data-f="sel"' + (c.checked ? ' checked' : '') + (c.linked ? ' disabled' : '') + '></td>'
                    + '<td><strong>' + esc(c.p.nom) + '</strong><div class="field-hint">' + esc(c.p.categorie) + ' · ' + esc(c.p.statut) + ' · ' + esc(__('qté %s', fmt(c.p.quantite, 2))) + (c.linked ? ' · ' + __('déjà reprise') : '') + '</div></td>'
                    + '<td><input type="text" data-f="mat" value="' + esc(Core.materiauDepuisNom(c.p.nom)) + '"></td>'
                    + '<td><input type="text" inputmode="decimal" data-f="L" class="' + (def ? 'is-default' : '') + '" value="' + dispVal(L || DEF_L) + '"></td>'
                    + '<td><input type="text" inputmode="decimal" data-f="W" class="' + (def ? 'is-default' : '') + '" value="' + dispVal(W || DEF_W) + '"></td>'
                    + '<td><input type="text" inputmode="decimal" data-f="E" value="' + (c.d.epaisseur_mm ? dispVal(c.d.epaisseur_mm) : '') + '"></td></tr>';
            });
            return h || '<tr><td colspan="6" class="cal-empty">' + __('Aucune pièce à afficher. Décochez « Seulement les panneaux probables » pour tout voir.') + '</td></tr>';
        }

        dlg.innerHTML = popoverHtml(__('Reprendre depuis Pièces &amp; coûts'),
            '<p class="text-muted form-lead">' + esc(__('Cochez les pièces qui sont des panneaux. Les dimensions lues dans le nom sont préremplies ; sans dimensions, %s est proposé (surligné) : vérifiez-le.', DEF_LABEL)) + '</p>'
            + '<div class="cal-fp-filters"><input type="search" id="cal-fp-q" placeholder="' + esc(__('Rechercher une pièce…')) + '">'
            + '<label class="cal-check"><input type="checkbox" id="cal-fp-only" checked> ' + __('Seulement les panneaux probables') + '</label></div>'
            + '<div class="cal-fp-scroll"><table class="cal-grid"><thead><tr><th></th><th>' + __('Pièce') + '</th><th>' + __('Matériau') + '</th><th>' + __('Long. (%s)', UL) + '</th><th>' + __('Larg. (%s)', UL) + '</th><th>' + __('Ép. (%s)', UL) + '</th></tr></thead>'
            + '<tbody id="cal-fp-body"></tbody></table></div>',
            '<button type="button" class="btn" data-cancel>' + __('Annuler') + '</button>'
            + '<button type="button" class="btn btn-primary" data-ok>' + __('Reprendre la sélection') + '</button>');
        document.body.appendChild(dlg);
        popoverInit(dlg);
        var body = dlg.querySelector('#cal-fp-body');
        var refresh = function () { body.innerHTML = listHtml(); };
        refresh();
        dlg.querySelector('#cal-fp-q').addEventListener('input', refresh);
        dlg.querySelector('#cal-fp-only').addEventListener('change', refresh);
        body.addEventListener('change', function (e) {
            var tr = e.target.closest('tr[data-i]');
            if (tr && e.target.dataset.f === 'sel') cands[+tr.dataset.i].checked = e.target.checked;
        });
        dlg.querySelector('[data-cancel]').addEventListener('click', function () { dlg.close(); });
        dlg.addEventListener('close', function () { dlg.remove(); });
        dlg.querySelector('[data-ok]').addEventListener('click', function () {
            var added = 0;
            Array.prototype.forEach.call(body.querySelectorAll('tr[data-i]'), function (tr) {
                var c = cands[+tr.dataset.i];
                if (!c.checked || c.linked) return;
                var g = function (f) { return tr.querySelector('[data-f="' + f + '"]').value; };
                var L = parseDim(g('L')), W = parseDim(g('W'));
                S.panneaux.push(newPanneau({
                    piece_id: c.p.id, nom: c.p.nom, quantite: c.p.quantite, piece_statut: c.p.statut,
                    materiau: g('mat').trim(), epaisseur_mm: parseDim(g('E')),
                    longueur_mm: Math.max(L || 0, W || 0), largeur_mm: Math.min(L || 0, W || 0)
                }));
                added++;
            });
            dlg.close();
            if (added) {
                // Un enregistrement renvoie le prix de la pièce : on le récupère sans attendre une autre modification.
                panePanneauxGrid.render();
                panePanneaux.querySelector('#cal-panneaux-lists').innerHTML = panneauxLists();
                refreshDecoupeLists();
                refreshDecoupeAlert(true);
                saveKind('panneaux', true).then(function () { panePanneauxGrid.render(); });
                toast('success', _n('%d panneau repris depuis Pièces & coûts.', '%d panneaux repris depuis Pièces & coûts.', added));
            }
        });
        dlg.showModal();
    }

    // ------------------------------------------------------------------------------------------
    // Onglet Calepinage
    // ------------------------------------------------------------------------------------------

    var paneCal = app.querySelector('[data-pane="calepinage"]');
    var V = { view: null, label: '', nom: '', result: null, cid: null, stale: false, worker: null, undo: [], redo: [], sel: null, owned: false, edited: false, helpOpen: false, moveOpen: false, comboOpen: false, chutesAjoutees: {}, faits: {}, sheetsFaits: {}, showSeq: false };
    var palette = {};

    function loadParams() {
        var d = { mode: 'guillotine', kerf: 3, rognage: 0, illimite: true };
        try {
            var saved = JSON.parse(lsGet('calepinage.params') || '{}');
            delete saved.tempsMs;   // l'ancien réglage de durée n'existe plus : la recherche s'arrête d'elle-même
            return Object.assign(d, saved);
        } catch (e) { return d; }
    }
    var params = loadParams();
    // Durée de recherche automatique : au plus 30 s, et le calcul s'arrête avant dès que le minimum théorique de panneaux
    // est atteint ou que la recherche ne progresse plus. « Chercher plus longtemps » monte à 60 s.
    var DUREE_MAX = 30000, DUREE_PLUS_LONGUE = 60000;

    /**
     * Barre d'outils permanente de l'onglet : calepinages enregistrés et nom | fichier | édition | calcul | sortie | aide.
     * Elle est créée une fois (les champs gardent leur saisie) ; updateToolbar() ajuste l'état des boutons.
     */
    var AIDE_PARAMS = {
        mode: __('Scie circulaire : coupes de bout en bout, comme avec une scie sur rail ou une scie sur table ; la disposition obtenue est toujours réalisable ainsi. Coupe libre (CNC, scie sauteuse) : les pièces peuvent être placées n\'importe où ; le panneau se remplit parfois un peu mieux, mais certaines pièces ne se détachent pas d\'une seule coupe traversante.'),
        kerf: __('Largeur de matière enlevée par la lame (la saignée), en général %s pour une scie circulaire. Elle est laissée entre deux pièces voisines. Pour une CNC, indiquez le diamètre de la fraise.', IMP ? __('1/16 à 5/32 in') : __('2 à 4 mm')),
        rognage: __('Marge laissée libre sur tout le pourtour de chaque panneau, que l\'on recoupe avant de débiter (bords abîmés ou pas droits, bord de référence). Aucune pièce n\'est placée dans cette bande. Laissez 0 si vous utilisez les panneaux tels quels ; sinon %s.', IMP ? __('une fraction de pouce (1/8 à 3/8 in)') : __('quelques millimètres (3 à 10)')),
        illimite: __('Si le stock ne suffit pas, le calcul ajoute des panneaux supplémentaires (du plus grand format du matériau) pour placer toutes les pièces : ils apparaissent « à acheter ». Décochez pour ne travailler qu\'avec votre stock : les pièces qui ne tiennent pas restent non placées.')
    };
    function aideParam(cle, titre) {
        return ' <button type="button" class="cal-tip" data-tip="' + esc(AIDE_PARAMS[cle]) + '" aria-label="' + esc(__('Aide : %s', titre)) + '">' + ICON['help-circle'] + '</button>';
    }

    function toolbarHtml() {
        function tb(act, icon, label, prio) {
            return '<button type="button" class="float-btn" data-act="' + act + '"' + (prio ? ' data-prio="' + prio + '"' : '') + ' title="' + esc(label) + '" aria-label="' + esc(label) + '" disabled>' + ICON[icon] + '</button>';
        }
        var sep = '<span class="float-bar-sep" role="separator"></span>';
        return '<div class="cal-editbar float-bar cal-noprint" id="cal-editbar" data-bulle="' + esc(__('Nouveau, enregistrer, annuler, calculer… : les outils du calepinage sont ici')) + '" data-bulle-cote="centre"><div class="cal-toolbar" role="toolbar" aria-label="' + esc(__('Outils du calepinage')) + '">'
            + '<div class="cal-combo">' + tb('combo', 'folder-open', __('Ouvrir un calepinage enregistré')).replace('<button ', '<button aria-haspopup="listbox" aria-expanded="false" aria-controls="cal-combo-menu" ')
            + '<div class="cal-combo-menu" id="cal-combo-menu" hidden></div>'
            + '<span class="cal-nom truncate" id="cal-nom" data-act="combo" title="' + esc(__('Nom du calepinage en cours')) + '"></span>'
            + '<span class="cal-nom-chev" data-act="combo" aria-hidden="true">' + ICON['chevron-down'] + '</span></div>'
            + tb('new', 'file-plus', __('Nouveau calepinage'), 15)
            + sep
            + tb('save', 'save', __('Enregistrer le calepinage (demande un nom la première fois)'), 1)
            + tb('save-copy', 'save-as', __('Enregistrer une copie sous un nouveau nom'), 6)
            + tb('delete', 'trash-2', __('Supprimer le calepinage enregistré'), 2)
            + sep
            + tb('undo', 'undo-2', __('Annuler (Ctrl+Z)'), 3)
            + tb('redo', 'redo-2', __('Rétablir (Ctrl+Maj+Z ou Ctrl+Y)'), 4)
            + sep
            + tb('reopt', 'refresh-cw', __('Réoptimiser le reste : replace les pièces non verrouillées au mieux, en gardant les pièces verrouillées en place'), 7)
            + tb('autre', 'shuffle', __('Chercher autre chose : une autre disposition de même qualité (même nombre de panneaux), pour comparer'), 8)
            + tb('plus-long', 'timer', __('Chercher plus longtemps (%s s) : la durée maximale a été atteinte, un meilleur résultat est possible', DUREE_PLUS_LONGUE / 1000), 8)
            + tb('seq', 'scissors', __('Afficher ou masquer la séquence de coupe numérotée sur les plans (scie circulaire)'), 9)
            + sep
            + tb('debit', 'circle-check', __('Débit réalisé : marquer ces pièces comme débitées, retirer les panneaux utilisés du stock et garder les chutes obtenues'), 13)
            + tb('task', 'list-checks', __('Créer la tâche de découpe'), 10)
            + tb('tags', 'tag', __('Imprimer les étiquettes des pièces (une par pièce, avec ses chants)'), 11)
            + tb('print', 'printer', __('Imprimer la feuille de découpe'), 12)
            + '<span class="cal-tb-spacer"></span>'
            + tb('help', 'help-circle', __('Aide : manipuler les pièces'), 5)
            + '<button type="button" class="float-btn cal-tb-more" data-more aria-haspopup="menu" aria-expanded="false" title="' + esc(__('Toutes les commandes')) + '" aria-label="' + esc(__('Toutes les commandes')) + '" hidden>' + ICON.ellipsis + '</button>'
            + '</div><div class="cal-more-menu" id="cal-more-menu" role="menu" hidden></div><div class="cal-help-pop" id="cal-help-pop" role="dialog" aria-label="' + esc(__('Aide : manipuler les pièces')) + '" hidden>' + hintHtml() + '</div>'
            + '<div class="cal-selbar" id="cal-selbar"></div></div>';
    }

    function updateToolbar() {
        var has = !!V.view;
        function set(act, off) {
            var b = paneCal.querySelector('.float-btn[data-act="' + act + '"]');
            if (b) b.disabled = !!off;
        }
        set('new', false); set('combo', false);
        set('save', !has); set('save-copy', !has || !V.cid); set('delete', !V.cid);
        var nomEl = paneCal.querySelector('#cal-nom');
        if (nomEl) {
            nomEl.textContent = V.nom || __('Calepinage sans nom');
            nomEl.classList.toggle('is-unnamed', !V.nom);
        }
        set('undo', !V.undo.length); set('redo', !V.redo.length);
        set('reopt', !has); set('plus-long', !peutChercherPlus()); set('debit', !has); set('tags', !has); set('seq', !has); set('autre', !has); set('task', !has); set('print', !has);
        var hb = paneCal.querySelector('.float-btn[data-act="help"]');
        if (hb) { hb.disabled = false; hb.classList.toggle('is-on', V.helpOpen); }
        var sb = paneCal.querySelector('.float-btn[data-act="seq"]');
        if (sb) sb.classList.toggle('is-on', V.showSeq);
        var pop = paneCal.querySelector('#cal-help-pop');
        if (pop) pop.hidden = !V.helpOpen;
        var eb = paneCal.querySelector('#cal-editbar');
        if (eb) eb.classList.toggle('is-named', !!V.nom);
        ajusterBarre();
    }

    /**
     * Sur téléphone, la barre d'outils tient sur une seule ligne : les commandes qui ne rentrent pas sont masquées
     * (les moins prioritaires d'abord, voir data-prio) et reprises dans le menu « … » avec toutes les autres.
     * Toujours visibles : le nom du calepinage (ou le bouton Ouvrir s'il n'en a pas), puis Enregistrer, Supprimer, Annuler, Rétablir.
     */
    var mobileBarre = window.matchMedia('(max-width: 899px)');
    function ajusterBarre() {
        var bar = paneCal.querySelector('#cal-editbar .cal-toolbar');
        if (!bar) return;
        var plus = bar.querySelector('.cal-tb-more');
        var items = Array.prototype.slice.call(bar.querySelectorAll('[data-prio]'));
        items.forEach(function (b) { b.classList.remove('is-cache'); });
        if (!mobileBarre.matches || !bar.clientWidth) { plus.hidden = true; return; }
        plus.hidden = false;
        items.sort(function (a, b) { return b.getAttribute('data-prio') - a.getAttribute('data-prio'); });
        var cache = false;
        placerSeparateurs(bar);
        while (bar.scrollWidth > bar.clientWidth + 1 && items.length) {
            items.shift().classList.add('is-cache');
            cache = true;
            placerSeparateurs(bar);
        }
        plus.hidden = !cache;
    }
    /** Garde les séparateurs entre familles d'outils, mais jamais en tête, en queue ni deux à la suite. */
    function placerSeparateurs(bar) {
        var kids = Array.prototype.slice.call(bar.children).filter(function (k) { return !k.classList.contains('cal-tb-spacer') && !k.classList.contains('cal-tb-more') && !k.classList.contains('is-cache'); });
        kids.forEach(function (k, i) {
            if (!k.classList.contains('float-bar-sep')) return;
            var prev = kids[i - 1], next = kids[i + 1];
            k.classList.toggle('is-cache', !prev || prev.classList.contains('float-bar-sep') || !next);
        });
    }
    function remplirMenuPlus(menu) {
        var h = '';
        Array.prototype.forEach.call(paneCal.querySelectorAll('#cal-editbar .float-btn[data-prio]'), function (b) {
            h += '<button type="button" class="cal-more-item" role="menuitem" data-act="' + b.getAttribute('data-act') + '"' + (b.disabled ? ' disabled' : '') + ' title="' + esc(b.getAttribute('title') || '') + '">'
                + b.innerHTML + '<span>' + esc((b.getAttribute('title') || '').split(' : ')[0].replace(/ \(.*$/, '')) + '</span></button>';
        });
        menu.innerHTML = h;
    }
    function initCalepinage() {
        paneCal.innerHTML =
            '<div><div><div class="card cal-noprint"><div class="card-head"><h3>' + __('Réglages du calcul') + '</h3></div><div class="cal-params">'
            + '<label for="cal-mode"><span>' + __('Mode de coupe') + aideParam('mode', __('Mode de coupe')) + '</span><select id="cal-mode"><option value="guillotine">' + __('Scie circulaire (coupes traversantes)') + '</option><option value="libre">' + __('Coupe libre (CNC, scie sauteuse)') + '</option></select></label>'
            + '<label for="cal-kerf"><span>' + __('Trait de scie (%s)', UL) + aideParam('kerf', __('Trait de scie')) + '</span><input type="text" inputmode="decimal" id="cal-kerf" size="4"></label>'
            + '<label for="cal-rognage"><span>' + __('Rognage des bords (%s)', UL) + aideParam('rognage', __('Rognage des bords')) + '</span><input type="text" inputmode="decimal" id="cal-rognage" size="4"></label>'
            + '<label class="cal-check"><input type="checkbox" id="cal-illimite"> ' + __('Ajouter des panneaux si le stock ne suffit pas') + aideParam('illimite', __('Ajouter des panneaux si le stock ne suffit pas')) + '</label>'
            + '<div class="cal-run"><button type="button" class="btn btn-primary" id="cal-run">' + ICON.play + ' ' + __('Calculer le calepinage') + '</button></div>'
            + '</div><div class="cal-progress" id="cal-progress" hidden><div class="bar bar-md"><span class="bar-fill" id="cal-progress-fill"></span></div>'
            + '<button type="button" class="btn" id="cal-cancel">' + __('Annuler') + '</button></div></div>'
            + '<div id="cal-result-main"></div></div><aside id="cal-result-aside"></aside></div>'
            + toolbarHtml()
            + '<div id="cal-result"></div>';
        var $ = function (id) { return paneCal.querySelector('#' + id); };
        $('cal-mode').value = params.mode;
        $('cal-kerf').value = dimIn(params.kerf);
        $('cal-rognage').value = dimIn(params.rognage);
        $('cal-illimite').checked = !!params.illimite;

        ['cal-mode', 'cal-kerf', 'cal-rognage', 'cal-illimite'].forEach(function (id) {
            $(id).addEventListener('change', readParams);
        });
        $('cal-run').addEventListener('click', run);
        $('cal-cancel').addEventListener('click', cancelRun);
        refreshSaved();
        wireResult();
        renderResult();
    }

    function readParams() {
        var $ = function (id) { return paneCal.querySelector('#' + id); };
        params = {
            mode: $('cal-mode').value,
            kerf: Math.max(0, parseDim($('cal-kerf').value) || 0),
            rognage: Math.max(0, parseDim($('cal-rognage').value) || 0),
            illimite: $('cal-illimite').checked
        };
        lsSet('calepinage.params', JSON.stringify(params));
        return params;
    }

    function setCombo(open) {
        V.comboOpen = !!open;
        var menu = paneCal.querySelector('#cal-combo-menu'), btn = paneCal.querySelector('.float-btn[data-act="combo"]');
        if (menu) menu.hidden = !V.comboOpen;
        if (btn) btn.setAttribute('aria-expanded', V.comboOpen ? 'true' : 'false');
    }

    /** Une ligne de calepinage enregistré, au même style que les « Calculs enregistrés » des Outils : le nom (avec chute et date) ouvre le calepinage, puis Renommer / Supprimer. */
    function savedRowHtml(c) {
        return '<div class="outil-save-item' + (V.cid === c.id ? ' is-active' : '') + '">'
            + '<button type="button" class="outil-save-item-label" data-act="combo-pick" data-id="' + c.id + '" title="' + esc(__('Ouvrir ce calepinage')) + '">' + esc(c.nom)
            + '<span class="outil-save-item-date">' + (c.taux_chute != null ? esc(__('chute %s', pc(c.taux_chute))) + ' · ' : '') + esc(c.maj) + '</span></button>'
            + '<div class="outil-save-item-actions">'
            + '<button type="button" class="outil-save-item-btn" data-act="rename-saved" data-id="' + c.id + '" title="' + esc(__('Renommer ce calepinage')) + '" aria-label="' + esc(__('Renommer le calepinage « %s »', c.nom)) + '">' + ICON.pencil + '</button>'
            + '<button type="button" class="outil-save-item-btn" data-act="delete-saved" data-id="' + c.id + '" title="' + esc(__('Supprimer ce calepinage')) + '" aria-label="' + esc(__('Supprimer le calepinage « %s »', c.nom)) + '">' + ICON['trash-2'] + '</button>'
            + '</div></div>';
    }
    /** Menu déroulant sur le nom : les calepinages enregistrés. */
    function refreshSaved() {
        var menu = paneCal.querySelector('#cal-combo-menu');
        var h = '<div class="cal-combo-titre">' + __('Calepinages enregistrés') + '</div><div class="outil-save-items">'
            + S.calepinages.map(savedRowHtml).join('') + '</div>';
        if (!S.calepinages.length) h += '<p class="cal-combo-empty">' + __('Aucun calepinage enregistré pour l\'instant.') + '</p>';
        menu.innerHTML = h;
        updateToolbar();
    }
    /** Liste des calepinages enregistrés (écran vide de l'onglet Calepinage). */
    function savedListHtml() {
        if (!S.calepinages.length) return '<p class="cal-vide-rien">' + __('Aucun calepinage enregistré pour l\'instant. Calculez un calepinage puis enregistrez-le : il apparaîtra ici.') + '</p>';
        return '<div class="outil-save-items">' + S.calepinages.map(savedRowHtml).join('') + '</div>';
    }
    /** Compte rendu d'un calcul (dispositions testées, durée, raison de l'arrêt), affiché en toast à la fin plutôt que dans une tuile permanente. */
    function resumeRecherche(rch) {
        var t = __('%s dispositions testées en %s s', fmt(rch.essais, 0), fmt(rch.ms / 1000, 1));
        if (rch.autre) t += ' — ' + __('autre disposition, au même nombre de panneaux.');
        else if (rch.minimum) t += ' — ' + __('minimum théorique de panneaux atteint, inutile de chercher plus longtemps.');
        else if (rch.explorer) t += '.';
        else if (rch.arret === 'delai') t += ' — ' + __('durée maximale atteinte : « Chercher plus longtemps » peut améliorer le résultat.');
        else t += ' — ' + __('arrêtée : plus d\'amélioration depuis un moment (le minimum théorique est une borne souvent inatteignable).');
        return t;
    }
    /** « Chercher plus longtemps » n'a de sens que si la dernière recherche a été coupée par la durée maximale. */
    function peutChercherPlus() {
        var r = V.result && V.result.recherche;
        return !!(r && !r.minimum && !r.explorer && r.arret === 'delai' && !V.edited && V.label === labelBest());
    }

    function cleanInputs() {
        var strip = function (r) { var o = {}; Object.keys(r).forEach(function (k) { if (k !== '_k') o[k] = r[k]; }); return o; };
        return {
            // Seul le reste compte : panneaux encore disponibles (acheté − consommé) et pièces pas encore débitées.
            panneaux: S.panneaux.filter(function (r) { return !panneauVide(r); }).map(strip).map(function (r) { r.quantite = dispoPanneau(r); return r; }),
            decoupes: S.decoupes.filter(function (r) { return !decoupeVide(r) && r.longueur_mm > 0 && r.largeur_mm > 0 && resteDecoupe(r) > 0; }).map(strip).map(function (r) { r.quantite = resteDecoupe(r); return r; })
        };
    }

    /** Signatures des dispositions actuellement affichées, par groupe : « Chercher autre chose » les écarte. */
    function exclureActuelle() {
        var m = {};
        if (V.view) V.view.groupes.forEach(function (g) { m[g.key] = Core.signature(g); });
        return m;
    }

    function run(opts) {
        opts = opts || {};
        var $ = function (id) { return paneCal.querySelector('#' + id); };
        readParams();
        var calcParams = Object.assign({}, params, { tempsMs: opts.duree || DUREE_MAX });
        if (opts.autre) { calcParams.explorer = true; calcParams.graine = 1 + Math.floor(Math.random() * 2000000000); calcParams.exclure = exclureActuelle(); }
        var inp = cleanInputs();
        var usable = inp.panneaux.filter(function (p) { return p.utilise !== 0 && p.longueur_mm > 0 && p.largeur_mm > 0; });
        if (!usable.length) { toast('error', __('Ajoutez d\'abord au moins un panneau (étape 1).')); return; }
        if (!inp.decoupes.length) { toast('error', __('Ajoutez d\'abord des pièces à découper (étape 2).')); return; }
        flushAll();
        cancelRun();
        $('cal-run').disabled = true;
        show($('cal-progress'), true);
        $('cal-progress-fill').style.width = '0%';
        var finished = false;

        function done(res) {
            if (finished) return;
            finished = true;
            V.worker = null;
            $('cal-run').disabled = false;
            show($('cal-progress'), false);
            V.result = res;
            V.view = { groupes: res.groupes, stats: res.stats, params: res.params, erreurs: res.erreurs };
            V.label = labelBest();
            V.stale = false;
            V.owned = false; V.edited = false; V.undo = []; V.redo = []; V.sel = null; V.chutesAjoutees = {}; V.faits = {}; V.sheetsFaits = {};
            V.empreinte = Core.empreinte(inp.panneaux, inp.decoupes);
            renderResult();
            if (opts.autre && !(res.recherche && res.recherche.autre)) toast('success', __('Aucune autre disposition de même qualité trouvée : la disposition affichée est la meilleure connue.'));
            else if (res.recherche) toast('success', resumeRecherche(res.recherche));
            var r = paneCal.querySelector('#cal-result');
            if (r && r.scrollIntoView && !opts.autre) r.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        function inline() {
            // Repli sans worker : budget réduit pour ne pas figer la page longtemps.
            var p = Object.assign({}, calcParams, { tempsMs: Math.min(calcParams.tempsMs, 2000) });
            setTimeout(function () { done(Core.solve(inp.panneaux, inp.decoupes, p, {})); }, 30);
        }

        if (window.Worker && WORKER_URL) {
            try {
                var w = new Worker(WORKER_URL);
                V.worker = w;
                w.onmessage = function (e) {
                    var m = e.data;
                    if (m.type === 'progress') $('cal-progress-fill').style.width = Math.round(m.pct * 100) + '%';
                    else if (m.type === 'done') { w.terminate(); done(m.resultat); }
                    else if (m.type === 'error') { w.terminate(); V.worker = null; inline(); }
                };
                w.onerror = function () { w.terminate(); V.worker = null; inline(); };
                w.postMessage({ panneaux: inp.panneaux, decoupes: inp.decoupes, params: calcParams });
                return;
            } catch (err) { V.worker = null; }
        }
        inline();
    }

    function cancelRun() {
        if (V.worker) { V.worker.terminate(); V.worker = null; }
        var $ = function (id) { return paneCal.querySelector('#' + id); };
        if ($('cal-run')) { $('cal-run').disabled = false; show($('cal-progress'), false); }
    }

    // Enregistrement des calepinages -------------------------------------------------------------

    function saveCalepinage(asCopy) {
        if (!V.view) { toast('error', __('Calculez d\'abord un calepinage à enregistrer.')); return; }
        // Un calepinage déjà enregistré garde son nom ; sinon (nouveau, ou copie) on demande le nom.
        if (V.cid && !asCopy) { persistCalepinage(V.nom, false); return; }
        askNom(asCopy && V.nom ? V.nom + ' ' + __('(copie)') : V.nom, asCopy ? __('Enregistrer une copie') : __('Enregistrer le calepinage'), function (nom) {
            persistCalepinage(nom, asCopy);
        });
    }

    function askNom(defaut, titre, done) {
        var dlg = document.createElement('dialog');
        dlg.className = 'popover cal-popover cal-popover-petit';
        dlg.innerHTML = popoverHtml(esc(titre),
            '<label class="cal-field">' + __('Nom du calepinage') + '<input type="text" id="cal-save-nom" maxlength="80" autocomplete="off" placeholder="' + esc(__('ex. Cuisine et lit')) + '" value="' + esc(defaut || '') + '"></label>',
            '<button type="button" class="btn" data-cancel>' + __('Annuler') + '</button><button type="submit" class="btn btn-primary">' + __('Enregistrer') + '</button>', '');
        document.body.appendChild(dlg);
        popoverInit(dlg);
        dlg.addEventListener('close', function () { dlg.remove(); });
        var inp = dlg.querySelector('#cal-save-nom');
        dlg.querySelector('[data-cancel]').addEventListener('click', function () { dlg.close(); });
        dlg.querySelector('form').addEventListener('submit', function (e) {
            e.preventDefault();
            var nom = inp.value.trim();
            if (!nom) { inp.focus(); return; }
            dlg.close();
            done(nom);
        });
        dlg.showModal();
        inp.focus();
        inp.select();
    }

    function persistCalepinage(nom, asCopy) {
        var data = { v: 1, params: V.view.params || params, resultat: { groupes: V.view.groupes, erreurs: V.view.erreurs || [] },
            stats: V.view.stats, label: V.label, edited: V.edited, empreinte: V.empreinte, faits: V.faits, sheetsFaits: V.sheetsFaits };
        if (asCopy && V.cid && nom === V.nom) nom += ' ' + __('(copie)');
        var body = { nom: nom, donnees: JSON.stringify(data) };
        if (V.cid && !asCopy) body.id = V.cid;
        post('/menuiserie/calepinages', body).then(function (res) {
            if (!res || !res.ok) throw new Error('refus');
            var entry = { id: res.id, nom: res.nom, taux_chute: res.taux_chute, nb_panneaux: res.nb_panneaux, maj: res.maj };
            var i = S.calepinages.findIndex(function (c) { return c.id === res.id; });
            if (i >= 0) S.calepinages.splice(i, 1);
            S.calepinages.unshift(entry);
            V.cid = res.id;
            V.nom = res.nom;
            V.stale = false;
            refreshSaved();
            renderResult();
            toast('success', __('Calepinage « %s » enregistré.', res.nom));
        }).catch(function () { toast('error', __('L\'enregistrement du calepinage a échoué.')); });
    }

    /** Évite de perdre sans le savoir un calcul jamais enregistré en passant à un autre calepinage. */
    function confirmAbandon() {
        return !V.view || !!V.cid || window.confirm(__('Le calepinage en cours n\'est pas enregistré : l\'abandonner ?'));
    }
    function newCalepinage() {
        if (confirmAbandon()) loadCalepinage('');
    }
    function loadCalepinage(id) {
        if (!id) { V.cid = null; V.view = null; V.result = null; V.undo = []; V.redo = []; V.sel = null; V.edited = false; V.owned = false; V.nom = ''; refreshSaved(); renderResult(); return; }
        fetch(BASE + '/menuiserie/calepinages/' + encodeURIComponent(id), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.ok || !res.donnees) throw new Error('introuvable');
                var d = res.donnees;
                V.cid = res.id;
                V.result = null;
                V.view = { groupes: d.resultat.groupes, stats: d.stats, params: d.params, erreurs: d.resultat.erreurs || [] };
                V.label = d.label || '';
                V.owned = true; V.edited = !!d.edited; V.undo = []; V.redo = []; V.sel = null; V.chutesAjoutees = {}; restaurerFaits(d);
                V.empreinte = d.empreinte;
                var inp = cleanInputs();
                V.stale = d.empreinte !== Core.empreinte(inp.panneaux, inp.decoupes);
                V.nom = res.nom;
                refreshSaved();
                renderResult();
            }).catch(function () { toast('error', __('Impossible de charger ce calepinage.')); });
    }

    /** Supprime un calepinage enregistré : celui en cours si aucun id n'est donné. */
    function deleteCalepinage(id) {
        id = id || V.cid;
        if (!id || !window.confirm(__('Supprimer ce calepinage enregistré ?'))) return;
        post('/menuiserie/calepinages/' + id + '/supprimer', {}).then(function () {
            S.calepinages = S.calepinages.filter(function (c) { return c.id !== id; });
            if (V.cid === id) { V.cid = null; V.nom = ''; }
            refreshSaved();
            renderResult();
            toast('success', __('Calepinage supprimé.'));
        });
    }

    /** Renomme un calepinage enregistré (sans l'ouvrir). */
    function renameCalepinage(id) {
        var c = S.calepinages.find(function (x) { return x.id === id; });
        if (!c) return;
        askNom(c.nom, __('Renommer le calepinage'), function (nom) {
            post('/menuiserie/calepinages/' + id + '/renommer', { nom: nom }).then(function (res) {
                if (!res || !res.ok) throw new Error('refus');
                c.nom = res.nom;
                if (V.cid === id) V.nom = res.nom;
                refreshSaved();
                renderResult();
                toast('success', __('Calepinage renommé en « %s ».', res.nom));
            }).catch(function () { toast('error', __('Le renommage du calepinage a échoué.')); });
        });
    }

    // Rendu du résultat -------------------------------------------------------------------------

    // Couleurs des meubles : pastels vifs (menthe, bleu ciel, orange, puis rose, jaune, turquoise, mauve, corail, citron vert, pervenche, miel, lavande en dernier), lisibles avec un texte foncé.
    var PIECE_COLORS = ['#86e8b8', '#8fd3ff', '#ffb877', '#ff9ec7', '#ffe066', '#7ee6e0', '#e49cff', '#ff9a8a', '#c7ee7e', '#9db4ff', '#f0c987', '#c9b8ff'];
    function meubleColor(name) {
        var key = name || '';
        if (!(key in palette)) palette[key] = Object.keys(palette).length;
        var i = palette[key];
        if (i < PIECE_COLORS.length) return PIECE_COLORS[i];
        return 'hsl(' + ((i * 47 + 20) % 360) + ' 100% 78%)';   // au-delà de la palette : même éclat pastel
    }

    var svgSeq = 0;

    function modeLabel(P) { return P.mode === 'libre' ? __('coupe libre') : __('scie circulaire'); }
    function viewParams() { return Core.normalizeParams((V.view && V.view.params) || params); }

    /** Pictogramme du site (collection d'icônes de l'appli) dessiné dans un SVG : coin haut-gauche (x, y), côté `size`. */
    function svgIcon(name, x, y, size, color, sw) {
        var inner = String(ICON[name] || '').replace(/^<svg[^>]*>/, '').replace(/<\/svg>\s*$/, '');
        return '<g transform="translate(' + x + ' ' + y + ') scale(' + (size / 24) + ')" fill="none" stroke="' + color + '" stroke-width="' + (sw || 2) + '" stroke-linecap="round" stroke-linejoin="round" pointer-events="none">' + inner + '</g>';
    }

    function padlock(x, y, s) {
        return svgIcon('lock', x, y, s, '#26231a', 2.4);
    }
    /** Échelle (pixels par mm) à laquelle un panneau sera affiché, estimée avant son insertion dans la page. */
    function estScale(s) {
        var host = paneCal.querySelector('#cal-result'), hw = host ? host.clientWidth : 0;
        if (!hw) hw = 800;
        var svgW = Math.max(240, hw - (window.innerWidth <= 700 ? 48 : 232));
        return Math.min(svgW / s.def.longueur_mm, (window.innerHeight * 0.7) / s.def.largeur_mm);
    }

    /**
     * Texte d'une pièce (nom, cotes, indicateur de pivotement), dimensionné en pixels écran : on choisit parmi
     * deux lignes ou une ligne, à l'horizontale ou couché à la verticale (pièces étroites), la disposition qui
     * donne la plus grande police lisible ; le nom est tronqué au besoin, puis seules les cotes sont gardées.
     * L'icône de pivotement se met sous le texte, ou à sa suite sur une ligne.
     */
    function labelSvg(p, scale) {
        var cp = codePiece(p), nom = (cp ? cp + ' · ' : '') + (p.nom || __('Pièce')), dims = fmtDim(p.w) + ' × ' + fmtDim(p.h);
        var W = p.w * scale, H = p.h * scale, pad = 3, CW = 0.56, MAXFS = 15, MINFS = 7.5, best = null;

        function consider(vertical, lines, withName) {
            var aw = (vertical ? H : W) - 2 * pad, ah = (vertical ? W : H) - 2 * pad;
            if (aw <= 0 || ah <= 0) return;
            var fs, name = '', text = '', full = true;
            if (lines === 2) {
                fs = Math.min(MAXFS, ah / 2.3, aw / (dims.length * 0.85 * CW));
                if (fs < MINFS) return;
                var maxCh = Math.floor(aw / (CW * fs));
                if (maxCh < 3) return;
                full = nom.length <= maxCh;
                name = full ? nom : nom.slice(0, maxCh - 1) + '…';
            } else if (withName) {
                fs = Math.min(MAXFS, ah / 1.35, aw / ((nom.length + 3 + dims.length) * CW));
                if (fs < MINFS) {
                    fs = Math.min(MAXFS, ah / 1.35);
                    if (fs < MINFS) return;
                    var room = Math.floor(aw / (CW * fs)) - dims.length - 3;
                    if (room < 3) return;
                    full = false;
                    name = nom.slice(0, room - 1) + '…';
                } else name = nom;
                text = name + ' · ' + dims;
            } else {
                fs = Math.min(MAXFS, ah / 1.35, aw / (dims.length * CW));
                if (fs < MINFS) return;
                text = dims;
            }
            var score = fs + (withName ? (full ? 3 : 1) : -3) + (vertical ? 0 : 1) + (lines === 2 ? 1.5 : 0);
            if (!best || score > best.score) best = { vertical: vertical, lines: lines, fs: fs, name: name, text: text, aw: aw, ah: ah, score: score };
        }
        [false, true].forEach(function (v) { consider(v, 2, true); consider(v, 1, true); consider(v, 1, false); });
        if (!best) return '';

        var s = 1 / scale, fs = best.fs, fm = fs * s, cx = p.x + p.w / 2, cy = p.y + p.h / 2;
        var ic = Math.max(8, fs * 0.95), icm = ic * s, h = '';
        var wantIcon = !!p.rot;
        if (best.lines === 2) {
            var withIcon = wantIcon && best.ah >= fs * 2.3 + ic + 2;
            var off = withIcon ? icm * 0.5 : 0;
            h += '<text x="' + cx + '" y="' + (cy - fm * 0.15 - off) + '" text-anchor="middle" font-size="' + fm + '" font-weight="600" fill="#26231a" pointer-events="none">' + esc(best.name) + '</text>'
                + '<text x="' + cx + '" y="' + (cy + fm * 0.85 - off) + '" text-anchor="middle" font-size="' + (fm * 0.85) + '" fill="#3d3829" pointer-events="none">' + dims + '</text>';
            if (withIcon) h += svgIcon('rotate-cw', cx - icm / 2, cy + fm * 1.0 - off, icm, '#5b5236', 2.4);
        } else {
            var tw = best.text.length * CW * fs, inline = wantIcon && best.aw - tw >= ic * 1.5;
            var tx = inline ? cx - icm * 0.65 : cx;
            h += '<text x="' + tx + '" y="' + (cy + fm * 0.35) + '" text-anchor="middle" font-size="' + fm + '" font-weight="600" fill="#26231a" pointer-events="none">' + esc(best.text) + '</text>';
            if (inline) h += svgIcon('rotate-cw', tx + tw * s / 2 + icm * 0.3, cy - icm / 2, icm, '#5b5236', 2.4);
        }
        return best.vertical ? '<g transform="rotate(-90 ' + cx + ' ' + cy + ')">' + h + '</g>' : h;
    }
    /**
     * Motif du fil du bois : lignes ondulées parallèles à la longueur du panneau (axe x), qui matérialisent le sens du
     * fil. Écart et épaisseur sont fixés en pixels écran (donc en mm selon l'échelle) pour rester lisibles à tout zoom.
     */
    function grainPattern(id, scale) {
        var gap = 7 / scale, sw = 0.9 / scale, amp = gap * 0.22, per = 70 / scale, y1 = gap * 0.5, y2 = gap * 1.45;
        function onde(y) { return 'M0 ' + y + ' q' + (per / 4) + ' ' + (-amp) + ' ' + (per / 2) + ' 0 t' + (per / 2) + ' 0'; }
        return '<pattern id="' + id + '" width="' + per + '" height="' + (gap * 2) + '" patternUnits="userSpaceOnUse">'
            + '<path d="' + onde(y1) + '" fill="none" stroke="#8a7550" stroke-opacity=".2" stroke-width="' + sw + '"/>'
            + '<path d="' + onde(y2) + '" fill="none" stroke="#8a7550" stroke-opacity=".13" stroke-width="' + sw + '"/></pattern>';
    }
    function sheetSvg(s, P, gi, si, opts) {
        var print = !!(opts && opts.print);
        var scale = print ? opts.scale : estScale(s);
        if (!print && gi === 0 && si === 0) V.estUsed = scale;
        var L = s.def.longueur_mm, W = s.def.largeur_mm, k = P.kerf || 0, id = 'cal-hatch-' + (++svgSeq), gid = 'cal-grain-' + svgSeq;
        var h = '<svg class="cal-sheet" data-g="' + gi + '" data-s="' + si + '" viewBox="0 0 ' + L + ' ' + W + '"' + (print ? ' style="display:block;width:' + Math.round(L * scale) + 'px;max-width:100%;height:auto"' : '') + ' preserveAspectRatio="xMidYMid meet" role="img" aria-label="' + esc(__('Panneau %s sur %s', IMP ? fmtDim(L) : L, IMP ? fmtLen(W) : W + ' mm')) + '">'
            + '<defs>' + grainPattern(gid, scale)
            + '<pattern id="' + id + '" width="40" height="40" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><line x1="0" y1="0" x2="0" y2="40" stroke="#9a8f78" stroke-width="6"/></pattern></defs>'
            + '<rect x="0" y="0" width="' + L + '" height="' + W + '" fill="#f6edd9" stroke="#8a7d5f" stroke-width="6"/>'
            + '<rect x="0" y="0" width="' + L + '" height="' + W + '" fill="url(#' + gid + ')" pointer-events="none"/>';
        if (P.rognage > 0) {
            h += '<rect x="' + P.rognage + '" y="' + P.rognage + '" width="' + (L - 2 * P.rognage) + '" height="' + (W - 2 * P.rognage) + '" fill="none" stroke="#b9ab88" stroke-width="3" stroke-dasharray="14 10"/>';
        }
        s.chutes.forEach(function (c) {
            h += '<g pointer-events="none"><rect x="' + c.x + '" y="' + c.y + '" width="' + c.w + '" height="' + c.h + '" fill="url(#' + id + ')" fill-opacity=".35" stroke="#9a8f78" stroke-width="3" stroke-dasharray="12 8"/>';
            var fs = Math.min(c.h * 0.22, c.w * 0.12, 46);
            if (fs >= 16) h += '<text x="' + (c.x + c.w / 2) + '" y="' + (c.y + c.h / 2 + fs * 0.35) + '" text-anchor="middle" font-size="' + fs + '" fill="#6b6046">' + esc(__('chute %s×%s', rd(c.w), rd(c.h))) + '</text>';
            h += '</g>';
        });
        s.placements.forEach(function (p, idx) {
            var label = p.nom || __('Pièce');
            var dims = fmtDim(p.w) + ' × ' + fmtDim(p.h);
            var cls = 'cal-piece' + (p.locked ? ' is-locked' : '') + (V.faits[p.uid] ? ' is-faite' : '') + (!print && V.sel === p.uid ? ' is-selected' : '');
            var fp = formeDePlacement(p), couleur = meubleColor(p.meuble);
            h += '<g class="' + cls + '" data-uid="' + p.uid + '"><title>' + esc((p.meuble ? p.meuble + ' — ' : '') + label + ' : ' + dims + (fp ? ' ' + __('(forme non rectangulaire)') : '') + (p.rot ? ' ' + __('(pivotée)') : '') + (p.locked ? ' — ' + __('verrouillée') : '')) + '</title>'
                + (fp
                    ? '<rect class="cal-pr" x="' + p.x + '" y="' + p.y + '" width="' + p.w + '" height="' + p.h + '" fill="' + couleur + '" fill-opacity=".16" stroke="#4b4636" stroke-width="2" stroke-dasharray="10 8"/>'
                        + '<path d="M' + fp.map(function (q) { return (p.x + q[0]).toFixed(1) + ' ' + (p.y + q[1]).toFixed(1); }).join(' L') + ' Z" fill="' + couleur + '" stroke="#4b4636" stroke-width="3" stroke-linejoin="round" pointer-events="none"/>'
                    : '<rect class="cal-pr" x="' + p.x + '" y="' + p.y + '" width="' + p.w + '" height="' + p.h + '" fill="' + couleur + '" stroke="#4b4636" stroke-width="3"/>'
                        + '<rect x="' + p.x + '" y="' + p.y + '" width="' + p.w + '" height="' + p.h + '" fill="url(#' + gid + ')" opacity=".5" pointer-events="none"/>');
            h += labelSvg(p, scale);
            if (V.faits[p.uid] && p.w * scale >= 22 && p.h * scale >= 22) {
                h += p.h * scale >= 70 && p.w * scale >= 50
                    ? svgIcon('check', p.x + p.w / 2 - 8 / scale, p.y + p.h / 2 - 40 / scale, 16 / scale, '#1b7a45', 3)
                    : svgIcon('check', p.x + p.w - 17 / scale, p.y + 3 / scale, 14 / scale, '#1b7a45', 3);
            }
            if (print && p.w * scale >= 16 && p.h * scale >= 14) {
                h += '<text x="' + (p.x + 2 / scale) + '" y="' + (p.y + 9 / scale) + '" font-size="' + (8.5 / scale) + '" font-weight="700" fill="#26231a" pointer-events="none">' + (idx + 1) + '</text>';
            }
            h += '</g>';
        });
        // Traits de scie : un trait rouge au milieu de chaque saignée, à droite et sous chaque pièce (pas contre le bord du
        // panneau). Largeur réelle (k) mais jamais moins de 1,6 px à l'écran : à l'échelle d'un panneau complet, 3 mm
        // ne feraient qu'un pixel et le trait de scie serait invisible.
        if (k > 0) {
            var kw = Math.max(k, 1.6 / scale), m = P.rognage || 0, lignes = '';
            s.placements.forEach(function (p) {
                if (p.x + p.w + k < L - m - 0.5) lignes += '<line x1="' + (p.x + p.w + k / 2) + '" y1="' + p.y + '" x2="' + (p.x + p.w + k / 2) + '" y2="' + (p.y + p.h + k) + '"/>';
                if (p.y + p.h + k < W - m - 0.5) lignes += '<line x1="' + p.x + '" y1="' + (p.y + p.h + k / 2) + '" x2="' + (p.x + p.w + k) + '" y2="' + (p.y + p.h + k / 2) + '"/>';
            });
            h += '<g class="cal-kerf-lines" stroke="#dc2626" stroke-opacity=".9" stroke-width="' + kw + '" pointer-events="none">' + lignes + '</g>';
        }
        if ((V.showSeq || (opts && opts.seq)) && s.placements.length) h += seqOverlay(s, P, scale);
        return h + '</svg>';
    }

    /** Phrase décrivant une étape de la séquence de coupe (voir CalepinageCore.sequenceCoupes). */
    function libelleEtape(e) {
        if (e.type === 'rognage') return __('Rogner les quatre bords de %s', fmtLen(e.mm));
        var zone = e.entiere ? __('du panneau') : __('de la zone %s', fmtDim(e.zone.w) + ' × ' + fmtDim(e.zone.h));
        return __('Coupe %s à %s %s %s', e.dir === 'H' ? __('en long') : __('en travers'), fmtLen(e.pos), e.dir === 'H' ? __('du bord haut') : __('du bord gauche'), zone)
            + (e.degagement ? ' ' + __('(dégage la chute)') : '');
    }

    /** Séquence d'un panneau (avec le message adapté si elle n'est pas réalisable de bout en bout). */
    function sequencePanneau(s, P) {
        if (!s.guillotine) return { ok: false, etapes: [] };
        return Core.sequenceCoupes(s, P);
    }

    /** Coupes numérotées dessinées sur le plan (pointillés bleus et pastilles numérotées), si l'affichage est activé. */
    function seqOverlay(s, P, scale) {
        var seq = sequencePanneau(s, P);
        if (!seq.ok) return '';
        var k = P.kerf || 0, r = 8 / scale, h = '<g class="cal-seq-lines" pointer-events="none">';
        seq.etapes.forEach(function (e) {
            if (e.type !== 'coupe') return;
            var z = e.zone, x1, y1, x2, y2, bx, by;
            if (e.dir === 'V') { x1 = x2 = e.abs + k / 2; y1 = z.y0; y2 = z.y1; bx = x1; by = y1 + r + 2 / scale; }
            else { y1 = y2 = e.abs + k / 2; x1 = z.x0; x2 = z.x1; bx = x1 + r + 2 / scale; by = y1; }
            h += '<line x1="' + x1 + '" y1="' + y1 + '" x2="' + x2 + '" y2="' + y2 + '" stroke="#1d4ed8" stroke-width="' + (1.5 / scale) + '" stroke-dasharray="' + (9 / scale) + ' ' + (5 / scale) + '"/>'
                + '<circle cx="' + bx + '" cy="' + by + '" r="' + r + '" fill="#1d4ed8" stroke="#fff" stroke-width="' + (1 / scale) + '"/>'
                + '<text x="' + bx + '" y="' + (by + 3.2 / scale) + '" text-anchor="middle" font-size="' + (9.5 / scale) + '" font-weight="700" fill="#fff">' + e.n + '</text>';
        });
        return h + '</g>';
    }
    function sequenceHtml(s, P) {
        if (!s.guillotine) return '<p class="text-muted cal-seq-msg">' + __('Cette disposition n\'est pas réalisable par coupes de bout en bout : pas de séquence à la scie circulaire.') + '</p>';
        var seq = sequencePanneau(s, P);
        if (!seq.ok) return '<p class="text-muted cal-seq-msg">' + __('Séquence indisponible pour cette disposition.') + '</p>';
        if (!seq.etapes.length) return '<p class="text-muted cal-seq-msg">' + __('Aucune coupe : la pièce occupe tout le panneau.') + '</p>';
        return '<ol class="cal-seq">' + seq.etapes.map(function (e) { return '<li value="' + e.n + '">' + esc(libelleEtape(e)) + '</li>'; }).join('') + '</ol>'
            + '<p class="text-muted cal-seq-msg">' + __('« En long » : coupe parallèle à la longueur du panneau (le long du fil). Les positions se mesurent côté pièce, avant le trait de scie.') + '</p>';
    }
    function poidsPanneau(a) {
        return a.epaisseur_mm > 0 ? a.longueur_mm * a.largeur_mm * a.epaisseur_mm / 1e9 * Core.densiteBois(a.materiau || a.nom) : null;
    }

    function renderResult() {
        var host = paneCal.querySelector('#cal-result');
        if (!host) return;
        var v = V.view;
        updateToolbar();
        if (!v) {
            var m0 = paneCal.querySelector('#cal-result-main'), a0 = paneCal.querySelector('#cal-result-aside');
            if (m0) m0.innerHTML = '';
            if (a0) a0.innerHTML = '';
            host.innerHTML = '<div class="empty-state cal-vide">'
                + '<div class="cal-vide-intro">' + ICON['play'] + '<p>' + __('Renseignez vos panneaux et vos découpes, puis lancez le calcul : les pièces sont réparties dans les panneaux pour perdre le moins de matière possible.') + '</p></div>'
                + '<div class="cal-vide-saved"><h3>' + __('Calepinages enregistrés') + '</h3>' + savedListHtml() + '</div></div>';
            return;
        }
        if (V.sel != null && !findPiece(V.sel)) V.sel = null;
        var st = v.stats, P = viewParams(), h = '', hMain = '', hAside = '';

        h += '<div class="cal-print-head"><h1>' + __('Calepinage') + ((V.nom || '') ? ' — ' + esc((V.nom || '')) : '') + '</h1>'
            + '<p>' + esc(S.vehicule || '') + ' · ' + I18N.formatDate(new Date()) + ' · '
            + modeLabel(P) + ' · ' + esc(__('trait de scie %s', fmtLen(P.kerf))) + (P.rognage ? ' · ' + esc(__('rognage %s', fmtLen(P.rognage))) : '') + '</p></div>';

        // Calepinage périmé : les panneaux sont grisés et floutés, le message et l'action de recalcul passent par-dessus.
        var cartePerime = '';
        if (V.stale) {
            var nFaites = Object.keys(V.faits).length, nFeuilles = Object.keys(V.sheetsFaits).length;
            cartePerime = '<div class="cal-perime-carte card"><span class="cal-perime-icone">' + ICON['alert-triangle'] + '</span><strong>' + __('Calepinage périmé') + '</strong>'
                + '<p>' + (nFaites || nFeuilles
                    ? esc(__('Des débits ont été enregistrés depuis ce calcul : %s et %s sont marqués « débités » ci-dessous. Recalculez pour ne garder que ce qu\'il reste à découper.', nPieces(nFaites), _n('%d panneau', '%d panneaux', nFeuilles)))
                    : esc(__('Les panneaux ou les découpes ont changé depuis ce calcul. Relancez le calcul pour le mettre à jour.'))) + '</p>'
                + '<button type="button" class="btn btn-primary" data-act="relancer">' + ICON.play + ' ' + __('Recalculer le calepinage') + '</button></div>';
        }
        (v.erreurs || []).forEach(function (e) {
            h += '<div class="cal-banner cal-banner-error">' + ICON['alert-triangle'] + '<div>' + __('<strong>%s</strong> (×%s) : aucun panneau en %s. Ajoutez-le à l\'étape 1 (Panneaux).', esc(nomErr(e)), e.quantite,
                esc(e.materiau || __('sans matériau')) + (e.epaisseur_mm ? ' ' + fmtLen(e.epaisseur_mm) : '')) + '</div></div>';
        });
        v.groupes.forEach(function (g) {
            var trop = g.nonPlacees.filter(function (u) { return u.raison === 'trop_grand'; });
            var stock = g.nonPlacees.filter(function (u) { return u.raison === 'stock_insuffisant'; }).length;
            if (trop.length) {
                h += '<div class="cal-banner cal-banner-error">' + ICON['alert-triangle'] + '<div><strong>'
                    + esc(_n('%d pièce (%s) plus grande que tout panneau', '%d pièces (%s) plus grandes que tout panneau', trop.length,
                        trop.map(function (u) { return (u.nom || __('Pièce')) + ' ' + fmtDim(u.w) + '×' + fmtDim(u.h); }).filter(function (x, i, a) { return a.indexOf(x) === i; }).join(', ')))
                    + '</strong> ' + esc(__('en %s (rognage compris).', g.materiau)) + '</div></div>';
            }
            if (stock) {
                h += '<div class="cal-banner cal-banner-warn">' + ICON['alert-triangle'] + '<div><strong>' + esc(_n('%d pièce non placée', '%d pièces non placées', stock)) + '</strong> '
                    + esc(__('en %s : stock insuffisant. Cochez « Ajouter des panneaux si le stock ne suffit pas », ou ajoutez un panneau à la main.', g.materiau)) + '</div></div>';
            }
        });

        // Totaux : résumé compact ; le détail est dans l'en-tête de chaque matériau et de chaque panneau
        function totRow(label, value, tone, kind) { return '<div class="kpi cal-tot-item' + (kind ? ' ' + kind : '') + '"><dt class="eyebrow">' + esc(label) + '</dt><dd class="stat' + (tone ? ' ' + tone : '') + '">' + value + '</dd></div>'; }
        var aAcheter = (st.achats || []).filter(function (a) { return !a.est_chute && a.manque > 0; });
        var nbAchat = aAcheter.reduce(function (t, a) { return t + a.manque; }, 0), coutAchat = aAcheter.reduce(function (t, a) { return t + (a.prix_unitaire > 0 ? a.manque * a.prix_unitaire : 0); }, 0);
        var totHtml = '<div class="cal-totals"><strong class="sr-only">' + __('Total') + '</strong><dl>'
            + totRow(__('Panneaux utilisés'), fmt(st.nbPanneaux, 0) + (st.nbSupplementaires ? ' <small>' + esc(__('dont %d en plus', st.nbSupplementaires)) + '</small>' : ''), '', 'is-primary')
            + totRow(__('À acheter en plus'), nbAchat ? '+' + nbAchat + (coutAchat > 0 ? ' <small>≈ ' + eur(coutAchat) + '</small>' : '') : __('rien'), nbAchat ? 'is-warn' : 'is-good', 'is-soft')
            + totRow(__('Taux de chute'), pc(st.chutePct), st.chutePct <= 15 ? 'is-good' : (st.chutePct > 30 ? 'is-warn' : ''))
            + totRow(__('Perte réelle'), pc(st.pertePct))
            + totRow(__('Chutes réutilisables'), fmtArea(st.aireChutes))
            + totRow(__('Débit à la scie'), st.guillotine ? __('réalisable') : __('non traversant'), st.guillotine ? 'is-good' : 'is-warn', 'is-ink')
            + '</dl></div>';
        hAside += '<div class="cal-totals-row">' + totHtml + '</div>';

        // Panneaux nécessaires d'un matériau (affichés dans l'en-tête de ce matériau)
        function achatsHtml(g) {
            var list = (st.achats || []).filter(function (a) { return a.cle ? a.cle === g.key : (a.materiau === g.materiau && a.epaisseur_mm === g.epaisseur_mm); });
            if (!list.length) return '';
            var t = '<div class="table-scroll"><table class="cal-table"><thead><tr><th>' + __('Panneau') + '</th><th>' + __('Format') + '</th><th class="num">' + __('Utilisés') + '</th><th class="num">' + __('En stock') + '</th><th>' + __('À prévoir') + '</th><th class="num">' + __('Poids ≈') + '</th><th class="cal-noprint">' + __('Pièces &amp; coûts') + '</th></tr></thead><tbody>';
            list.forEach(function (a) {
                var i = st.achats.indexOf(a);
                var nom = a.piece_id ? '<a href="' + BASE + '/pieces/' + a.piece_id + '/edit">' + esc(a.nom) + '</a>' : esc(a.nom || a.materiau || __('Panneau'));
                var pu = poidsPanneau(a);
                var action = '';
                if (!a.est_chute) {
                    if (a.piece_id && a.stock === a.utilises) action = '<span class="text-muted">' + __('À jour') + '</span>';
                    else if (!a.id) action = '<span class="text-muted" title="' + esc(__('Rechargez la page : le panneau vient d\'être ajouté')) + '">—</span>';
                    else action = '<button type="button" class="btn btn-sm" data-act="sync" data-i="' + i + '">' + esc(a.piece_id ? __('Quantité → %s', a.utilises) : __('Créer la pièce (%s)', a.utilises)) + '</button>';
                }
                t += '<tr><td>' + nom + (a.est_chute ? ' <span class="chip">' + __('chute') + '</span>' : '') + '</td>'
                    + '<td>' + fmtPair(a.longueur_mm, a.largeur_mm) + '</td><td class="num">' + a.utilises + '</td><td class="num">' + fmt(a.stock, 0) + '</td>'
                    + '<td>' + (a.manque > 0 ? '<span class="cal-need">' + esc(__('+%s à acheter', a.manque)) + '</span>' + (a.prix_unitaire > 0 ? ' <span class="text-muted">(≈ ' + eur(a.manque * a.prix_unitaire) + ')</span>' : '') : '<span class="text-muted">' + __('Stock suffisant') + '</span>') + '</td>'
                    + '<td class="num">' + (pu ? ufmt('mass', pu, 1) : '—') + '</td><td class="cal-noprint">' + action + '</td></tr>';
            });
            return t + '</tbody></table></div>';
        }
        // Légende des meubles
        var meubles = [];
        v.groupes.forEach(function (g) { g.panneaux.forEach(function (s) { s.placements.forEach(function (p) { if (meubles.indexOf(p.meuble || '') < 0) meubles.push(p.meuble || ''); }); }); });
        // Légende : affichée dans la tuile de chaque panneau, à gauche du plan, avec les meubles qu'il porte.
        var avecLegende = meubles.length > 1 || (meubles.length === 1 && meubles[0]);
        function legendeSheet(s) {
            var ms = [];
            if (avecLegende) s.placements.forEach(function (p) { if (ms.indexOf(p.meuble || '') < 0) ms.push(p.meuble || ''); });
            return '<div class="cal-legend"><strong>' + _x('Légende', 'plan de calepinage') + '</strong>' + ms.map(function (m) { return '<span><i style="background:' + meubleColor(m) + '"></i>' + esc(m || __('Sans meuble')) + '</span>'; }).join('')
                + (P.kerf > 0 ? '<span><i class="cal-kerf-sw"></i>' + __('Trait de scie') + '</span>' : '') + (s.chutes.length ? '<span><i class="cal-offcut-sw"></i>' + __('Chute réutilisable') + '</span>' : '') + '</div>';
        }


        // Groupes et panneaux
        var n = 0;
        v.groupes.forEach(function (g, gi) {
            var gUsed = 0, gArea = 0, gCount = 0;
            g.panneaux.forEach(function (s0) { if (s0.placements.length) { gCount++; gArea += s0.aire; gUsed += s0.aireUtilisee; } });
            h += '<section class="cal-groupe"><div class="card cal-group-card"><div class="row-split cal-group-top"><h2 class="cal-group-title">' + esc(g.materiau || __('Panneaux')) + (g.epaisseur_mm ? ' · ' + fmtLen(g.epaisseur_mm) : '') + '</h2>'
                + '<span class="chip chip-primary">' + esc(_n('%d panneau', '%d panneaux', gCount)) + ' · ' + esc(__('chute %s', pc(gArea > 0 ? (1 - gUsed / gArea) * 100 : 0))) + '</span></div>'
                + '<p class="cal-group-legende">' + esc(gCount > 0 ? _n('Ce qu\'il faut pour ce matériau, puis le plan de découpe de son panneau ci-dessous.', 'Ce qu\'il faut pour ce matériau, puis le plan de découpe de chacun des %d panneaux ci-dessous.', gCount) : __('Aucun panneau de ce matériau n\'est utilisé.')) + '</p>'
                + achatsHtml(g) + '</div>';
            if (g.nonPlacees.length) {
                h += '<div class="cal-tray cal-noprint"><span class="cal-tray-title">' + __('Pièces non placées (glissez-les dans un panneau) :') + '</span>'
                    + g.nonPlacees.map(function (u) {
                        return '<span class="chip cal-tray-piece" data-uid="' + u.uid + '" style="background:' + meubleColor(u.meuble) + '" title="' + esc(u.raison === 'trop_grand' ? __('Plus grande que tout panneau') : (u.raison === 'retiree' ? __('Retirée du panneau') : __('Stock insuffisant'))) + '">'
                            + esc(u.nom || __('Pièce')) + ' <small>' + fmtDim(u.w) + '×' + fmtDim(u.h) + '</small></span>';
                    }).join('') + '</div>';
            }
            if (!g.panneaux.length) h += '<p class="text-muted">' + __('Aucun panneau utilisé.') + '</p>';
            g.panneaux.forEach(function (s, si) {
                var vide = !s.placements.length;
                if (!vide) n++;
                var pct = s.aire > 0 ? s.aireUtilisee / s.aire * 100 : 0;
                var pills = '';
                if (!vide) {
                    var chutesArea = s.chutes.reduce(function (t, c) { return t + c.w * c.h; }, 0);
                    var perte = s.aire > 0 ? Math.max(0, (s.aire - s.aireUtilisee - chutesArea) / s.aire * 100) : 0;
                    var ep = s.def.epaisseur_mm || g.epaisseur_mm, dens = Core.densiteBois(s.def.materiau || g.materiau || s.def.nom);
                    var pPanneau = ep > 0 ? s.aire * ep / 1e9 * dens : null, pPieces = ep > 0 ? s.aireUtilisee * ep / 1e9 * dens : null;
                    var pill = function (label, value, tone, gauge) {
                        return '<span class="chip' + (tone ? ' ' + tone : '') + '"><span>' + esc(label) + '</span><b>' + value + '</b>'
                            + (gauge != null ? '<span class="bar bar-sm"><span class="bar-fill" style="width:' + Math.max(0, Math.min(100, gauge)) + '%"></span></span>' : '') + '</span>';
                    };
                    pills = '<div class="cal-pills">'
                        + pill(__('Utilisé'), pc(pct), pct >= 75 ? 'chip-success' : (pct < 40 ? 'chip-warm' : ''), pct)
                        + pill(__('Chute'), pc(100 - pct), 100 - pct <= 25 ? 'chip-success' : (100 - pct >= 55 ? 'chip-warm' : ''))
                        + pill(__('Perte réelle'), pc(perte), perte <= 5 ? 'chip-success' : (perte >= 15 ? 'chip-warm' : ''))
                        + pill(__('Chutes réutilisables'), fmtArea(chutesArea) + (s.chutes.length ? ' <small>(' + s.chutes.length + ')</small>' : ''))
                        + (pPanneau ? pill(__('Poids'), __('≈ %s <small>dont pièces %s</small>', ufmt('mass', pPanneau, 1), ufmt('mass', pPieces, 1))) : '')
                        + pill(__('Scie'), s.guillotine ? __('coupes traversantes') : __('non traversant'), s.guillotine ? 'chip-success' : (P.mode === 'guillotine' ? 'chip-warm' : ''))
                        + '</div>';
                }
                h += '<div class="card cal-sheet-card' + (vide ? ' is-empty cal-noprint' : '') + '"><div class="cal-sheet-head"><strong class="chip chip-solid">' + esc(vide ? __('Panneau vide') : __('Panneau %s sur %s', n, st.nbPanneaux)) + '</strong>'
                    + editPanneauHtml(s, gi, si)
                    + '<span>' + fmtDims(s.def.longueur_mm, s.def.largeur_mm) + '</span>'
                    + (vide ? '<span class="text-muted">' + __('non compté — déposez-y des pièces') + '</span>' : '<span>' + esc(_n('%d pièce', '%d pièces', s.placements.length)) + '</span>')
                    + (s.extra ? '<span class="chip chip-warm">' + __('supplémentaire') + '</span>' : '') + (s.def.est_chute ? '<span class="chip">' + __('chute') + '</span>' : '')
                    + (vide ? '' : badgeAvancement(s) + boutonDebit(s, gi, si))
                    + (vide && s.extra ? '<button type="button" class="cal-icon-btn cal-noprint" data-act="remove-sheet" data-g="' + gi + '" data-s="' + si + '" title="' + esc(__('Retirer ce panneau')) + '">' + ICON['trash-2'] + '</button>' : '') + '</div>'
                    + pills
                    + '<div class="cal-sheet-body' + (vide ? '' : ' has-side') + '">' + (vide ? '' : '<div class="cal-sheet-side"><div class="cal-sel-slot" data-g="' + gi + '" data-s="' + si + '"></div>' + legendeSheet(s) + '</div>') + sheetSvg(s, P, gi, si) + '</div>'
                    + (vide ? '' : '<details class="cal-sheet-list"><summary><span>' + __('Liste des pièces') + '</span></summary><div class="table-scroll"><table class="cal-table"><thead><tr><th>' + __('Meuble') + '</th><th>' + __('Pièce') + '</th><th class="num">' + __('Longueur') + (IMP ? ' (' + UL + ')' : '') + '</th><th class="num">' + __('Largeur') + (IMP ? ' (' + UL + ')' : '') + '</th><th class="num">' + __('Position (x ; y)') + (IMP ? ' (' + UL + ')' : '') + '</th></tr></thead><tbody>'
                    + s.placements.slice().sort(function (a, b) { return (a.meuble || '').localeCompare(b.meuble || '') || (a.nom || '').localeCompare(b.nom || ''); }).map(function (p) {
                        return '<tr><td>' + esc(p.meuble) + '</td><td><b>' + esc(codePiece(p)) + '</b></td><td>' + esc(p.nom) + (p.rot ? ' <span class="text-muted">' + __('(pivotée)') + '</span>' : '') + '</td><td class="num">' + fmtDim(p.w) + '</td><td class="num">' + fmtDim(p.h) + '</td><td class="num">' + fmtDim(p.x) + ' ; ' + fmtDim(p.y) + '</td></tr>';
                    }).join('') + '</tbody></table></div></details>'
                    + '<details class="cal-sheet-list"><summary><span>' + __('Séquence de coupe') + '</span></summary>' + sequenceHtml(s, P) + '</details>') + '</div>';
            });
            h += '<div class="cal-noprint"><button type="button" class="btn" data-act="add-sheet" data-g="' + gi + '">' + ICON.plus + ' ' + esc(libelleAjoutPanneau(g)) + '</button></div></section>';
        });
        if (V.stale) h = '<div class="cal-perime"><div class="cal-perime-voile cal-noprint" role="status">' + cartePerime + '</div><div class="cal-perime-corps" inert aria-hidden="true">' + h + '</div></div>';
        host.innerHTML = h;
        var elMain = paneCal.querySelector('#cal-result-main'), elAside = paneCal.querySelector('#cal-result-aside');
        if (elMain) elMain.innerHTML = hMain;
        if (elAside) elAside.innerHTML = hAside;
        if (elAside) elAside.classList.toggle('cal-perime-gris', !!V.stale);
        renderSelBar();
        placeLockBadges();
        placeChuteBadges();
    }

    // Édition manuelle --------------------------------------------------------------------------

    /** Retrouve une pièce par son uid : placée sur un panneau, ou dans la liste des pièces non placées. */
    function findPiece(uid) {
        var groupes = V.view ? V.view.groupes : [];
        for (var gi = 0; gi < groupes.length; gi++) {
            var g = groupes[gi];
            for (var si = 0; si < g.panneaux.length; si++) {
                var ps = g.panneaux[si].placements;
                for (var pi = 0; pi < ps.length; pi++) if (ps[pi].uid === uid) return { gi: gi, si: si, pi: pi, g: g, s: g.panneaux[si], p: ps[pi], tray: false };
            }
            for (var ti = 0; ti < g.nonPlacees.length; ti++) if (g.nonPlacees[ti].uid === uid) return { gi: gi, ti: ti, g: g, u: g.nonPlacees[ti], tray: true };
        }
        return null;
    }

    function snapshot() { return JSON.stringify(V.view.groupes); }

    /** Prend possession de la disposition affichée avant la première modification (le résultat du calcul reste intact). */
    function ownView() {
        if (!V.owned) { V.view.groupes = JSON.parse(JSON.stringify(V.view.groupes)); V.owned = true; }
    }

    function pushHistory() {
        ownView();
        V.undo.push(snapshot());
        if (V.undo.length > 60) V.undo.shift();
        V.redo = [];
    }

    function afterEdit() {
        V.view.stats = Core.computeStats(V.view.groupes);
        V.edited = true;
        renderResult();
    }

    /** Applique une modification : `fn` renvoie les panneaux touchés (à recalculer), ou false pour annuler. */
    function mutate(fn) {
        pushHistory();
        var touched = fn();
        if (touched === false) { V.undo.pop(); return false; }
        var P = viewParams();
        touched.forEach(function (s) { Core.refreshSheet(s, P); });
        afterEdit();
        return true;
    }

    function restore(json) {
        V.view.groupes = JSON.parse(json);
        V.owned = true;
        afterEdit();
    }
    function undo() { if (!V.undo.length) return; V.redo.push(snapshot()); restore(V.undo.pop()); }
    function redo() { if (!V.redo.length) return; V.undo.push(snapshot()); restore(V.redo.pop()); }

    function select(uid) {
        if (uid !== V.sel) V.moveOpen = false;
        V.sel = uid;
        Array.prototype.forEach.call(paneCal.querySelectorAll('.cal-piece'), function (el) {
            el.classList.toggle('is-selected', uid != null && +el.getAttribute('data-uid') === uid);
        });
        Array.prototype.forEach.call(paneCal.querySelectorAll('.cal-tray-piece'), function (el) {
            el.classList.toggle('is-selected', uid != null && +el.getAttribute('data-uid') === uid);
        });
        renderSelBar();
    }

    /** Libellé de la disposition issue du dernier calcul (la meilleure, ou une autre de même qualité). */
    function labelBest() {
        return V.result && V.result.recherche && V.result.recherche.autre ? 'Autre disposition de même qualité' : 'Meilleur résultat de la recherche';   // enregistré en français, traduit à l'affichage (labelText)
    }

    function setHelp(open) {
        V.helpOpen = !!open;
        var pop = paneCal.querySelector('#cal-help-pop');
        if (pop) pop.hidden = !V.helpOpen;
        var btn = paneCal.querySelector('.float-btn[data-act="help"]');
        if (btn) btn.classList.toggle('is-on', V.helpOpen);
    }

    /** Menu « Déplacer vers… » : les autres panneaux du même matériau, et un nouveau panneau. */
    function moveMenuHtml(f) {
        var h = '<div class="cal-move-menu" role="menu">', n = 0;
        V.view.groupes.forEach(function (g, gi) {
            g.panneaux.forEach(function (s, si) {
                var vide = !s.placements.length;
                if (!vide) n++;
                if (gi !== f.gi || si === f.si) return;
                var pct = s.aire > 0 ? s.aireUtilisee / s.aire * 100 : 0;
                h += '<button type="button" class="cal-move-item" role="menuitem" data-act="move-to" data-target="' + si + '">' + esc(vide ? __('Panneau vide') : __('Panneau %s', n))
                    + ' <small>' + esc(vide ? __('non compté') : __('utilisé à %s', pc(pct))) + '</small></button>';
            });
        });
        return h + '<button type="button" class="cal-move-item" role="menuitem" data-act="move-to" data-target="new">' + ICON.plus + ' ' + __('Nouveau panneau') + '</button></div>';
    }

    /** Premier emplacement libre du panneau pour un rectangle w × h (haut puis gauche), ou null. */
    function findSpot(sheet, uid, w, h, P) {
        var k = P.kerf, m = P.rognage, xs = [m], ys = [m];
        sheet.placements.forEach(function (o) {
            if (o.uid === uid) return;
            xs.push(o.x + o.w + k);
            ys.push(o.y + o.h + k);
        });
        var asc = function (a, b) { return a - b; };
        xs.sort(asc); ys.sort(asc);
        for (var j = 0; j < ys.length; j++) {
            for (var i = 0; i < xs.length; i++) {
                if (Core.placeCheck(sheet, uid, xs[i], ys[j], w, h, P)) return { x: Math.round(xs[i] * 10) / 10, y: Math.round(ys[j] * 10) / 10 };
            }
        }
        return null;
    }

    /** Déplace une pièce placée vers un autre panneau du même groupe (index) ou vers un nouveau panneau ('new'). */
    function movePieceTo(uid, target) {
        var f = findPiece(uid);
        if (!f || f.tray || f.p.locked) return;
        var P = viewParams(), p = f.p, g = f.g, idx = target === 'new' ? -1 : +target;
        var ts = idx < 0 ? Core.nouveauPanneau(g, P) : g.panneaux[idx];
        if (!ts || ts === f.s) return;
        var opts = [{ w: p.w, h: p.h, rot: !!p.rot }];
        if (p.pivot !== false) opts.push({ w: p.h, h: p.w, rot: !p.rot });
        var o = null, spot = null;
        for (var i = 0; i < opts.length && !spot; i++) { spot = findSpot(ts, uid, opts[i].w, opts[i].h, P); o = opts[i]; }
        if (!spot) { toast('error', __('Pas la place dans ce panneau pour cette pièce.')); return; }
        V.moveOpen = false;
        mutate(function () {
            var f2 = findPiece(uid), g2 = f2.g, ts2;
            if (idx < 0) { ts2 = Core.nouveauPanneau(g2, P); g2.panneaux.push(ts2); } else ts2 = g2.panneaux[idx];
            f2.s.placements.splice(f2.pi, 1);
            var q = f2.p;
            q.x = spot.x; q.y = spot.y; q.w = o.w; q.h = o.h; q.rot = o.rot;
            ts2.placements.push(q);
            return [f2.s, ts2];
        });
        var el = paneCal.querySelector('.cal-piece[data-uid="' + uid + '"]');
        var card = el && el.closest('.cal-sheet-card');
        if (card && card.scrollIntoView) card.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
    function hintHtml() {
        return '<p class="cal-hint">' + __('Glissez une pièce pour la déplacer (aimantation aux bords et aux voisines). Cliquez-la pour la sélectionner :') + '<br>'
            + '<kbd>R</kbd> ' + ICON['rotate-cw'] + ' ' + __('pivoter (ou double-clic)') + '<br><kbd>L</kbd> ' + __('verrouiller') + '<br><kbd>' + __('Suppr') + '</kbd> ' + __('retirer du panneau') + '<br>'
            + '<kbd>←</kbd><kbd>↑</kbd><kbd>→</kbd><kbd>↓</kbd> ' + __('déplacer (%s : %s)', '<kbd>' + __('Maj') + '</kbd>', IMP ? '1/2 in' : '10 mm') + '<br><kbd>Ctrl</kbd>+<kbd>Z</kbd> ' + __('annuler') + '</p>';
    }

    /**
     * Détail de la pièce sélectionnée : dans la colonne de gauche de la tuile de son panneau, au-dessus de la
     * légende. Seule une pièce du bac sélectionnée s'affiche dans la barre d'outils (elle n'est dans aucune tuile).
     * L'aide de manipulation est dans la fenêtre du bouton « Aide » de la barre d'outils.
     */
    function renderSelBar() {
        var bar = paneCal.querySelector('#cal-selbar');
        if (!bar) return;
        var slots = paneCal.querySelectorAll('.cal-sel-slot');
        Array.prototype.forEach.call(slots, function (el) { el.innerHTML = ''; });
        var f = V.sel != null ? findPiece(V.sel) : null;
        if (!f || f.tray) placeHandle();
        if (f && f.tray) {
            bar.innerHTML = '<strong>' + esc(f.u.nom || __('Pièce')) + '</strong> <span class="text-muted">' + fmtDims(f.u.w, f.u.h) + ' — ' + __('non placée : glissez-la dans un panneau du même matériau (<kbd>R</kbd> pour la pivoter, y compris pendant le glissement).') + '</span>'
                + '<button type="button" class="btn btn-sm" data-act="rot"' + (peutPivoter(f) ? '' : ' disabled title="' + esc(__('Pivotement impossible : %s', raisonNonPivotable(f))) + '"') + '>' + ICON['rotate-cw'] + ' ' + __('Pivoter') + '</button>';
        } else {
            bar.innerHTML = '';
        }
        if (f && !f.tray) {
            var p = f.p, canRot = peutPivoter(f);
            var slot = paneCal.querySelector('.cal-sel-slot[data-g="' + f.gi + '"][data-s="' + f.si + '"]');
            if (slot) {
                slot.innerHTML = '<div class="cal-selbox">' + editPieceHtml(p) + (p.meuble ? '<span class="text-muted">' + esc(p.meuble) + '</span>' : '')
                    + '<span class="text-muted">' + fmtDims(p.w, p.h) + '</span>'
                    + '<div class="cal-selbox-xy"><label>X <input type="text" inputmode="decimal" data-pos="x" value="' + esc(dimIn(p.x)) + '"' + (p.locked ? ' disabled' : '') + '></label>'
                    + '<label>Y <input type="text" inputmode="decimal" data-pos="y" value="' + esc(dimIn(p.y)) + '"' + (p.locked ? ' disabled' : '') + '></label></div>'
                    + '<button type="button" class="btn btn-sm" data-act="rot"' + (p.locked || !canRot ? ' disabled' : '') + ' title="' + esc(canRot ? __('Tourner de 90° (R)') : __('Pivotement impossible : %s', raisonNonPivotable(f))) + '">' + ICON['rotate-cw'] + ' ' + __('Pivoter') + '</button>'
                    + (V.faits[p.uid] ? '<span class="chip chip-success">' + ICON.check + ' ' + __('débitée') + '</span>'
                        : '<button type="button" class="btn btn-sm" data-act="piece-faite" title="' + esc(__('Marquer cette pièce comme débitée (les autres pièces et le panneau ne changent pas)')) + '">' + ICON['circle-check'] + ' ' + __('Marquer comme débitée') + '</button>')
                    + '<button type="button" class="btn btn-sm" data-act="lock">' + (p.locked ? __('Déverrouiller') : __('Verrouiller')) + '</button>'
                    + '<button type="button" class="btn btn-sm" data-act="retirer"' + (p.locked ? ' disabled' : '') + '>' + __('Retirer du panneau') + '</button>'
                    + '<button type="button" class="btn btn-sm" data-act="move" aria-haspopup="menu" aria-expanded="' + (V.moveOpen && !p.locked ? 'true' : 'false') + '"' + (p.locked ? ' disabled' : '') + '>' + __('Déplacer vers…') + '</button>'
                    + (V.moveOpen && !p.locked ? moveMenuHtml(f) : '') + '</div>';
            }
            placeHandle();
        }
    }
    function toTray(g, p) {
        g.nonPlacees.push({ uid: p.uid, did: p.did, nom: p.nom, meuble: p.meuble, w: p.rot ? p.h : p.w, h: p.rot ? p.w : p.h, pivot: p.pivot !== false, raison: 'retiree' });
    }

    function retirer(uid) {
        mutate(function () {
            var f = findPiece(uid);
            if (!f || f.tray || f.p.locked) return false;
            f.s.placements.splice(f.pi, 1);
            toTray(f.g, f.p);
            return [f.s];
        });
    }

    function toggleLock(uid) {
        mutate(function () {
            var f = findPiece(uid);
            if (!f || f.tray) return false;
            f.p.locked = !f.p.locked;
            return [];
        });
    }

    /** Déplace une pièce (placée ou non) vers (x, y) d'un panneau du même groupe ; `rot` : état de rotation final. */
    function movePiece(uid, tsi, x, y, w, h, rot) {
        return mutate(function () {
            var f = findPiece(uid);
            if (!f) return false;
            var g = f.g, ts = g.panneaux[tsi], touched = [ts], p;
            if (f.tray) {
                var u = f.u;
                g.nonPlacees.splice(f.ti, 1);
                p = { uid: u.uid, did: u.did, nom: u.nom, meuble: u.meuble, pivot: u.pivot !== false };
            } else {
                p = f.p;
                f.s.placements.splice(f.pi, 1);
                if (f.s !== ts) touched.push(f.s);
            }
            p.x = x; p.y = y; p.w = w; p.h = h; p.rot = rot;
            ts.placements.push(p);
            return touched;
        });
    }

    /** Une pièce se pivote seulement si elle est marquée pivotable (case « Pivot. » de la pièce). */
    function peutPivoter(f) {
        if (!f) return false;
        return f.tray ? f.u.pivot !== false : f.p.pivot !== false;
    }

    function raisonNonPivotable(f) {
        return __('la case « Pivot. » est décochée pour cette pièce (étape 2).');
    }

    /**
     * Pivote de 90° une pièce placée, si elle est pivotable. Si la pièce pivotée ne tient pas à sa place, on
     * essaie autour de son centre avant de renoncer.
     */
    function rotatePlaced(uid) {
        var f = findPiece(uid);
        if (!f || f.tray || f.p.locked) return;
        if (!peutPivoter(f)) { toast('error', __('Cette pièce ne peut pas pivoter : %s', raisonNonPivotable(f))); return; }
        var p = f.p, P = viewParams();
        var nw = p.h, nh = p.w, nx = p.x, ny = p.y;
        if (!Core.placeCheck(f.s, uid, nx, ny, nw, nh, P)) {
            nx = Math.round((p.x + (p.w - nw) / 2) * 10) / 10;
            ny = Math.round((p.y + (p.h - nh) / 2) * 10) / 10;
            if (!Core.placeCheck(f.s, uid, nx, ny, nw, nh, P)) { toast('error', __('Pas la place pour pivoter ici : déplacez d\'abord la pièce ou libérez de l\'espace.')); return; }
        }
        mutate(function () {
            var g = findPiece(uid), q = g.p;
            q.x = nx; q.y = ny; q.w = nw; q.h = nh; q.rot = !q.rot;
            return [g.s];
        });
    }

    /** Pivote une pièce non placée (dans le bac) si elle est pivotable : elle sera posée dans cette orientation. */
    function rotateTray(uid) {
        var f0 = findPiece(uid);
        if (!f0 || !f0.tray) return;
        if (!peutPivoter(f0)) { toast('error', __('Cette pièce ne peut pas pivoter : %s', raisonNonPivotable(f0))); return; }
        mutate(function () {
            var f = findPiece(uid);
            var t = f.u.w;
            f.u.w = f.u.h; f.u.h = t; f.u.rot = !f.u.rot;
            return [];
        });
    }

    function rotateSelected() {
        if (V.sel == null) return;
        var f = findPiece(V.sel);
        if (!f) return;
        if (f.tray) rotateTray(V.sel); else rotatePlaced(V.sel);
    }

    /**
     * Pastille ronde en haut à droite d'une pièce (taille constante à l'écran, quel que soit le zoom) :
     * bleue « pivoter » pour la pièce sélectionnée, rouge « verrouillée » pour une pièce verrouillée.
     * Renvoie le SVG de la pastille, ou '' si la pièce est trop petite pour la porter.
     */
    function badgeHtml(p, scale, cls, color, iconName, title, act, slot, off) {
        var icon = 17 / scale, r = icon * 0.85, m = icon * 0.3, k = slot || 0;
        if (p.w < r * (3.4 + 2.2 * k) || p.h < r * 3.4) return '';
        var cx = p.x + p.w - r - m - k * (2 * r + m), cy = p.y + r + m;
        // `off` : bouton indisponible, grisé et barré d'un trait.
        return '<g class="' + cls + (off ? ' is-off' : '') + '" data-act="' + act + '"><title>' + esc(title) + '</title>'
            + '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="' + (off ? '#94a3b8' : color) + '" stroke="#fff" stroke-width="' + (icon * 0.1) + '"/>'
            + svgIcon(iconName, cx - icon / 2, cy - icon / 2, icon, '#fff', 2.4)
            + (off ? '<line x1="' + (cx - r * 0.68) + '" y1="' + (cy - r * 0.68) + '" x2="' + (cx + r * 0.68) + '" y2="' + (cy + r * 0.68) + '" stroke="#334155" stroke-width="' + (icon * 0.17) + '" stroke-linecap="round"/>' : '') + '</g>';
    }

    function sheetScale(g) {
        var svg = g.ownerSVGElement, vb = svg.viewBox.baseVal;
        return svg.getBoundingClientRect().width / vb.width;
    }

    /**
     * Boutons en haut à droite de la pièce sélectionnée (non verrouillée) : Pivoter (si elle est pivotable) et
     * Verrouiller, côte à côte. Une pièce verrouillée porte à la place sa pastille rouge (voir placeLockBadges).
     */
    function placeHandle() {
        Array.prototype.forEach.call(paneCal.querySelectorAll('.cal-rot-handle, .cal-lock-handle'), function (h) { h.remove(); });
        if (V.sel == null) return;
        var f = findPiece(V.sel);
        if (!f || f.tray || f.p.locked) return;
        var g = paneCal.querySelector('.cal-piece[data-uid="' + V.sel + '"]');
        if (!g) return;
        var scale = sheetScale(g);
        if (!(scale > 0)) return;
        // Verrouiller tout à droite (comme la pastille rouge d'une pièce verrouillée), Pivoter à sa gauche.
        g.insertAdjacentHTML('beforeend', badgeHtml(f.p, scale, 'cal-lock-handle', '#475569', 'lock-open', __('Verrouiller la pièce (L)'), 'lock', 0));
        var peut = peutPivoter(f);
        g.insertAdjacentHTML('beforeend', badgeHtml(f.p, scale, 'cal-rot-handle', '#2563eb', 'rotate-cw', peut ? __('Pivoter de 90° (R)') : __('Pivotement impossible : %s', raisonNonPivotable(f)), 'rot', 1, !peut));
    }
    /** Pastille rouge sur chaque pièce verrouillée (un clic la déverrouille). */
    function placeLockBadges() {
        Array.prototype.forEach.call(paneCal.querySelectorAll('.cal-lock-badge'), function (h) { h.remove(); });
        if (!V.view) return;
        Array.prototype.forEach.call(paneCal.querySelectorAll('.cal-piece.is-locked'), function (g) {
            var f = findPiece(+g.getAttribute('data-uid'));
            var scale = sheetScale(g);
            if (!f || f.tray || !(scale > 0)) return;
            g.insertAdjacentHTML('beforeend', badgeHtml(f.p, scale, 'cal-lock-badge', '#dc2626', 'lock', __('Pièce verrouillée — cliquer pour la déverrouiller'), 'lock'));
        });
    }

    /** Clé d'une chute réutilisable (panneau + position + taille) : sert à savoir si elle a déjà été ajoutée aux panneaux. */
    function cleChute(gi, si, c) { return gi + '|' + si + '|' + c.x + '|' + c.y + '|' + c.w + '|' + c.h; }

    /**
     * Bouton « + » (vert) en haut à droite de chaque chute réutilisable du plan : un clic l'ajoute à l'onglet Panneaux
     * comme chute (panneau récupéré, utilisé en priorité aux prochains calculs). Une fois ajoutée, il devient une coche.
     */
    function placeChuteBadges() {
        Array.prototype.forEach.call(paneCal.querySelectorAll('.cal-chute-add'), function (h) { h.remove(); });
        if (!V.view) return;
        Array.prototype.forEach.call(paneCal.querySelectorAll('svg.cal-sheet'), function (svg) {
            var gi = +svg.getAttribute('data-g'), si = +svg.getAttribute('data-s');
            var s = V.view.groupes[gi] && V.view.groupes[gi].panneaux[si];
            if (!s) return;
            var scale = svg.getBoundingClientRect().width / svg.viewBox.baseVal.width;
            if (!(scale > 0)) return;
            s.chutes.forEach(function (c, ci) {
                var fait = V.chutesAjoutees[cleChute(gi, si, c)];
                var dims = fmtDims(c.w, c.h);
                var html = badgeHtml(c, scale, 'cal-chute-add' + (fait ? ' is-done' : ''), fait ? '#64748b' : '#16a34a', fait ? 'check' : 'plus',
                    fait ? __('Chute %s déjà ajoutée aux panneaux', dims) : __('Ajouter cette chute (%s) aux panneaux', dims), fait ? 'rien' : 'chute-add');
                if (html) svg.insertAdjacentHTML('beforeend', html.replace('data-act="chute-add"', 'data-act="chute-add" data-g="' + gi + '" data-s="' + si + '" data-ci="' + ci + '"'));
            });
        });
    }

    /** Ajoute une chute réutilisable du plan à l'onglet Panneaux (longueur = sens du fil, comme sur le panneau d'origine). */
    function ajouterChute(gi, si, ci) {
        var g = V.view && V.view.groupes[gi], s = g && g.panneaux[si], c = s && s.chutes[ci];
        if (!c) return;
        var cle = cleChute(gi, si, c);
        if (V.chutesAjoutees[cle]) return;
        var avant = V.empreinte === Core.empreinte(cleanInputs().panneaux, cleanInputs().decoupes);   // calepinage à jour avant l'ajout ?
        var ep = s.def.epaisseur_mm || g.epaisseur_mm || null;
        S.panneaux.push(newPanneau({
            nom: __('Chute %s × %s', rd(c.w), rd(c.h)), materiau: g.materiau || s.def.materiau || '', epaisseur_mm: ep,
            longueur_mm: c.w, largeur_mm: c.h, quantite: 1, est_chute: 1
        }));
        V.chutesAjoutees[cle] = true;
        // Ajouter une chute n'invalide pas le calepinage affiché : on met à jour son empreinte si elle était à jour.
        var inp = cleanInputs();
        if (avant) V.empreinte = Core.empreinte(inp.panneaux, inp.decoupes);
        if (panePanneauxGrid) panePanneauxGrid.render();
        panePanneaux.querySelector('#cal-panneaux-lists').innerHTML = panneauxLists();
        refreshDecoupeLists();
        saveKind('panneaux', true);
        placeChuteBadges();
        toast('success', __('Chute %s ajoutée aux panneaux : elle sera utilisée aux prochains calculs quand elle évite d\'entamer un panneau.', fmtDims(c.w, c.h)));
    }
    var resizeTimer = null;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            if (!V.view || paneCal.hidden) return;
            var first = V.view.groupes.length && V.view.groupes[0].panneaux[0];
            var ratio = first && V.estUsed ? estScale(first) / V.estUsed : 1;
            if (ratio > 1.2 || ratio < 0.83) renderResult(); else { placeHandle(); placeLockBadges(); placeChuteBadges(); }
        }, 150);
    });
    function setPosition(uid, x, y) {
        var f = findPiece(uid);
        if (!f || f.tray || f.p.locked) return;
        if (!Core.placeCheck(f.s, uid, x, y, f.p.w, f.p.h, viewParams())) {
            toast('error', __('Position impossible : la pièce sortirait du panneau ou chevaucherait une autre pièce.'));
            renderSelBar();
            return;
        }
        mutate(function () {
            var g = findPiece(uid);
            g.p.x = Math.round(x * 10) / 10; g.p.y = Math.round(y * 10) / 10;
            return [g.s];
        });
    }

    /** Intitulé du bouton « ajouter un panneau » d'une matière : le modèle de l'étape 1 qui sera ajouté (le plus grand, hors chutes), avec son format. */
    function libelleAjoutPanneau(g) {
        var defs = (g.defs && g.defs.length ? g.defs : g.panneaux.map(function (x) { return x.def; })).slice();
        defs.sort(function (a, b) { return ((a.est_chute ? 1 : 0) - (b.est_chute ? 1 : 0)) || (b.longueur_mm * b.largeur_mm - a.longueur_mm * a.largeur_mm); });
        var d = defs[0];
        if (!d) return __('Ajouter un panneau');
        return __('Ajouter un panneau « %s » (%s)', d.nom || g.materiau || __('Panneau'), fmtDims(d.longueur_mm, d.largeur_mm));
    }

    function addSheet(gi) {
        mutate(function () {
            var g = V.view.groupes[gi], s = Core.nouveauPanneau(g, viewParams());
            if (!s) return false;
            g.panneaux.push(s);
            return [];
        });
    }

    function removeSheet(gi, si) {
        mutate(function () {
            var s = V.view.groupes[gi].panneaux[si];
            if (!s || s.placements.length) return false;
            V.view.groupes[gi].panneaux.splice(si, 1);
            return [];
        });
    }

    function reoptimiser() {
        if (!V.view) return;
        var btn = paneCal.querySelector('[data-act="reopt"]');
        if (btn) { btn.disabled = true; btn.title = __('Calcul en cours…'); }
        setTimeout(function () {
            pushHistory();
            var P = viewParams(), n = Math.max(1, V.view.groupes.length);
            var budget = Math.min(Math.max(P.tempsMs || 2000, 500), 5000) / n;
            V.view.groupes = V.view.groupes.map(function (g) { return Core.reoptimiser(g, P, budget); });
            afterEdit();
            toast('success', __('Pièces non verrouillées replacées.'));
        }, 30);
    }

    // Glisser-déposer ---------------------------------------------------------------------------

    var drag = null;

    function svgPoint(svg, ev) {
        var pt = svg.createSVGPoint();
        pt.x = ev.clientX; pt.y = ev.clientY;
        return pt.matrixTransform(svg.getScreenCTM().inverse());
    }

    function sheetUnder(host, ev) {
        var svgs = host.querySelectorAll('svg.cal-sheet');
        for (var i = 0; i < svgs.length; i++) {
            var r = svgs[i].getBoundingClientRect();
            if (ev.clientX >= r.left && ev.clientX <= r.right && ev.clientY >= r.top && ev.clientY <= r.bottom) return svgs[i];
        }
        return null;
    }

    function clearGhost() {
        Array.prototype.forEach.call(paneCal.querySelectorAll('.cal-ghost'), function (g) { g.remove(); });
    }

    function updateDrag(host, ev) {
        var d = drag;
        if (!d.moved) {
            if (Math.abs(ev.clientX - d.startX) + Math.abs(ev.clientY - d.startY) < 5) return;
            d.moved = true;
            var orig = paneCal.querySelector('.cal-piece[data-uid="' + d.uid + '"]');
            if (orig) orig.classList.add('is-dragging');
            var chip = paneCal.querySelector('.cal-tray-piece[data-uid="' + d.uid + '"]');
            if (chip) chip.classList.add('is-dragging');
        }
        clearGhost();
        d.target = null; d.ok = false;
        var svg = sheetUnder(host, ev);
        if (!svg) return;
        var gi = +svg.getAttribute('data-g'), si = +svg.getAttribute('data-s');
        var sheet = V.view.groupes[gi] && V.view.groupes[gi].panneaux[si];
        if (!sheet) return;
        var pt = svgPoint(svg, ev), P = viewParams();
        var scale = svg.getBoundingClientRect().width / sheet.def.longueur_mm;
        var x = pt.x - d.offX, y = pt.y - d.offY;
        var sn = Core.snapPosition(sheet, d.uid, x, y, d.w, d.h, P, 10 / scale);
        var ok = gi === d.gi;
        var fx = sn.x, fy = sn.y;
        if (ok) {
            if (Core.placeCheck(sheet, d.uid, sn.x, sn.y, d.w, d.h, P)) { fx = sn.x; fy = sn.y; }
            else if (Core.placeCheck(sheet, d.uid, x, y, d.w, d.h, P)) { fx = Math.round(x * 10) / 10; fy = Math.round(y * 10) / 10; }
            else ok = false;
        }
        d.target = { si: si, x: fx, y: fy }; d.ok = ok;
        var r = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
        r.setAttribute('class', 'cal-ghost ' + (ok ? 'ok' : 'bad'));
        r.setAttribute('x', ok ? fx : x); r.setAttribute('y', ok ? fy : y);
        r.setAttribute('width', d.w); r.setAttribute('height', d.h);
        r.setAttribute('pointer-events', 'none');
        svg.appendChild(r);
    }

    function endDrag(ev, cancel) {
        var d = drag;
        drag = null;
        if (!d) return;
        clearGhost();
        Array.prototype.forEach.call(paneCal.querySelectorAll('.is-dragging'), function (el) { el.classList.remove('is-dragging'); });
        if (cancel || !d.moved) return;
        if (d.target && d.ok) movePiece(d.uid, d.target.si, d.target.x, d.target.y, d.w, d.h, d.rot);
        else if (d.target) toast('error', __('Emplacement impossible : la pièce chevaucherait une autre pièce, sortirait du panneau, ou ce panneau est d\'un autre matériau.'));
    }

    function wireResult() {
        var host = paneCal.querySelector('#cal-result');

        host.addEventListener('pointerdown', function (e) {
            if (e.pointerType === 'mouse' && e.button !== 0) return;
            if (e.target.closest('.cal-rot-handle, .cal-lock-handle')) return;
            var el = e.target.closest('.cal-piece, .cal-tray-piece');
            if (!el) return;
            var uid = +el.getAttribute('data-uid'), f = findPiece(uid);
            if (!f) return;
            select(uid);
            if (!f.tray && f.p.locked) return;
            var w, h, rot, pivot, offX, offY;
            if (f.tray) { w = f.u.w; h = f.u.h; rot = !!f.u.rot; pivot = f.u.pivot !== false; offX = w / 2; offY = h / 2; }
            else {
                w = f.p.w; h = f.p.h; rot = !!f.p.rot; pivot = f.p.pivot !== false;
                var pt = svgPoint(el.ownerSVGElement, e);
                offX = pt.x - f.p.x; offY = pt.y - f.p.y;
            }
            drag = { uid: uid, gi: f.gi, w: w, h: h, rot: rot, rot0: rot, pivot: pivot, offX: offX, offY: offY, startX: e.clientX, startY: e.clientY, moved: false, target: null, ok: false, tray: f.tray };
            try { el.setPointerCapture(e.pointerId); } catch (err) { /* sans effet */ }
            e.preventDefault();
        });
        host.addEventListener('pointermove', function (e) { if (drag) { updateDrag(host, e); e.preventDefault(); } });
        host.addEventListener('pointerup', function (e) { if (drag) endDrag(e, false); });
        host.addEventListener('pointercancel', function (e) { if (drag) endDrag(e, true); });

        window.addEventListener('resize', ajusterBarre);
        if (window.ResizeObserver) new ResizeObserver(ajusterBarre).observe(paneCal.querySelector('#cal-editbar'));

        paneCal.addEventListener('click', function (e) {
            if (V.helpOpen && !e.target.closest('.cal-help-pop, [data-act="help"]')) setHelp(false);
            if (V.comboOpen && !e.target.closest('.cal-combo')) setCombo(false);
            if (V.moveOpen && !e.target.closest('.cal-move-menu, [data-act="move"]')) { V.moveOpen = false; renderSelBar(); }
            var plusBtn = e.target.closest('[data-more]');
            var plusMenu = paneCal.querySelector('#cal-more-menu');
            if (plusMenu) {
                var ouvrirPlus = !!plusBtn && plusMenu.hidden;
                if (ouvrirPlus) remplirMenuPlus(plusMenu);
                plusMenu.hidden = !ouvrirPlus;
                var pb = paneCal.querySelector('[data-more]');
                if (pb) pb.setAttribute('aria-expanded', ouvrirPlus ? 'true' : 'false');
            }
            if (plusBtn) return;
            var b = e.target.closest('[data-act]');
            if (!b) {
                if (host.contains(e.target) && !e.target.closest('.cal-piece, .cal-tray-piece, input, label, kbd, .cal-selbar, .cal-help-pop, .cal-move-menu') && V.sel != null) select(null);
                return;
            }
            var act = b.getAttribute('data-act');
            if (act === 'save') saveCalepinage(false);
            else if (act === 'save-copy') saveCalepinage(true);
            else if (act === 'delete') deleteCalepinage();
            else if (act === 'delete-saved') deleteCalepinage(+b.getAttribute('data-id'));
            else if (act === 'rename-saved') renameCalepinage(+b.getAttribute('data-id'));
            else if (act === 'help') setHelp(!V.helpOpen);
            else if (act === 'combo') setCombo(!V.comboOpen);
            else if (act === 'combo-pick') { setCombo(false); if (confirmAbandon()) loadCalepinage(b.getAttribute('data-id')); }
            else if (act === 'new') newCalepinage();
            else if (act === 'move') { V.moveOpen = !V.moveOpen; renderSelBar(); }
            else if (act === 'move-to') movePieceTo(V.sel, b.getAttribute('data-target'));
            else if (act === 'undo') undo();
            else if (act === 'redo') redo();
            else if (act === 'reopt') reoptimiser();
            else if (act === 'autre') run({ autre: true });
            else if (act === 'seq') { V.showSeq = !V.showSeq; renderResult(); }
            else if (act === 'plus-long') run({ duree: DUREE_PLUS_LONGUE });
            else if (act === 'relancer') run({});
            else if (act === 'chute-add') ajouterChute(+b.getAttribute('data-g'), +b.getAttribute('data-s'), +b.getAttribute('data-ci'));
            else if (act === 'print') printCalepinage();
            else if (act === 'tags') printEtiquettes();
            else if (act === 'debit') openDebitDialog();
            else if (act === 'task') openTaskDialog();
            else if (act === 'sync') syncPiece(+b.getAttribute('data-i'));
            else if (act === 'add-sheet') addSheet(+b.getAttribute('data-g'));
            else if (act === 'remove-sheet') removeSheet(+b.getAttribute('data-g'), +b.getAttribute('data-s'));
            else if (act === 'rot') rotateSelected();
            else if (act === 'lock' && V.sel != null) toggleLock(V.sel);
            else if (act === 'piece-faite' && V.sel != null) marquerPieceFaite(V.sel);
            else if (act === 'sheet-faite') openDebitDialog({ gi: +b.getAttribute('data-g'), si: +b.getAttribute('data-s') });
            else if (act === 'retirer' && V.sel != null) retirer(V.sel);
        });

        host.addEventListener('dblclick', function (e) {
            var el = e.target.closest('.cal-piece, .cal-tray-piece');
            if (!el || e.target.closest('.cal-rot-handle, .cal-lock-handle, .cal-lock-badge')) return;
            select(+el.getAttribute('data-uid'));
            rotateSelected();
        });

        host.addEventListener('change', function (e) {
            var inp = e.target.closest('input[data-pos]');
            if (!inp || V.sel == null) return;
            var f = findPiece(V.sel);
            if (!f || f.tray) return;
            var nx = parseNum(host.querySelector('input[data-pos="x"]').value), ny = parseNum(host.querySelector('input[data-pos="y"]').value);
            setPosition(V.sel, nx == null ? f.p.x : nx, ny == null ? f.p.y : ny);
        });
    }

    document.addEventListener('keydown', function (e) {
        if (paneCal.hidden) return;
        // Fermeture des menus avec Échap, même sans calepinage affiché.
        if (e.key === 'Escape' && V.comboOpen) { setCombo(false); return; }
        if (!V.view) return;
        var tag = (e.target.tagName || '').toLowerCase();
        var typing = tag === 'input' || tag === 'textarea' || tag === 'select';
        if (e.key === 'Escape' && drag) { endDrag(e, true); return; }
        if (e.key === 'Escape' && V.comboOpen) { setCombo(false); return; }
        if (e.key === 'Escape' && V.helpOpen) { setHelp(false); return; }
        if (e.key === 'Escape' && V.moveOpen) { V.moveOpen = false; renderSelBar(); return; }
        if ((e.ctrlKey || e.metaKey) && !typing) {
            if (e.key.toLowerCase() === 'z') { e.preventDefault(); e.shiftKey ? redo() : undo(); return; }
            if (e.key.toLowerCase() === 'y') { e.preventDefault(); redo(); return; }
        }
        if (typing || e.ctrlKey || e.metaKey || e.altKey) return;
        var k = e.key.toLowerCase();
        if (drag && k === 'r') {
            if (drag.pivot) {
                var t = drag.w; drag.w = drag.h; drag.h = t;
                t = drag.offX; drag.offX = drag.offY; drag.offY = t;
                drag.rot = !drag.rot;
            } else toast('error', __('Cette pièce ne peut pas pivoter (case « Pivot. » décochée).'));
            e.preventDefault();
            return;
        }
        if (V.sel == null) return;
        var f = findPiece(V.sel);
        if (!f) return;
        if (k === 'l' && !f.tray) { e.preventDefault(); toggleLock(V.sel); }
        else if (k === 'r') { e.preventDefault(); rotateSelected(); }
        else if ((e.key === 'Delete' || e.key === 'Backspace') && !f.tray) { e.preventDefault(); retirer(V.sel); }
        else if (!f.tray && /^Arrow(Left|Right|Up|Down)$/.test(e.key) && !f.p.locked) {
            e.preventDefault();
            var step = IMP ? (e.shiftKey ? 12.7 : 1.5875) : (e.shiftKey ? 10 : 1);
            var dx = e.key === 'ArrowLeft' ? -step : (e.key === 'ArrowRight' ? step : 0), dy = e.key === 'ArrowUp' ? -step : (e.key === 'ArrowDown' ? step : 0);
            var nx = f.p.x + dx, ny = f.p.y + dy;
            if (Core.placeCheck(f.s, f.p.uid, nx, ny, f.p.w, f.p.h, viewParams())) setPosition(V.sel, nx, ny);
        }
    });

    // Retour vers Pièces & coûts, tâche, impression -----------------------------------------------

    function syncPiece(i) {
        var a = V.view.stats.achats[i];
        if (!a || !a.id) return;
        var pu = poidsPanneau(a);
        var msg = a.piece_id
            ? __('Passer la quantité de « %s » à %s dans Pièces & coûts ?', a.nom, a.utilises)
            : _n('Créer dans Pièces & coûts une pièce pour %d panneau %s ?', 'Créer dans Pièces & coûts une pièce pour %d panneaux %s ?', a.utilises, fmtDim(a.longueur_mm) + '×' + fmtDim(a.largeur_mm) + (IMP ? ' ' + UL : ''));
        if (pu) msg += '\n' + __('Son poids unitaire (≈ %s) sera renseigné s\'il est encore vide.', ufmt('mass', pu, 1));
        if (!window.confirm(msg)) return;
        var ligne = S.panneaux.filter(function (r) { return r.id === a.id; })[0];
        var body = { quantite: a.utilises + (ligne ? ligne.consomme || 0 : 0) };
        if (pu) body.poids = pu.toFixed(2);
        post('/menuiserie/panneaux/' + a.id + '/synchroniser', body).then(function (res) {
            if (!res || !res.ok) throw new Error('refus');
            a.piece_id = res.piece_id; a.stock = a.utilises; a.manque = 0; if (res.cree) a.nom = res.nom;
            var row = S.panneaux.filter(function (r) { return r.id === a.id; })[0];
            if (row) { row.piece_id = res.piece_id; row.nom = res.nom; row.quantite = res.quantite; row.prix_unitaire = res.prix; }
            if (panePanneauxGrid) panePanneauxGrid.render();
            renderResult();
            toast('success', res.cree ? __('Pièce créée dans Pièces & coûts.') : __('Quantité mise à jour dans Pièces & coûts.'), { url: BASE + '/pieces/' + res.piece_id + '/edit', label: __('Modifier') });
        }).catch(function () { toast('error', __('La mise à jour de Pièces & coûts a échoué.')); });
    }

    function openTaskDialog() {
        var dlg = document.createElement('dialog');
        dlg.className = 'popover cal-popover cal-popover-petit';
        var nom = (V.nom || '');
        var st = V.view.stats;
        var notes = _n('%d panneau à débiter, chute %s.', '%d panneaux à débiter, chute %s.', st.nbPanneaux, pc(st.chutePct));
        var phase = S.phases.filter(function (p) { return /am[ée]nagement|menuiserie|mobilier|carpentry|furnitur|fit-?out|build-?out/i.test(p.nom); })[0];
        dlg.innerHTML = popoverHtml(__('Créer la tâche de découpe'),
            '<label class="cal-field">' + __('Titre') + '<input type="text" id="cal-t-titre" maxlength="255" value="' + esc(__('Découper : %s', nom || __('meubles'))) + '"></label>'
            + '<label class="cal-field">' + __('Phase') + '<select id="cal-t-phase"><option value="">' + __('— Aucune —') + '</option>'
            + S.phases.map(function (p) { return '<option value="' + p.id + '"' + (phase && phase.id === p.id ? ' selected' : '') + '>' + esc(p.nom) + '</option>'; }).join('') + '</select></label>'
            + '<label class="cal-field">' + __('Échéance (facultative)') + '<input type="date" id="cal-t-echeance"></label>'
            + '<label class="cal-field">' + __('Notes') + '<textarea id="cal-t-notes" rows="2">' + esc(notes) + '</textarea></label>',
            '<button type="button" class="btn" data-cancel>' + __('Annuler') + '</button><button type="button" class="btn btn-primary" data-ok>' + __('Créer la tâche') + '</button>');
        document.body.appendChild(dlg);
        popoverInit(dlg);
        dlg.addEventListener('close', function () { dlg.remove(); });
        dlg.querySelector('[data-cancel]').addEventListener('click', function () { dlg.close(); });
        dlg.querySelector('[data-ok]').addEventListener('click', function () {
            var titre = dlg.querySelector('#cal-t-titre').value.trim();
            if (!titre) { dlg.querySelector('#cal-t-titre').focus(); return; }
            post('/menuiserie/taches', {
                titre: titre, phase_id: dlg.querySelector('#cal-t-phase').value, echeance: dlg.querySelector('#cal-t-echeance').value,
                notes: dlg.querySelector('#cal-t-notes').value
            }).then(function (res) {
                if (!res || !res.ok) throw new Error('refus');
                dlg.close();
                toast('success', __('Tâche %s créée.', res.numero), { url: BASE + '/taches', label: __('Voir les tâches') });
            }).catch(function () { toast('error', __('La création de la tâche a échoué.')); });
        });
        dlg.showModal();
    }

    /**
     * Impression optimisée : un document dédié (A4 portrait) construit à partir de la disposition affichée —
     * une page de synthèse (indicateurs, panneaux nécessaires, légende) puis une page par panneau avec son
     * plan à grande échelle, ses pièces numérotées et leurs positions. Imprimé depuis un cadre invisible, sans
     * l'interface de la page.
     */
    function printCalepinage() {
        if (!V.view) return;
        var v = V.view, st = v.stats, P = viewParams();
        var nom = (V.nom || '');
        var titre = __('Calepinage') + (nom ? ' — ' + nom : '');
        var css = '@page{size:A4 portrait;margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0}'
            + 'body{margin:0;font-family:Arial,Helvetica,sans-serif;color:#111;font-size:10pt;-webkit-print-color-adjust:exact;print-color-adjust:exact}'
            + 'h1{font-size:18pt;margin:0 0 1.5mm}h2{font-size:13pt;margin:0 0 1.5mm}h3{font-size:11pt;margin:4mm 0 1.5mm}'
            + '.meta{color:#444;margin:0 0 4mm;font-size:9.5pt}.head{border-bottom:2px solid #000;margin-bottom:4mm;padding-bottom:1.5mm}'
            + '.kpis{display:flex;gap:5mm;flex-wrap:wrap;margin:0 0 4mm}.kpi{border:1px solid #999;border-radius:2mm;padding:2mm 4mm;min-width:36mm}'
            + '.kpi b{display:block;font-size:14pt}.kpi span{font-size:8.5pt;color:#555}'
            + 'table{border-collapse:collapse;width:100%;font-size:9pt;table-layout:auto}th,td{border:1px solid #999;padding:1mm 2mm;text-align:left;overflow-wrap:anywhere}th{background:#eee}thead{display:table-header-group}tr{break-inside:avoid}.num{text-align:right}'
            + '.legend{display:flex;flex-wrap:wrap;gap:1.5mm 6mm;font-size:9pt;margin:0 0 3mm}.legend i{display:inline-block;width:3.2mm;height:3.2mm;border:1px solid #333;margin-right:1.5mm;vertical-align:-.5mm}'
            + '.kerf{background:rgba(220,38,38,.6)}.chute{background:repeating-linear-gradient(-45deg,#9a8f78 0 1px,transparent 1px 3px)}'
            + '.page{width:210mm;min-height:296mm;padding:12mm 14mm;break-after:page;page-break-after:always}.page:last-child{break-after:auto;page-break-after:auto}'
            + '.plan{margin:0 0 3mm}.plan svg{display:block}.cols{display:flex;gap:4mm;align-items:flex-start}.cols table{flex:1;min-width:0;font-size:8.5pt}.cols th,.cols td{padding:.8mm 1.5mm}.warn{border:1px solid #b45309;background:#fff4e5;padding:2mm 3mm;margin:0 0 3mm;font-size:9pt}.note{font-size:9pt;color:#333;margin:2mm 0 0}.seq{margin:2mm 0 0;font-size:9pt}.seq span{color:#555;font-size:8pt}.seq ol{margin:1mm 0 0;padding-left:6mm;font-size:8.5pt;line-height:1.35;column-gap:8mm}.seq li{break-inside:avoid;padding-left:1mm}';

        function legende(ms, withKerf, withChute) {
            return '<div class="legend">' + ms.map(function (m) { return '<span><i style="background:' + meubleColor(m) + '"></i>' + esc(m || __('Sans meuble')) + '</span>'; }).join('')
                + (withKerf && P.kerf > 0 ? '<span><i class="kerf"></i>' + __('Trait de scie') + '</span>' : '') + (withChute ? '<span><i class="chute"></i>' + __('Chute réutilisable') + '</span>' : '') + '</div>';
        }

        var h = '<!doctype html><html lang="' + I18N.lang + '"><head><meta charset="utf-8"><title>' + esc(titre) + '</title><style>' + css + '</style></head><body>';
        h += '<section class="page"><div class="head"><h1>' + esc(titre) + '</h1><div class="meta" style="margin:0">' + esc(S.vehicule || '') + ' · ' + I18N.formatDate(new Date()) + ' · '
            + modeLabel(P) + ' · ' + esc(__('trait de scie %s', fmtLen(P.kerf))) + (P.rognage ? ' · ' + esc(__('rognage des bords %s', fmtLen(P.rognage))) : '') + '</div></div>'
            + '<div class="kpis">'
            + '<div class="kpi"><b>' + fmt(st.nbPanneaux, 0) + '</b><span>' + _n('panneau utilisé', 'panneaux utilisés', st.nbPanneaux) + (st.nbSupplementaires ? ' ' + esc(__('(dont %d à acheter en plus)', st.nbSupplementaires)) : '') + '</span></div>'
            + '<div class="kpi"><b>' + pc(st.chutePct) + '</b><span>' + __('taux de chute') + '</span></div>'
            + '<div class="kpi"><b>' + pc(st.pertePct) + '</b><span>' + __('perte réelle') + '</span></div>'
            + '<div class="kpi"><b>' + fmtArea(st.aireChutes) + '</b><span>' + __('chutes réutilisables') + '</span></div>'
            + '<div class="kpi"><b>' + (st.guillotine ? __('Réalisable') : __('Non')) + '</b><span>' + __('débit à la scie circulaire') + '</span></div></div>';
        (v.erreurs || []).forEach(function (e) { h += '<div class="warn">' + __('<b>%s</b> (×%s) : aucun panneau en %s.', esc(nomErr(e)), e.quantite, esc(e.materiau || __('sans matériau')) + (e.epaisseur_mm ? ' ' + fmtLen(e.epaisseur_mm) : '')) + '</div>'; });
        v.groupes.forEach(function (g) {
            if (g.nonPlacees.length) h += '<div class="warn"><b>' + esc(_n('%d pièce non placée', '%d pièces non placées', g.nonPlacees.length)) + '</b> ' + esc(__('en %s :', g.materiau)) + ' '
                + esc(g.nonPlacees.map(function (u) { return (u.nom || __('Pièce')) + ' ' + fmtDim(u.w) + '×' + fmtDim(u.h); }).join(', ')) + '.</div>';
        });
        if (st.achats && st.achats.length) {
            h += '<h3>' + __('Panneaux nécessaires') + '</h3><table><thead><tr><th>' + __('Panneau') + '</th><th>' + esc(__('Format (%s)', UL)) + '</th><th class="num">' + __('Utilisés') + '</th><th class="num">' + __('En stock') + '</th><th>' + __('À prévoir') + '</th><th class="num">' + __('Poids ≈') + '</th></tr></thead><tbody>'
                + st.achats.map(function (a) {
                    var pu = poidsPanneau(a);
                    return '<tr><td>' + esc(a.nom || a.materiau || __('Panneau')) + (a.epaisseur_mm ? ' · ' + fmtLen(a.epaisseur_mm) : '') + (a.est_chute ? ' ' + esc(__('(chute)')) : '') + '</td><td>' + fmtDim(a.longueur_mm) + ' × ' + fmtDim(a.largeur_mm) + '</td>'
                        + '<td class="num">' + a.utilises + '</td><td class="num">' + fmt(a.stock, 0) + '</td><td>' + (a.manque > 0 ? esc(__('+%s à acheter', a.manque)) + (a.prix_unitaire > 0 ? ' (≈ ' + eur(a.manque * a.prix_unitaire) + ')' : '') : __('Stock suffisant'))
                        + '</td><td class="num">' + (pu ? ufmt('mass', pu, 1) : '—') + '</td></tr>';
                }).join('') + '</tbody></table>';
        }
        var chm = chantsParMeuble();
        if (chm.total > 0) {
            h += '<h3>' + esc(__('Chants à poser : %s', ufmt('length_m', chm.total, 1))) + '</h3><table><thead><tr><th>' + __('Meuble') + '</th><th class="num">' + esc(__('Chants (%s)', I18N.unit.label('length_m'))) + '</th></tr></thead><tbody>'
                + chm.liste.map(function (x) { return '<tr><td>' + esc(x.meuble || __('Sans meuble')) + '</td><td class="num">' + fmt(I18N.unit.val('length_m', x.m), 1) + '</td></tr>'; }).join('') + '</tbody></table>';
        }
        h += '</section>';

        var n = 0;
        v.groupes.forEach(function (g) {
            g.panneaux.forEach(function (s) {
                if (!s.placements.length) return;
                n++;
                var L = s.def.longueur_mm, W = s.def.largeur_mm, pct = s.aire > 0 ? s.aireUtilisee / s.aire * 100 : 0;
                var np = s.placements.length;
                // Tout doit tenir sur une page A4 portrait (zone utile ≈ 688 × 1031 px après marges) : le tableau des
                // pièces passe sur deux colonnes au-delà de 8 pièces, et le plan prend la hauteur qui reste.
                var cols = np > 22 ? 2 : 1, perCol = Math.ceil(np / cols);
                var seqP = sequencePanneau(s, P), seqEt = seqP.ok ? seqP.etapes : [], seqCols = seqEt.length > 8 ? 2 : 1;
                var planH = Math.max(150, Math.min(640, 1031 - 150 - 20 * (perCol + 1) - (seqEt.length ? 36 + 14 * Math.ceil(seqEt.length / seqCols) : 0)));
                var scale = Math.min(680 / L, planH / W);
                var ms = [];
                s.placements.forEach(function (p) { if (ms.indexOf(p.meuble || '') < 0) ms.push(p.meuble || ''); });
                function tableau(from, to) {
                    return '<table><thead><tr><th class="num">' + __('N°') + '</th><th>' + __('Meuble') + '</th><th>' + __('Libellé') + '</th><th>' + __('Pièce') + '</th><th class="num">' + __('Long.') + '</th><th class="num">' + __('Larg.') + '</th><th class="num">X</th><th class="num">Y</th><th>' + __('Pivotée') + '</th><th>' + __('Chants') + '</th></tr></thead><tbody>'
                        + s.placements.slice(from, to).map(function (p, i) {
                            return '<tr><td class="num">' + (from + i + 1) + '</td><td>' + esc(p.meuble) + '</td><td><b>' + esc(codePiece(p)) + '</b></td><td>' + esc(p.nom) + '</td><td class="num">' + fmtDim(p.w) + '</td><td class="num">' + fmtDim(p.h)
                                + '</td><td class="num">' + fmtDim(p.x) + '</td><td class="num">' + fmtDim(p.y) + '</td><td>' + (p.rot ? __('oui') : '') + '</td><td>' + esc(chantTexte(chantsDe(p))) + '</td></tr>';
                        }).join('') + '</tbody></table>';
                }
                h += '<section class="page"><div class="head"><h2>' + esc(__('Panneau %s / %s', n, st.nbPanneaux)) + ' — ' + esc(g.materiau || __('Panneau')) + (g.epaisseur_mm ? ' · ' + fmtLen(g.epaisseur_mm) : '') + '</h2>'
                    + '<div class="meta" style="margin:0">' + fmtDims(L, W) + ' · ' + esc(__('utilisé à %s', pc(pct))) + ' · ' + esc(_n('%d pièce', '%d pièces', np))
                    + (s.extra ? ' · ' + __('panneau à acheter en plus') : '') + (s.def.est_chute ? ' · ' + __('chute') : '') + ' · ' + esc(titre) + '</div></div>'
                    + legende(ms, true, s.chutes.length > 0)
                    + '<div class="plan">' + sheetSvg(s, P, 0, 0, { print: true, scale: scale, seq: seqEt.length > 0 }) + '</div>'
                    + (cols === 2 ? '<div class="cols">' + tableau(0, perCol) + tableau(perCol, np) + '</div>' : tableau(0, np))
                    + (seqEt.length ? '<div class="seq"><b>' + __('Séquence de coupe') + '</b> <span>' + __('(coupes numérotées en bleu sur le plan ; « en long » : parallèle à la longueur du panneau ; positions côté pièce)') + '</span><ol style="column-count:' + seqCols + '">'
                        + seqEt.map(function (e) { return '<li value="' + e.n + '">' + esc(libelleEtape(e)) + '</li>'; }).join('') + '</ol></div>' : '')
                    + '<p class="note">' + esc(__('Cotes en %s ; X et Y : position du coin haut-gauche de la pièce depuis le coin haut-gauche du panneau.', UL))
                    + (s.chutes.length ? ' ' + esc(__('Chutes réutilisables : %s.', s.chutes.map(function (c) { return fmtDim(c.w) + ' × ' + fmtDim(c.h); }).join(' ; '))) : '') + '</p></section>';
            });
        });
        h += '</body></html>';

        var fr = document.createElement('iframe');
        fr.setAttribute('aria-hidden', 'true');
        fr.style.cssText = 'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none';
        document.body.appendChild(fr);
        var doc = fr.contentWindow.document;
        doc.open(); doc.write(h); doc.close();
        setTimeout(function () {
            try { fr.contentWindow.focus(); fr.contentWindow.print(); } catch (err) { toast('error', __('L\'impression n\'a pas pu démarrer.')); }
            setTimeout(function () { fr.remove(); }, 120000);
        }, 300);
    }
    // Les listes de pièces repliées doivent apparaître à l'impression (Ctrl+P sur la page).
    var detailsOuverts = [];
    window.addEventListener('beforeprint', function () {
        detailsOuverts = [];
        Array.prototype.forEach.call(paneCal.querySelectorAll('details.cal-sheet-list'), function (d) { if (!d.open) { detailsOuverts.push(d); d.open = true; } });
    });
    window.addEventListener('afterprint', function () { detailsOuverts.forEach(function (d) { d.open = false; }); detailsOuverts = []; });

    // ------------------------------------------------------------------------------------------
    // Pièces non rectangulaires : contour dessiné, place réservée = rectangle englobant
    // ------------------------------------------------------------------------------------------

    var FORMES = [['', __('Rectangle')], ['chamfer', __('Angle coupé')], ['round', __('Angle arrondi')], ['round4', __('Quatre angles arrondis')], ['notch', __('Encoche d\'angle (pièce en L)')], ['trap', __('Trapèze')]];
    var COINS = [['nw', __('Haut gauche')], ['ne', __('Haut droit')], ['se', __('Bas droit')], ['sw', __('Bas gauche')]];

    function formeLibelle(f) {
        if (!f) return __('Rectangle');
        if (f.t === 'poly') return __('Contour importé');
        var x = FORMES.filter(function (o) { return o[0] === f.t; })[0];
        return x ? x[1] : __('Rectangle');
    }

    /** Sommets du contour (mm, repère de la pièce : longueur sur x, largeur sur y, origine en haut à gauche), ou null pour un rectangle. */
    function formePoints(f, L, W) {
        if (!f || !f.t || !(L > 0 && W > 0)) return null;
        if (f.t === 'poly') return Array.isArray(f.p) && f.p.length >= 3 ? f.p.map(function (q) { return [q[0] * L, q[1] * W]; }) : null;
        var a = Math.max(0, Math.min(f.a || 0, L)), b = Math.max(0, Math.min(f.b || 0, W)), c = f.c || 'nw';
        if (f.t === 'trap') return [[Math.min(a, L), 0], [L - Math.min(b, L - Math.min(a, L)), 0], [L, W], [0, W]];
        var r = Math.max(0, Math.min(f.a || 0, L / 2, W / 2));
        function arc(cx, cy, a0, a1) {
            var pts = [], n = Math.max(3, Math.ceil(r / 6)), i;
            for (i = 0; i <= n; i++) pts.push([cx + r * Math.cos(a0 + (a1 - a0) * i / n), cy + r * Math.sin(a0 + (a1 - a0) * i / n)]);
            return pts;
        }
        var P = Math.PI;
        var corners = {
            nw: { pt: [0, 0], chamfer: [[0, b], [a, 0]], notch: [[0, b], [a, b], [a, 0]], round: function () { return arc(r, r, P, 1.5 * P); } },
            ne: { pt: [L, 0], chamfer: [[L - a, 0], [L, b]], notch: [[L - a, 0], [L - a, b], [L, b]], round: function () { return arc(L - r, r, 1.5 * P, 2 * P); } },
            se: { pt: [L, W], chamfer: [[L, W - b], [L - a, W]], notch: [[L, W - b], [L - a, W - b], [L - a, W]], round: function () { return arc(L - r, W - r, 0, 0.5 * P); } },
            sw: { pt: [0, W], chamfer: [[a, W], [0, W - b]], notch: [[a, W], [a, W - b], [0, W - b]], round: function () { return arc(r, W - r, 0.5 * P, P); } }
        };
        var out = [];
        ['nw', 'ne', 'se', 'sw'].forEach(function (k) {
            var co = corners[k];
            if (f.t === 'round4' || (k === c && f.t === 'round')) { if (r > 0) out = out.concat(co.round()); else out.push(co.pt); }
            else if (k === c && f.t === 'chamfer' && (a > 0 || b > 0)) out = out.concat(co.chamfer);
            else if (k === c && f.t === 'notch' && (a > 0 && b > 0)) out = out.concat(co.notch);
            else out.push(co.pt);
        });
        return out;
    }

    function polyAire(pts) {
        var s = 0, n = pts.length, i;
        for (i = 0; i < n; i++) { var p = pts[i], q = pts[(i + 1) % n]; s += p[0] * q[1] - q[0] * p[1]; }
        return Math.abs(s) / 2;
    }
    /** Surface réelle d'une ligne de découpe (mm², pour une pièce) : celle du contour si la pièce n'est pas rectangulaire. */
    function aireDecoupe(r) {
        var fp = r.forme ? formePoints(r.forme, r.longueur_mm, r.largeur_mm) : null;
        return fp ? polyAire(fp) : r.longueur_mm * r.largeur_mm;
    }
    /** Contour d'une pièce placée dans le panneau (mm, repère du panneau relatif au coin de la pièce), tourné de 90° si elle est pivotée. */
    function formeDePlacement(p) {
        var d = decoupeDe(p);
        if (!d || !d.forme) return null;
        var L0 = p.rot ? p.h : p.w, W0 = p.rot ? p.w : p.h, pts = formePoints(d.forme, L0, W0);
        if (!pts) return null;
        return p.rot ? pts.map(function (q) { return [W0 - q[1], q[0]]; }) : pts;
    }

    /** Vignette du contour (pts en mm dans le rectangle L × W), étirée dans sa case. */
    function formeMini(pts, L, W) {
        var d = pts ? 'M' + pts.map(function (q) { return (q[0] / L).toFixed(3) + ' ' + (q[1] / W).toFixed(3); }).join(' L') + ' Z' : 'M0 0 L1 0 L1 1 L0 1 Z';
        return '<svg class="cal-forme-mini" viewBox="-.04 -.04 1.08 1.08" preserveAspectRatio="none" aria-hidden="true"><path d="' + d + '" fill="currentColor" fill-opacity=".25" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke"/></svg>';
    }

    function openForme(row) {
        var dlg = document.createElement('dialog');
        dlg.className = 'popover cal-popover cal-popover-petit';
        var f = row.forme ? JSON.parse(JSON.stringify(row.forme)) : null;
        var L = row.longueur_mm || 0, W = row.largeur_mm || 0;
        dlg.innerHTML = popoverHtml(__('Forme de la pièce'),
            '<p class="text-muted form-lead">' + esc(row.nom || __('Pièce')) + ' — ' + esc(__('rectangle englobant %s (la place réservée dans le panneau). La forme est dessinée sur le plan.', fmtDims(L, W))) + (L > 0 && W > 0 ? '' : ' ' + esc(__('Renseignez d\'abord la longueur et la largeur de la pièce.'))) + '</p>'
            + '<div class="cal-field">' + __('Forme') + '<input type="hidden" id="cal-f-t" value="' + (f ? f.t : '') + '"><div class="cal-forme-tiles" role="radiogroup" aria-label="' + esc(__('Forme')) + '">'
            + FORMES.concat(f && f.t === 'poly' ? [['poly', __('Contour importé')]] : []).map(function (o) {
                var ex = { chamfer: { t: 'chamfer', a: 24, b: 24, c: 'nw' }, round: { t: 'round', a: 26, c: 'ne' }, round4: { t: 'round4', a: 16 }, notch: { t: 'notch', a: 34, b: 26, c: 'ne' }, trap: { t: 'trap', a: 22, b: 22 } }[o[0]];
                var pts = o[0] === 'poly' ? formePoints(f, 90, 60) : (ex ? formePoints(ex, 90, 60) : null);
                return '<button type="button" class="cal-forme-tile" role="radio" data-t="' + o[0] + '" aria-checked="false">' + formeMini(pts, 90, 60) + '<span>' + esc(o[1]) + '</span></button>';
            }).join('') + '</div></div>'
            + '<div class="cal-field-row"><label class="cal-field" id="cal-f-wa">' + esc(__('Cote a (%s)', UL)) + '<input type="text" inputmode="decimal" id="cal-f-a"></label>'
            + '<label class="cal-field" id="cal-f-wb">' + esc(__('Cote b (%s)', UL)) + '<input type="text" inputmode="decimal" id="cal-f-b"></label>'
            + '<label class="cal-field" id="cal-f-wc">' + __('Coin') + '<select id="cal-f-c">' + COINS.map(function (o) { return '<option value="' + o[0] + '">' + esc(o[1]) + '</option>'; }).join('') + '</select></label></div>'
            + '<div class="cal-forme-prev" id="cal-f-prev"></div><p class="text-muted cal-seq-msg" id="cal-f-note"></p>',
            '<button type="button" class="btn" data-cancel>' + __('Annuler') + '</button><button type="button" class="btn btn-primary" data-ok>' + __('Appliquer') + '</button>');
        document.body.appendChild(dlg);
        popoverInit(dlg);
        dlg.addEventListener('close', function () { dlg.remove(); });
        function $(id) { return dlg.querySelector('#' + id); }
        if (f && f.t !== 'poly') { $('cal-f-a').value = f.a ? dimIn(f.a) : ''; $('cal-f-b').value = f.b ? dimIn(f.b) : ''; $('cal-f-c').value = f.c || 'nw'; }
        var LABELS = { chamfer: [__('Largeur de la coupe (%s)', UL), __('Hauteur de la coupe (%s)', UL)], notch: [__('Largeur de l\'encoche (%s)', UL), __('Hauteur de l\'encoche (%s)', UL)], round: [__('Rayon (%s)', UL), ''], round4: [__('Rayon (%s)', UL), ''], trap: [__('Retrait à gauche (%s)', UL), __('Retrait à droite (%s)', UL)] };
        function lire() {
            var t = $('cal-f-t').value;
            if (t === 'poly') return f;
            if (!t) return null;
            var a = parseDim($('cal-f-a').value), b = parseDim($('cal-f-b').value);
            return { t: t, a: a == null ? 0 : a, b: b == null ? 0 : b, c: $('cal-f-c').value };
        }
        function maj() {
            var t = $('cal-f-t').value, lab = LABELS[t] || ['', ''];
            Array.prototype.forEach.call(dlg.querySelectorAll('.cal-forme-tile'), function (b) { var on = b.getAttribute('data-t') === t; b.classList.toggle('is-on', on); b.setAttribute('aria-checked', on ? 'true' : 'false'); });
            $('cal-f-wa').hidden = !lab[0]; $('cal-f-wb').hidden = !lab[1]; $('cal-f-wc').hidden = !(t === 'chamfer' || t === 'notch' || t === 'round');
            $('cal-f-wa').firstChild.nodeValue = lab[0]; $('cal-f-wb').firstChild.nodeValue = lab[1];
            $('cal-f-note').textContent = t === 'poly' ? __('Contour issu d\'un fichier DXF (%s points) : choisissez « Rectangle » pour le retirer.', f.p.length) : (t === 'trap' ? __('Trapèze : le grand côté est en bas, le petit côté en haut (côté de la longueur).') : '');
            var Lp = L > 0 ? L : 300, Wp = W > 0 ? W : 200, fo = lire(), pts = fo ? formePoints(fo, Lp, Wp) : null, k = Math.min(300 / Lp, 150 / Wp);
            $('cal-f-prev').innerHTML = '<svg viewBox="-6 -6 ' + (Lp * k + 12) + ' ' + (Wp * k + 12) + '" width="' + (Lp * k + 12) + '" height="' + (Wp * k + 12) + '"><rect x="0" y="0" width="' + (Lp * k) + '" height="' + (Wp * k) + '" fill="none" stroke="#999" stroke-dasharray="4 3"/>'
                + (pts ? '<path d="M' + pts.map(function (q) { return (q[0] * k).toFixed(1) + ' ' + (q[1] * k).toFixed(1); }).join(' L') + ' Z" fill="#d8c79c" stroke="#4b4636" stroke-width="2" stroke-linejoin="round"/>' : '<rect x="0" y="0" width="' + (Lp * k) + '" height="' + (Wp * k) + '" fill="#d8c79c" stroke="#4b4636" stroke-width="2"/>') + '</svg>';
        }
        dlg.addEventListener('input', maj); dlg.addEventListener('change', maj);
        dlg.addEventListener('click', function (e) {
            var b = e.target.closest('.cal-forme-tile');
            if (b) { $('cal-f-t').value = b.getAttribute('data-t'); maj(); }
        });
        maj();
        dlg.querySelector('[data-cancel]').addEventListener('click', function () { dlg.close(); });
        dlg.querySelector('[data-ok]').addEventListener('click', function () {
            row.forme = lire();
            dlg.close();
            if (paneDecoupesGrid) paneDecoupesGrid.render();
            scheduleSave('decoupes'); schedMasses();
            if (V.view) renderResult();
        });
        dlg.showModal();
    }
    // ------------------------------------------------------------------------------------------
    // Chants, étiquettes, générateur de meubles, contrôle de passage
    // ------------------------------------------------------------------------------------------

    var CHANTS = [[0, __('Aucun')], [1, __('1 long côté')], [3, __('2 longs côtés')], [4, __('1 côté large')], [12, __('2 côtés larges')],
        [5, __('1 long + 1 large')], [7, __('2 longs + 1 large')], [13, __('1 long + 2 larges')], [15, __('Pourtour (4 côtés)')]];
    function chantLongs(c) { return ((c & 1) ? 1 : 0) + ((c & 2) ? 1 : 0); }
    function chantLarges(c) { return ((c & 4) ? 1 : 0) + ((c & 8) ? 1 : 0); }
    /** Longueur de chant d'une ligne de découpe, en mètres (quantité comprise). */
    function chantMetres(r) {
        var c = r.chants | 0;
        return (r.quantite || 0) * (chantLongs(c) * (r.longueur_mm || 0) + chantLarges(c) * (r.largeur_mm || 0)) / 1000;
    }
    function chantTexte(c) { return c ? CHANTS.filter(function (x) { return x[0] === c; }).map(function (x) { return x[1]; })[0] || __('chants') : ''; }
    function chantsParMeuble() {
        var map = {}, ordre = [], total = 0;
        S.decoupes.forEach(function (r) {
            var m = chantMetres(r);
            if (!(m > 0)) return;
            var k = String(r.meuble || '').trim();
            if (map[k] === undefined) { map[k] = 0; ordre.push(k); }
            map[k] += m; total += m;
        });
        return { total: total, liste: ordre.map(function (k) { return { meuble: k, m: map[k] }; }) };
    }

    /** Ligne de découpe d'une pièce placée (par son identifiant, à défaut par meuble + nom). */
    function decoupeDe(p) {
        var d = null;
        if (p.did != null) d = S.decoupes.filter(function (r) { return r.id === p.did; })[0];
        if (!d) d = S.decoupes.filter(function (r) { return (r.meuble || '') === (p.meuble || '') && (r.nom || '') === (p.nom || ''); })[0];
        return d || null;
    }
    function chantsDe(p) { var d = decoupeDe(p); return d ? d.chants | 0 : 0; }

    /** Petit schéma d'une pièce : les côtés à chanter sont en trait épais (long côté en haut et en bas, côtés larges à gauche et à droite). */
    function chantSvg(c, L, W, largeur, hauteur, forme) {
        var k = Math.min(78 / L, 40 / W), w = L * k, h = W * k, x = (100 - w) / 2, y = (56 - h) / 2 + 2;
        var fp = forme ? formePoints(forme, L, W) : null;
        if (fp) return '<svg viewBox="0 0 100 60" width="' + largeur + '" height="' + hauteur + '" xmlns="http://www.w3.org/2000/svg"><path d="M' + fp.map(function (q) { return (x + q[0] * k).toFixed(1) + ' ' + (y + q[1] * k).toFixed(1); }).join(' L') + ' Z" fill="#f1f1f1" stroke="#000" stroke-width="2"/></svg>';
        function seg(on, x1, y1, x2, y2) { return '<line x1="' + x1 + '" y1="' + y1 + '" x2="' + x2 + '" y2="' + y2 + '" stroke="' + (on ? '#000' : '#999') + '" stroke-width="' + (on ? 4.5 : 1) + '" stroke-linecap="square"/>'; }
        return '<svg viewBox="0 0 100 60" width="' + largeur + '" height="' + hauteur + '" xmlns="http://www.w3.org/2000/svg"><rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + h + '" fill="#f1f1f1"/>'
            + seg(c & 1, x, y, x + w, y) + seg(c & 2, x, y + h, x + w, y + h) + seg(c & 4, x, y, x, y + h) + seg(c & 8, x + w, y, x + w, y + h) + '</svg>';
    }

    /** Étiquettes autocollantes (planche A4 portrait de 4 × 10 étiquettes, marges de 8 mm) : une par pièce placée. */
    function printEtiquettes() {
        if (!V.view) return;
        var v = V.view, st = v.stats, labels = [], n = 0;
        v.groupes.forEach(function (g) {
            g.panneaux.forEach(function (s) {
                if (!s.placements.length) return;
                n++;
                s.placements.forEach(function (p, i) { labels.push({ n: n, i: i + 1, g: g, s: s, p: p }); });
            });
        });
        if (!labels.length) return;
        var css = '@page{size:A4 portrait;margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0}'
            + 'body{font-family:Arial,Helvetica,sans-serif;color:#000;-webkit-print-color-adjust:exact;print-color-adjust:exact}'
            + '.sheet{display:grid;grid-template-columns:repeat(4,1fr);grid-template-rows:repeat(10,1fr);padding:8mm;width:210mm;height:297mm;break-after:page;page-break-after:always}'
            + '.sheet:last-child{break-after:auto;page-break-after:auto}'
            + '.lab{display:flex;gap:1mm;padding:1.8mm 2mm;overflow:hidden;border:.25mm dashed #c9c9c9}.lab .tx{flex:1;min-width:0;display:flex;flex-direction:column}'
            + '.lab .m{font-size:6pt;text-transform:uppercase;letter-spacing:.2mm;color:#444;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
            + '.lab .n{font-size:9pt;font-weight:600;line-height:1.15;margin:0;overflow:hidden;max-height:9mm}'
            + '.lab .cd{align-self:flex-start;padding:0 1.4mm;margin:.6mm 0 .4mm;border:.4mm solid #000;border-radius:1mm;font-size:16pt;font-weight:800;line-height:1.2;letter-spacing:.3mm}.lab .d{font-size:9pt;font-weight:700}.lab .s{font-size:7.5pt;color:#333;margin-top:auto}'
            + '.lab .sv{width:17mm;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:5.5pt;line-height:1.1;text-align:center;gap:.4mm}'
            + '';
        var h = '<!doctype html><html lang="' + I18N.lang + '"><head><meta charset="utf-8"><title>' + esc(__('Étiquettes')) + (V.nom ? ' — ' + esc(V.nom) : '') + '</title><style>' + css + '</style></head><body>';
        for (var i = 0; i < labels.length; i += 40) {
            h += '<div class="sheet">' + labels.slice(i, i + 40).map(function (x) {
                var p = x.p, d = decoupeDe(p), L = d ? d.longueur_mm : Math.max(p.w, p.h), W = d ? d.largeur_mm : Math.min(p.w, p.h), c = d ? d.chants | 0 : 0;
                return '<div class="lab"><div class="tx"><div class="m">' + esc(p.meuble || __('Sans meuble')) + '</div>' + (codePiece(p) ? '<div class="cd">' + esc(codePiece(p)) + '</div>' : '') + '<div class="n">' + esc(p.nom || __('Pièce')) + '</div>'
                    + '</div>'
                    + '<div class="sv">' + chantSvg(c, L, W, '17mm', '10.2mm', d ? d.forme : null) + '<span>' + (c ? esc(__('Chants : %s', chantTexte(c))) : __('Sans chant')) + '</span></div></div>';
            }).join('') + '</div>';
        }
        h += '</body></html>';
        var fr = document.createElement('iframe');
        fr.setAttribute('aria-hidden', 'true');
        fr.style.cssText = 'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none';
        document.body.appendChild(fr);
        var doc = fr.contentWindow.document;
        doc.open(); doc.write(h); doc.close();
        setTimeout(function () {
            try { fr.contentWindow.focus(); fr.contentWindow.print(); } catch (err) { toast('error', __('L\'impression n\'a pas pu démarrer.')); }
            setTimeout(function () { fr.remove(); }, 120000);
        }, 300);
    }

    // --- Générateur de meubles : un caisson (côtés, dessus, dessous, étagères, fond, portes) à partir de ses cotes extérieures.
    function openGenerateur() {
        var gps = groupesPanneaux();
        if (!gps.length) { toast('error', __('Ajoutez d\'abord un panneau (étape 1).')); return; }
        var fin = gps.filter(function (g) { return g.ep && g.ep <= 10; }).sort(function (a, b) { return a.ep - b.ep; })[0];
        var epais = gps.filter(function (g) { return !(g.ep && g.ep <= 10); })[0] || gps[0];
        function opts(sel, vide) {
            return (vide ? '<option value="">' + vide + '</option>' : '') + gps.map(function (g) { return '<option value="' + esc(g.key) + '"' + (g.key === sel ? ' selected' : '') + '>' + esc(g.label) + '</option>'; }).join('');
        }
        var dlg = document.createElement('dialog');
        dlg.className = 'popover cal-popover cal-popover-petit';
        dlg.innerHTML = popoverHtml(__('Générer un meuble'),
            '<p class="text-muted form-lead">' + __('Un caisson à partir de ses cotes extérieures : les pièces sont ajoutées à la liste des découpes (modifiables ensuite).') + '</p>'
            + '<label class="cal-field">' + __('Nom du meuble') + '<input type="text" id="cal-g-nom" maxlength="100" value="' + esc(__('Caisson')) + '"></label>'
            + '<div class="cal-field-row"><label class="cal-field">' + esc(__('Largeur (%s)', UL)) + '<input type="text" inputmode="decimal" id="cal-g-l" value="' + dimIn(IMP ? 609.6 : 600) + '"></label>'
            + '<label class="cal-field">' + esc(__('Hauteur (%s)', UL)) + '<input type="text" inputmode="decimal" id="cal-g-h" value="' + dimIn(IMP ? 711.2 : 720) + '"></label>'
            + '<label class="cal-field">' + esc(__('Profondeur (%s)', UL)) + '<input type="text" inputmode="decimal" id="cal-g-p" value="' + dimIn(IMP ? 508 : 500) + '"></label></div>'
            + '<label class="cal-field">' + __('Panneau de structure') + '<select id="cal-g-pan">' + opts(epais.key) + '</select></label>'
            + '<div class="cal-field-row"><label class="cal-field">' + __('Étagères') + '<input type="text" inputmode="numeric" id="cal-g-etag" value="1"></label>'
            + '<label class="cal-field">' + __('Portes') + '<select id="cal-g-portes"><option value="0">' + __('Aucune') + '</option><option value="1">' + __('1 porte') + '</option><option value="2">' + __('2 portes') + '</option></select></label>'
            + '<label class="cal-field">' + __('Dessus') + '<select id="cal-g-dessus"><option value="1">' + __('Oui') + '</option><option value="0">' + __('Non (ouvert)') + '</option></select></label></div>'
            + '<label class="cal-field">' + __('Fond') + '<select id="cal-g-fond">' + opts(fin ? fin.key : '', esc(__('Sans fond'))) + '</select></label>'
            + '<label class="cal-field">' + __('Panneau des portes') + '<select id="cal-g-pp">' + opts(epais.key) + '</select></label>',
            '<button type="button" class="btn" data-cancel>' + __('Annuler') + '</button><button type="button" class="btn btn-primary" data-ok>' + __('Ajouter les pièces') + '</button>');
        document.body.appendChild(dlg);
        popoverInit(dlg);
        dlg.addEventListener('close', function () { dlg.remove(); });
        dlg.querySelector('[data-cancel]').addEventListener('click', function () { dlg.close(); });
        dlg.querySelector('[data-ok]').addEventListener('click', function () {
            function val(id) { return dlg.querySelector('#' + id).value; }
            function dim(id) { var n = parseDim(val(id)); return n == null ? 0 : n; }
            var L = dim('cal-g-l'), H = dim('cal-g-h'), P = dim('cal-g-p'), nom = val('cal-g-nom').trim() || __('Caisson');
            var gp = function (id) { return gps.filter(function (g) { return g.key === val(id); })[0] || null; };
            var gs = gp('cal-g-pan'), gf = gp('cal-g-fond'), gpo = gp('cal-g-pp');
            var e = (gs && gs.ep) || 18, nEt = Math.max(0, Math.round(parseNum(val('cal-g-etag')) || 0)), nPo = parseInt(val('cal-g-portes'), 10) || 0, dessus = val('cal-g-dessus') === '1';
            if (!(L > 2 * e + 50 && H > 2 * e + 50 && P > 50) || !gs) { dlg.querySelector('#cal-g-l').focus(); toast('error', __('Cotes trop petites pour ce panneau.')); return; }
            var r1 = function (x) { return Math.round(x * 10) / 10; };
            var base = function (g, o) { return Object.assign({ meuble: nom, materiau: g.materiau, epaisseur_mm: g.ep }, o); };
            var rows = [
                base(gs, { nom: __('Côté'), longueur_mm: r1(H), largeur_mm: r1(P), quantite: 2, rotation_autorisee: 0, chants: 1 }),
                base(gs, { nom: dessus ? __('Dessus / dessous') : __('Dessous'), longueur_mm: r1(L - 2 * e), largeur_mm: r1(P), quantite: dessus ? 2 : 1, rotation_autorisee: 0, chants: 1 })
            ];
            if (nEt > 0) rows.push(base(gs, { nom: __('Étagère'), longueur_mm: r1(L - 2 * e), largeur_mm: r1(P - 10), quantite: nEt, rotation_autorisee: 0, chants: 1 }));
            if (gf) rows.push(base(gf, { nom: __('Fond'), longueur_mm: r1(H), largeur_mm: r1(L), quantite: 1, rotation_autorisee: 0, chants: 0 }));
            if (nPo > 0 && gpo) rows.push(base(gpo, { nom: __('Porte'), longueur_mm: r1(H - 3), largeur_mm: r1(L / nPo - 3), quantite: nPo, rotation_autorisee: 0, chants: 15 }));
            rows.forEach(function (r) { S.decoupes.push(newDecoupe(r)); });
            reglages().meubles[nom] = [r1(L), r1(H), r1(P)];
            saveReglages();
            if (paneDecoupesGrid) paneDecoupesGrid.render();
            refreshDecoupeLists(); refreshDecoupeAlert(false); scheduleSave('decoupes'); schedMasses();
            dlg.close();
            toast('success', __('Meuble « %s » généré : %d lignes de pièces ajoutées.', nom, rows.length));
        });
        dlg.showModal();
    }

    // --- Contrôle de passage : le meuble monté passe-t-il par les ouvertures du véhicule ?
    var reglagesTimer = null, JEU_PASSAGE = 10;
    function reglages() {
        var R = S.reglages = S.reglages || {};
        if (!Array.isArray(R.ouvertures)) R.ouvertures = [];
        if (!R.meubles || Array.isArray(R.meubles)) R.meubles = {};
        if (R.ouverturesAuto === undefined) R.ouverturesAuto = false;
        return R;
    }

    /**
     * Ouvertures de la fiche constructeur du véhicule (porte latérale, porte arrière…), absentes de celles déjà
     * saisies (comparaison par nom). Vide si le véhicule n'a pas de fiche, ou si tout y est déjà.
     */
    function ouverturesConstructeurManquantes() {
        var R = reglages(), connus = {};
        R.ouvertures.forEach(function (o) { connus[o.nom] = true; });
        return (S.ouverturesConstructeur || []).filter(function (o) { return !connus[o.nom]; });
    }
    /** Première ouverture du contrôle de passage : reprend d'office les portes connues de la fiche constructeur du véhicule. */
    function initOuverturesConstructeur() {
        var R = reglages();
        if (R.ouvertures.length || R.ouverturesAuto) return;
        var manquantes = ouverturesConstructeurManquantes();
        if (!manquantes.length) return;
        R.ouvertures = manquantes.map(function (o) { return { nom: o.nom, l: o.l, h: o.h }; });
        R.ouverturesAuto = true;
        saveReglages();
    }
    function saveReglages() {
        clearTimeout(reglagesTimer);
        reglagesTimer = setTimeout(function () {
            post('/menuiserie/reglages', { donnees: JSON.stringify(reglages()) }).then(function (r) {
                if (!r || !r.ok) throw new Error('x');
                toast('success', __('Contrôle de passage enregistré.'));
            }).catch(function () { toast('error', __('L\'enregistrement a échoué.')); });
        }, 300);
    }
    /** Un parallélépipède passe par une ouverture si ses deux plus petites cotes tiennent dans le rectangle (avec un jeu). */
    function passePar(dims, o) {
        var d = dims.slice().sort(function (a, b) { return b - a; }), a = d[1] + JEU_PASSAGE, b = d[2] + JEU_PASSAGE;
        return (a <= o.l && b <= o.h) || (a <= o.h && b <= o.l);
    }

    function renderPassage() {
        var host = paneDecoupes.querySelector('#cal-passage');
        if (!host) return;
        var R = reglages(), est = {}, noms = [], manquantes = ouverturesConstructeurManquantes();
        S.decoupes.forEach(function (r) {
            if (!(r.longueur_mm > 0 && r.largeur_mm > 0)) return;
            var k = String(r.meuble || '').trim();
            if (!est[k]) { est[k] = [0, 0]; noms.push(k); }
            est[k][0] = Math.max(est[k][0], r.longueur_mm); est[k][1] = Math.max(est[k][1], r.largeur_mm);
        });
        if (!noms.length) { host.innerHTML = ''; return; }
        var ouv = R.ouvertures.filter(function (o) { return o.l > 0 && o.h > 0; });
        var h = '<div class="card"><div class="card-head"><h3>' + __('Contrôle de passage') + '</h3></div>'
            + '<p class="text-muted cal-intro">' + __('Vérifiez qu\'un meuble monté passe par les ouvertures du van : ajoutez-les, puis saisissez <strong>les 3 cotes réelles de chaque meuble assemblé</strong> (le grisé n\'est qu\'une suggestion). Seules les 2 plus petites cotes comptent, avec %s de jeu.', esc(fmtLen(JEU_PASSAGE))) + '</p>'
            + (S.ouverturesConstructeur && S.ouverturesConstructeur.length ? '<p class="text-muted cal-intro">' + __('Les ouvertures viennent de la fiche constructeur, à corriger si besoin.') + '</p>' : '')
            + '<div class="table-scroll"><table class="cal-table"><thead><tr><th>' + __('Ouverture') + '</th><th class="num">' + esc(__('Largeur (%s)', UL)) + '</th><th class="num">' + esc(__('Hauteur (%s)', UL)) + '</th><th></th></tr></thead><tbody>'
            + (R.ouvertures.length ? R.ouvertures.map(function (o, i) {
                return '<tr><td><input type="text" class="cal-mini cal-mini-nom" data-o="' + i + '" data-f="nom" value="' + esc(o.nom) + '" placeholder="' + esc(__('ex. Porte arrière')) + '" aria-label="' + esc(__('Nom de l\'ouverture')) + '"></td>'
                    + '<td class="num"><input type="text" inputmode="decimal" class="cal-mini" data-o="' + i + '" data-f="l" value="' + (o.l > 0 ? esc(dimIn(o.l)) : '') + '" aria-label="' + esc(__('Largeur de l\'ouverture')) + '"></td>'
                    + '<td class="num"><input type="text" inputmode="decimal" class="cal-mini" data-o="' + i + '" data-f="h" value="' + (o.h > 0 ? esc(dimIn(o.h)) : '') + '" aria-label="' + esc(__('Hauteur de l\'ouverture')) + '"></td>'
                    + '<td><button type="button" class="cal-icon-btn" data-odel="' + i + '" title="' + esc(__('Supprimer cette ouverture')) + '" aria-label="' + esc(__('Supprimer cette ouverture')) + '">' + ICON['trash-2'] + '</button></td></tr>';
            }).join('') : '<tr><td colspan="4" class="text-muted">' + __('Aucune ouverture pour l\'instant.') + '</td></tr>')
            + '</tbody></table></div><div class="cal-actions"><button type="button" class="btn" id="cal-o-add">' + ICON.plus + ' ' + __('Ajouter une ouverture') + '</button>'
            + (manquantes.length ? '<button type="button" class="btn" id="cal-o-constructeur">' + ICON['link'] + ' ' + esc(__('Reprendre %s depuis la fiche constructeur', manquantes.map(function (o) { return o.nom; }).join(', '))) + '</button>' : '') + '</div>'
            + '<div class="table-scroll"><table class="cal-table"><thead><tr><th>' + __('Meuble') + '</th><th class="num">' + esc(__('Cote %s (%s)', 1, UL)) + '</th><th class="num">' + esc(__('Cote %s (%s)', 2, UL)) + '</th><th class="num">' + esc(__('Cote %s (%s)', 3, UL)) + '</th><th>' + __('Passage') + '</th></tr></thead><tbody>'
            + noms.map(function (k, i) {
                var c = R.meubles[k] || [0, 0, 0], ok3 = c[0] > 0 && c[1] > 0 && c[2] > 0, verdict;
                if (!ok3) verdict = '<span class="text-muted">' + __('Renseignez les trois cotes.') + '</span>';
                else if (!ouv.length) verdict = '<span class="text-muted">' + __('Ajoutez une ouverture.') + '</span>';
                else verdict = '<div class="cal-passage-verdict">' + ouv.map(function (o) {
                    var ok = passePar(c, o);
                    return '<span class="chip ' + (ok ? 'chip-success' : 'chip-danger') + '">' + (ok ? ICON.check : ICON.x) + esc(o.nom || (IMP ? fmtPair(o.l, o.h) : fmt(o.l, 0) + ' × ' + fmt(o.h, 0))) + '</span>';
                }).join('') + '</div>';
                function cell(j) {
                    return '<td class="num"><input type="text" inputmode="decimal" class="cal-mini" data-m="' + i + '" data-d="' + j + '" value="' + (c[j] > 0 ? esc(dimIn(c[j])) : '') + '"'
                        + (j < 2 ? ' placeholder="' + esc(rd(est[k][j])) + '"' : '') + ' aria-label="' + esc(__('Cote %s de %s', j + 1, k || __('ce meuble'))) + '"></td>';
                }
                return '<tr><td>' + esc(k || __('Sans meuble')) + '</td>' + cell(0) + cell(1) + cell(2) + '<td>' + verdict + '</td></tr>';
            }).join('') + '</tbody></table></div></div>';
        host.innerHTML = h;
        if (host._noms !== undefined) { host._noms = noms; return; }
        host._noms = noms;
        host.addEventListener('change', function (e) {
            var el = e.target, R2 = reglages();
            if (!el.matches('input')) return;
            if (el.hasAttribute('data-o')) {
                var o = R2.ouvertures[+el.getAttribute('data-o')], f = el.getAttribute('data-f');
                if (!o) return;
                if (f === 'nom') o.nom = el.value.trim(); else { var n = parseDim(el.value); o[f] = n == null ? 0 : n; }
            } else if (el.hasAttribute('data-m')) {
                var k = host._noms[+el.getAttribute('data-m')], c = (R2.meubles[k] || [0, 0, 0]).slice(), n2 = parseDim(el.value);
                c[+el.getAttribute('data-d')] = n2 == null ? 0 : n2;
                R2.meubles[k] = c;
            } else return;
            saveReglages();
            renderPassage();
        });
        host.addEventListener('click', function (e) {
            var R2 = reglages();
            if (e.target.closest('#cal-o-add')) { R2.ouvertures.push({ nom: '', l: 0, h: 0 }); renderPassage(); var ins = host.querySelectorAll('[data-f="nom"]'); if (ins.length) ins[ins.length - 1].focus(); return; }
            if (e.target.closest('#cal-o-constructeur')) {
                ouverturesConstructeurManquantes().forEach(function (o) { R2.ouvertures.push({ nom: o.nom, l: o.l, h: o.h }); });
                R2.ouverturesAuto = true;
                saveReglages(); renderPassage();
                return;
            }
            var d = e.target.closest('[data-odel]');
            if (d) { R2.ouvertures.splice(+d.getAttribute('data-odel'), 1); saveReglages(); renderPassage(); }
        });
    }
    // ------------------------------------------------------------------------------------------
    // Libellés (3 caractères) du calepinage : affichage et modification dans la vue
    // ------------------------------------------------------------------------------------------

    /**
     * Libellé d'une pièce placée. Une ligne de découpe de quantité > 1 donne plusieurs pièces identiques : elles portent
     * le même libellé suivi de leur numéro de copie (HKV-1, HKV-2…), pour qu'aucune pièce physique ne soit ambiguë.
     */
    function codePiece(p) {
        var d = decoupeDe(p);
        if (!d || !d.code) return '';
        if (!(d.quantite > 1) || !V.view) return d.code;
        var uids = [];
        V.view.groupes.forEach(function (g) {
            g.panneaux.forEach(function (s) { s.placements.forEach(function (q) { if (decoupeDe(q) === d) uids.push(q.uid); }); });
            g.nonPlacees.forEach(function (u) { if (decoupeDe(u) === d) uids.push(u.uid); });
        });
        uids.sort(function (a, b) { return a - b; });
        var rang = uids.indexOf(p.uid);
        return d.code + (rang >= 0 ? '-' + (rang + 1) : '');
    }
    function panneauRow(s) {
        var id = s.def && s.def.id;
        return id != null ? (S.panneaux.filter(function (r) { return r.id === id; })[0] || null) : null;
    }

    /** Nom du panneau, modifiable dans l'en-tête de sa tuile (le nom d'un panneau lié à une pièce se change dans Pièces & coûts). */
    /** Action principale du panneau, en tête de sa colonne de gauche : tout ce qu'il contient passe en « débité ». */
    /** Pastille « 3 / 5 débitées » d'un panneau dont une partie seulement des pièces est marquée. */
    function badgeAvancement(s) {
        var n = s.placements.filter(function (p) { return V.faits[p.uid]; }).length;
        return n > 0 && n < s.placements.length ? '<span class="chip chip-warm">' + esc(__('%s / %s débitées', n, s.placements.length)) + '</span>' : '';
    }
    function boutonDebit(s, gi, si) {
        if (V.sheetsFaits[gi + '|' + si]) return '<span class="chip chip-success cal-debit-fait">' + ICON.check + ' ' + __('Panneau débité') + '</span>';
        return '<button type="button" class="btn btn-primary cal-noprint cal-debit-btn" data-act="sheet-faite" data-g="' + gi + '" data-s="' + si + '" title="' + esc(__('Marquer ce panneau comme débité : ses pièces passent en « débitées », le panneau sort du stock et vous choisissez les chutes à garder')) + '">' + ICON['circle-check'] + ' ' + __('Marquer tout comme débité') + '</button>';
    }
    function editPanneauHtml(s, gi, si) {
        var row = panneauRow(s);
        if (!row) return '';
        var at = ' data-g="' + gi + '" data-s="' + si + '"';
        return '<span class="cal-head-edit cal-noprint">'
            + (row.piece_id ? '<span class="text-muted">' + esc(row.nom) + '</span>'
                : '<input type="text" class="cal-nom-in" data-edit="pnom"' + at + ' value="' + esc(row.nom) + '" placeholder="' + esc(__('Nom du panneau')) + '" aria-label="' + esc(__('Nom')) + '">') + '</span>';
    }
    /** Libellé et nom de la pièce sélectionnée, modifiables (ils valent pour toutes les pièces identiques de la ligne de découpe). */
    function editPieceHtml(p) {
        var d = decoupeDe(p);
        if (!d) return '<strong>' + esc(p.nom || __('Pièce')) + '</strong>';
        return '<div class="cal-selbox-id"><input type="text" class="cal-code-in" data-edit="dcode" value="' + esc(d.code) + '" maxlength="3" spellcheck="false" title="' + esc(__('Libellé de la pièce (3 caractères)')) + '" aria-label="' + esc(__('Libellé')) + '">'
            + '<input type="text" class="cal-nom-in" data-edit="dnom" value="' + esc(d.nom) + '" placeholder="' + esc(__('Nom de la pièce')) + '" aria-label="' + esc(__('Nom')) + '"></div>';
    }

    /** Après un changement de libellé ou de nom, le calepinage affiché reste « à jour » : ces champs n'influencent pas la disposition. */
    function editerLibelle(el) {
        var k = el.getAttribute('data-edit'), v = el.value, row = null, kind, touchees = [];
        var inp0 = cleanInputs(), avant = V.view && V.empreinte === Core.empreinte(inp0.panneaux, inp0.decoupes);
        if (k === 'dcode' || k === 'dnom') {
            kind = 'decoupes';
            var f = V.sel != null ? findPiece(V.sel) : null;
            row = f && !f.tray ? decoupeDe(f.p) : null;
            if (row) V.view.groupes.forEach(function (g) {
                g.panneaux.forEach(function (s) { s.placements.forEach(function (p) { if (decoupeDe(p) === row) touchees.push(p); }); });
                g.nonPlacees.forEach(function (u) { if (decoupeDe(u) === row) touchees.push(u); });
            });
        } else {
            kind = 'panneaux';
            var g0 = V.view.groupes[+el.getAttribute('data-g')], s0 = g0 && g0.panneaux[+el.getAttribute('data-s')];
            row = s0 ? panneauRow(s0) : null;
        }
        if (!row) { toast('error', __('Modification impossible.')); return; }
        if (k === 'dcode') {
            var c = nettoyerCode(v);
            if (!c) c = genCode(kind);
            else if (codeDoublon(kind, row, c)) { toast('error', __('Ce libellé est déjà utilisé.')); el.value = row.code; return; }
            row.code = c;
        } else {
            row.nom = String(v).trim();
        }
        touchees.forEach(function (p) { p.nom = row.nom; if (p.did == null && row.id != null) p.did = row.id; });
        if (kind === 'panneaux') {
            V.view.groupes.forEach(function (g) { g.panneaux.forEach(function (s) { if (panneauRow(s) === row) { s.def.nom = row.nom; } }); });
        }
        V.view.stats = Core.computeStats(V.view.groupes);
        scheduleSave(kind);
        var grid = kind === 'decoupes' ? paneDecoupesGrid : panePanneauxGrid;
        if (grid) grid.render();
        if (avant) { var inp = cleanInputs(); V.empreinte = Core.empreinte(inp.panneaux, inp.decoupes); }
        renderResult();
    }
    paneCal.addEventListener('input', function (e) {
        var el = e.target;
        if (el.matches && el.matches('[data-edit="dcode"]')) { var cl = nettoyerCode(el.value); if (cl !== el.value) el.value = cl; }
    });
    paneCal.addEventListener('change', function (e) {
        if (e.target.matches && e.target.matches('[data-edit]')) editerLibelle(e.target);
    });
    paneCal.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.matches && e.target.matches('[data-edit]')) { e.preventDefault(); e.target.blur(); }
    });
    // ------------------------------------------------------------------------------------------
    // Suivi des débits : valider un débit réalisé, journal, annulation
    // ------------------------------------------------------------------------------------------

    var paneSuivi = app.querySelector('[data-pane="suivi"]');
    S.debits = S.debits || [];

    /** Rapproche les lignes du navigateur de celles du serveur (mêmes objets, pour que les tableaux les suivent). */
    function mergerLignes(kind, srv) {
        var list = S[kind], byId = {}, seen = {}, i;
        list.forEach(function (r) { if (r.id != null) byId[r.id] = r; });
        srv.forEach(function (x) {
            seen[x.id] = true;
            var r = byId[x.id];
            if (r) { if (kind === 'decoupes') r.quantite_faite = x.quantite_faite; else { r.consomme = x.consomme; r.quantite = x.quantite; } }
            else list.push(kind === 'decoupes' ? newDecoupe(x) : newPanneau(x));
        });
        for (i = list.length - 1; i >= 0; i--) if (list[i].id != null && !seen[list[i].id]) list.splice(i, 1);
    }

    /** Après un débit validé ou annulé : tableaux, alertes, calepinage affiché (désormais périmé) et suivi à jour. */
    function apresSuivi(res, garder) {
        mergerLignes('decoupes', res.decoupes);
        mergerLignes('panneaux', res.panneaux);
        if (paneDecoupesGrid) paneDecoupesGrid.render();
        if (panePanneauxGrid) panePanneauxGrid.render();
        majFiltreDecoupes(); refreshDecoupeAlert(false); refreshDecoupeLists();
        panePanneaux.querySelector('#cal-panneaux-lists').innerHTML = panneauxLists();
        if (V.view) {
            var inp = cleanInputs();
            // Marquer une pièce ou un panneau n'invalide pas la disposition affichée : on la garde à jour pour pouvoir continuer.
            if (garder) V.empreinte = Core.empreinte(inp.panneaux, inp.decoupes);
            V.stale = V.empreinte !== Core.empreinte(inp.panneaux, inp.decoupes);
            renderResult();
        }
        majEtapes(); renderSuivi();
    }

    /**
     * À la réouverture d'un calepinage enregistré : retrouve les pièces et panneaux déjà débités. Ils viennent du calepinage lui-même
     * (marques enregistrées avec lui) et du journal des débits de ce calepinage ; un débit annulé depuis ne compte plus.
     */
    function restaurerFaits(d) {
        V.faits = Object.assign({}, (d && d.faits) || {});
        V.sheetsFaits = Object.assign({}, (d && d.sheetsFaits) || {});
        S.debits.forEach(function (x) {
            var det = x.detail || {};
            if (det.cid != null && det.cid !== V.cid) return;
            (det.uids || []).forEach(function (u) { if (x.annule) delete V.faits[u]; else if (det.cid != null) V.faits[u] = true; });
            (det.feuilles || []).forEach(function (k) { if (x.annule) delete V.sheetsFaits[k]; else if (det.cid != null) V.sheetsFaits[k] = true; });
        });
    }

    /** Fenêtre en fiche (.form-sheet), comme les fenêtres des tâches, phases et livraisons : étiquette, titre lisible avec son compteur, panneaux, actions. */
    function sheetPopoverHtml(etiquette, titre, compteur, contenu, actions) {
        return '<div class="popover-header"><h3>' + esc(etiquette) + '</h3>'
            + '<button type="button" class="popover-close" data-close-popover title="' + esc(__('Fermer')) + '">' + ICON['x-circle'] + '</button></div>'
            + '<div class="popover-body"><form method="dialog" class="form-sheet">'
            + '<div class="form-title"><h2 class="form-title-read">' + esc(titre) + '</h2><span class="form-number">' + esc(compteur) + '</span></div>'
            + contenu + '<div class="form-actions form-actions-end">' + actions + '</div></form></div>';
    }

    function nomPanneauStock(r) {
        return (r.nom || r.materiau || __('Panneau')) + (r.epaisseur_mm ? ' · ' + fmtLen(r.epaisseur_mm) : '') + ' · ' + fmtDims(r.longueur_mm, r.largeur_mm);
    }

    /** « Débit réalisé » : résume ce que le calepinage affiché va changer, puis l'enregistre (pièces faites, panneaux consommés, chutes au stock). */
    function openDebitDialog(portee) {
        if (!V.view) return;
        var inp0 = cleanInputs();
        if (V.empreinte !== Core.empreinte(inp0.panneaux, inp0.decoupes)) { toast('error', __('Ce calepinage n\'est plus à jour : recalculez-le avant de valider un débit.')); return; }
        var v = V.view, pieces = {}, panneaux = {}, chutes = [], inconnu = false, n = 0, numPortee = 0, nPieces_ = 0, uids = [], feuilles = [];
        v.groupes.forEach(function (g, gi) {
            g.panneaux.forEach(function (s, si) {
                if (!s.placements.length) return;
                n++;
                if (portee && portee.gi === gi && portee.si === si) numPortee = n;
                // Un panneau déjà débité, ou en dehors de la portée demandée, n'entre pas dans ce débit.
                if (V.sheetsFaits[gi + '|' + si] || (portee && (portee.gi !== gi || portee.si !== si))) return;
                feuilles.push(gi + '|' + si);
                var pr = panneauRow(s);
                if (pr && pr.id != null) panneaux[pr.id] = (panneaux[pr.id] || 0) + 1; else inconnu = true;
                s.placements.forEach(function (p) {
                    if (V.faits[p.uid]) return;
                    var d = decoupeDe(p);
                    if (d && d.id != null) { pieces[d.id] = (pieces[d.id] || 0) + 1; nPieces_++; uids.push(p.uid); } else inconnu = true;
                });
                s.chutes.forEach(function (c, ci) { chutes.push({ gi: gi, si: si, ci: ci, n: n, c: c, g: g, s: s, deja: !!V.chutesAjoutees[cleChute(gi, si, c)] }); });
            });
        });
        if (!feuilles.length) { toast('error', __('Aucune pièce placée : il n\'y a rien à valider.')); return; }
        if (inconnu) { toast('error', __('Les tableaux ne sont pas encore enregistrés : patientez un instant puis réessayez.')); flushAll(); return; }

        var horsStock = 0;
        var lignesPanneaux = Object.keys(panneaux).map(function (id) {
            var r = S.panneaux.filter(function (x) { return x.id === +id; })[0];
            if (panneaux[id] > dispoPanneau(r)) horsStock += panneaux[id] - dispoPanneau(r);
            return '<li class="row-split"><span class="truncate">' + esc(nomPanneauStock(r)) + '</span><strong>× ' + fmt(panneaux[id], 0) + '</strong></li>';
        });
        var lignesPieces = Object.keys(pieces).map(function (id) {
            var d = S.decoupes.filter(function (r) { return r.id === +id; })[0], apres = (d.quantite_faite || 0) + pieces[id];
            return '<li class="row-split"><span class="truncate">' + esc((String(d.meuble || '').trim() ? d.meuble + ' · ' : '') + (d.nom || __('Pièce'))) + '</span>'
                + '<span class="cal-debit-prog"><strong>× ' + pieces[id] + '</strong> <small>' + esc(__('%s / %s', apres, d.quantite)) + '</small></span></li>';
        });
        var titreDebit = portee ? __('Panneau %s sur %s', numPortee, v.stats.nbPanneaux) : (V.nom || __('Tout le calepinage'));
        var dlg = document.createElement('dialog');
        dlg.className = 'popover cal-popover';
        dlg.innerHTML = sheetPopoverHtml(__('Débit réalisé'), titreDebit, nPieces(nPieces_),
            '<p class="form-lead text-muted">' + __('Enregistre ce qui vient d\'être découpé : les pièces placées passent en « débitées », les panneaux utilisés sortent du stock et les chutes que vous gardez y entrent. Vous pourrez annuler depuis l\'onglet Suivi des découpes.') + '</p>'
            + '<div class="form-panels">'
            + '<section class="form-panel"><div class="form-label">' + __('Pièces débitées') + '</div><ul class="stack stack-sm">' + lignesPieces.join('') + '</ul></section>'
            + '<section class="form-panel"><div class="form-label">' + __('Panneaux utilisés') + '</div><ul class="stack stack-sm">' + lignesPanneaux.join('') + '</ul>'
            + (horsStock > 0 ? '<p class="form-delay is-soon">' + ICON['alert-triangle'] + ' ' + esc(_n('%d panneau dépasse le stock enregistré : sa quantité sera ajoutée au stock (à mettre à jour dans Pièces & coûts s\'il en est lié).', '%d panneaux dépassent le stock enregistré : leur quantité sera ajoutée au stock (à mettre à jour dans Pièces & coûts s\'ils en sont liés).', horsStock)) + '</p>' : '') + '</section>'
            + (chutes.length ? '<section class="form-panel"><div class="form-label">' + __('Chutes à garder en stock') + '</div><div class="stack stack-sm">' + chutes.map(function (x, i) {
                return '<label class="form-toggle"><span class="form-toggle-icon">' + ICON.copy + '</span>'
                    + '<span class="form-toggle-text">' + esc(__('Chute %s', fmtDims(x.c.w, x.c.h))) + ' <small class="text-muted">' + esc(__('panneau %s', x.n)) + (x.deja ? ' · ' + esc(__('déjà ajoutée')) : '') + '</small></span>'
                    + '<span class="toggle-switch"><input type="checkbox" data-chute="' + i + '"' + (x.deja ? ' disabled' : ' checked') + '><span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span></label>';
            }).join('') + '</div></section>' : '')
            + '</div>',
            '<button type="button" class="btn" data-cancel>' + __('Annuler') + '</button><button type="button" class="btn btn-primary" data-ok>' + ICON.check + ' ' + __('Valider le débit') + '</button>');
        document.body.appendChild(dlg);
        popoverInit(dlg);
        dlg.addEventListener('close', function () { dlg.remove(); });
        dlg.querySelector('[data-cancel]').addEventListener('click', function () { dlg.close(); });
        dlg.querySelector('[data-ok]').addEventListener('click', function () {
            var ok = dlg.querySelector('[data-ok]');
            ok.disabled = true;
            var gardees = chutes.filter(function (x, i) { var cb = dlg.querySelector('[data-chute="' + i + '"]'); return cb && cb.checked && !x.deja; });
            var charge = {
                calepinage: V.nom || '', cid: V.cid || null, uids: uids, feuilles: feuilles,
                pieces: Object.keys(pieces).map(function (id) { return { id: +id, qte: pieces[id] }; }),
                panneaux: Object.keys(panneaux).map(function (id) { return { id: +id, qte: panneaux[id] }; }),
                chutes: gardees.map(function (x) {
                    return { nom: __('Chute %s × %s', rd(x.c.w), rd(x.c.h)), materiau: x.g.materiau || x.s.def.materiau || '', epaisseur_mm: x.s.def.epaisseur_mm || x.g.epaisseur_mm || null, longueur_mm: x.c.w, largeur_mm: x.c.h };
                })
            };
            post('/menuiserie/debits', { donnees: JSON.stringify(charge) }).then(function (res) {
                if (!res || !res.ok) throw new Error('refus');
                gardees.forEach(function (x) { V.chutesAjoutees[cleChute(x.gi, x.si, x.c)] = true; });
                uids.forEach(function (u) { V.faits[u] = true; });
                feuilles.forEach(function (k) { V.sheetsFaits[k] = true; });
                S.debits.unshift(res.debit);
                apresSuivi(res, true);
                dlg.close();
                window.showToast('success', __('Débit enregistré : %s, %s.', nPieces(res.debit.pieces), _n('%d chute au stock', '%d chutes au stock', res.debit.chutes)), { url: BASE + '/menuiserie?onglet=suivi', label: __('Voir le suivi') });
            }).catch(function () { ok.disabled = false; toast('error', __('L\'enregistrement du débit a échoué.')); });
        });
        dlg.showModal();
    }

    /** Marque une pièce de la disposition comme débitée (sans toucher au panneau ni aux autres pièces) : enregistré tout de suite, annulable dans l'onglet Suivi. */
    function marquerPieceFaite(uid) {
        var f = findPiece(uid), d = f && !f.tray ? decoupeDe(f.p) : null;
        if (!d) return;
        if (V.faits[uid]) return;
        var inp0 = cleanInputs();
        if (V.empreinte !== Core.empreinte(inp0.panneaux, inp0.decoupes)) { toast('error', __('Ce calepinage n\'est plus à jour : recalculez-le avant de valider un débit.')); return; }
        if (d.id == null) { toast('error', __('Les tableaux ne sont pas encore enregistrés : patientez un instant puis réessayez.')); flushAll(); return; }
        post('/menuiserie/debits', { donnees: JSON.stringify({ calepinage: V.nom || '', cid: V.cid || null, uids: [uid], feuilles: [], pieces: [{ id: d.id, qte: 1 }], panneaux: [], chutes: [] }) }).then(function (res) {
            if (!res || !res.ok) throw new Error('refus');
            V.faits[uid] = true;
            S.debits.unshift(res.debit);
            apresSuivi(res, true);
            window.showToast('success', __('Pièce « %s » marquée comme débitée.', (codePiece(f.p) ? codePiece(f.p) + ' · ' : '') + (f.p.nom || __('Pièce'))), { url: BASE + '/menuiserie?onglet=suivi', label: __('Voir le suivi') });
        }).catch(function () { toast('error', __('L\'enregistrement du débit a échoué.')); });
    }

    function annulerDebit(id) {
        if (!window.confirm(__('Annuler ce débit ? Les pièces redeviennent à débiter, les panneaux reviennent au stock et les chutes créées sont retirées.'))) return;
        post('/menuiserie/debits/' + id + '/annuler', {}).then(function (res) {
            if (!res || !res.ok) throw new Error('refus');
            S.debits = S.debits.map(function (d) { return d.id === res.debit.id ? res.debit : d; });
            var det = res.debit.detail || {};
            if (det.cid == null || det.cid === V.cid) { (det.uids || []).forEach(function (u) { delete V.faits[u]; }); (det.feuilles || []).forEach(function (k) { delete V.sheetsFaits[k]; }); }
            apresSuivi(res);
            toast('success', __('Débit annulé.') + (res.chutes_gardees ? ' ' + _n('%d chute a déjà servi : elle reste au stock.', '%d chutes ont déjà servi : elles restent au stock.', res.chutes_gardees) : ''));
        }).catch(function () { toast('error', __('L\'annulation a échoué.')); });
    }

    function barreHtml(pct, libelle) {
        return '<div class="bar" role="img" aria-label="' + esc(libelle) + '"><div class="bar-fill" data-pct="' + pct + '"></div></div>';
    }

    /**
     * Onglet Suivi des découpes, en trois petites cartes (pièces débitées, panneaux et chutes, avancement par meuble), puis le journal des débits validés (chacun peut être annulé).
     */
    function renderSuivi() {
        if (!paneSuivi) return;
        var tot = 0, faites = 0, achetes = 0, conso = 0, chutes = 0, meubles = {}, ordre = [];
        S.decoupes.forEach(function (r) {
            if (decoupeVide(r)) return;
            var f = Math.min(r.quantite_faite || 0, r.quantite), m = String(r.meuble || '').trim() || __('Sans meuble');
            tot += r.quantite; faites += f;
            if (!meubles[m]) { meubles[m] = { tot: 0, faites: 0 }; ordre.push(m); }
            meubles[m].tot += r.quantite; meubles[m].faites += f;
        });
        S.panneaux.forEach(function (r) {
            if (panneauVide(r)) return;
            if (r.est_chute) chutes += dispoPanneau(r);
            else { achetes += r.quantite; conso += Math.min(r.consomme || 0, r.quantite); }
        });
        var reste = tot - faites, pct = tot > 0 ? Math.round(faites / tot * 100) : 0, pctPan = achetes > 0 ? Math.round(conso / achetes * 100) : 0;
        var h = '<div class="page-top">'
            + '<section class="card card-cell span-4"><div class="card-head"><h3>' + __('Pièces débitées') + '</h3></div>'
            + '<div class="stack stack-sm"><div class="row-split"><span class="stat stat-lg">' + esc(fmt(faites, 0) + ' / ' + fmt(tot, 0)) + '</span><span class="chip chip-count">' + esc(pc(pct)) + '</span></div>'
            + barreHtml(pct, __('Pièces débitées') + ' : ' + pc(pct))
            + '<p class="text-muted">' + ICON.scissors + ' ' + esc(_n('%d pièce à débiter', '%d pièces à débiter', reste)) + '</p></div></section>'
            + '<section class="card card-cell span-4"><div class="card-head"><h3>' + __('Panneaux') + '</h3></div>'
            + '<div class="stack stack-sm"><div class="row-split"><span class="stat stat-lg">' + esc(fmt(conso, 0) + ' / ' + fmt(achetes, 0)) + '</span><span class="chip chip-count">' + esc(pc(pctPan)) + '</span></div>'
            + barreHtml(pctPan, __('Panneaux consommés'))
            + '<p class="text-muted">' + esc(_n('%d panneau consommé', '%d panneaux consommés', conso)) + ' · ' + esc(_n('%d chute en stock', '%d chutes en stock', chutes)) + '</p></div></section>'
            + '<section class="card card-cell span-4"><div class="card-head"><h3>' + __('Avancement par meuble') + '</h3></div>'
            + (ordre.length ? '<ul class="stack stack-sm">' + ordre.map(function (m) {
                var x = meubles[m], p = x.tot > 0 ? Math.round(x.faites / x.tot * 100) : 0;
                return '<li class="stack stack-sm"><div class="row-split"><span class="truncate">' + esc(m) + (x.faites >= x.tot ? ' <span class="chip chip-success">' + ICON.check + ' ' + __('débité') + '</span>' : '') + '</span><span><strong>' + fmt(x.faites, 0) + '</strong> <small class="text-muted">/ ' + fmt(x.tot, 0) + '</small></span></div>' + barreHtml(p, m) + '</li>';
            }).join('') + '</ul>' : '<p class="text-muted">' + __('Aucune pièce à débiter pour l\'instant.') + '</p>')
            + '</section></div>';
        h += '<section class="card"><div class="card-head"><h3>' + __('Débits réalisés') + (S.debits.length ? ' <span class="chip chip-count">' + S.debits.length + '</span>' : '') + '</h3></div>';
        if (!S.debits.length) {
            h += '<div class="empty-state"><p>' + __('Aucun débit validé pour l\'instant. Dans l\'onglet Calepinage, « Débit réalisé » enregistre ce que vous venez de découper : pièces faites, panneaux consommés et chutes gardées.') + '</p>'
                + '<a class="btn btn-primary" href="/menuiserie?onglet=calepinage" data-goto="calepinage">' + __('Aller au calepinage') + ' ' + ICON.play + '</a></div>';
        } else {
            h += '<ul class="cal-journal">' + S.debits.map(function (d) {
                var detail = '<ul class="stack stack-sm cal-debit-detail">'
                    + d.detail.pieces.map(function (p) { return '<li class="row-split"><span class="truncate">' + esc((p.meuble ? p.meuble + ' · ' : '') + (p.nom || __('Pièce'))) + '</span><strong>× ' + p.qte + '</strong></li>'; }).join('')
                    + d.detail.panneaux.map(function (p) { return '<li class="row-split"><span class="truncate">' + esc(p.nom) + '</span><strong>× ' + fmt(p.qte, 0) + '</strong></li>'; }).join('')
                    + d.detail.chutes.map(function (c) { return '<li class="row-split"><span class="truncate">' + esc(c.nom || __('Chute')) + '</span><span class="chip">' + __('chute') + '</span></li>'; }).join('') + '</ul>';
                return '<li class="cal-debit' + (d.annule ? ' is-done' : '') + '"><span class="cal-debit-icone">' + (d.annule ? ICON['undo-2'] : ICON['circle-check']) + '</span>'
                    + '<details class="cal-debit-corps"><summary><span class="cal-debit-titre"><strong class="truncate">' + esc(d.nom || __('Débit réalisé')) + '</strong><small class="text-muted">' + esc(d.date) + '</small></span>'
                    + '<span class="cal-debit-chips"><span class="chip">' + esc(nPieces(d.pieces)) + '</span><span class="chip">' + esc(_n('%d panneau', '%d panneaux', d.panneaux)) + '</span>'
                    + (d.chutes ? '<span class="chip">' + esc(_n('%d chute', '%d chutes', d.chutes)) + '</span>' : '') + '</span></summary>' + detail + '</details>'
                    + (d.annule ? '<span class="chip">' + __('annulé') + '</span>' : '<button type="button" class="btn btn-sm" data-debit-annuler="' + d.id + '">' + ICON['undo-2'] + ' ' + __('Annuler') + '</button>') + '</li>';
            }).join('') + '</ul>';
        }
        h += '</section>';
        paneSuivi.innerHTML = h;
        Array.prototype.forEach.call(paneSuivi.querySelectorAll('[data-pct]'), function (el) {
            var p = el.getAttribute('data-pct');
            if (el.tagName.toLowerCase() === 'svg') el.style.setProperty('--pct', p); else el.style.width = p + '%';
        });
    }    if (paneSuivi) paneSuivi.addEventListener('click', function (e) {
        var b = e.target.closest('[data-debit-annuler]');
        if (b) annulerDebit(+b.getAttribute('data-debit-annuler'));
    });
    // ------------------------------------------------------------------------------------------
    // Onglets
    // ------------------------------------------------------------------------------------------

    function selectTab(name, push) {
        var etape = null;
        if (name === 'panneaux' || name === 'decoupes') { etape = name; name = 'preparation'; }
        // Les onglets sont recopiés dans l'en-tête sur grand écran (voir layout.php) : on garde les deux jeux synchronisés.
        Array.prototype.forEach.call(document.querySelectorAll('a[data-onglet]'), function (a) {
            a.classList.toggle('active', a.getAttribute('data-onglet') === name);
        });
        Array.prototype.forEach.call(app.querySelectorAll('.cal-pane'), function (p) { show(p, p.getAttribute('data-pane') === name); });
        if (name === 'suivi') renderSuivi();
        if (push) {
            try { window.history.replaceState(null, '', BASE + '/menuiserie?onglet=' + name); } catch (e) { /* sans effet */ }
        }
        if (etape) {
            var cible = app.querySelector('#cal-etape-' + etape);
            if (cible) cible.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
        }
        if (name === 'calepinage' && V.view && V.cid) {
            var inp = cleanInputs();
            var stale = V.empreinte !== Core.empreinte(inp.panneaux, inp.decoupes);
            if (stale !== V.stale) { V.stale = stale; renderResult(); }
        } else if (name === 'calepinage' && V.view && V.empreinte) {
            var inp2 = cleanInputs();
            var stale2 = V.empreinte !== Core.empreinte(inp2.panneaux, inp2.decoupes);
            if (stale2 !== V.stale) { V.stale = stale2; renderResult(); }
        }
    }
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-onglet]');
        if (!a) return;
        e.preventDefault();
        selectTab(a.getAttribute('data-onglet'), true);
    });
    // Aide flottante : le bouton ouvre ou ferme le texte ; un clic ailleurs ou Échap le ferme.
    function fermerAides(sauf) {
        Array.prototype.forEach.call(app.querySelectorAll('.cal-aide-panneau'), function (p) {
            if (p === sauf) return;
            p.hidden = true;
            var b = p.parentNode.querySelector('[data-cal-aide]');
            if (b) b.setAttribute('aria-expanded', 'false');
        });
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-cal-aide]');
        if (!b) { if (!e.target.closest('.cal-aide-panneau')) fermerAides(null); return; }
        var p = b.parentNode.querySelector('.cal-aide-panneau');
        fermerAides(p);
        p.hidden = !p.hidden;
        b.setAttribute('aria-expanded', p.hidden ? 'false' : 'true');
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fermerAides(null); });
    // Sur téléphone, la barre « Comment ça marche ? » s'efface dès qu'on fait défiler la page et revient en haut de l'écran
    // (elle ne reste jamais masquée tant que son texte est ouvert).
    (function () {
        var mobile = window.matchMedia('(max-width: 899px)');
        function majAide() {
            var masque = mobile.matches && (window.scrollY || document.documentElement.scrollTop) > 24;
            Array.prototype.forEach.call(app.querySelectorAll('.cal-flottant-aide'), function (b) {
                var ouverte = !!b.querySelector('.cal-aide-panneau:not([hidden])');
                b.classList.toggle('is-masque', masque && !ouverte);
            });
        }
        window.addEventListener('scroll', majAide, { passive: true });
        window.addEventListener('resize', majAide);
        majAide();
    })();
    app.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-goto]');
        if (!a) return;
        e.preventDefault();
        selectTab(a.getAttribute('data-goto'), true);
    });

    initDecoupes();
    initPanneaux();
    renderSuivi();
    Object.keys(codesCrees).forEach(function (k) { saveKind(k, true); });
    initCalepinage();
    majEtapes();
    selectTab(app.getAttribute('data-onglet') || 'preparation', false);
})();
