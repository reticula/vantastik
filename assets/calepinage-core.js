/*
 * Calepinage (page Menuiserie) : cœur de calcul, fonctions pures sans accès au DOM — utilisable dans
 * la page, dans le Web Worker (calepinage-worker.js) et dans un script de test.
 *
 * Problème : placer des pièces rectangulaires (découpes) dans des panneaux rectangulaires en
 * perdant le moins de matière possible. Toutes les dimensions sont en mm.
 *
 * Repère : chaque panneau a sa longueur (longueur_mm) le long de l'axe x et sa largeur (largeur_mm)
 * le long de y, origine en haut à gauche. Une pièce a sa longueur le long de x tant qu'elle n'est pas
 * pivotée (rot=false). Seule la case « Pivot. » de la pièce décide si elle peut être tournée (le fil du bois suit
 * la longueur du panneau).
 *
 * Trait de scie : on agrandit chaque pièce d'un trait de scie (k) et la zone utile du panneau d'autant
 * ("pièce gonflée") ; les pièces se posent alors bord à bord sans espace à gérer, et l'écart réel
 * entre deux pièces vaut exactement k.
 *
 * Deux modes :
 * - 'guillotine' : rectangles libres découpés par une coupe traversante (scie circulaire sur rail) ;
 *   toute disposition obtenue se débite par coupes de bout en bout.
 * - 'libre' : MaxRects, rectangles libres qui se chevauchent (CNC, scie sauteuse) ; meilleur taux de
 *   remplissage, mais pas forcément débitable à la scie circulaire.
 *
 * Recherche : combinaisons déterministes (tri des pièces × critère de placement × règle de coupe),
 * puis tirages aléatoires pendant le temps imparti ; on garde la meilleure disposition par groupe
 * matériau/épaisseur.
 */
(function (root) {
    'use strict';

    var EPS = 1e-6;

    // ---------------------------------------------------------------------------------------------
    // Texte : normalisation et lecture de dimensions
    // ---------------------------------------------------------------------------------------------

    function norm(s) {
        return String(s == null ? '' : s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    function round1(v) { return Math.round(v * 10) / 10; }

    function groupKey(materiau, epaisseur) {
        var e = Number(epaisseur) > 0 ? round1(Number(epaisseur)) : '';
        return norm(materiau) + '|' + e;
    }

    var DIM_RE = /(\d+(?:\.\d+)?)\s*(mm|cm|m|in(?:ch(?:es)?)?(?![a-z])|ft(?![a-z]))?\s*[x×*]\s*(\d+(?:\.\d+)?)\s*(mm|cm|m|in(?:ch(?:es)?)?(?![a-z])|ft(?![a-z]))?(?:\s*[x×*]\s*(\d+(?:\.\d+)?))?\s*(mm|cm|m|in(?:ch(?:es)?)?(?![a-z])|ft(?![a-z]))?/i;
    var UNIT_MM = { mm: 1, cm: 10, m: 1000, 'in': 25.4, inch: 25.4, inches: 25.4, ft: 304.8 };

    /**
     * Lit longueur, largeur et épaisseur dans un texte libre (nom de pièce, notes) :
     * « 2500x1250 », « 250 × 125 cm », « 2,5 x 1,25 m », « 2500 x 1250 x 18 », « 18 mm »…
     * Sans unité : ≥ 1000 → mm, 100 à 999 → cm, 10 à 99 → cm, < 10 → m (affichage en pouces, `imperial` : 10 à 999 → pouces,
     * < 10 avec décimale → pieds). Renvoie des null pour ce qui n'est pas trouvé, et `reste` : le texte privé des dimensions lues.
     */
    function parseDimensions(text, imperial) {
        var s = String(text == null ? '' : text).replace(/,/g, '.');
        var out = { longueur_mm: null, largeur_mm: null, epaisseur_mm: null, reste: s };
        var m = DIM_RE.exec(s);
        if (m) {
            var a = parseFloat(m[1]), b = parseFloat(m[3]);
            var c = m[5] != null ? parseFloat(m[5]) : null;
            var unit = (m[6] || m[4] || m[2] || '').toLowerCase();
            var mult = unit ? UNIT_MM[unit] : null;
            if (mult === null) {
                var mx = Math.max(a, b);
                mult = mx >= 1000 ? 1 : (mx < 10 ? (imperial ? 304.8 : 1000) : (imperial ? 25.4 : 10));
                // « 2x4 » (sans unité, sans décimale) n'est pas une cote en mètres : seulement « 2,5 x 1,25 ».
                if (mx < 10 && !/\./.test(m[1] + m[3])) mult = 0;
            }
            var longueur = Math.max(a, b) * mult, largeur = Math.min(a, b) * mult;
            if (longueur >= 100 && largeur >= 10) {
                out.longueur_mm = round1(longueur);
                out.largeur_mm = round1(largeur);
                if (c !== null) {
                    var ep = unit ? c * UNIT_MM[unit] : c;
                    if (ep > 0 && ep <= 100) out.epaisseur_mm = round1(ep);
                }
                out.reste = (s.slice(0, m.index) + ' ' + s.slice(m.index + m[0].length)).replace(/\s+/g, ' ').trim();
            }
        }
        if (out.epaisseur_mm === null) {
            var e = /(?:[ée]p(?:aisseur|\.)?|thick(?:ness)?|thk)\s*[:.]?\s*(\d+(?:\.\d+)?)\s*(mm|cm|in(?:ch(?:es)?)?(?![a-z]))?/i.exec(out.reste)
                || /(\d+(?:\.\d+)?)\s*(mm|in(?:ch(?:es)?)?(?![a-z]))\b/i.exec(out.reste);
            if (e) {
                var v = parseFloat(e[1]);
                if (e[2]) v *= UNIT_MM[e[2].toLowerCase()];
                if (v > 0 && v <= 100) {
                    out.epaisseur_mm = round1(v);
                    out.reste = (out.reste.slice(0, e.index) + ' ' + out.reste.slice(e.index + e[0].length)).replace(/\s+/g, ' ').trim();
                }
            }
        }
        return out;
    }

    var PANNEAU_RE = /panneau|contreplaqu|\bcp\b|multipli|\bosb\b|\bmdf\b|agglom|m[ée]lamin|stratifi|bouleau|peuplier|okoum|latt[ée]|m[ée]dium|plaque de bois|planche|plywood|chipboard|particle ?board|blockboard|melamine|birch|poplar|okoume|hardboard|wood (?:panel|sheet)|sheet of wood/i;

    /** Vrai si une pièce de « Pièces & coûts » ressemble à un panneau de bois (pas un panneau solaire). */
    function ressemblePanneau(nom, categorie) {
        var t = String(nom || '');
        if (/solaire|photovolta|isolant|isolation|laine|solar|insulat|wool/i.test(t)) return false;
        return PANNEAU_RE.test(t);
    }

    /** Matériau déduit d'un nom de pièce : « Panneaux contreplaqué bouleau 18 mm 2500x1250 » → « Contreplaqué bouleau ». */
    function materiauDepuisNom(nom) {
        var p = parseDimensions(nom);
        var t = p.reste.replace(/^(?:\d+\s*)?(?:panneaux?\s+(?:de\s+|en\s+)?|plaques?\s+(?:de\s+)?|(?:wood\s+)?(?:panels?|sheets?)\s+(?:of\s+)?)/i, '')
            .replace(/[()\[\],;:–-]+/g, ' ').replace(/\s+/g, ' ').trim();
        if (!t) t = String(nom || '').trim();
        t = t.slice(0, 60);
        return t.charAt(0).toUpperCase() + t.slice(1);
    }

    // ---------------------------------------------------------------------------------------------
    // Préparation du problème
    // ---------------------------------------------------------------------------------------------

    function num(v) { var f = Number(v); return isFinite(f) ? f : 0; }

    function normalizeParams(p) {
        p = p || {};
        return {
            mode: p.mode === 'libre' ? 'libre' : 'guillotine',
            kerf: Math.max(0, num(p.kerf != null ? p.kerf : 3)),
            rognage: Math.max(0, num(p.rognage)),
            tempsMs: Math.max(0, num(p.tempsMs != null ? p.tempsMs : 30000)),
            illimite: p.illimite !== false,
            minChute: Math.max(20, num(p.minChute != null ? p.minChute : 150)),
            // « Chercher autre chose » : autre tirage, sans arrêt au minimum, et dispositions à écarter (par groupe).
            graine: Math.floor(num(p.graine)) || 12345,
            explorer: !!p.explorer,
            exclure: p.exclure && typeof p.exclure === 'object' ? p.exclure : null
        };
    }

    /** Groupes matériau/épaisseur : panneaux disponibles + pièces à y placer + erreurs de correspondance. */
    function buildProblem(panneaux, decoupes) {
        var groups = {}, order = [], erreurs = [], defs = [];
        (panneaux || []).forEach(function (p, i) {
            if (p.utilise === 0 || p.utilise === false) return;
            var L = num(p.longueur_mm), W = num(p.largeur_mm);
            if (!(L > 0 && W > 0)) return;
            var key = groupKey(p.materiau || p.nom, p.epaisseur_mm);
            if (!groups[key]) {
                groups[key] = { key: key, materiau: p.materiau || p.nom || '', epaisseur_mm: num(p.epaisseur_mm) || null, defs: [], items: [] };
                order.push(key);
            }
            var d = {
                ref: defs.length, id: p.id != null ? p.id : null, nom: p.nom || p.materiau || '',
                materiau: p.materiau || '', epaisseur_mm: num(p.epaisseur_mm) || null,
                longueur_mm: L, largeur_mm: W,
                qty: Math.max(0, Math.round(num(p.quantite))),
                prix_unitaire: p.prix_unitaire != null && p.prix_unitaire !== '' ? num(p.prix_unitaire) : null,
                est_chute: p.est_chute ? 1 : 0,
                piece_id: p.piece_id || null,
                code: p.code || ''
            };
            defs.push(d);
            groups[key].defs.push(d);
        });

        var uid = 0;
        (decoupes || []).forEach(function (dc) {
            var L = num(dc.longueur_mm), W = num(dc.largeur_mm), q = Math.max(0, Math.round(num(dc.quantite) || 1));
            if (!(L > 0 && W > 0) || q < 1) return;
            var key = groupKey(dc.materiau, dc.epaisseur_mm);
            var g = groups[key];
            if (!g) {
                // Découpe sans matériau et/ou sans épaisseur : rattachée au seul groupe compatible, s'il est unique.
                var cands = order.filter(function (k) {
                    var gg = groups[k];
                    var okMat = !norm(dc.materiau) || norm(gg.materiau) === norm(dc.materiau);
                    var okEp = !(num(dc.epaisseur_mm) > 0) || Math.abs((gg.epaisseur_mm || 0) - num(dc.epaisseur_mm)) < 0.05;
                    return okMat && okEp;
                });
                if (cands.length === 1) g = groups[cands[0]];
            }
            if (!g) {
                erreurs.push({ type: 'sans_panneau', nom: dc.nom || 'Découpe', materiau: dc.materiau || '', epaisseur_mm: num(dc.epaisseur_mm) || null, quantite: q });
                return;
            }
            for (var i = 0; i < q; i++) {
                g.items.push({ uid: ++uid, did: dc.id != null ? dc.id : null, nom: dc.nom || '', meuble: dc.meuble || '',
                    w: L, h: W, rot: !(dc.rotation_autorisee === 0 || dc.rotation_autorisee === false) });
            }
        });

        return { groups: order.map(function (k) { return groups[k]; }), erreurs: erreurs };
    }

    // ---------------------------------------------------------------------------------------------
    // Placement d'un groupe
    // ---------------------------------------------------------------------------------------------

    function mulberry32(a) {
        return function () {
            a |= 0; a = a + 0x6D2B79F5 | 0;
            var t = Math.imul(a ^ a >>> 15, 1 | a);
            t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t;
            return ((t ^ t >>> 14) >>> 0) / 4294967296;
        };
    }

    var SORTS = [
        function (it) { return it.w * it.h; },
        function (it) { return Math.max(it.w, it.h); },
        function (it) { return Math.min(it.w, it.h); },
        function (it) { return it.w + it.h; },
        function (it) { return it.w; },
        function (it) { return it.h; }
    ];

    function orientations(item, def) {
        var o = [{ w: item.w, h: item.h, rot: false }];
        if (item.rot && Math.abs(item.w - item.h) > EPS) o.push({ w: item.h, h: item.w, rot: true });
        return o;
    }

    function fitsDef(item, def, P) {
        var uw = def.longueur_mm - 2 * P.rognage, uh = def.largeur_mm - 2 * P.rognage;
        return orientations(item, def).some(function (o) { return o.w <= uw + EPS && o.h <= uh + EPS; });
    }

    function newSheet(def, extra, P) {
        var uw = def.longueur_mm - 2 * P.rognage + P.kerf, uh = def.largeur_mm - 2 * P.rognage + P.kerf;
        return { def: def, extra: extra, mode: P.mode, placements: [], free: [{ x: 0, y: 0, w: uw, h: uh }] };
    }

    function splitGuillotine(f, iw, ih, rule, out) {
        var wr = f.w - iw, hr = f.h - ih, horiz;
        switch (rule) {
            case 0: horiz = wr <= hr; break;
            case 1: horiz = wr > hr; break;
            case 2:
            case 5: {
                var h1 = Math.max(f.w * hr, wr * ih), v1 = Math.max(wr * f.h, iw * hr);
                horiz = rule === 2 ? h1 >= v1 : h1 < v1;
                break;
            }
            case 3: horiz = true; break;
            default: horiz = false;
        }
        if (horiz) {
            out.push({ x: f.x, y: f.y + ih, w: f.w, h: hr }, { x: f.x + iw, y: f.y, w: wr, h: ih });
        } else {
            out.push({ x: f.x + iw, y: f.y, w: wr, h: f.h }, { x: f.x, y: f.y + ih, w: iw, h: hr });
        }
    }

    function intersects(a, b) {
        return a.x < b.x + b.w - EPS && b.x < a.x + a.w - EPS && a.y < b.y + b.h - EPS && b.y < a.y + a.h - EPS;
    }

    function contains(a, b) {
        return b.x >= a.x - EPS && b.y >= a.y - EPS && b.x + b.w <= a.x + a.w + EPS && b.y + b.h <= a.y + a.h + EPS;
    }

    /** Retire le rectangle `r` des rectangles libres chevauchants (MaxRects) et élague les rectangles contenus. */
    function carveMaxRects(free, r, minSide) {
        var next = [];
        for (var i = 0; i < free.length; i++) {
            var f = free[i];
            if (!intersects(f, r)) { next.push(f); continue; }
            if (r.x > f.x + EPS) next.push({ x: f.x, y: f.y, w: r.x - f.x, h: f.h });
            if (r.x + r.w < f.x + f.w - EPS) next.push({ x: r.x + r.w, y: f.y, w: f.x + f.w - (r.x + r.w), h: f.h });
            if (r.y > f.y + EPS) next.push({ x: f.x, y: f.y, w: f.w, h: r.y - f.y });
            if (r.y + r.h < f.y + f.h - EPS) next.push({ x: f.x, y: r.y + r.h, w: f.w, h: f.y + f.h - (r.y + r.h) });
        }
        next = next.filter(function (f) { return f.w > minSide + EPS && f.h > minSide + EPS; });
        var keep = [];
        for (var a = 0; a < next.length; a++) {
            var dominated = false;
            for (var b = 0; b < next.length && !dominated; b++) {
                if (a !== b && contains(next[b], next[a]) && (!contains(next[a], next[b]) || b < a)) dominated = true;
            }
            if (!dominated) keep.push(next[a]);
        }
        return keep;
    }

    /** Meilleur emplacement de l'item dans la feuille : {fi, o, s1, s2} ou null. */
    function bestSpot(sheet, item, cfg, P) {
        var k = P.kerf, best = null, ors = orientations(item, sheet.def);
        for (var fi = 0; fi < sheet.free.length; fi++) {
            var f = sheet.free[fi];
            for (var oi = 0; oi < ors.length; oi++) {
                var o = ors[oi], iw = o.w + k, ih = o.h + k;
                if (iw > f.w + EPS || ih > f.h + EPS) continue;
                var dw = f.w - iw, dh = f.h - ih, s1, s2;
                if (cfg.fit === 0) { s1 = Math.min(dw, dh); s2 = Math.max(dw, dh); }
                else if (cfg.fit === 1) { s1 = Math.max(dw, dh); s2 = Math.min(dw, dh); }
                else if (sheet.mode === 'libre') { s1 = f.y + ih; s2 = f.x; }
                else { s1 = f.w * f.h - iw * ih; s2 = Math.min(dw, dh); }
                if (!best || s1 < best.s1 - EPS || (Math.abs(s1 - best.s1) <= EPS && s2 < best.s2 - EPS)) {
                    best = { fi: fi, o: o, s1: s1, s2: s2 };
                }
            }
        }
        return best;
    }

    function commit(sheet, item, spot, cfg, P) {
        var k = P.kerf, f = sheet.free[spot.fi], o = spot.o, iw = o.w + k, ih = o.h + k;
        sheet.placements.push({ uid: item.uid, did: item.did, nom: item.nom, meuble: item.meuble,
            x: round1(P.rognage + f.x), y: round1(P.rognage + f.y), w: o.w, h: o.h, rot: o.rot, pivot: !!item.rot });
        if (sheet.mode === 'libre') {
            sheet.free = carveMaxRects(sheet.free, { x: f.x, y: f.y, w: iw, h: ih }, k);
        } else {
            var parts = [];
            splitGuillotine(f, iw, ih, cfg.split, parts);
            sheet.free.splice(spot.fi, 1);
            parts.forEach(function (r) { if (r.w > k + EPS && r.h > k + EPS) sheet.free.push(r); });
        }
    }

    function packGroup(group, items, cfg, P, seed) {
        var stock = group.defs.slice().sort(function (a, b) {
            return (b.est_chute - a.est_chute) || (a.longueur_mm * a.largeur_mm - b.longueur_mm * b.largeur_mm);
        }).map(function (d) { return { def: d, left: d.qty }; });
        var template = group.defs.slice().sort(function (a, b) {
            return (a.est_chute - b.est_chute) || (b.longueur_mm * b.largeur_mm - a.longueur_mm * a.largeur_mm);
        })[0];
        var sheets = [], unplaced = [];

        // Panneaux de départ avec leurs pièces verrouillées (réoptimisation) : leur zone libre est celle du
        // panneau moins ces pièces, donc des rectangles qui se chevauchent — d'où le mode libre.
        (seed || []).forEach(function (sd) {
            var sh = newSheet(sd.def, sd.extra, P);
            if (sd.locked.length) {
                sh.mode = 'libre';
                sd.locked.forEach(function (pl) {
                    sh.placements.push(Object.assign({}, pl));
                    sh.free = carveMaxRects(sh.free, { x: pl.x - P.rognage, y: pl.y - P.rognage, w: pl.w + P.kerf, h: pl.h + P.kerf }, P.kerf);
                });
            }
            sheets.push(sh);
            if (!sd.extra) {
                for (var i = 0; i < stock.length; i++) {
                    if (stock[i].def.ref === sd.def.ref) { if (stock[i].left > 0) stock[i].left--; break; }
                }
            }
        });

        // Les chutes sont ouvertes d'avance pour que les petites pièces s'y logent d'abord ; celles qui
        // restent vides sont retirées à la fin (elles ne comptent pas comme panneaux utilisés).
        stock.forEach(function (st) {
            if (!st.def.est_chute) return;
            while (st.left > 0) { st.left--; sheets.push(newSheet(st.def, false, P)); }
        });

        for (var n = 0; n < items.length; n++) {
            var it = items[n], best = null, bestSheet = null, bestC = null, bestCSheet = null;
            for (var si = 0; si < sheets.length; si++) {
                var spot = bestSpot(sheets[si], it, cfg, P);
                if (!spot) continue;
                if (sheets[si].def.est_chute) {
                    if (!bestC || spot.s1 < bestC.s1 - EPS || (Math.abs(spot.s1 - bestC.s1) <= EPS && spot.s2 < bestC.s2 - EPS)) { bestC = spot; bestCSheet = sheets[si]; }
                } else if (!best || spot.s1 < best.s1 - EPS || (Math.abs(spot.s1 - best.s1) <= EPS && spot.s2 < best.s2 - EPS)) {
                    best = spot; bestSheet = sheets[si];
                }
            }
            // Deux politiques, essayées toutes les deux par la recherche (la meilleure disposition l'emporte) :
            //  - chutes d'abord (cfg.chutes = 0) : si la pièce tient dans une chute, on l'y place plutôt que dans un panneau ;
            //  - panneaux d'abord (cfg.chutes = 1) : une chute ne sert que si aucun panneau déjà ouvert n'a de place, ce qui évite de sortir
            //    une chute pour une toute petite pièce quand les panneaux ont largement la place.
            if (bestC && (cfg.chutes !== 1 || !best)) { best = bestC; bestSheet = bestCSheet; }
            if (!best) {
                var fresh = null;
                for (var di = 0; di < stock.length && !fresh; di++) {
                    if (stock[di].left > 0 && fitsDef(it, stock[di].def, P)) {
                        stock[di].left--;
                        fresh = newSheet(stock[di].def, false, P);
                    }
                }
                if (!fresh && P.illimite && template && fitsDef(it, template, P)) fresh = newSheet(template, true, P);
                if (fresh) {
                    sheets.push(fresh);
                    best = bestSpot(fresh, it, cfg, P);
                    bestSheet = fresh;
                }
            }
            if (best) commit(bestSheet, it, best, cfg, P);
            else unplaced.push({ uid: it.uid, did: it.did, nom: it.nom, meuble: it.meuble, w: it.w, h: it.h, pivot: !!it.rot,
                raison: group.defs.some(function (d) { return fitsDef(it, d, P); }) ? 'stock_insuffisant' : 'trop_grand' });
        }
        sheets = sheets.filter(function (sh) { return sh.placements.length > 0; });
        return { sheets: sheets, unplaced: unplaced };
    }

    function sheetArea(s) { return s.def.longueur_mm * s.def.largeur_mm; }

    function evaluate(res, refPrice, P) {
        var un = 0, cost = 0;
        res.unplaced.forEach(function (u) { un += u.w * u.h; });
        res.sheets.forEach(function (s) {
            var a = sheetArea(s) / 1e6;
            cost += s.def.est_chute ? 0 : (s.def.prix_unitaire > 0 ? s.def.prix_unitaire : a * refPrice);   // une chute est déjà là : rien à acheter
        });
        return { un: un, cost: cost, n: res.sheets.length, res: res, P: P, consol: null };
    }

    /**
     * Regroupement des chutes (plus il est élevé, mieux c'est) : somme des carrés des surfaces des chutes
     * réutilisables, en m². À surface perdue égale, une grande chute d'un seul tenant vaut mieux que
     * plusieurs petits morceaux dispersés. Calculé seulement quand deux dispositions sont à égalité sur
     * tout le reste, car il demande de reconstituer les chutes de chaque panneau.
     */
    function consolidation(ev) {
        if (ev.consol === null) {
            var t = 0;
            ev.res.sheets.forEach(function (s) {
                computeOffcuts(s, ev.P).forEach(function (c) { var a = c.w * c.h / 1e6; t += a * a; });
            });
            ev.consol = t;
        }
        return ev.consol;
    }

    function better(a, b) {
        if (!b) return true;
        if (Math.abs(a.un - b.un) > EPS) return a.un < b.un;
        if (Math.abs(a.cost - b.cost) > 1e-9) return a.cost < b.cost;
        if (a.n !== b.n) return a.n < b.n;
        return consolidation(a) > consolidation(b) + 1e-9;
    }

    function sortedItems(items, sortIdx, rng, noise) {
        var f = SORTS[sortIdx];
        var keyed = items.map(function (it) {
            return { it: it, k: f(it) * (noise ? 1 + (rng() - 0.5) * noise : 1) };
        });
        keyed.sort(function (a, b) { return (b.k - a.k) || (a.it.uid - b.it.uid); });
        return keyed.map(function (x) { return x.it; });
    }

    // ---------------------------------------------------------------------------------------------
    // Chutes, réalisabilité à la scie, statistiques
    // ---------------------------------------------------------------------------------------------

    /** Chutes réutilisables d'une feuille : plus grands rectangles libres disjoints d'au moins minChute de chaque côté. */
    function computeOffcuts(sheet, P) {
        var k = P.kerf, m = P.rognage;
        var free = [{ x: 0, y: 0, w: sheet.def.longueur_mm - 2 * m + k, h: sheet.def.largeur_mm - 2 * m + k }];
        sheet.placements.forEach(function (p) {
            free = carveMaxRects(free, { x: p.x - m, y: p.y - m, w: p.w + k, h: p.h + k }, k);
        });
        // Découpage en chutes disjointes : on retient la plus grande, on la retire de la zone libre, et on
        // recommence avec ce qui reste (une zone en L donne ainsi deux chutes, pas une seule).
        var out = [];
        for (;;) {
            var best = null;
            free.forEach(function (f) {
                var w = f.w - k, h = f.h - k;
                if (w >= P.minChute - EPS && h >= P.minChute - EPS && (!best || w * h > best.w * best.h)) best = { f: f, x: f.x, y: f.y, w: w, h: h };
            });
            if (!best) break;
            out.push({ x: best.x, y: best.y, w: best.w, h: best.h });
            free = carveMaxRects(free, best.f, k);
        }
        return out.map(function (f) { return { x: round1(m + f.x), y: round1(m + f.y), w: round1(f.w), h: round1(f.h) }; });
    }

    /**
     * Séquence de coupe d'un panneau au mode « scie circulaire » : liste ordonnée de coupes de bout en bout (guillotine).
     * Dans chaque zone, on retire d'abord d'un seul trait le surplus à droite puis en dessous des pièces (coupes de
     * « dégagement »), puis on sépare les groupes de pièces, dans le sens de la plus grande dimension (en long, le long du
     * fil, ou en travers), en évitant de couper une chute réutilisable ; chaque morceau est traité de la même façon.
     * Chaque étape : {n, type:'coupe'|'rognage', dir:'H'|'V', pos (mm depuis le bord haut/gauche de la zone, côté pièce),
     * abs (position absolue sur le panneau), zone:{x0,y0,x1,y1,w,h}, entiere, degagement, a, b (pièces de chaque côté)}.
     * @returns {{ok:boolean, etapes:Array}} ok=false si la disposition n'est pas réalisable par coupes traversantes.
     */
    function sequenceCoupes(sheet, params) {
        var P = normalizeParams(params), k = P.kerf, m = P.rognage, E = 0.6;
        var L = sheet.def.longueur_mm, W = sheet.def.largeur_mm, etapes = [];
        var racine = { x0: m, y0: m, x1: L - m, y1: W - m };
        var pcs = sheet.placements.map(function (p) { return { x: p.x, y: p.y, w: p.w, h: p.h }; });
        if (m > 0) etapes.push({ type: 'rognage', mm: m });

        function memeZone(R) { return Math.abs(R.x0 - racine.x0) < 1 && Math.abs(R.y0 - racine.y0) < 1 && Math.abs(R.x1 - racine.x1) < 1 && Math.abs(R.y1 - racine.y1) < 1; }
        function bord(p, d) { return d === 'V' ? p.x + p.w : p.y + p.h; }
        function debut(p, d) { return d === 'V' ? p.x : p.y; }

        // Coupe qui sépare la liste en deux groupes non vides, ou null.
        function separante(list, d) {
            var cands = list.map(function (p) { return bord(p, d); }).sort(function (a, b) { return a - b; });
            for (var i = 0; i < cands.length; i++) {
                var c = cands[i];
                var g = list.filter(function (p) { return bord(p, d) <= c + E; });
                var r = list.filter(function (p) { return debut(p, d) >= c + k - E; });
                if (g.length && r.length && g.length + r.length === list.length) return { c: c, a: g, b: r };
            }
            return null;
        }

        // Une coupe qui traverserait une chute réutilisable la couperait en deux : à éviter tant qu'une autre coupe est possible.
        var chutes = sheet.chutes || [];
        function traverseChute(d, c, R) {
            return chutes.some(function (ch) {
                if (d === 'V') return ch.x < c - E && ch.x + ch.w > c + k + E && ch.y < R.y1 - E && ch.y + ch.h > R.y0 + E;
                return ch.y < c - E && ch.y + ch.h > c + k + E && ch.x < R.x1 - E && ch.x + ch.w > R.x0 + E;
            });
        }

        /**
         * Ordre de coupe d'une zone : (1) d'abord les coupes de « dégagement » qui retirent d'un seul trait, sur toute la zone,
         * le surplus à droite puis en dessous des pièces (une seule passe au lieu d'une par pièce) ; (2) puis les coupes qui
         * séparent des groupes de pièces, dans le sens de la plus grande dimension de la zone. Les coupes qui ne traversent pas
         * une chute réutilisable passent avant celles qui la couperaient. Chaque morceau est ensuite traité de la même façon.
         */
        function rec(R, list) {
            if (!list.length) return true;
            var dirs = (R.x1 - R.x0) >= (R.y1 - R.y0) ? ['H', 'V'] : ['V', 'H'], trims = [], splits = [];
            ['V', 'H'].forEach(function (d) {
                var c = Math.max.apply(null, list.map(function (p) { return bord(p, d); })), limite = d === 'V' ? R.x1 : R.y1;
                if (c < limite - 1) trims.push({ d: d, c: c, clean: !traverseChute(d, c, R) });
            });
            dirs.forEach(function (d) {
                var s = separante(list, d);
                if (s) splits.push({ d: d, s: s, c: s.c, clean: !traverseChute(d, s.c, R) });
            });
            var pick = null;
            [[trims, true, 'trim'], [splits, true, 'split'], [trims, false, 'trim'], [splits, false, 'split']].some(function (g) {
                var f = g[0].filter(function (x) { return x.clean === g[1]; })[0];
                if (f) { pick = { t: g[2], o: f }; return true; }
                return false;
            });
            if (!pick) return list.length <= 1;   // plusieurs pièces sans coupe qui les sépare : pas réalisable de bout en bout
            var o = pick.o, d = o.d, c = o.c, org = d === 'V' ? R.x0 : R.y0;
            if (pick.t === 'trim') {
                var R2 = d === 'V' ? { x0: R.x0, y0: R.y0, x1: c, y1: R.y1 } : { x0: R.x0, y0: R.y0, x1: R.x1, y1: c };
                etapes.push({ type: 'coupe', dir: d, pos: c - org, abs: c, zone: zoneInfo(R), entiere: memeZone(R), degagement: true, a: list.length, b: 0, k: k });
                return rec(R2, list);
            }
            var s = o.s;
            var A = d === 'V' ? { x0: R.x0, y0: R.y0, x1: s.c, y1: R.y1 } : { x0: R.x0, y0: R.y0, x1: R.x1, y1: s.c };
            var B = d === 'V' ? { x0: s.c + k, y0: R.y0, x1: R.x1, y1: R.y1 } : { x0: R.x0, y0: s.c + k, x1: R.x1, y1: R.y1 };
            etapes.push({ type: 'coupe', dir: d, pos: s.c - org, abs: s.c, zone: zoneInfo(R), entiere: memeZone(R), degagement: false, a: s.a.length, b: s.b.length, k: k });
            return rec(A, s.a) && rec(B, s.b);
        }
        function zoneInfo(R) { return { x0: R.x0, y0: R.y0, x1: R.x1, y1: R.y1, w: R.x1 - R.x0, h: R.y1 - R.y0 }; }

        var ok = rec(racine, pcs);
        etapes.forEach(function (e, i) { e.n = i + 1; });
        return { ok: ok, etapes: etapes };
    }
    /** Vrai si la disposition peut se débiter par coupes traversantes (scie circulaire). */
    function estGuillotine(sheet, P) {
        var k = P.kerf, m = P.rognage;
        var rects = sheet.placements.map(function (p) { return { x: p.x - m, y: p.y - m, w: p.w + k, h: p.h + k }; });
        function rec(list) {
            if (list.length <= 1) return true;
            var dirs = [['x', 'w'], ['y', 'h']];
            for (var d = 0; d < 2; d++) {
                var a = dirs[d][0], l = dirs[d][1], cuts = [];
                list.forEach(function (r) { cuts.push(r[a] + r[l]); });
                cuts.sort(function (p, q) { return p - q; });
                for (var i = 0; i < cuts.length; i++) {
                    var c = cuts[i];
                    var left = list.filter(function (r) { return r[a] + r[l] <= c + EPS; });
                    var right = list.filter(function (r) { return r[a] >= c - EPS; });
                    if (left.length && right.length && left.length + right.length === list.length) {
                        return rec(left) && rec(right);
                    }
                }
            }
            return false;
        }
        return rec(rects);
    }

    function finishSheet(s, P) {
        var used = 0;
        s.placements.forEach(function (p) { used += p.w * p.h; });
        var out = { def: s.def, extra: s.extra, placements: s.placements };
        out.aireUtilisee = used;
        out.aire = sheetArea(s);
        out.chutes = computeOffcuts(s, P);
        out.guillotine = estGuillotine(s, P);
        return out;
    }

    /** Statistiques d'un ensemble de groupes déjà finalisés (voir finishSheet). */
    function computeStats(groupes) {
        var st = { nbPanneaux: 0, nbSupplementaires: 0, aireTotale: 0, aireUtilisee: 0, aireChutes: 0, nonPlacees: 0, guillotine: true, cout: 0, coutPartiel: false, achats: [] };
        var byDef = {};
        groupes.forEach(function (g) {
            st.nonPlacees += g.nonPlacees.length;
            g.panneaux.forEach(function (s) {
                if (!s.placements.length) return; // panneau laissé vide à la main : ne compte pas
                st.nbPanneaux++;
                if (s.extra) st.nbSupplementaires++;
                st.aireTotale += s.aire;
                st.aireUtilisee += s.aireUtilisee;
                s.chutes.forEach(function (c) { st.aireChutes += c.w * c.h; });
                if (!s.guillotine) st.guillotine = false;
                if (s.def.prix_unitaire > 0) st.cout += s.def.prix_unitaire; else st.coutPartiel = true;
                var key = g.key + '#' + s.def.ref;
                if (!byDef[key]) {
                    byDef[key] = { cle: g.key, ref: s.def.ref, id: s.def.id, nom: s.def.nom || s.def.materiau, materiau: s.def.materiau, epaisseur_mm: s.def.epaisseur_mm,
                        longueur_mm: s.def.longueur_mm, largeur_mm: s.def.largeur_mm, piece_id: s.def.piece_id, prix_unitaire: s.def.prix_unitaire,
                        est_chute: s.def.est_chute, utilises: 0, stock: s.def.qty };
                    st.achats.push(byDef[key]);
                }
                byDef[key].utilises++;
            });
        });
        st.achats.forEach(function (a) { a.manque = Math.max(0, a.utilises - a.stock); });
        st.chutePct = st.aireTotale > 0 ? (1 - st.aireUtilisee / st.aireTotale) * 100 : 0;
        st.pertePct = st.aireTotale > 0 ? Math.max(0, (st.aireTotale - st.aireUtilisee - st.aireChutes) / st.aireTotale * 100) : 0;
        return st;
    }

    function groupeFromPack(group, res, P) {
        return {
            key: group.key, materiau: group.materiau, epaisseur_mm: group.epaisseur_mm,
            defs: group.defs,
            panneaux: res.sheets.map(function (s) { return finishSheet(s, P); }),
            nonPlacees: res.unplaced
        };
    }

    // ---------------------------------------------------------------------------------------------
    // Résolution
    // ---------------------------------------------------------------------------------------------

    /** Empreinte des positions des pièces d'un ensemble de panneaux : sert à reconnaître une disposition déjà vue. */
    function signatureSheets(sheets) {
        return sheets.filter(function (s) { return s.placements.length; }).map(function (s) {
            return s.placements.slice().sort(function (a, b) { return a.uid - b.uid; }).map(function (p) { return p.uid + ':' + p.x + ',' + p.y + ',' + p.w + ',' + p.h; }).join(';');
        }).sort().join('|');
    }

    /**
     * Recherche de la meilleure disposition d'un groupe : combinaisons déterministes (toutes évaluées),
     * puis tirages aléatoires jusqu'à épuisement du temps. `seed` : panneaux de départ avec pièces
     * verrouillées. `tick(frac)` est appelé pendant la recherche aléatoire ; il renvoie true pour l'interrompre.
     */
    function searchGroup(group, P, budgetMs, rng, configs, seed, tick) {
        var items = group.items, nFits = 3, nSplits = P.mode === 'libre' ? 1 : 6;
        var refPrice = 0, nPrice = 0;
        group.defs.forEach(function (d) {
            if (d.prix_unitaire > 0) { refPrice += d.prix_unitaire / (d.longueur_mm * d.largeur_mm / 1e6); nPrice++; }
        });
        refPrice = nPrice ? refPrice / nPrice : 1;

        // Minimum théorique de panneaux : surface des pièces / plus grande surface utile d'un panneau du groupe.
        // Inutile de chercher plus longtemps quand on l'atteint avec toutes les pièces placées (pas pour une
        // réoptimisation avec pièces verrouillées).
        var itemsArea = 0, maxUsable = 0;
        items.forEach(function (it) { itemsArea += it.w * it.h; });
        group.defs.forEach(function (d) { maxUsable = Math.max(maxUsable, (d.longueur_mm - 2 * P.rognage) * (d.largeur_mm - 2 * P.rognage)); });
        var lb = maxUsable > 0 ? Math.max(1, Math.ceil(itemsArea / maxUsable - 1e-9)) : 0;
        var canStop = !seed && lb > 0 && !P.explorer;
        var pool = P.explorer && !seed ? [] : null;   // dispositions complètes, pour en choisir une autre de même qualité
        function atMinimum(ev) { return canStop && ev.un === 0 && ev.n <= lb; }
        var essais = 0;

        var avecChutes = group.defs.some(function (d) { return d.est_chute; });
        if (avecChutes) configs = configs.concat(configs.map(function (c) { return Object.assign({}, c, { chutes: 1 }); }));
        var best = null, bestEv = null;
        configs.forEach(function (cfg, ci) {
            var res = packGroup(group, sortedItems(items, cfg.sort), cfg, P, seed);
            var ev = evaluate(res, refPrice, P);
            essais++;
            if (pool && ev.un === 0) pool.push({ res: res, ev: ev });
            if (better(ev, bestEv)) { best = res; bestEv = ev; }
        });
        var t0 = Date.now(), deadline = t0 + budgetMs, lastImprove = t0;
        // Le minimum théorique est une borne souvent inatteignable (elle ignore la géométrie) : on arrête aussi quand la
        // recherche ne progresse plus depuis max(2 s, 3 × le temps mis à trouver le meilleur résultat).
        function stagne() { return !P.explorer && !seed && Date.now() - lastImprove > Math.max(2000, 3 * (lastImprove - t0)); }
        while (Date.now() < deadline && items.length > 1 && !atMinimum(bestEv) && !stagne()) {
            if (tick && tick((Date.now() - t0) / Math.max(1, budgetMs))) break;
            var cfg = { sort: Math.floor(rng() * SORTS.length), fit: Math.floor(rng() * nFits), split: Math.floor(rng() * nSplits) };
            if (avecChutes) cfg.chutes = Math.floor(rng() * 2);
            var res = packGroup(group, sortedItems(items, cfg.sort, rng, 0.15 + rng() * 0.5), cfg, P, seed);
            var ev = evaluate(res, refPrice, P);
            essais++;
            if (pool && ev.un === 0 && pool.length < 400) pool.push({ res: res, ev: ev });
            if (better(ev, bestEv)) { best = res; bestEv = ev; lastImprove = Date.now(); }
        }
        var arret = atMinimum(bestEv) ? 'minimum' : (Date.now() >= deadline || P.explorer || seed || items.length <= 1 ? 'delai' : 'stagnation');
        var autre = false;
        if (pool && bestEv) {
            // Autre disposition de même qualité : même nombre de panneaux, chutes aussi bien regroupées (≥ 60 % du meilleur),
            // et différente de celle à écarter.
            var excl = P.exclure && P.exclure[group.key], bestC = consolidation(bestEv), vus = {}, candidats = [];
            pool.forEach(function (c) {
                if (c.ev.n !== bestEv.n || c.ev.un !== bestEv.un) return;
                var sg = signatureSheets(c.res.sheets);
                if (sg === excl || vus[sg]) return;
                vus[sg] = true;
                if (bestC > 0 && consolidation(c.ev) < bestC * 0.6 - 1e-9) return;
                candidats.push(c);
            });
            if (candidats.length) { best = candidats[Math.floor(rng() * candidats.length)].res; autre = true; }
        }
        return { best: best, essais: essais, minimum: atMinimum(bestEv), arret: arret, autre: autre };
    }

    function allConfigs(P) {
        var nSplits = P.mode === 'libre' ? 1 : 6, configs = [];
        for (var s = 0; s < SORTS.length; s++) for (var f = 0; f < 3; f++) for (var c = 0; c < nSplits; c++) configs.push({ sort: s, fit: f, split: c });
        return configs;
    }

    /**
     * @param {Array} panneaux  lignes du stock (voir MenuiserieController)
     * @param {Array} decoupes  lignes de découpes
     * @param {Object} params   {mode, kerf, rognage, tempsMs, illimite, minChute}
     * @param {Object} hooks    {onProgress(pct), shouldStop()}
     * @returns {{params, groupes, erreurs, stats, recherche}}
     */
    function solve(panneaux, decoupes, params, hooks) {
        var P = normalizeParams(params);
        hooks = hooks || {};
        var pb = buildProblem(panneaux, decoupes);
        var rng = mulberry32(P.graine);
        var libre = P.mode === 'libre';
        var nFits = 3, nSplits = libre ? 1 : 6;
        var configs = [];
        for (var s = 0; s < SORTS.length; s++) for (var f = 0; f < nFits; f++) for (var c = 0; c < nSplits; c++) configs.push({ sort: s, fit: f, split: c });

        var groupBudget = pb.groups.length ? (P.explorer ? Math.min(P.tempsMs, 3000) : P.tempsMs) / pb.groups.length : 0;
        var bestPerGroup = [];
        var done = 0, lastReport = 0, stopped = false, essais = 0, minimum = true, autre = false, arret = 'minimum', tDebut = Date.now();

        function report(frac) {
            var now = Date.now();
            if (hooks.onProgress && (now - lastReport > 120 || frac >= 1)) {
                lastReport = now;
                hooks.onProgress(Math.min(1, frac));
            }
            if (hooks.shouldStop && hooks.shouldStop()) stopped = true;
        }

        pb.groups.forEach(function (group, gi) {
            var found = searchGroup(group, P, groupBudget, rng, configs, null, function (frac) {
                report((gi + frac) / pb.groups.length);
                return stopped;
            });
            bestPerGroup[gi] = found.best;
            essais += found.essais;
            if (!found.minimum) minimum = false;
            if (found.arret === 'delai') arret = 'delai'; else if (found.arret === 'stagnation' && arret === 'minimum') arret = 'stagnation';
            if (found.autre) autre = true;
            done++;
            report(done / pb.groups.length);
        });

        var groupes = pb.groups.map(function (g, gi) { return groupeFromPack(g, bestPerGroup[gi], P); });
        var stats = computeStats(groupes);

        var paramsOut = Object.assign({}, P);
        delete paramsOut.graine; delete paramsOut.explorer; delete paramsOut.exclure;
        return { params: paramsOut, groupes: groupes, erreurs: pb.erreurs, stats: stats, arrete: stopped,
            recherche: { essais: essais, ms: Date.now() - tDebut, minimum: minimum && pb.groups.length > 0, arret: arret, autre: autre, explorer: P.explorer } };
    }

    // ---------------------------------------------------------------------------------------------
    // Édition manuelle
    // ---------------------------------------------------------------------------------------------

    /** Recalcule aire utilisée, chutes et réalisabilité à la scie d'un panneau après modification à la main. */
    function refreshSheet(s, P) {
        P = normalizeParams(P);
        var used = 0;
        s.placements.forEach(function (p) { used += p.w * p.h; });
        s.aireUtilisee = used;
        s.aire = sheetArea(s);
        s.chutes = computeOffcuts(s, P);
        s.guillotine = estGuillotine(s, P);
    }

    /** Vrai si un rectangle réel (x, y, w, h) tient dans la zone utile du panneau sans toucher une autre pièce (trait de scie compris). */
    function placeCheck(sheet, uid, x, y, w, h, P) {
        P = normalizeParams(P);
        var k = P.kerf, m = P.rognage, L = sheet.def.longueur_mm, W = sheet.def.largeur_mm;
        if (x < m - EPS || y < m - EPS || x + w > L - m + EPS || y + h > W - m + EPS) return false;
        var me = { x: x, y: y, w: w + k, h: h + k };
        for (var i = 0; i < sheet.placements.length; i++) {
            var o = sheet.placements[i];
            if (o.uid === uid) continue;
            if (intersects(me, { x: o.x, y: o.y, w: o.w + k, h: o.h + k })) return false;
        }
        return true;
    }

    /** Aimante une position aux bords du panneau et aux pièces voisines (seuil en mm). */
    function snapPosition(sheet, uid, x, y, w, h, P, thresh) {
        P = normalizeParams(P);
        var k = P.kerf, m = P.rognage, L = sheet.def.longueur_mm, W = sheet.def.largeur_mm;
        var xs = [m, L - m - w], ys = [m, W - m - h];
        sheet.placements.forEach(function (o) {
            if (o.uid === uid) return;
            xs.push(o.x + o.w + k, o.x - w - k, o.x, o.x + o.w - w);
            ys.push(o.y + o.h + k, o.y - h - k, o.y, o.y + o.h - h);
        });
        function nearest(v, list) {
            var best = v, d = thresh;
            list.forEach(function (c) { if (Math.abs(c - v) <= d) { d = Math.abs(c - v); best = c; } });
            return best;
        }
        return { x: round1(nearest(x, xs)), y: round1(nearest(y, ys)) };
    }

    /** Panneau vide supplémentaire (format du plus grand panneau entier du groupe), à remplir à la main. */
    function nouveauPanneau(groupe, P) {
        var defs = (groupe.defs && groupe.defs.length ? groupe.defs : groupe.panneaux.map(function (s) { return s.def; })).slice();
        defs.sort(function (a, b) { return ((a.est_chute ? 1 : 0) - (b.est_chute ? 1 : 0)) || (b.longueur_mm * b.largeur_mm - a.longueur_mm * a.largeur_mm); });
        if (!defs.length) return null;
        var s = { def: defs[0], extra: true, placements: [] };
        refreshSheet(s, P);
        return s;
    }

    /**
     * Réoptimise un groupe en gardant en place les pièces verrouillées : les autres pièces (placées ou
     * non) sont replacées au mieux dans les panneaux du groupe.
     */
    function reoptimiser(groupe, params, tempsMs) {
        var P = normalizeParams(params);
        var defs = groupe.defs && groupe.defs.length ? groupe.defs : (function () {
            var seen = {}, out = [];
            groupe.panneaux.forEach(function (s) { if (!seen[s.def.ref]) { seen[s.def.ref] = 1; out.push(s.def); } });
            return out;
        })();
        var items = [], seed = [];
        groupe.panneaux.forEach(function (s) {
            var locked = [];
            s.placements.forEach(function (p) {
                if (p.locked) locked.push(p);
                else items.push({ uid: p.uid, did: p.did, nom: p.nom, meuble: p.meuble, w: p.rot ? p.h : p.w, h: p.rot ? p.w : p.h, rot: p.pivot !== false });
            });
            seed.push({ def: s.def, extra: s.extra, locked: locked });
        });
        groupe.nonPlacees.forEach(function (u) {
            items.push({ uid: u.uid, did: u.did, nom: u.nom, meuble: u.meuble, w: u.rot ? u.h : u.w, h: u.rot ? u.w : u.h, rot: u.pivot !== false });
        });
        var group = { key: groupe.key, materiau: groupe.materiau, epaisseur_mm: groupe.epaisseur_mm, defs: defs, items: items };
        var found = searchGroup(group, P, tempsMs, mulberry32(777), allConfigs(P), seed, null);
        return groupeFromPack(group, found.best, P);
    }

    /** Masse volumique indicative (kg/m³) d'un panneau de bois d'après son nom. */
    function densiteBois(materiau) {
        var t = norm(materiau);
        if (/peuplier|poplar/.test(t)) return 450;
        if (/osb/.test(t)) return 620;
        if (/mdf|medium/.test(t)) return 750;
        if (/agglo|chipboard|particle/.test(t)) return 650;
        if (/melamin|stratifi|laminate/.test(t)) return 680;
        if (/okoum|gaboon/.test(t)) return 430;   // contreplaqué okoumé (marine, allégé) : nettement plus léger que le bouleau
        if (/contreplaqu|multipli|\bcp\b|bouleau|plywood|birch/.test(t)) return 680;
        if (/latte|blockboard/.test(t)) return 520;
        return 650;
    }
    /** Empreinte (non cryptographique) des entrées d'un calcul : sert à repérer un calepinage périmé. */
    function empreinte(panneaux, decoupes) {
        var s = JSON.stringify([
            (panneaux || []).filter(function (p) { return p.utilise !== 0 && p.utilise !== false; }).map(function (p) {
                return [p.materiau || p.nom, p.epaisseur_mm, p.longueur_mm, p.largeur_mm, p.quantite, p.est_chute ? 1 : 0];
            }),
            (decoupes || []).map(function (d) {
                return [d.meuble, d.nom, d.longueur_mm, d.largeur_mm, d.quantite, d.materiau, d.epaisseur_mm, d.rotation_autorisee === 0 || d.rotation_autorisee === false ? 0 : 1];
            })
        ]);
        var h = 5381;
        for (var i = 0; i < s.length; i++) h = ((h << 5) + h + s.charCodeAt(i)) | 0;
        return (h >>> 0).toString(36);
    }

    var api = {
        norm: norm, groupKey: groupKey, parseDimensions: parseDimensions, ressemblePanneau: ressemblePanneau,
        materiauDepuisNom: materiauDepuisNom, buildProblem: buildProblem, normalizeParams: normalizeParams,
        solve: solve, signature: function (groupe) { return signatureSheets(groupe.panneaux); }, computeOffcuts: computeOffcuts, estGuillotine: estGuillotine, computeStats: computeStats,
        sequenceCoupes: sequenceCoupes, empreinte: empreinte, refreshSheet: refreshSheet, placeCheck: placeCheck, snapPosition: snapPosition,
        nouveauPanneau: nouveauPanneau, reoptimiser: reoptimiser, densiteBois: densiteBois
    };
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    root.CalepinageCore = api;
})(typeof self !== 'undefined' ? self : this);
