/*
 * Import de découpes depuis un fichier (page Menuiserie) : CSV / TSV / texte, et classeurs Excel ou
 * LibreOffice (.xlsx, .xls, .ods) via SheetJS, chargé seulement à la demande (assets/libs/).
 *
 * Étapes : loadFile() lit le fichier en tableau de cellules ; guessMapping() devine quelle colonne
 * correspond à quel champ d'après les titres ; buildRows() produit les lignes de découpes, avec les
 * lignes ignorées. L'assistant d'import (calepinage.js) laisse corriger chaque étape.
 */
(function (root) {
    'use strict';

    var scriptEl = document.currentScript;
    var LIB_URL = scriptEl ? scriptEl.src.replace(/calepinage-import\.js.*$/, 'libs/xlsx.mini.min.js') : null;
    var xlsxPromise = null;

    function norm(s) {
        return String(s == null ? '' : s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9 ]+/g, ' ').replace(/\s+/g, ' ').trim();
    }

    // -------------------------------------------------------------------------------------------
    // Lecture
    // -------------------------------------------------------------------------------------------

    function detectDelimiter(text) {
        var lines = text.split(/\r?\n/).filter(function (l) { return l.trim() !== ''; }).slice(0, 8);
        var best = ';', bestScore = -1;
        [';', '\t', ','].forEach(function (d) {
            var counts = lines.map(function (l) { return l.replace(/"[^"]*"/g, '').split(d).length - 1; });
            var min = Math.min.apply(null, counts.concat([1e9]));
            var score = min > 0 ? min * 10 + (counts.every(function (c) { return c === counts[0]; }) ? 5 : 0) : 0;
            if (score > bestScore) { bestScore = score; best = d; }
        });
        return best;
    }

    /** Découpe un texte délimité en tableau de lignes de cellules (guillemets et retours à la ligne inclus). */
    function parseDelimited(text) {
        text = String(text).replace(/^﻿/, '');
        var delim = detectDelimiter(text), rows = [], row = [], cell = '', inQ = false;
        for (var i = 0; i < text.length; i++) {
            var c = text[i];
            if (inQ) {
                if (c === '"') { if (text[i + 1] === '"') { cell += '"'; i++; } else inQ = false; }
                else cell += c;
            } else if (c === '"') inQ = true;
            else if (c === delim) { row.push(cell); cell = ''; }
            else if (c === '\n' || c === '\r') {
                if (c === '\r' && text[i + 1] === '\n') i++;
                row.push(cell); cell = '';
                rows.push(row); row = [];
            } else cell += c;
        }
        if (cell !== '' || row.length) { row.push(cell); rows.push(row); }
        return rows.filter(function (r) { return r.some(function (v) { return String(v).trim() !== ''; }); });
    }

    function loadXlsx() {
        if (root.XLSX) return Promise.resolve(root.XLSX);
        if (!xlsxPromise) {
            xlsxPromise = new Promise(function (resolve, reject) {
                var s = document.createElement('script');
                s.src = LIB_URL;
                s.onload = function () { root.XLSX ? resolve(root.XLSX) : reject(new Error('xlsx')); };
                s.onerror = function () { xlsxPromise = null; reject(new Error('xlsx')); };
                document.head.appendChild(s);
            });
        }
        return xlsxPromise;
    }

    /**
     * Lecture d'un DXF au format texte : rectangles (polylignes fermées à quatre côtés, ou quatre lignes formant un rectangle) ;
     * toute autre polyligne fermée est lue par sa boîte englobante. Les pièces identiques d'un même calque sont regroupées.
     * Renvoie une « feuille » {nom, lignes, unite, avertissement} comme les classeurs, pour le même assistant d'import.
     */
    function parseDxf(text) {
        var lines = String(text).replace(/\r/g, '').split('\n');
        if (/AutoCAD Binary DXF/.test(lines[0] || '')) throw new Error('dxf-binaire');
        var pairs = [], i;
        for (i = 0; i + 1 < lines.length; i += 2) pairs.push([parseInt(lines[i].trim(), 10), lines[i + 1].trim()]);

        var unite = null;
        for (i = 0; i < pairs.length - 1; i++) {
            if (pairs[i][0] === 9 && pairs[i][1] === '$INSUNITS') { unite = { 1: 'in', 4: 'mm', 5: 'cm', 6: 'm' }[parseInt(pairs[i + 1][1], 10)] || null; break; }
        }

        var shapes = [], segs = [], ouvertes = 0, section = '', cur = null, poly = null, E = 0.1;

        function addPoly(layer, pts, closed, bulge) {
            if (pts.length > 1 && Math.abs(pts[0][0] - pts[pts.length - 1][0]) < E && Math.abs(pts[0][1] - pts[pts.length - 1][1]) < E) { pts = pts.slice(0, -1); closed = true; }
            if (pts.length < 3) return;
            if (!closed) { ouvertes++; return; }
            if (pts.length === 4 && !bulge) {
                var v = [0, 1, 2, 3].map(function (k) { var a = pts[k], b = pts[(k + 1) % 4]; return [b[0] - a[0], b[1] - a[1]]; });
                var l1 = Math.hypot(v[0][0], v[0][1]), l2 = Math.hypot(v[1][0], v[1][1]), tol = Math.max(E, 0.002 * Math.max(l1, l2));
                if (Math.abs(v[0][0] + v[2][0]) < tol && Math.abs(v[0][1] + v[2][1]) < tol && Math.abs(v[1][0] + v[3][0]) < tol && Math.abs(v[1][1] + v[3][1]) < tol
                    && Math.abs(v[0][0] * v[1][0] + v[0][1] * v[1][1]) < tol * Math.max(l1, l2)) {
                    shapes.push({ layer: layer, a: l1, b: l2, kind: 'rect' });
                    return;
                }
            }
            var cont = contour(pts);
            if (cont) shapes.push({ layer: layer, a: cont.L, b: cont.W, kind: 'forme', contour: JSON.stringify({ t: 'poly', p: cont.p }) });
            else ouvertes++;
        }

        /** Contour d'une polyligne fermée (arcs approchés par des segments) : {L, W, p} avec p en fractions du rectangle englobant, grand côté en longueur. */
        function contour(pts) {
            var poly = [], n = pts.length, i, k;
            for (i = 0; i < n; i++) {
                var a = pts[i], b = pts[(i + 1) % n], bu = a[2] || 0;
                poly.push([a[0], a[1]]);
                var d = Math.hypot(b[0] - a[0], b[1] - a[1]);
                if (bu && d > 0) {
                    var th = 4 * Math.atan(bu), r = d / (2 * Math.sin(Math.abs(th) / 2)), hh = Math.sqrt(Math.max(0, r * r - d * d / 4));
                    var s = (bu > 0 ? 1 : -1) * (Math.abs(th) > Math.PI ? -1 : 1);
                    var cx = (a[0] + b[0]) / 2 - (b[1] - a[1]) / d * hh * s, cy = (a[1] + b[1]) / 2 + (b[0] - a[0]) / d * hh * s;
                    var a0 = Math.atan2(a[1] - cy, a[0] - cx), m = Math.max(2, Math.ceil(Math.abs(th) / (Math.PI / 12)));
                    for (k = 1; k < m; k++) poly.push([cx + r * Math.cos(a0 + th * k / m), cy + r * Math.sin(a0 + th * k / m)]);
                }
            }
            if (poly.length < 3 || poly.length > 300) return null;
            var xs = poly.map(function (q) { return q[0]; }), ys = poly.map(function (q) { return q[1]; });
            var x0 = Math.min.apply(null, xs), y0 = Math.min.apply(null, ys), w = Math.max.apply(null, xs) - x0, h = Math.max.apply(null, ys) - y0;
            if (!(w > 0 && h > 0)) return null;
            // Repère écran (y vers le bas) ; si le dessin est plus haut que large, rotation de 90° pour avoir la longueur sur x.
            var q2 = poly.map(function (q) { return [q[0] - x0, h - (q[1] - y0)]; });
            var L = w, W = h;
            if (w < h) { q2 = q2.map(function (q) { return [h - q[1], q[0]]; }); L = h; W = w; }
            return { L: L, W: W, p: q2.map(function (q) { return [Math.round(q[0] / L * 10000) / 10000, Math.round(q[1] / W * 10000) / 10000]; }) };
        }

        function closeEntity() {
            if (!cur) return;
            if (cur.type === 'LWPOLYLINE') addPoly(cur.layer, cur.pts, cur.closed, cur.bulge);
            else if (cur.type === 'POLYLINE') poly = cur;
            else if (cur.type === 'VERTEX' && poly) { poly.pts.push([cur.x || 0, cur.y || 0, cur.b || 0]); if (cur.bulge) poly.bulge = true; }
            else if (cur.type === 'SEQEND' && poly) { addPoly(poly.layer, poly.pts, poly.closed, poly.bulge); poly = null; }
            else if (cur.type === 'LINE') segs.push(cur);
            cur = null;
        }

        for (i = 0; i < pairs.length; i++) {
            var code = pairs[i][0], val = pairs[i][1];
            if (code === 0) {
                closeEntity();
                if (val === 'SECTION' || val === 'ENDSEC') section = '';
                else if (section === 'ENTITIES') cur = { type: val, layer: '0', pts: [] };
                continue;
            }
            if (!cur) { if (code === 2 && section === '') section = val; continue; }
            if (code === 8) cur.layer = val;
            else if (cur.type === 'LWPOLYLINE') {
                if (code === 70) cur.closed = (parseInt(val, 10) & 1) === 1;
                else if (code === 10) cur.pts.push([parseFloat(val), 0, 0]);
                else if (code === 20 && cur.pts.length) cur.pts[cur.pts.length - 1][1] = parseFloat(val);
                else if (code === 42 && cur.pts.length && parseFloat(val) !== 0) { cur.pts[cur.pts.length - 1][2] = parseFloat(val); cur.bulge = true; }
            } else if (cur.type === 'POLYLINE') { if (code === 70) cur.closed = (parseInt(val, 10) & 1) === 1; }
            else if (cur.type === 'VERTEX') { if (code === 10) cur.x = parseFloat(val); else if (code === 20) cur.y = parseFloat(val); else if (code === 42) { cur.b = parseFloat(val) || 0; if (cur.b) cur.bulge = true; } }
            else if (cur.type === 'LINE') { if (code === 10) cur.x1 = parseFloat(val); else if (code === 20) cur.y1 = parseFloat(val); else if (code === 11) cur.x2 = parseFloat(val); else if (code === 21) cur.y2 = parseFloat(val); }
        }
        closeEntity();

        // Quatre lignes formant un rectangle (export de plans « filaires »).
        var hs = [], vs = [];
        segs.forEach(function (g) {
            if ([g.x1, g.y1, g.x2, g.y2].some(function (q) { return typeof q !== 'number' || isNaN(q); })) return;
            if (Math.abs(g.y1 - g.y2) < E && Math.abs(g.x1 - g.x2) >= E) hs.push({ y: g.y1, x0: Math.min(g.x1, g.x2), x1: Math.max(g.x1, g.x2), layer: g.layer });
            else if (Math.abs(g.x1 - g.x2) < E && Math.abs(g.y1 - g.y2) >= E) vs.push({ x: g.x1, y0: Math.min(g.y1, g.y2), y1: Math.max(g.y1, g.y2), layer: g.layer });
        });
        hs.forEach(function (h1) {
            if (h1.used) return;
            hs.some(function (h2) {
                if (h2.used || h2 === h1 || h2.y <= h1.y + E || Math.abs(h2.x0 - h1.x0) > E || Math.abs(h2.x1 - h1.x1) > E) return false;
                var side = function (x) { return vs.filter(function (v) { return !v.used && Math.abs(v.x - x) < E && Math.abs(v.y0 - h1.y) < E && Math.abs(v.y1 - h2.y) < E; })[0]; };
                var v1 = side(h1.x0), v2 = side(h1.x1);
                if (!v1 || !v2 || v1 === v2) return false;
                h1.used = h2.used = v1.used = v2.used = true;
                shapes.push({ layer: h1.layer, a: h1.x1 - h1.x0, b: h2.y - h1.y, kind: 'rect' });
                return true;
            });
        });

        var groupes = {}, ordre = [], nbBbox = 0;
        shapes.forEach(function (sh) {
            var L = Math.round(Math.max(sh.a, sh.b) * 100) / 100, W = Math.round(Math.min(sh.a, sh.b) * 100) / 100;
            if (!(W > 0)) return;
            var key = sh.layer + '|' + L + '|' + W + '|' + sh.kind + '|' + (sh.contour || '');
            if (!groupes[key]) { groupes[key] = { layer: sh.layer, L: L, W: W, kind: sh.kind, contour: sh.contour || '', n: 0 }; ordre.push(key); }
            groupes[key].n++;
            if (sh.kind === 'forme') nbBbox++;
        });
        var rows = [[__('Calque'), __('Pièce'), __('Longueur'), __('Largeur'), __('Quantité'), __('Forme'), __('Contour')]];
        ordre.forEach(function (k, idx) {
            var g = groupes[k];
            rows.push([g.layer, __('Pièce %s', idx + 1), g.L, g.W, g.n, g.kind === 'rect' ? __('rectangle') : __('contour importé'), g.contour]);
        });
        var avert = [];
        if (rows.length === 1) avert.push(__('Aucune pièce rectangulaire détectée (polylignes fermées à quatre côtés, ou quatre lignes formant un rectangle). Les blocs, arcs et cercles ne sont pas lus.'));
        if (nbBbox) avert.push(_n('%d forme non rectangulaire : le contour est conservé et dessiné, mais la place réservée dans le panneau est son rectangle englobant (longueur × largeur indiquées).', '%d formes non rectangulaires : le contour est conservé et dessiné, mais la place réservée dans le panneau est son rectangle englobant (longueur × largeur indiquées).', nbBbox));
        if (ouvertes) avert.push(_n('%d polyligne ouverte ignorée.', '%d polylignes ouvertes ignorées.', ouvertes));
        if (!unite) avert.push(__('Unité du dessin non indiquée dans le fichier : vérifiez l\'unité des cotes ci-dessous.'));
        return { nom: __('Dessin DXF'), lignes: rows, unite: unite || 'mm', avertissement: avert.join(' ') };
    }

    /** @returns {Promise<{feuilles: Array<{nom: string, lignes: Array<Array>}>}>} */
    function loadFile(file) {
        var name = (file.name || '').toLowerCase();
        if (/\.dxf$/.test(name)) {
            return file.arrayBuffer().then(function (buf) {
                var text = new TextDecoder('utf-8').decode(buf);
                if (text.indexOf('\uFFFD') >= 0) text = new TextDecoder('windows-1252').decode(buf);
                return { feuilles: [parseDxf(text)] };
            });
        }
        if (/\.(xlsx|xlsm|xls|ods)$/.test(name)) {
            return Promise.all([loadXlsx(), file.arrayBuffer()]).then(function (r) {
                var wb = r[0].read(r[1], { type: 'array' });
                var feuilles = wb.SheetNames.map(function (n) {
                    var rows = r[0].utils.sheet_to_json(wb.Sheets[n], { header: 1, raw: true, defval: '' });
                    return { nom: n, lignes: rows.filter(function (l) { return l.some(function (v) { return String(v).trim() !== ''; }); }) };
                }).filter(function (f) { return f.lignes.length; });
                return { feuilles: feuilles };
            });
        }
        return file.arrayBuffer().then(function (buf) {
            var text = new TextDecoder('utf-8').decode(buf);
            // Export « CSV » d'Excel en français : souvent en Windows-1252, pas en UTF-8.
            if (text.indexOf('�') >= 0) text = new TextDecoder('windows-1252').decode(buf);
            return { feuilles: [{ nom: file.name, lignes: parseDelimited(text) }] };
        });
    }

    // -------------------------------------------------------------------------------------------
    // Correspondance des colonnes
    // -------------------------------------------------------------------------------------------

    var FIELDS = [
        { key: 'meuble', label: __('Meuble') },
        { key: 'nom', label: __('Pièce') },
        { key: 'longueur_mm', label: __('Longueur') },
        { key: 'largeur_mm', label: __('Largeur') },
        { key: 'quantite', label: __('Quantité') },
        { key: 'materiau', label: __('Matériau') },
        { key: 'epaisseur_mm', label: __('Épaisseur') },
        { key: 'rotation_autorisee', label: __('Pivotement (oui/non)') },
        { key: 'forme', label: __('Contour (DXF)') }
    ];

    var SYNONYMS = {
        longueur_mm: ['longueur', 'long', 'lg', 'length', 'longueur mm', 'length mm', 'longueur coupe'],
        largeur_mm: ['largeur', 'larg', 'width', 'largeur mm', 'width mm', 'largeur coupe'],
        quantite: ['quantite', 'qte', 'qty', 'quantity', 'nb', 'nombre', 'count', 'quant', 'nb pieces', 'nombre de pieces'],
        materiau: ['materiau', 'matiere', 'material', 'material name', 'mat', 'essence', 'panneau', 'type de panneau'],
        epaisseur_mm: ['epaisseur', 'ep', 'epais', 'thickness', 'epaisseur mm', 'thickness mm', 'thick', 'thk'],
        nom: ['nom', 'piece', 'part', 'name', 'part name', 'nom de la piece', 'nom de piece', 'designation', 'description', 'label', 'libelle', 'reference', 'ref', 'intitule'],
        meuble: ['meuble', 'groupe', 'group', 'ensemble', 'caisson', 'module', 'projet', 'objet', 'assemblage', 'calque', 'calques', 'layer', 'layers', 'tags', 'tag', 'etiquettes', 'etiquette'],
        forme: ['contour', 'outline'],
        rotation_autorisee: ['pivot', 'pivotable', 'pivotement', 'rotation', 'rotatable', 'tourner', 'rotation autorisee']
    };
    var GRAIN = ['fil', 'sens du fil', 'grain', 'sens', 'grain direction', 'fil du bois'];

    /** Devine {champ: indice de colonne} d'après la ligne de titres ; `inverse` : la colonne dit « fil imposé » (donc pas de pivot). */
    function guessMapping(headerRow) {
        var map = {}, used = {}, inverse = false;
        function assign(key, idx) { if (map[key] === undefined && !used[idx]) { map[key] = idx; used[idx] = true; return true; } return false; }
        // Titres d'une seule lettre : « L » (longueur) et « l » (largeur) se distinguent par la casse.
        headerRow.forEach(function (h, i) {
            var raw = String(h == null ? '' : h).trim();
            if (raw === 'L') assign('longueur_mm', i);
            else if (raw === 'l') assign('largeur_mm', i);
        });
        // Correspondance exacte d'abord, puis par inclusion de mot entier.
        [false, true].forEach(function (loose) {
            headerRow.forEach(function (h, i) {
                var t = norm(h);
                if (!t || used[i]) return;
                Object.keys(SYNONYMS).forEach(function (key) {
                    if (map[key] !== undefined || used[i]) return;
                    var hit = SYNONYMS[key].some(function (s) { return loose ? (' ' + t + ' ').indexOf(' ' + s + ' ') >= 0 : t === s; });
                    if (hit) assign(key, i);
                });
            });
        });
        if (map.rotation_autorisee === undefined) {
            headerRow.forEach(function (h, i) {
                if (used[i] || map.rotation_autorisee !== undefined) return;
                if (GRAIN.indexOf(norm(h)) >= 0) { assign('rotation_autorisee', i); inverse = true; }
            });
        }
        return { map: map, inverse: inverse };
    }

    /**
     * Unité annoncée par le titre d'une colonne de cotes (« Longueur (mm) », « Length [in] »…) : 'mm' | 'cm' | 'm' | 'in', ou null.
     * Le fichier garde ainsi ses propres unités, quel que soit le système d'unités choisi dans les réglages.
     */
    function detectUnit(headerRow, mapping) {
        var keys = ['longueur_mm', 'largeur_mm', 'epaisseur_mm'];
        for (var i = 0; i < keys.length; i++) {
            var idx = mapping.map[keys[i]];
            if (idx === undefined) continue;
            var t = String(headerRow[idx] == null ? '' : headerRow[idx]).toLowerCase();
            var m = /(?:^|[\s(\[\/_-])(mm|cm|m|in|inch|inches|po|pouces?|millim[eè]tres?|millimeters?|centim[eè]tres?|centimeters?|m[eè]tres?|meters?)(?:$|[\s)\]\/_.,;-])/.exec(t);
            if (m) {
                var u = m[1];
                if (u === 'mm' || /^millim/.test(u)) return 'mm';
                if (u === 'cm' || /^centim/.test(u)) return 'cm';
                if (u === 'm' || /^m[eè]tre|^meter/.test(u)) return 'm';
                return 'in';
            }
        }
        return null;
    }

    function looksLikeHeader(row, mapping) {
        if (Object.keys(mapping.map).length >= 2) return true;
        return row.every(function (v) { return typeof v !== 'number' && isNaN(parseNumber(v)); });
    }

    // -------------------------------------------------------------------------------------------
    // Construction des lignes
    // -------------------------------------------------------------------------------------------

    /** Nombre lu dans une cellule : « 1 200,5 », « 720 mm », 720 → 1200.5 / 720 / 720 ; NaN sinon. */
    function parseNumber(v) {
        if (typeof v === 'number') return v;
        var t = String(v == null ? '' : v).replace(/[\s ]/g, '').replace(/(mm|cm|m)$/i, '');
        if (t === '') return NaN;
        if (/,/.test(t) && /\./.test(t)) t = t.replace(t.lastIndexOf(',') > t.lastIndexOf('.') ? /\./g : /,/g, '').replace(',', '.');
        else t = t.replace(',', '.');
        return /^-?\d+(\.\d+)?$/.test(t) ? parseFloat(t) : NaN;
    }

    var UNITS = { mm: 1, cm: 10, m: 1000, 'in': 25.4, ft: 304.8 };

    /** Longueur d'une cellule : {val, factor} ; factor (mm par unité) est renseigné si la cellule porte son unité (mm, cm, m, in, "). */
    function parseLength(v) {
        if (typeof v === 'number') return { val: v, factor: null };
        var t = String(v == null ? '' : v).replace(/[\s\u00a0]+/g, ' ').trim();
        if (t === '') return { val: NaN, factor: null };
        var factor = null, m = /^(.*?)\s*(mm|cm|m|in|po|ft|"|'|\u201d)$/i.exec(t);
        if (m && m[1] !== '') {
            t = m[1].trim();
            var u = m[2].toLowerCase();
            factor = u === 'mm' ? 1 : u === 'cm' ? 10 : u === 'm' ? 1000 : (u === 'ft' || u === "'") ? 304.8 : 25.4;
        }
        var fr = /^(\d+)\s+(\d+)\/(\d+)$/.exec(t), n;
        if (fr) n = parseInt(fr[1], 10) + parseInt(fr[2], 10) / parseInt(fr[3], 10);
        else if (/^\d+\/\d+$/.test(t)) n = parseInt(t.split('/')[0], 10) / parseInt(t.split('/')[1], 10);
        else n = parseNumber(t);
        return { val: n, factor: factor };
    }

    /**
     * @param {Array<Array>} lignes  cellules du fichier
     * @param {{map:Object, inverse:boolean}} mapping
     * @param {{entete:boolean, unite:string, materiau:string, epaisseur:?number, meuble:string}} opts
     * @returns {{lignes: Array<Object>, ignorees: Array<{ligne:number, raison:string}>}}
     */
    function buildRows(lignes, mapping, opts) {
        var f = UNITS[opts.unite] || 1, out = [], ignorees = [];
        var start = opts.entete ? 1 : 0, m = mapping.map;
        function cell(row, key) { return m[key] === undefined ? '' : row[m[key]]; }
        function dim(v) { var r = parseLength(v); return isNaN(r.val) ? NaN : Math.round(r.val * (r.factor || f) * 10) / 10; }
        for (var i = start; i < lignes.length; i++) {
            var r = lignes[i];
            var L = dim(cell(r, 'longueur_mm')), W = dim(cell(r, 'largeur_mm'));
            if (!(L > 0) || !(W > 0)) { ignorees.push({ ligne: i + 1, raison: __('dimensions manquantes ou invalides') }); continue; }
            var q = parseNumber(cell(r, 'quantite'));
            var ep = m.epaisseur_mm !== undefined ? dim(cell(r, 'epaisseur_mm')) : NaN;
            var rot = 1;
            if (m.rotation_autorisee !== undefined) {
                var raw = norm(cell(r, 'rotation_autorisee'));
                var yes = raw !== '' && !/^(0|non|no|false|faux|n|aucun|none)$/.test(raw);
                rot = mapping.inverse ? (yes ? 0 : 1) : (raw === '' ? 1 : (yes ? 1 : 0));
            }
            var forme = null;
            if (m.forme !== undefined) {
                try { var fo = JSON.parse(String(cell(r, 'forme'))); if (fo && fo.t === 'poly' && Array.isArray(fo.p) && fo.p.length >= 3) forme = fo; } catch (e) { forme = null; }
            }
            out.push({
                forme: forme,
                meuble: String(m.meuble !== undefined ? cell(r, 'meuble') : (opts.meuble || '')).trim(),
                nom: String(cell(r, 'nom') == null ? '' : cell(r, 'nom')).trim(),
                longueur_mm: L,
                largeur_mm: W,
                quantite: q >= 1 ? Math.round(q) : 1,
                materiau: String(m.materiau !== undefined && String(cell(r, 'materiau')).trim() !== '' ? cell(r, 'materiau') : (opts.materiau || '')).trim(),
                epaisseur_mm: ep > 0 ? ep : (opts.epaisseur > 0 ? opts.epaisseur : null),
                rotation_autorisee: rot
            });
        }
        return { lignes: out, ignorees: ignorees };
    }

    root.CalepinageImport = {
        FIELDS: FIELDS, loadFile: loadFile, parseDelimited: parseDelimited, guessMapping: guessMapping,
        looksLikeHeader: looksLikeHeader, detectUnit: detectUnit, buildRows: buildRows, parseNumber: parseNumber, parseLength: parseLength, parseDxf: parseDxf
    };
})(window);
