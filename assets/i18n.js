/**
 * Internationalisation côté navigateur : équivalent de src/I18n.php.
 *
 * window.I18N_DATA (envoyé par /i18n-data.js, chargé avant ce fichier) contient la langue, les
 * réglages de format et les textes du catalogue .po référencés depuis des fichiers .js.
 *
 * Fonctions globales (mêmes noms que côté PHP) :
 *   __('Texte français %s', arg)          traduit puis remplace %s, %d, %1$s…
 *   _x('Texte', 'contexte')               traduction avec contexte (msgctxt)
 *   _n('%d pièce', '%d pièces', n)        pluriel ; le premier argument du format est n
 * Objet window.I18N : formatNumber(), formatDate(), formatTime(), formatDateTime(), monthName(),
 * weekdayName() et I18N.unit (label / val / parse / fmt) pour les unités de mesure — la base reste
 * toujours en métrique, seuls l'affichage et la saisie sont convertis.
 */
(function () {
    'use strict';

    var D = window.I18N_DATA || {};
    var cfg = {
        lang: D.lang || 'fr',
        locale: D.locale || 'fr-FR',
        units: D.units || 'metric',
        dateFormat: D.dateFormat || 'dmy',
        timeFormat: D.timeFormat || '24h',
        messages: D.messages || {},
        vocab: D.vocab || { map: {}, labels: {} },
    };

    function pluralIndex(n) {
        return cfg.lang === 'fr' ? (n > 1 ? 1 : 0) : (n === 1 ? 0 : 1);
    }

    function key(msgid, ctx) {
        return ctx ? ctx + '\u0004' + msgid : msgid;
    }

    // sprintf minimal : %s, %d, %f, %.2f, %1$s, %%.
    function sprintf(str, args) {
        var next = 0;
        return String(str).replace(/%(?:(\d+)\$)?(\.\d+)?([sdf%])/g, function (m, pos, prec, type) {
            if (type === '%') return '%';
            var i = pos ? parseInt(pos, 10) - 1 : next++;
            var v = args[i];
            if (v === undefined) return '';
            if (type === 'd') return String(parseInt(v, 10));
            if (type === 'f') return Number(v).toFixed(prec ? parseInt(prec.slice(1), 10) : 6);
            return String(v);
        });
    }

    // Vocabulaire métier (statuts, priorités, carburants, catégories par défaut) : la base stocke le texte
    // dans la langue choisie à l'installation ; le code compare des clés stables, jamais des littéraux.
    function vocabKey(value) {
        if (value === null || value === undefined) return null;
        var k = cfg.vocab.map[String(value).trim().toLowerCase()];
        return k === undefined ? null : k;
    }

    function lookup(msgid, ctx) {
        var s = cfg.messages[key(msgid, ctx)];
        if (Array.isArray(s)) s = s[0]; // msgid défini au pluriel côté PHP mais utilisé au singulier ici
        if (typeof s === 'string' && s !== '') return s;
        // Terme du vocabulaire métier stocké dans l'autre langue : libellé dans la langue de l'interface.
        var k = ctx ? null : vocabKey(msgid);
        return k ? cfg.vocab.labels[k] : msgid;
    }

    window.__ = function (msgid) {
        return sprintf(lookup(msgid), Array.prototype.slice.call(arguments, 1));
    };
    window._x = function (msgid, ctx) {
        return sprintf(lookup(msgid, ctx), Array.prototype.slice.call(arguments, 2));
    };
    window._n = function (singular, plural, n) {
        var idx = pluralIndex(n);
        var forms = cfg.messages[key(singular)];
        var s = Array.isArray(forms) && forms[idx] ? forms[idx] : (idx === 0 ? singular : plural);
        return sprintf(s, [n].concat(Array.prototype.slice.call(arguments, 3)));
    };

    // ---------------------------------------------------------------------------------------
    // Nombres, dates, heures
    // ---------------------------------------------------------------------------------------

    function pad(n) { return n < 10 ? '0' + n : String(n); }

    // Accepte un Date, un timestamp ou une chaîne « YYYY-MM-DD[ HH:MM[:SS]] » (lue en heure locale).
    function toDate(v) {
        if (v instanceof Date) return v;
        if (typeof v === 'number') return new Date(v);
        if (typeof v !== 'string' || v === '') return null;
        var m = v.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/);
        if (!m) { var d = new Date(v); return isNaN(d) ? null : d; }
        return new Date(+m[1], +m[2] - 1, +m[3], +(m[4] || 0), +(m[5] || 0), +(m[6] || 0));
    }

    function formatNumber(n, decimals, opts) {
        if (n === null || n === undefined || n === '' || isNaN(Number(n))) return '';
        var o = { minimumFractionDigits: decimals == null ? 0 : decimals, maximumFractionDigits: decimals == null ? 1 : decimals };
        if (opts) for (var k in opts) o[k] = opts[k];
        return Number(n).toLocaleString(cfg.locale, o);
    }

    function formatDate(v) {
        var d = toDate(v);
        if (!d) return '—';
        var dd = pad(d.getDate()), mm = pad(d.getMonth() + 1), yy = d.getFullYear();
        switch (cfg.dateFormat) {
            case 'mdy': return mm + '/' + dd + '/' + yy;
            case 'ymd': return yy + '-' + mm + '-' + dd;
            case 'dmy-dot': return dd + '.' + mm + '.' + yy;
            default: return dd + '/' + mm + '/' + yy;
        }
    }

    function formatTime(v) {
        var d = toDate(v);
        if (!d) return '—';
        if (cfg.timeFormat === '12h') {
            var h = d.getHours(), ap = h >= 12 ? 'PM' : 'AM';
            return ((h % 12) || 12) + ':' + pad(d.getMinutes()) + ' ' + ap;
        }
        return pad(d.getHours()) + ':' + pad(d.getMinutes());
    }

    function formatDateTime(v) {
        var d = toDate(v);
        return d ? formatDate(d) + ' ' + formatTime(d) : '—';
    }

    // Date « longue » selon la langue (ex. « 5 octobre 2026 » / « October 5, 2026 »).
    function formatDateLong(v, opts) {
        var d = toDate(v);
        return d ? d.toLocaleDateString(cfg.locale, opts || { day: 'numeric', month: 'long', year: 'numeric' }) : '—';
    }

    function monthName(month, short) {
        return new Date(2000, month - 1, 1).toLocaleDateString(cfg.locale, { month: short ? 'short' : 'long' });
    }

    function weekdayName(isoDay, short) {
        // 1 = lundi … 7 = dimanche (le 3 janvier 2000 est un lundi).
        return new Date(2000, 0, 2 + isoDay).toLocaleDateString(cfg.locale, { weekday: short ? 'short' : 'long' });
    }

    // ---------------------------------------------------------------------------------------
    // Unités de mesure (mêmes grandeurs et facteurs que la classe Units de src/I18n.php)
    // ---------------------------------------------------------------------------------------

    // [métrique, impérial, facteur, décalage, décimales impériales]
    var UNITS = {
        mass: ['kg', 'lb', 2.20462262185, 0, 1],
        length_mm: ['mm', 'in', 0.0393700787402, 0, 0],
        length_cm: ['cm', 'in', 0.393700787402, 0, 1],
        length_m: ['m', 'ft', 3.28083989501, 0, 2],
        distance: ['km', 'mi', 0.621371192237, 0, 0],
        volume: ['L', 'gal', 0.264172052358, 0, 1],
        area: ['m²', 'ft²', 10.7639104167, 0, 2],
        speed: ['km/h', 'mph', 0.621371192237, 0, 0],
        temp: ['°C', '°F', 1.8, 32, 0],
    };
    var METRIC_DECIMALS = { mass: 1, length_m: 2, length_cm: 1, volume: 1, area: 2 };

    function imperial() { return cfg.units === 'imperial'; }
    function unitLabel(kind) { return UNITS[kind][imperial() ? 1 : 0]; }
    function unitVal(kind, metric) {
        var v = Number(metric);
        if (!imperial()) return v;
        var u = UNITS[kind];
        return v * u[2] + u[3];
    }
    function unitParse(kind, shown) {
        var v = Number(shown);
        if (!imperial()) return v;
        var u = UNITS[kind];
        return (v - u[3]) / u[2];
    }
    function unitFmt(kind, metric, decimals) {
        if (metric === null || metric === undefined || metric === '' || isNaN(Number(metric))) return '—';
        var dec = decimals != null ? decimals : (imperial() ? UNITS[kind][4] : (METRIC_DECIMALS[kind] || 0));
        return formatNumber(unitVal(kind, metric), dec) + ' ' + unitLabel(kind);
    }

    window.I18N = {
        lang: cfg.lang,
        locale: cfg.locale,
        units: cfg.units,
        dateFormat: cfg.dateFormat,
        timeFormat: cfg.timeFormat,
        imperial: imperial,
        formatNumber: formatNumber,
        formatDate: formatDate,
        formatTime: formatTime,
        formatDateTime: formatDateTime,
        formatDateLong: formatDateLong,
        monthName: monthName,
        weekdayName: weekdayName,
        vocab: {
            key: vocabKey,
            is: function (value, k) { return vocabKey(value) === k; },
            isAny: function (value, keys) { var k = vocabKey(value); return k !== null && keys.indexOf(k) !== -1; },
            label: function (value) { var k = vocabKey(value); return k ? cfg.vocab.labels[k] : (value == null ? '' : String(value)); },
            // Valeur à stocker/sélectionner pour une clé : l'option d'un <select> reconnue sous cette clé.
            optionValue: function (select, k) {
                for (var i = 0; i < select.options.length; i++) { if (vocabKey(select.options[i].value) === k) return select.options[i].value; }
                return null;
            },
        },
        unit: { label: unitLabel, val: unitVal, parse: unitParse, fmt: unitFmt },
    };
})();
