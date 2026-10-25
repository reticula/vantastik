<?php

require_once __DIR__ . '/Vocab.php';

/**
 * Internationalisation : langue, catalogues .po, formats (dates, heure, nombres) et unités de mesure.
 *
 * Langue source : le français. Le texte français sert de msgid (comme avec gettext) ; la langue
 * française n'a donc aucun catalogue, et __('Texte') renvoie le texte tel quel. Les autres langues
 * ont un catalogue locale/<code>.po (aujourd'hui : en). Un texte absent du catalogue s'affiche en
 * français plutôt que de casser la page.
 *
 * Réglages (clés du fichier .env, modifiables dans Paramètres > Personnalisation) :
 *   APP_LANG         fr | en
 *   APP_UNITS        metric | imperial
 *   APP_TIME_FORMAT  24h | 12h
 *   APP_DATE_FORMAT  dmy (31/12/2026) | mdy (12/31/2026) | ymd (2026-12-31) | dmy-dot (31.12.2026)
 *
 * En base, les grandeurs physiques restent TOUJOURS en unités métriques (kg, mm, km, L, °C…) : seuls
 * l'affichage et la saisie sont convertis (voir Units plus bas).
 */
final class I18n
{
    public const LANGS = ['fr' => 'Français', 'en' => 'English'];
    public const UNIT_SYSTEMS = ['metric', 'imperial'];
    public const TIME_FORMATS = ['24h', '12h'];
    public const DATE_FORMATS = ['dmy' => 'd/m/Y', 'mdy' => 'm/d/Y', 'ymd' => 'Y-m-d', 'dmy-dot' => 'd.m.Y'];

    /** @var array<string,array{str:string,plural:?array,js:bool}>|null */
    private static ?array $catalog = null;
    private static ?string $catalogLang = null;

    /** Forçage des réglages par scripts/render-page.php (tests en ligne de commande) : jamais défini en usage normal. */
    private static function setting(string $env, string $key): string
    {
        return (string)($GLOBALS['I18N_OVERRIDE'][$key] ?? getenv($env));
    }

    public static function lang(): string
    {
        $v = self::setting('APP_LANG', 'lang');
        return isset(self::LANGS[$v]) ? $v : 'fr';
    }

    public static function units(): string
    {
        $v = self::setting('APP_UNITS', 'units');
        return in_array($v, self::UNIT_SYSTEMS, true) ? $v : 'metric';
    }

    public static function timeFormat(): string
    {
        $v = self::setting('APP_TIME_FORMAT', 'time');
        return in_array($v, self::TIME_FORMATS, true) ? $v : '24h';
    }

    public static function dateFormat(): string
    {
        $v = self::setting('APP_DATE_FORMAT', 'date');
        return isset(self::DATE_FORMATS[$v]) ? $v : 'dmy';
    }

    /** Locale BCP 47 pour Intl côté navigateur. */
    public static function htmlLang(): string
    {
        return self::lang();
    }

    public static function localeTag(): string
    {
        return self::lang() === 'en' ? 'en-US' : 'fr-FR';
    }

    public static function poFile(string $lang): string
    {
        return dirname(__DIR__) . '/locale/' . $lang . '.po';
    }

    /** Index de la forme plurielle pour $n (règles : français 0 et 1 au singulier, anglais seulement 1). */
    public static function pluralIndex(string $lang, int $n): int
    {
        return $lang === 'fr' ? ($n > 1 ? 1 : 0) : ($n === 1 ? 0 : 1);
    }

    /** @return array<string,array{str:string,plural:?array,js:bool}> */
    public static function catalog(): array
    {
        $lang = self::lang();
        if (self::$catalog !== null && self::$catalogLang === $lang) {
            return self::$catalog;
        }
        self::$catalogLang = $lang;
        self::$catalog = [];
        if ($lang === 'fr') {
            return self::$catalog;
        }
        $files = self::poFiles($lang);
        if (!$files) {
            return self::$catalog;
        }
        // Cache : les .po sont analysés une fois, le résultat est rangé dans storage/cache (tableau PHP,
        // servi par l'opcache) et régénéré quand un .po change.
        $cacheDir = dirname(__DIR__) . '/storage/cache';
        $cache = $cacheDir . '/i18n-' . $lang . '.php';
        $stamp = self::stamp($files);
        if (is_file($cache)) {
            $data = @include $cache;
            if (is_array($data) && ($data['stamp'] ?? '') === $stamp) {
                return self::$catalog = $data['catalog'];
            }
        }
        foreach ($files as $f) {
            foreach (self::parsePo($f) as $k => $e) {
                if (!isset(self::$catalog[$k]) || (self::$catalog[$k]['str'] === '' && $e['str'] !== '')) {
                    self::$catalog[$k] = $e;
                }
            }
        }
        if (is_dir($cacheDir) || @mkdir($cacheDir, 0775, true)) {
            $tmp = $cache . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp, '<?php return ' . var_export(['stamp' => $stamp, 'catalog' => self::$catalog], true) . ';')) {
                @rename($tmp, $cache);
            }
        }
        return self::$catalog;
    }

    /**
     * Catalogue principal + catalogues partiels locale/parts/*.po (traductions en cours de rédaction,
     * absents d'une version livrée : voir « php scripts/i18n.php merge »).
     * @return string[]
     */
    private static function poFiles(string $lang): array
    {
        $parts = glob(dirname(__DIR__) . '/locale/parts/*.po') ?: [];
        return array_values(array_filter(array_merge([self::poFile($lang)], $parts), 'is_file'));
    }

    private static function stamp(array $files): string
    {
        return implode('|', array_map(fn($f) => basename($f) . ':' . (int)@filemtime($f) . ':' . (int)@filesize($f), $files));
    }

    public static function key(string $msgid, ?string $ctx = null): string
    {
        return $ctx === null ? $msgid : $ctx . "\x04" . $msgid;
    }

    public static function translate(string $msgid, ?string $ctx = null): string
    {
        $cat = self::catalog();
        $e = $cat[self::key($msgid, $ctx)] ?? null;
        if ($e !== null && $e['str'] !== '') {
            return $e['str'];
        }
        // Terme du vocabulaire métier (statut, priorité, carburant, catégorie) stocké dans l'autre langue :
        // affiché dans la langue de l'interface (voir Vocab).
        $k = $ctx === null ? Vocab::key($msgid) : null;
        return $k !== null ? Vocab::term($k, self::lang()) : $msgid;
    }

    public static function plural(string $singular, string $plural, int $n, ?string $ctx = null): string
    {
        $lang = self::lang();
        $idx = self::pluralIndex($lang, $n);
        $e = self::catalog()[self::key($singular, $ctx)] ?? null;
        if ($e !== null && is_array($e['plural']) && ($e['plural'][$idx] ?? '') !== '') {
            return $e['plural'][$idx];
        }
        return $idx === 0 ? $singular : $plural;
    }

    /**
     * Analyse un fichier .po (msgctxt, msgid, msgid_plural, msgstr, msgstr[n], chaînes multilignes,
     * commentaires de référence « #: fichier.js:12 » : une entrée référencée depuis un .js est
     * envoyée au navigateur).
     * @return array<string,array{str:string,plural:?array,js:bool}>
     */
    public static function parsePo(string $file): array
    {
        $out = [];
        $cur = null;
        $field = null;
        $idx = 0;
        $flush = function () use (&$out, &$cur): void {
            if ($cur !== null && $cur['msgid'] !== '') {
                $plural = $cur['plural'] !== [] ? array_values($cur['plural']) : null;
                $out[self::key($cur['msgid'], $cur['ctx'])] = [
                    'str' => $plural !== null ? ($plural[0] ?? '') : $cur['str'],
                    'plural' => $plural,
                    'js' => $cur['js'],
                ];
            }
            $cur = null;
        };
        $new = fn() => ['ctx' => null, 'msgid' => '', 'str' => '', 'plural' => [], 'js' => false];
        $unq = function (string $s): string {
            $s = substr($s, 1, -1);
            return preg_replace_callback('/\\\\(.)/s', fn($m) => ['n' => "\n", 't' => "\t", 'r' => "\r", '"' => '"', '\\' => '\\'][$m[1]] ?? $m[1], $s);
        };
        foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                $flush();
                $field = null;
                continue;
            }
            if ($line[0] === '#') {
                if ($cur === null) {
                    $cur = $new();
                }
                if (str_starts_with($line, '#:') && preg_match('/\.js(:\d+)?(\s|$)/', $line)) {
                    $cur['js'] = true;
                }
                continue;
            }
            if (preg_match('/^msgctxt\s+(".*")$/', $line, $m)) {
                $cur ??= $new();
                if ($cur['msgid'] !== '' || $cur['str'] !== '') {
                    $flush();
                    $cur = $new();
                }
                $cur['ctx'] = $unq($m[1]);
                $field = 'ctx';
            } elseif (preg_match('/^msgid\s+(".*")$/', $line, $m)) {
                $cur ??= $new();
                if ($cur['msgid'] !== '') {
                    $flush();
                    $cur = $new();
                }
                $cur['msgid'] = $unq($m[1]);
                $field = 'msgid';
            } elseif (preg_match('/^msgid_plural\s+(".*")$/', $line)) {
                $field = 'msgid_plural';
            } elseif (preg_match('/^msgstr\[(\d+)\]\s+(".*")$/', $line, $m)) {
                $idx = (int)$m[1];
                $cur['plural'][$idx] = $unq($m[2]);
                $field = 'plural';
            } elseif (preg_match('/^msgstr\s+(".*")$/', $line, $m)) {
                $cur['str'] = $unq($m[1]);
                $field = 'str';
            } elseif ($line[0] === '"' && $cur !== null) {
                $chunk = $unq($line);
                if ($field === 'ctx') {
                    $cur['ctx'] .= $chunk;
                } elseif ($field === 'msgid') {
                    $cur['msgid'] .= $chunk;
                } elseif ($field === 'str') {
                    $cur['str'] .= $chunk;
                } elseif ($field === 'plural') {
                    $cur['plural'][$idx] .= $chunk;
                }
            }
        }
        $flush();
        return $out;
    }

    /** Entrées du catalogue utilisées côté navigateur, au format {clé: texte | [formes plurielles]}. */
    public static function jsMessages(): array
    {
        $msgs = [];
        foreach (self::catalog() as $key => $e) {
            if (!$e['js']) {
                continue;
            }
            if ($e['plural'] !== null) {
                $msgs[$key] = $e['plural'];
            } elseif ($e['str'] !== '') {
                $msgs[$key] = $e['str'];
            }
        }
        return $msgs;
    }

    /** Réglages de format transmis au navigateur (voir assets/i18n.js). */
    public static function jsConfig(): array
    {
        return [
            'lang' => self::lang(),
            'locale' => self::localeTag(),
            'units' => self::units(),
            'dateFormat' => self::dateFormat(),
            'timeFormat' => self::timeFormat(),
            'messages' => (object)self::jsMessages(),
            'vocab' => Vocab::jsData(),
        ];
    }

    /** Empreinte des réglages + du catalogue : change dès qu'un réglage ou le .po change (cache du script). */
    public static function version(): string
    {
        return substr(md5(self::lang() . self::units() . self::dateFormat() . self::timeFormat() . self::stamp(self::poFiles(self::lang()))), 0, 10);
    }
}

// ---------------------------------------------------------------------------------------------
// Traduction (voir la description de I18n pour les conventions)
// ---------------------------------------------------------------------------------------------

/** Traduit un texte français (retourné BRUT : échapper avec h() sauf si le texte contient du HTML voulu). */
function __(string $msgid): string
{
    return I18n::translate($msgid);
}

/** Variante avec contexte, pour lever une ambiguïté (ex. _x('Annuler', 'bouton') / _x('Annuler', 'historique')). */
function _x(string $msgid, string $ctx): string
{
    return I18n::translate($msgid, $ctx);
}

/** Pluriel : _n('%d pièce', '%d pièces', $n) puis sprintf(…, $n), ou directement _nf(). */
function _n(string $singular, string $plural, int $n): string
{
    return I18n::plural($singular, $plural, $n);
}

/** Traduction échappée pour le HTML : <?= __h('Texte') ?>. */
function __h(string $msgid): string
{
    return htmlspecialchars(I18n::translate($msgid), ENT_QUOTES, 'UTF-8');
}

/** sprintf(__($msgid), …$args) — les arguments ne sont PAS échappés. */
function __f(string $msgid, mixed ...$args): string
{
    return sprintf(I18n::translate($msgid), ...$args);
}

/** Pluriel formaté : _nf('%d pièce', '%d pièces', $n) → « 3 pièces » (le premier argument du format est $n). */
function _nf(string $singular, string $plural, int $n, mixed ...$extra): string
{
    return sprintf(I18n::plural($singular, $plural, $n), $n, ...$extra);
}

// ---------------------------------------------------------------------------------------------
// Formats : nombres, dates, heures
// ---------------------------------------------------------------------------------------------

function app_lang(): string { return I18n::lang(); }
function app_units(): string { return I18n::units(); }

/** Nombre selon la langue (français : 1 234,5 — anglais : 1,234.5). */
function format_number(float|int|string|null $value, int $decimals = 0): string
{
    $value = (float)($value ?? 0);
    return I18n::lang() === 'en'
        ? number_format($value, $decimals, '.', ',')
        : number_format($value, $decimals, ',', ' ');
}

/** Date ISO (Y-m-d ou Y-m-d H:i:s) au format choisi dans les réglages ; « — » si vide ou invalide. */
function format_date(?string $isoDate): string
{
    if (!$isoDate) {
        return '—';
    }
    $dt = DateTime::createFromFormat('Y-m-d', substr($isoDate, 0, 10));
    return $dt ? $dt->format(I18n::DATE_FORMATS[I18n::dateFormat()]) : '—';
}

/** Heure (H:i ou H:i:s) au format 24 h ou 12 h. */
function format_time(?string $time): string
{
    if (!$time) {
        return '—';
    }
    $dt = DateTime::createFromFormat('H:i:s', strlen($time) === 5 ? $time . ':00' : substr($time, 0, 8));
    if (!$dt) {
        return '—';
    }
    return I18n::timeFormat() === '12h' ? $dt->format('g:i A') : $dt->format('H:i');
}

/** Date + heure (valeur SQL « Y-m-d H:i:s » ou timestamp). */
function format_datetime(string|int|null $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    $ts = is_int($value) ? $value : strtotime((string)$value);
    if (!$ts) {
        return '—';
    }
    return format_date(date('Y-m-d', $ts)) . ' ' . format_time(date('H:i:s', $ts));
}

/** Noms de mois (1-12), complets ou abrégés, dans la langue courante. */
function month_name(int $month, bool $short = false): string
{
    static $full = null, $abbr = null;
    $full ??= ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $abbr ??= ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $m = max(1, min(12, $month)) - 1;
    return $short ? _x($abbr[$m], 'mois abrégé') : _x($full[$m], 'mois');
}

/** Noms de jours (1 = lundi … 7 = dimanche), complets ou abrégés. */
function weekday_name(int $isoDay, bool $short = false): string
{
    static $full = null, $abbr = null;
    $full ??= ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
    $abbr ??= ['lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.'];
    $d = max(1, min(7, $isoDay)) - 1;
    return $short ? _x($abbr[$d], 'jour abrégé') : _x($full[$d], 'jour');
}

// ---------------------------------------------------------------------------------------------
// Unités de mesure : la base reste en métrique, seuls l'affichage et la saisie sont convertis.
// ---------------------------------------------------------------------------------------------

/**
 * Grandeurs : clé => [unité métrique, unité impériale, facteur impérial/métrique, décalage (°F)].
 *   mass   kg  -> lb      length_mm mm -> in     length_cm cm -> in    length_m m -> ft
 *   distance km -> mi     volume l -> gal (US)   area m² -> ft²        temp °C -> °F
 *   speed  km/h -> mph    thickness_mm (= mm -> in, affichée avec plus de décimales)
 * Les grandeurs électriques (W, Wh, Ah, V, A) sont identiques dans les deux systèmes : non converties.
 */
final class Units
{
    public const TABLE = [
        'mass'      => ['kg',   'lb',   2.20462262185,   0.0,  1],
        'length_mm' => ['mm',   'in',   0.0393700787402, 0.0,  0],
        'length_cm' => ['cm',   'in',   0.393700787402,  0.0,  1],
        'length_m'  => ['m',    'ft',   3.28083989501,   0.0,  2],
        'distance'  => ['km',   'mi',   0.621371192237,  0.0,  0],
        'volume'    => ['L',    'gal',  0.264172052358,  0.0,  1],
        'area'      => ['m²',   'ft²',  10.7639104167,   0.0,  2],
        'speed'     => ['km/h', 'mph',  0.621371192237,  0.0,  0],
        'temp'      => ['°C',   '°F',   1.8,             32.0, 0],
    ];

    public static function imperial(): bool
    {
        return I18n::units() === 'imperial';
    }

    public static function label(string $kind): string
    {
        $t = self::TABLE[$kind];
        return self::imperial() ? $t[1] : $t[0];
    }

    /** Valeur métrique (kg, mm…) -> valeur dans le système choisi (nombre non arrondi). */
    public static function toDisplay(string $kind, float|int|string|null $metric): float
    {
        $v = (float)($metric ?? 0);
        if (!self::imperial()) {
            return $v;
        }
        $t = self::TABLE[$kind];
        return $v * $t[2] + $t[3];
    }

    /** Valeur saisie dans le système choisi -> valeur métrique à stocker. */
    public static function fromDisplay(string $kind, float|int|string|null $shown): float
    {
        $v = (float)($shown ?? 0);
        if (!self::imperial()) {
            return $v;
        }
        $t = self::TABLE[$kind];
        return ($v - $t[3]) / $t[2];
    }

    /** « 12,5 kg » / « 27.6 lb » (décimales par défaut selon la grandeur ; $decimals les impose). */
    public static function format(string $kind, float|int|string|null $metric, ?int $decimals = null): string
    {
        if ($metric === null || $metric === '') {
            return '—';
        }
        $dec = $decimals ?? (self::imperial() ? self::TABLE[$kind][4] : self::metricDecimals($kind));
        return format_number(self::toDisplay($kind, $metric), $dec) . ' ' . self::label($kind);
    }

    /** Nombre seul dans le système choisi, arrondi (pour remplir un champ de formulaire). */
    public static function input(string $kind, float|int|string|null $metric, ?int $decimals = null): string
    {
        if ($metric === null || $metric === '') {
            return '';
        }
        $dec = $decimals ?? (self::imperial() ? self::TABLE[$kind][4] + 1 : 3);
        $s = number_format(self::toDisplay($kind, $metric), $dec, '.', '');
        return str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
    }

    private static function metricDecimals(string $kind): int
    {
        return match ($kind) {
            'mass' => 1, 'length_m' => 2, 'length_cm' => 1, 'volume' => 1, 'area' => 2,
            default => 0,
        };
    }
}

/** Raccourcis : unit_label('mass') -> « kg »/« lb » ; unit_fmt('mass', 12.5) -> « 12,5 kg ». */
function unit_label(string $kind): string { return Units::label($kind); }
function unit_fmt(string $kind, float|int|string|null $metric, ?int $decimals = null): string { return Units::format($kind, $metric, $decimals); }
/** Valeur affichée (nombre) / valeur à pré-remplir dans un champ / valeur saisie convertie en métrique. */
function unit_val(string $kind, float|int|string|null $metric): float { return Units::toDisplay($kind, $metric); }
function unit_input(string $kind, float|int|string|null $metric, ?int $decimals = null): string { return Units::input($kind, $metric, $decimals); }
function unit_parse(string $kind, float|int|string|null $shown): float { return Units::fromDisplay($kind, $shown); }
