<?php

require_once __DIR__ . '/I18n.php';

/** Version affichée en bas du menu latéral — à incrémenter à chaque changement notable. */
const APP_VERSION = '0.23.3';

/**
 * Nom de l'application — utilisé partout où il apparaît en texte simple (title de page, emails)
 * plutôt qu'en image (le logo lui-même porte désormais le nom et la signature, voir
 * assets/logo-vertical.svg et app_logo() plus bas).
 */
const APP_NAME = 'Vantastik';

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Racine du projet (dossier contenant index.php), quel que soit le fichier qui appelle ceci. */
function project_root(): string
{
    return dirname(__DIR__);
}

const THEME_DEFAULTS = [
    'primary' => '#6858f6', 'bg' => '#f2f0eb', 'dark_primary' => '#a99dff', 'dark_bg' => '#17181a',
];

/**
 * Couleurs personnalisées du site (Paramètres > Personnalisation), avec repli sur les valeurs
 * par défaut. Seules deux couleurs sont réglables par thème (principale, fond) — une fois pour
 * le thème clair, une fois pour le sombre (bascule dans le même onglet) ; toutes les autres
 * (barre supérieure, survol des boutons, lignes de tableau, bordures…) sont toujours dérivées
 * automatiquement de celles-ci.
 */
function theme_colors(): array
{
    $pick = function (string $env, string $default): string {
        $v = (string)getenv($env);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : $default;
    };

    $primary = $pick('THEME_PRIMARY', THEME_DEFAULTS['primary']);
    $bg = $pick('THEME_BG', THEME_DEFAULTS['bg']);

    // Sans valeur enregistrée (ou valeur vide), la couleur principale du thème sombre se déduit de celle du thème
    // clair (voir hex_dark_variant()) : elle suit donc automatiquement tout changement de couleur principale.
    $darkPrimary = $pick('THEME_DARK_PRIMARY', hex_dark_variant($primary));
    $darkBg = $pick('THEME_DARK_BG', THEME_DEFAULTS['dark_bg']);

    return [
        'primary' => $primary,
        'primary_dark' => hex_darken($primary, .25),
        'deep' => hex_deep($primary),
        'primary_text' => readable_text_color($primary),
        'primary_accent' => readable_accent_color($primary, true),
        'bg' => $bg,
        'table_stripe' => hex_lighten($bg, .5),
        'border' => hex_darken($bg, .08),
        'dark_primary' => $darkPrimary,
        'dark_primary_dark' => hex_darken($darkPrimary, .25),
        'dark_deep' => hex_deep($darkPrimary),
        'dark_primary_text' => readable_text_color($darkPrimary),
        'dark_primary_accent' => readable_accent_color($darkPrimary, false),
        'dark_bg' => $darkBg,
        'dark_table_stripe' => hex_lighten($darkBg, .06),
        'dark_border' => hex_lighten($darkBg, .12),
    ];
}

/**
 * Favicon en SVG, coloré avec les couleurs personnalisées du site : repart du fichier
 * assets/favicon.svg (donc un favicon remplacé là est pris en compte tel quel — ce fichier reste
 * aussi servi directement avant l'installation, voir install.php), dont chaque fill="#rrggbb" est
 * remplacé par une classe : les teintes les plus sombres deviennent --primary-dark (détails), les
 * plus claires --primary (corps), comme dans le <style> de layout.php. Un favicon ne peut pas lire
 * le data-theme du site (juste un attribut posé en JS après coup sur une page déjà chargée,
 * invisible à un fichier chargé à part) : seule la variante sombre intégrée ici via
 * prefers-color-scheme peut s'adapter automatiquement, et seulement à la préférence
 * système/navigateur, jamais au bouton clair/sombre manuel du site.
 */
function render_favicon_svg(): string
{
    $svg = (string)@file_get_contents(project_root() . '/assets/favicon.svg');

    // Luminance de chaque couleur d'origine, pour répartir en "détail" (sombre) et "corps" (clair)
    // selon le milieu de la plage — marche aussi bien avec 2 teintes qu'avec davantage.
    preg_match_all('/fill="#([0-9a-fA-F]{6})"/', $svg, $m);
    $lum = [];
    foreach (array_unique($m[1]) as $hex) {
        $lum[$hex] = 0.2126 * hexdec(substr($hex, 0, 2)) + 0.7152 * hexdec(substr($hex, 2, 2)) + 0.0722 * hexdec(substr($hex, 4, 2));
    }
    $seuil = $lum ? (min($lum) + max($lum)) / 2 : 0;
    $svg = preg_replace_callback('/fill="#([0-9a-fA-F]{6})"/', function (array $match) use ($lum, $seuil): string {
        return 'class="' . ($lum[$match[1]] < $seuil ? 'fav-detail' : 'fav-body') . '"';
    }, $svg);

    $t = theme_colors();
    $style = <<<CSS
<style>
.fav-detail { fill: {$t['primary_dark']}; }
.fav-body { fill: {$t['primary']}; }
@media (prefers-color-scheme: dark) {
    .fav-detail { fill: {$t['dark_primary_dark']}; }
    .fav-body { fill: {$t['dark_primary']}; }
}
</style>
CSS;
    return (string)preg_replace('/<svg\b[^>]*>/', '$0' . "\n" . $style, $svg, 1);
}

/** Assombrit une couleur hex vers le noir (0 = inchangée, 1 = noir) — pour dériver --primary-dark. */
function hex_darken(string $hex, float $amount): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return '#3f4a44';
    }
    [$r, $g, $b] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    $mix = fn(int $c) => (int)round($c * (1 - $amount));
    return sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
}

/**
 * Couleur principale du thème sombre déduite de celle du thème clair — règle reproductible : même teinte,
 * saturation relevée de 10 points (100 % au plus, inchangée pour un gris), luminosité ramenée entre 81 % et 90 %
 * pour rester lisible sur fond sombre. Exemple : #6858f6 → un violet clair (#a99dff environ). Doit rester en
 * phase avec hexDarkVariant() dans assets/app.js (aperçu de Paramètres).
 */
function hex_dark_variant(string $hex): string
{
    if (!preg_match('/^#?[0-9a-fA-F]{6}$/', $hex)) {
        return THEME_DEFAULTS['dark_primary'];
    }
    [$h, $s, $l] = hex_to_hsl($hex);
    $s2 = $s < 0.05 ? $s : min(1.0, $s + 0.10);
    return hsl_to_hex($h, $s2, max(0.81, min(0.90, $l)));
}

/**
 * Version « profonde » d'une couleur (même teinte, saturation moyenne, luminosité basse) : un fond sur lequel
 * un texte blanc reste lisible, quelle que soit la couleur principale choisie, claire ou sombre (voir --violet-deep).
 */
function hex_deep(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return '#3f4a44';
    }
    [$h, $s] = hex_to_hsl($hex);
    return hsl_to_hex($h, max(0.5, min(0.58, $s)), 0.48);
}

/** Éclaircit une couleur hex vers le blanc (0 = inchangée, 1 = blanc) — pour dériver --table-stripe. */
function hex_lighten(string $hex, float $amount): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return '#f9f8f5';
    }
    [$r, $g, $b] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    $mix = fn(int $c) => (int)round($c + (255 - $c) * $amount);
    return sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
}

/** Couleur complémentaire (teinte +180° sur le cercle chromatique, même saturation/luminosité). */
function hex_complementary(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return '#536059';
    }
    [$h, $s, $l] = hex_to_hsl($hex);
    return hsl_to_hex($h + 180, $s, $l);
}

/** Convertit un hex en teinte (0-360), saturation et luminosité (0-1). */
function hex_to_hsl(string $hex): array
{
    $hex = ltrim($hex, '#');
    [$r, $g, $b] = [hexdec(substr($hex, 0, 2)) / 255, hexdec(substr($hex, 2, 2)) / 255, hexdec(substr($hex, 4, 2)) / 255];
    $max = max($r, $g, $b);
    $min = min($r, $g, $b);
    $l = ($max + $min) / 2;
    if ($max === $min) {
        return [0.0, 0.0, $l];
    }
    $d = $max - $min;
    $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
    $h = match ($max) {
        $r => ($g - $b) / $d + ($g < $b ? 6 : 0),
        $g => ($b - $r) / $d + 2,
        default => ($r - $g) / $d + 4,
    };
    return [$h * 60, $s, $l];
}

/** Convertit teinte (degrés, non bornée)/saturation/luminosité (0-1) en hex. */
function hsl_to_hex(float $h, float $s, float $l): string
{
    $h = fmod(fmod($h, 360) + 360, 360) / 360;
    if ($s == 0.0) {
        $r = $g = $b = $l;
    } else {
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;
        $hue2rgb = function (float $p, float $q, float $t): float {
            if ($t < 0) $t += 1;
            if ($t > 1) $t -= 1;
            if ($t < 1 / 6) return $p + ($q - $p) * 6 * $t;
            if ($t < 1 / 2) return $q;
            if ($t < 2 / 3) return $p + ($q - $p) * (2 / 3 - $t) * 6;
            return $p;
        };
        $r = $hue2rgb($p, $q, $h + 1 / 3);
        $g = $hue2rgb($p, $q, $h);
        $b = $hue2rgb($p, $q, $h - 1 / 3);
    }
    return sprintf('#%02x%02x%02x', (int)round($r * 255), (int)round($g * 255), (int)round($b * 255));
}

/**
 * Couleur de texte lisible (blanc ou sombre) pour --primary-text, utilisé partout où --primary
 * sert de fond (bouton principal, lien de navigation actif…) afin que le texte reste lisible
 * quelle que soit la couleur principale choisie. Choisit celle des deux qui offre le meilleur
 * ratio de contraste WCAG contre $hex plutôt qu'un seuil de luminosité perçue à l'aveugle : un
 * simple seuil peut désigner le blanc alors que le texte sombre serait nettement plus lisible
 * (ex. un vert vif où le blanc n'offre qu'un ratio ~2.3 contre ~7.7 pour le texte sombre).
 */
function readable_text_color(string $hex): string
{
    $white = '#ffffff';
    $dark = '#181918';
    return hex_contrast_ratio($hex, $white) >= hex_contrast_ratio($hex, $dark) ? $white : $dark;
}

/**
 * Variante de la couleur principale garantie lisible utilisée EN TEXTE sur une surface claire
 * (liens, onglet actif, en-tête de tableau triable…) — pour --primary-accent. Si la couleur
 * choisie n'offre pas assez de contraste contre cette surface (ratio WCAG, pas une simple
 * luminosité perçue : un vert vif comme #22c55e « semble » foncé mais reste illisible en fin
 * texte/soulignement), elle est assombrie par paliers jusqu'à un contraste correct ; sinon rendue
 * telle quelle. $onLightSurface doit être false pour la variante du thème sombre (où la surface
 * de référence — la carte — est sombre : c'est alors une couleur trop SOMBRE qui est éclaircie).
 */
function readable_accent_color(string $hex, bool $onLightSurface = true): string
{
    $reference = $onLightSurface ? '#ffffff' : '#17181a';
    $target = 4.0;
    if (hex_contrast_ratio($hex, $reference) >= $target) {
        return $hex;
    }
    $best = $hex;
    for ($i = 1; $i <= 20; $i++) {
        $amount = $i * 0.05;
        $candidate = $onLightSurface ? hex_darken($hex, $amount) : hex_lighten($hex, $amount);
        $best = $candidate;
        if (hex_contrast_ratio($candidate, $reference) >= $target) {
            break;
        }
    }
    return $best;
}

/** Luminosité relative WCAG (0-1) d'une couleur hex — pour un ratio de contraste conforme. */
function hex_relative_luminance(string $hex): float
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return 0.5;
    }
    $channel = function (int $c): float {
        $c /= 255;
        return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    };
    $r = $channel(hexdec(substr($hex, 0, 2)));
    $g = $channel(hexdec(substr($hex, 2, 2)));
    $b = $channel(hexdec(substr($hex, 4, 2)));
    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
}

/** Ratio de contraste WCAG entre deux couleurs hex (1 = aucun contraste, 21 = noir sur blanc). */
function hex_contrast_ratio(string $hexA, string $hexB): float
{
    $lA = hex_relative_luminance($hexA);
    $lB = hex_relative_luminance($hexB);
    $lighter = max($lA, $lB);
    $darker = min($lA, $lB);
    return ($lighter + 0.05) / ($darker + 0.05);
}

/**
 * Réduit un nom d'hôte à son domaine (retire "www." et tout autre sous-domaine, ex.
 * "fr.aliexpress.com" -> "aliexpress.com"). Garde 3 niveaux pour les suffixes à deux parties
 * courants (ex. "boutique.amazon.co.uk" -> "amazon.co.uk") plutôt que de les tronquer à "co.uk".
 */
function strip_subdomains(string $host): string
{
    $labels = explode('.', $host);
    if (count($labels) <= 2) {
        return $host;
    }
    $tld = strtolower($labels[count($labels) - 1]);
    $sld = strtolower($labels[count($labels) - 2]);
    $twoPartTlds = ['co', 'com', 'org', 'net', 'gov', 'edu', 'ac', 'mil'];
    $keep = (strlen($tld) === 2 && in_array($sld, $twoPartTlds, true)) ? 3 : 2;
    return implode('.', array_slice($labels, -$keep));
}

/**
 * Affiche un champ fournisseur : si la valeur est une URL (ex. lien produit collé depuis
 * une boutique en ligne), affiche seulement le nom de domaine en lien cliquable vers cette
 * URL. Sinon, affiche le texte tel quel.
 */
function fournisseur_display(?string $value): string
{
    if (!$value) {
        return '—';
    }
    if (!filter_var($value, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $value)) {
        return h($value);
    }
    $host = parse_url($value, PHP_URL_HOST);
    if (!$host) {
        return h($value);
    }
    $host = strip_subdomains($host);
    return sprintf(
        '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
        h($value),
        h($host)
    );
}

/**
 * Clé et libellé de regroupement d'un fournisseur (vue "par fournisseur" de Pièces & coûts) : une
 * URL produit se ramène à son nom de domaine sans sous-domaine (comme fournisseur_display()), pour
 * que deux fiches du même site tombent dans le même groupe ; un nom libre se compare sans tenir
 * compte de la casse ni des espaces en trop. Fournisseur vide : clé '' (groupe "Sans fournisseur").
 * @return array{0:string,1:string} [clé de regroupement, libellé affiché]
 */
function fournisseur_groupe(?string $value): array
{
    $value = trim((string)$value);
    if ($value === '') {
        return ['', __('Sans fournisseur')];
    }
    if (filter_var($value, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $value)) {
        $host = parse_url($value, PHP_URL_HOST);
        if ($host) {
            $host = strip_subdomains($host);
            return [mb_strtolower($host), $host];
        }
    }
    return [mb_strtolower(preg_replace('/\s+/', ' ', $value)), $value];
}

/**
 * Icône SVG en ligne (jeu Lucide, licence ISC — https://lucide.dev).
 * Trait "currentColor" : hérite la couleur du texte environnant.
 */
function icon(string $name, string $class = ''): string
{
    static $paths = [
        'locate' => '<line x1="2" x2="5" y1="12" y2="12" /><line x1="19" x2="22" y1="12" y2="12" /><line x1="12" x2="12" y1="2" y2="5" /><line x1="12" x2="12" y1="19" y2="22" /><circle cx="12" cy="12" r="7" /><circle cx="12" cy="12" r="3" />',
        'ellipsis' => '<circle cx="12" cy="12" r="1.6" /><circle cx="19" cy="12" r="1.6" /><circle cx="5" cy="12" r="1.6" />',
        'heart' => '<path d="M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5" />',
        'mail' => '<rect width="20" height="16" x="2" y="4" rx="2" /><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />',
        'phone' => '<path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384" />',
        'globe' => '<circle cx="12" cy="12" r="10" /><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" /><path d="M2 12h20" />',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />',
        'columns-2' => '<rect width="18" height="18" x="3" y="3" rx="2" /><path d="M12 3v18" />',
        'shuffle' => '<path d="m18 14 4 4-4 4" /><path d="m18 2 4 4-4 4" /><path d="M2 18h1.973a4 4 0 0 0 3.3-1.7l5.454-8.6a4 4 0 0 1 3.3-1.7H22" /><path d="M2 6h1.972a4 4 0 0 1 3.6 2.2" /><path d="M22 18h-6.041a4 4 0 0 1-3.3-1.8l-.359-.45" />',
        'play' => '<path d="M5 5a2 2 0 0 1 3.008-1.728l11.997 6.998a2 2 0 0 1 .003 3.458l-12 7A2 2 0 0 1 5 19z" />',
        'pause' => '<rect x="14" y="3" width="5" height="18" rx="1" /><rect x="5" y="3" width="5" height="18" rx="1" />',
        'pencil' => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z" /><path d="m15 5 4 4" />',
        'sparkles' => '<path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z" /><path d="M20 2v4" /><path d="M22 4h-4" /><circle cx="4" cy="20" r="2" />',
        'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" /><circle cx="12" cy="12" r="3" />',
        'eye-off' => '<path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" /><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" /><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143" /><path d="m2 2 20 20" />',
        'trash-2' => '<path d="M10 11v6" /><path d="M14 11v6" /><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" /><path d="M3 6h18" /><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />',
        'save' => '<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" /><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7" /><path d="M7 3v4a1 1 0 0 0 1 1h7" />',
        'grip-vertical' => '<circle cx="9" cy="12" r="1" /><circle cx="9" cy="5" r="1" /><circle cx="9" cy="19" r="1" /><circle cx="15" cy="12" r="1" /><circle cx="15" cy="5" r="1" /><circle cx="15" cy="19" r="1" />',
        'more-vertical' => '<circle cx="12" cy="12" r="1" /><circle cx="12" cy="5" r="1" /><circle cx="12" cy="19" r="1" />',
        'layout-dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1" /><rect width="7" height="5" x="14" y="3" rx="1" /><rect width="7" height="9" x="14" y="12" rx="1" /><rect width="7" height="5" x="3" y="16" rx="1" />',
        'paint-roller' => '<rect width="16" height="6" x="2" y="2" rx="2" /><path d="M10 16v-2a2 2 0 0 1 2-2h8a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" /><rect width="4" height="6" x="8" y="16" rx="1" />',
        'thermometer' => '<path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z" />',
        'scroll' => '<path d="M19 17V5a2 2 0 0 0-2-2H4" /><path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3" />',
        'layers' => '<path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z" /><path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12" /><path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17" />',
        'list-checks' => '<path d="M13 5h8" /><path d="M13 12h8" /><path d="M13 19h8" /><path d="m3 17 2 2 4-4" /><path d="m3 7 2 2 4-4" />',
        'shopping-cart' => '<path d="m2.05 2.05 1.099-.028a1 1 0 0 1 1.008.815l2.69 14.347A1 1 0 0 0 7.83 18H18" /><path d="M4.563 5h16.435a1 1 0 0 1 .981 1.204l-1.026 6.226A2 2 0 0 1 18.962 14H6.25" /><circle cx="18" cy="20" r="2" /><circle cx="8" cy="20" r="2" />',
        'package' => '<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z" /><path d="M12 22V12" /><polyline points="3.29 7 12 12 20.71 7" /><path d="m7.5 4.27 9 5.15" />',
        'euro' => '<path d="M4 10h12" /><path d="M4 14h9" /><path d="M19 6a7.7 7.7 0 0 0-5.2-2A7.9 7.9 0 0 0 6 12c0 4.4 3.5 8 7.8 8 2 0 3.8-.8 5.2-2" />',
        'piggy-bank' => '<path d="M11 17h3v2a1 1 0 0 0 1 1h2a1 1 0 0 0 1-1v-3a3.16 3.16 0 0 0 2-2h1a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1h-1a5 5 0 0 0-2-4V3a4 4 0 0 0-3.2 1.6l-.3.4H11a6 6 0 0 0-6 6v1a5 5 0 0 0 2 4v3a1 1 0 0 0 1 1h2a1 1 0 0 0 1-1z" /><path d="M16 10h.01" /><path d="M2 8v1a2 2 0 0 0 2 2h1" />',
        'trending-up' =>'<path d="M16 7h6v6" /><path d="m22 7-8.5 8.5-5-5L2 17" />',
        'truck' => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2" /><path d="M15 18H9" /><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14" /><circle cx="17" cy="18" r="2" /><circle cx="7" cy="18" r="2" />',
        'settings' => '<path d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915" /><circle cx="12" cy="12" r="3" />',
        'tent' => '<path d="M3.5 21 14 3" /><path d="M20.5 21 10 3" /><path d="M15.5 21 12 15l-3.5 6" /><path d="M2 21h20" />',
        'party-popper' => '<path d="M5.8 11.3 2 22l10.7-3.79" /><path d="M4 3h.01" /><path d="M22 8h.01" /><path d="M15 2h.01" /><path d="M22 20h.01" /><path d="m22 2-2.24.75a2.9 2.9 0 0 0-1.96 3.12c.1.86-.57 1.63-1.45 1.63h-.38c-.86 0-1.6.6-1.76 1.44L14 10" /><path d="m22 13-.82-.33c-.86-.34-1.82.2-1.98 1.11c-.11.7-.72 1.22-1.43 1.22H17" /><path d="m11 2 .33.82c.34.86-.2 1.82-1.11 1.98C9.52 4.9 9 5.52 9 6.23V7" /><path d="M11 13c1.93 1.93 2.83 4.17 2 5-.83.83-3.07-.07-5-2-1.93-1.93-2.83-4.17-2-5 .83-.83 3.07.07 5 2Z" />',
        'check-circle' => '<path d="M21.801 10A10 10 0 1 1 17 3.335" /><path d="m9 11 3 3L22 4" />',
        'x-circle' => '<circle cx="12" cy="12" r="10" /><path d="m15 9-6 6" /><path d="m9 9 6 6" />',
        'prio-bas' => '<path d="M12 5v14" /><path d="m19 12-7 7-7-7" />',
        'prio-moyen' => '<path d="M5 9h14" /><path d="M5 15h14" />',
        'prio-haut' => '<path d="M12 19V5" /><path d="m5 12 7-7 7 7" />',
        'prio-urgent' => '<path d="M12 5v9" /><path d="M12 19h.01" />',
        'zoom-in' => '<circle cx="11" cy="11" r="8" /><path d="m21 21-4.34-4.34" /><path d="M11 8v6" /><path d="M8 11h6" />',
        'chevron-right' => '<path d="m9 18 6-6-6-6" />',
        'chevron-left' => '<path d="m15 18-6-6 6-6" />',
        'chevron-down' => '<path d="m6 9 6 6 6-6" />',
        'chevrons-down-up' => '<path d="m7 20 5-5 5 5" /><path d="m7 4 5 5 5-5" />',
        'chevrons-up-down' => '<path d="m7 15 5 5 5-5" /><path d="m7 9 5-5 5 5" />',
        'log-out' => '<path d="m16 17 5-5-5-5" /><path d="M21 12H9" /><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />',
        'van' => '<path d="M13 6v5a1 1 0 0 0 1 1h6.102a1 1 0 0 1 .712.298l.898.91a1 1 0 0 1 .288.702V17a1 1 0 0 1-1 1h-3" /><path d="M5 18H3a1 1 0 0 1-1-1V8a2 2 0 0 1 2-2h12c1.1 0 2.1.8 2.4 1.8l1.176 4.2" /><path d="M9 18h5" /><circle cx="16" cy="18" r="2" /><circle cx="7" cy="18" r="2" />',
        'pencil-ruler' => '<path d="M13 7 8.7 2.7a2.41 2.41 0 0 0-3.4 0L2.7 5.3a2.41 2.41 0 0 0 0 3.4L7 13" /><path d="m8 6 2-2" /><path d="m18 16 2-2" /><path d="m17 11 4.3 4.3c.94.94.94 2.46 0 3.4l-2.6 2.6c-.94.94-2.46.94-3.4 0L11 17" /><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z" /><path d="m15 5 4 4" />',
        'search' => '<path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" />',
        'calendar' => '<path d="M8 2v4" /><path d="M16 2v4" /><rect width="18" height="18" x="3" y="4" rx="2" /><path d="M3 10h18" />',
        'refresh-cw' => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8" /><path d="M21 3v5h-5" /><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16" /><path d="M8 16H3v5" />',
        'unplug' => '<path d="m19 5 3-3" /><path d="m2 22 3-3" /><path d="M6.3 20.3a2.4 2.4 0 0 0 3.4 0L12 18l-6-6-2.3 2.3a2.4 2.4 0 0 0 0 3.4Z" /><path d="M7.5 13.5 10 11" /><path d="M10.5 16.5 13 14" /><path d="m12 6 6 6 2.3-2.3a2.4 2.4 0 0 0 0-3.4l-2.6-2.6a2.4 2.4 0 0 0-3.4 0Z" />',
        'power' => '<path d="M12 2v10" /><path d="M18.4 6.6a9 9 0 1 1-12.77.04" />',
        'circle-check' => '<circle cx="12" cy="12" r="10" /><path d="m9 12 2 2 4-4" />',
        'clipboard-check' => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1" /><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" /><path d="m9 14 2 2 4-4" />',
        'printer' => '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6" /><rect x="6" y="14" width="12" height="8" rx="1" />',
        'timer' => '<line x1="10" x2="14" y1="2" y2="2" /><line x1="12" x2="15" y1="14" y2="11" /><circle cx="12" cy="14" r="8" />',
        'shield-check' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" /><path d="m9 12 2 2 4-4" />',
        'lock-open' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0 1 9.9-1" />',
        'undo-2' => '<path d="M9 14 4 9l5-5" /><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11" />',
        'redo-2' => '<path d="m15 14 5-5-5-5" /><path d="M20 9H9.5A5.5 5.5 0 0 0 4 14.5A5.5 5.5 0 0 0 9.5 20H13" />',
        'save-as' => '<g transform="scale(.76)"><path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" /><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7" /><path d="M7 3v4a1 1 0 0 0 1 1h7" /></g><circle cx="17.2" cy="17.2" r="6.4" stroke="none" style="fill:var(--surface, #fff)" /><g transform="translate(11.2 11.2) scale(.5)" stroke-width="3"><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z" /><path d="m15 5 4 4" /></g>',
        'scissors' => '<circle cx="6" cy="6" r="3" /><path d="M8.12 8.12 12 12" /><path d="M20 4 8.12 15.88" /><circle cx="6" cy="18" r="3" /><path d="M14.8 14.8 20 20" />',
        'tag' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z" /><circle cx="7.5" cy="7.5" r=".5" fill="currentColor" />',
        'rotate-cw' => '<path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8" /><path d="M21 3v5h-5" />',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" />',
        'help-circle' => '<circle cx="12" cy="12" r="10" /><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" /><path d="M12 17h.01" />',
        'image' => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2" /><circle cx="9" cy="9" r="2" /><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />',
        'menu' => '<line x1="4" x2="20" y1="6" y2="6" /><line x1="4" x2="20" y1="12" y2="12" /><line x1="4" x2="20" y1="18" y2="18" />',
        'x' => '<path d="M18 6 6 18" /><path d="m6 6 12 12" />',
        'arrow-up-circle' => '<circle cx="12" cy="12" r="10" /><path d="m16 12-4-4-4 4" /><path d="M12 16V8" />',
        'upload' => '<path d="M12 3v12" /><path d="m17 8-5-5-5 5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />',
        'sun' => '<circle cx="12" cy="12" r="4" /><path d="M12 2v2" /><path d="M12 20v2" /><path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" /><path d="M2 12h2" /><path d="M20 12h2" /><path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />',
        'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />',
        'bookmark' => '<path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" />',
        'external-link' => '<path d="M15 3h6v6" /><path d="M10 14 21 3" /><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />',
        'gauge' => '<path d="m12 14 4-4" /><path d="M3.34 19a10 10 0 1 1 17.32 0" />',
        'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.106-3.105c.32-.322.863-.22.983.218a6 6 0 0 1-8.259 7.057l-7.91 7.91a1 1 0 0 1-2.999-3l7.91-7.91a6 6 0 0 1 7.057-8.259c.438.12.54.662.219.984z" />',
        'zap' => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z" />',
        'flame' => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z" />',
        'fan' => '<path d="M10.827 16.379a6.082 6.082 0 0 1-8.618-7.002l5.412 1.45a6.082 6.082 0 0 1 7.002-8.618l-1.45 5.412a6.082 6.082 0 0 1 8.618 7.002l-5.412-1.45a6.082 6.082 0 0 1-7.002 8.618l1.45-5.412Z" /><path d="M12 12v.01" />',
        'heater' => '<path d="M11 8c2-3-2-3 0-6" /><path d="M15.5 8c2-3-2-3 0-6" /><path d="M6 10h.01" /><path d="M6 14h.01" /><path d="M10 16v-4" /><path d="M14 16v-4" /><path d="M18 16v-4" /><path d="M20 6a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2" /><path d="M5 20v2" /><path d="M19 20v2" />',
        'lightbulb' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5" /><path d="M9 18h6" /><path d="M10 22h4" />',
        'droplet' => '<path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z" />',
        'zap-off' => '<path d="M10.513 4.856 13.12 2.17a.5.5 0 0 1 .86.46l-1.377 4.317" /><path d="M15.656 10H20a1 1 0 0 1 .78 1.63l-1.72 1.773" /><path d="M16.273 16.273 10.88 21.83a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14H4a1 1 0 0 1-.78-1.63l4.507-4.643" /><path d="m2 2 20 20" />',
        'wind' => '<path d="M12.8 19.6A2 2 0 1 0 14 16H2" /><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2" /><path d="M9.8 4.4A2 2 0 1 1 11 8H2" />',
        'plus' => '<path d="M5 12h14" /><path d="M12 5v14" />',
        'notepad-text' => '<path d="M8 2v4" /><path d="M12 2v4" /><path d="M16 2v4" /><rect width="16" height="18" x="4" y="4" rx="2" /><path d="M8 10h6" /><path d="M8 14h8" /><path d="M8 18h5" />',
        'cable' => '<path d="M17 19a1 1 0 0 1-1-1v-2a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2a1 1 0 0 1-1 1z" /><path d="M17 21v-2" /><path d="M19 14V6.5a1 1 0 0 0-7 0v11a1 1 0 0 1-7 0V10" /><path d="M21 21v-2" /><path d="M3 5V3" /><path d="M4 10a2 2 0 0 1-2-2V6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2a2 2 0 0 1-2 2z" /><path d="M7 5V3" />',
        'plug-zap' => '<path d="M6.3 20.3a2.4 2.4 0 0 0 3.4 0L12 18l-6-6-2.3 2.3a2.4 2.4 0 0 0 0 3.4Z" /><path d="m2 22 3-3" /><path d="M7.5 13.5 10 11" /><path d="M10.5 16.5 13 14" /><path d="m18 3-4 4h6l-4 4" />',
        'battery-charging' => '<path d="m11 7-3 5h4l-3 5" /><path d="M14.856 6H16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.935" /><path d="M22 14v-4" /><path d="M5.14 18H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h2.936" />',
        'diameter' => '<circle cx="19" cy="19" r="2" /><circle cx="5" cy="5" r="2" /><path d="M6.48 3.66a10 10 0 0 1 13.86 13.86" /><path d="m6.41 6.41 11.18 11.18" /><path d="M3.66 6.48a10 10 0 0 0 13.86 13.86" />',
        'weight' => '<circle cx="12" cy="5" r="3" /><path d="M6.5 8a2 2 0 0 0-1.905 1.46L2.1 18.5A2 2 0 0 0 4 21h16a2 2 0 0 0 1.925-2.54L19.4 9.5A2 2 0 0 0 17.48 8Z" />',
        'weight-off' => '<circle cx="12" cy="5" r="3" /><path d="M6.5 8a2 2 0 0 0-1.905 1.46L2.1 18.5A2 2 0 0 0 4 21h16a2 2 0 0 0 1.925-2.54L19.4 9.5A2 2 0 0 0 17.48 8Z" /><path d="m2 2 20 20" />',
        'bell' => '<path d="M10.268 21a2 2 0 0 0 3.464 0" /><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326" />',
        'check' => '<path d="M20 6 9 17l-5-5" />',
        'ban' => '<circle cx="12" cy="12" r="10" /><path d="m4.9 4.9 14.2 14.2" />',
        'circle' => '<circle cx="12" cy="12" r="10" />',
        'map-pin' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0" /><circle cx="12" cy="10" r="3" />',
        'navigation' => '<polygon points="3 11 22 2 13 21 11 13 3 11" />',
        'folder' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />',
        'bed-double' => '<path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8" /><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4" /><path d="M12 4v6" /><path d="M2 18h20" />',
        'alert-triangle' =>'<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" /><path d="M12 9v4" /><path d="M12 17h.01" />',
        'copy' => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2" /><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" />',
        'archive' => '<rect width="20" height="5" x="2" y="3" rx="1" /><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8" /><path d="M10 12h4" />',
        'palette' => '<path d="M12 22a1 1 0 0 1 0-20 10 9 0 0 1 10 9 5 5 0 0 1-5 5h-2.25a1.75 1.75 0 0 0-1.4 2.8l.3.4a1.75 1.75 0 0 1-1.4 2.8z" /><circle cx="13.5" cy="6.5" r=".5" /><circle cx="17.5" cy="10.5" r=".5" /><circle cx="6.5" cy="12.5" r=".5" /><circle cx="8.5" cy="7.5" r=".5" />',
        'pin' => '<path d="M12 17v5" /><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z" />',
        'layout-grid' => '<rect width="7" height="7" x="3" y="3" rx="1" /><rect width="7" height="7" x="14" y="3" rx="1" /><rect width="7" height="7" x="14" y="14" rx="1" /><rect width="7" height="7" x="3" y="14" rx="1" />',
        'file-text' => '<path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z" /><path d="M14 2v5a1 1 0 0 0 1 1h5" /><path d="M10 9H8" /><path d="M16 13H8" /><path d="M16 17H8" />',
        'file-plus' =>'<path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z" /><path d="M14 2v5a1 1 0 0 0 1 1h5" /><path d="M9 15h6" /><path d="M12 18v-6" />',
        'folder-open' => '<path d="m6 14 1.5-2.9A2 2 0 0 1 9.24 10H20a2 2 0 0 1 1.94 2.5l-1.54 6a2 2 0 0 1-1.95 1.5H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3.9a2 2 0 0 1 1.69.9l.81 1.2a2 2 0 0 0 1.67.9H18a2 2 0 0 1 2 2v2" />',
        'chart-gantt' => '<path d="M10 6h8" /><path d="M12 16h6" /><path d="M3 3v16a2 2 0 0 0 2 2h16" /><path d="M8 11h7" />',
        'id-card' => '<path d="M16 10h2" /><path d="M16 14h2" /><path d="M6.17 15a3 3 0 0 1 5.66 0" /><circle cx="9" cy="11" r="2" /><rect x="2" y="5" width="20" height="14" rx="2" />',
        'list' => '<path d="M3 5h.01" /><path d="M3 12h.01" /><path d="M3 19h.01" /><path d="M8 5h13" /><path d="M8 12h13" /><path d="M8 19h13" />',
        'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" /><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />',
    ];
    $inner = $paths[$name] ?? '';
    $classes = trim('icon ' . $class);
    return sprintf(
        '<svg class="%s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>',
        h($classes),
        $inner
    );
}

/**
 * Couleurs du logo pilotées par le thème (voir app_logo() plus bas), en repli sur leur valeur
 * d'origine : hex d'origine dans le SVG => nom de la variable CSS à utiliser à la place.
 * Volontairement en dehors du fichier SVG lui-même (contrairement à un premier essai) : les
 * fichiers sources (assets/logo-horizontal.svg, assets/logo-vertical.svg) sont retouchés à la
 * main dans un logiciel de dessin vectoriel, qui ne comprend pas var(...) et réécrit tout le
 * <style> à l'export — un fill: var(--primary, ...) écrit dans le fichier ne survit donc pas au
 * prochain aller-retour (constaté : réexporté à nouveau, les classes concernées disparaissaient
 * purement et simplement, tout le dessin retombait en noir par défaut). En substituant plutôt
 * ces couleurs après coup, au chargement du fichier, les .svg peuvent rester des fichiers
 * normaux, réexportables à volonté sans rien casser ; seule la couleur affichée doit rester
 * strictement identique à celle du fichier d'origine (id, forme, tout le reste) pour que la
 * substitution retrouve les bonnes valeurs après une future retouche.
 */
const APP_LOGO_THEME_COLORS = [
    '#a4d1b6' => '--primary',       // Carrosserie + signature : couleur principale personnalisable.
    '#415449' => '--primary-dark',  // Ombrage de la carrosserie : dérivé de la couleur principale.
    '#f2f0eb' => '--bg',            // Vitrage : couleur de fond personnalisable.
    // Nom "Vantastik" (logo vertical) : gris quasi noir figé à l'origine, mais c'est ici le texte
    // principal du logo (pas un simple détail d'icône comme les autres gris/noirs du dessin,
    // volontairement non touchés) — sur --surface (carte de connexion...), illisible en thème
    // sombre s'il restait figé en noir. var(--text) suit le thème comme prévu pour du texte.
    '#191919' => '--text',
];

/**
 * Logo de l'application — deux fichiers sources (assets/logo-horizontal.svg : icône + signature,
 * pour les espaces larges et bas comme la barre du haut ; assets/logo-vertical.svg : icône + nom
 * "Vantastik" + signature empilés, pour les espaces plus étroits et hauts comme les écrans de
 * connexion/onboarding — le nom et la signature font donc partie du dessin, pas la peine de les
 * répéter en texte à côté). Les couleurs personnalisables (voir APP_LOGO_THEME_COLORS ci-dessus)
 * sont substituées après lecture du fichier, jamais écrites dans le fichier lui-même. Lu et
 * réinjecté inline dans le HTML plutôt que chargé via <img src="..."> : un <img> ouvre un
 * contexte de rendu isolé qui n'a jamais accès aux variables CSS de la page (var(--primary) n'y
 * résoudrait vers rien), donc pas moyen de suivre le thème clair/sombre ni une personnalisation
 * de couleur (Paramètres > Personnalisation) sans que son contenu fasse partie du DOM de la page.
 * Mis en cache en mémoire (static, par variante) : app_logo() est appelée plusieurs fois sur
 * certaines pages (ex. aperçu clair/sombre dans Paramètres), pas la peine de relire/retraiter le
 * fichier à chaque fois. Les id= du fichier source sont retirés pour éviter des doublons dans le
 * DOM si le logo apparaît plusieurs fois sur une même page.
 */
function app_logo(string $variant = 'horizontal', string $class = ''): string
{
    static $sources = [];
    // Variante anglaise du logo (signature traduite) : fichiers assets/logo-*-en.svg, mêmes couleurs.
    $suffixe = I18n::lang() === 'en' ? '-en' : '';
    $cle = $variant . $suffixe;
    if (!isset($sources[$cle])) {
        $file = in_array($variant, ['horizontal', 'vertical'], true) ? $variant : 'horizontal';
        $svg = @file_get_contents(project_root() . "/assets/logo-$file$suffixe.svg");
        if ($svg === false && $suffixe !== '') {
            $svg = file_get_contents(project_root() . "/assets/logo-$file.svg");
        }
        if ($svg !== false) {
            $svg = preg_replace('/\sid="[^"]*"/', '', $svg);
            foreach (APP_LOGO_THEME_COLORS as $hex => $var) {
                $svg = (string)preg_replace(
                    '/' . preg_quote($hex, '/') . '/i',
                    "var($var, $hex)",
                    $svg
                );
            }
        }
        $sources[$cle] = $svg !== false ? $svg : '';
    }

    $classes = trim('app-logo ' . $class);
    return (string)preg_replace('/<svg\b/', '<svg class="' . h($classes) . '" aria-hidden="true" focusable="false"', $sources[$cle], 1);
}

/** Bande bleue gauche d'une plaque SIV française (étoiles + "F"), partagée par le champ du formulaire véhicule et la carte du tableau de bord. */
function plaque_band_svg(): string
{
    return <<<'SVG'
<svg viewBox="0 0 167.47 401.24" xmlns="http://www.w3.org/2000/svg">
<path fill="#005ace" d="M20.6,0h146.87v401.24H20.6c-11.37,0-20.6-9.23-20.6-20.6V20.6C0,9.23,9.23,0,20.6,0Z"/>
<path fill="#ffde00" d="M84.05,49.66l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.15c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.15c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M56.22,58.17l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.15c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.15c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M111.88,58.17l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.15c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.15c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M27.82,101.48l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.14c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.14c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M140.28,101.48l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.14c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.14c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M35.97,77.25l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.14c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.14c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M132.13,77.25l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.14c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.14c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M84.05,161.72l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.15c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.15c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M56.22,155.14l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.14c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.14c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M111.88,155.14l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.14c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.14c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M35.97,133.28l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.14c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.14c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#ffde00" d="M132.13,133.28l1.86,3.77c.05.1.15.18.27.19l4.16.6c.29.04.4.4.19.6l-3.02,2.93c-.08.08-.12.2-.1.31l.72,4.14c.05.29-.25.51-.51.37l-3.72-1.96c-.1-.05-.23-.05-.33,0l-3.72,1.96c-.26.14-.56-.08-.51-.37l.72-4.14c.02-.11-.02-.23-.1-.31l-3.02-2.93c-.21-.2-.09-.56.19-.6l4.16-.6c.11-.02.21-.09.27-.19l1.86-3.77c.13-.26.5-.26.63,0Z"/>
<path fill="#fff" d="M63.11,292.14h41.26v11.44h-27.55v22.11h25.66v11.25h-25.66v33.34h-13.71v-78.15Z"/>
</svg>
SVG;
}

/** Plaque d'immatriculation en lecture seule (même apparence que le champ du formulaire véhicule). */
function plaque_html(string $plaque, string $class = ''): string
{
    return '<span class="plaque-wrap plaque-static ' . h($class) . '" aria-label="' . __f("Plaque d'immatriculation %s", h($plaque)) . '">'
        . '<span class="plaque-band plaque-band-left" aria-hidden="true">' . plaque_band_svg() . '</span>'
        . '<span class="plaque-text">' . h($plaque) . '</span>'
        . '<span class="plaque-band plaque-band-right" aria-hidden="true"></span>'
        . '</span>';
}

/**
 * Rend une liste d'entrées de changelog (voir parse_changelog()) en HTML, une entrée pliable par
 * version — seule la plus récente (la première, les entrées étant déjà triées de la plus récente
 * à la plus ancienne) est dépliée par défaut.
 */
function changelog_html(array $entries): string
{
    if (!$entries) {
        return '<p class="text-muted">' . __h('Rien à afficher.') . '</p>';
    }
    $html = '';
    foreach ($entries as $i => $entry) {
        $html .= '<details class="changelog-entry"' . ($i === 0 ? ' open' : '') . '>';
        $html .= '<summary>v' . h($entry['version']) . ' <span class="text-muted">— ' . h($entry['date']) . '</span></summary>';
        $html .= '<ul>';
        foreach ($entry['lignes'] as $ligne) {
            $html .= '<li>' . h(__(ltrim($ligne, "- \t"))) . '</li>';
        }
        $html .= '</ul></details>';
    }
    return $html;
}

function euros(float|int|string|null $value): string
{
    $value = (float)($value ?? 0);
    if (I18n::lang() === 'en') {
        return ($value < 0 ? '-' : '') . '€' . number_format(abs($value), 2, '.', ',');
    }
    return number_format($value, 2, ',', ' ') . ' €';
}

function pct(float|int|string|null $value, int $decimals = 0): string
{
    return format_number($value, $decimals) . (I18n::lang() === 'en' ? '%' : ' %');
}

/** Date au format choisi dans les réglages (nom historique : voir format_date() dans I18n.php). */
function french_date(?string $isoDate): string
{
    return format_date($isoDate);
}

function redirect(string $path): never
{
    header('Location: ' . base_path() . $path);
    exit;
}

/**
 * Chemin + query string de la requête courante, sans le préfixe base_path() (même convention
 * que redirect() et que $currentPath dans layout.php) : sert à faire revenir l'utilisateur sur
 * la même page (tri, filtres, vue) après un ajout/modif/suppression au lieu de réinitialiser.
 */
function current_path_with_query(): string
{
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
    $base = base_path();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    return $uri === '' ? '/' : $uri;
}

/**
 * Valide une URL de "retour" postée en champ caché (_retour) avant de l'utiliser comme cible
 * de redirection : doit rester un chemin relatif commençant par l'un de $prefix (une seule chaîne
 * dans la plupart des cas ; un tableau pour une action éditable depuis plusieurs pages — ex. le
 * poids d'une pièce, modifiable aussi bien depuis /pieces que /repartition-masses), jamais une URL
 * absolue ou protocol-relative, pour ne pas ouvrir de redirection arbitraire via un champ de formulaire.
 * @param string|array<int,string> $prefix
 */
function safe_retour(string|array $prefix, string $fallback): string
{
    $retour = post_str('_retour');
    if ($retour === null || str_starts_with($retour, '//')) {
        return $fallback;
    }
    $prefixes = is_array($prefix) ? $prefix : [$prefix];
    $matchPrefix = false;
    foreach ($prefixes as $p) {
        if (str_starts_with($retour, $p)) {
            $matchPrefix = true;
            break;
        }
    }
    if (!$matchPrefix) {
        return $fallback;
    }
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $retour)) {
        return $fallback;
    }
    return $retour;
}

/**
 * Signale qu'un champ précis d'un enregistrement précis a échoué une validation (ex. cohérence de
 * dates), pour le surligner en rouge après redirection — en plus du toast Flash, qui dit quoi mais
 * pas où. Un seul slot (pas de tableau) : une erreur de validation bloque déjà la redirection avant
 * qu'une deuxième puisse survenir dans la même requête.
 */
function set_field_error(string $entite, int $id, string $champ): void
{
    $_SESSION['field_error'] = ['entite' => $entite, 'id' => $id, 'champ' => $champ];
}

/**
 * Récupère et vide l'erreur de champ signalée par set_field_error() (même convention que
 * Flash::pull() : lue une seule fois, pour ne pas resurgir sur un rechargement ultérieur sans
 * rapport). À appeler une fois par affichage de page, pas à chaque champ — le résultat se compare
 * ensuite champ par champ (voir livraisons/index.php).
 */
function pull_field_error(): ?array
{
    $erreur = $_SESSION['field_error'] ?? null;
    unset($_SESSION['field_error']);
    return $erreur;
}

/** Vrai si l'erreur récupérée via pull_field_error() concerne précisément ce champ. */
function field_error_matches(?array $erreur, string $entite, int $id, string $champ): bool
{
    return $erreur !== null && $erreur['entite'] === $entite && $erreur['id'] === $id && $erreur['champ'] === $champ;
}

/**
 * Chemin de base de l'application dans l'URL, ex. '' si installée à la racine du domaine,
 * '/van' si installée dans un sous-dossier (ex. https://exemple.fr/van/). Auto-détecté à
 * partir du script exécuté (fonctionne avec la réécriture .htaccess vers index.php), avec
 * une variable d'environnement BASE_PATH en secours si l'auto-détection ne convient pas.
 */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $override = getenv('BASE_PATH');
    if ($override !== false && $override !== '') {
        return $base = '/' . trim($override, '/');
    }

    $scriptDir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '')));
    return $base = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
}

/**
 * Réécrit les attributs href/action/src/data-reorder-url/data-photo commençant par "/" dans un bloc
 * HTML rendu, pour tenir compte d'une installation dans un sous-dossier (voir base_path()).
 * Ne fait rien si l'appli est installée à la racine du domaine (cas le plus courant).
 */
function rewrite_base_path(string $html): string
{
    $base = base_path();
    if ($base === '') {
        return $html;
    }
    return preg_replace(
        '#((?:href|action|src|data-reorder-url|data-photo)=")/(?!/)#',
        '$1' . $base . '/',
        $html
    );
}

/**
 * Écrit un .htaccess interdisant l'exécution de scripts dans un dossier d'upload, s'il n'existe
 * pas déjà. Défense en profondeur : même si seules de vraies images passent la validation à
 * l'upload, ce fichier bloque toute exécution si un fichier malveillant s'y retrouvait quand même.
 */
function uploads_dir_protect(string $dir): void
{
    $path = $dir . '/.htaccess';
    if (is_file($path)) {
        return;
    }
    $contents = <<<'HTACCESS'
<FilesMatch "\.(php|phtml|php\d|pht|phar|cgi|pl)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>
HTACCESS;
    @file_put_contents($path, $contents);
}

// Réglages WebP partagés par les uploads (galerie, photo véhicule) et par la migration de
// conversion des photos déjà présentes (voir Migrations.php) : qualité de la photo complète
// volontairement haute (la conversion vise à réduire le poids grâce au format, pas à dégrader
// l'image), dimension/qualité plus basses pour la vignette de vue liste.
const IMAGE_WEBP_QUALITY = 90;
const IMAGE_THUMB_MAX_DIM = 480;
const IMAGE_THUMB_QUALITY = 80;

/**
 * Charge une image (GD) depuis un fichier, réorientée d'après l'EXIF Orientation si besoin (les
 * JPEG de smartphone stockent souvent l'image "à plat" avec une simple métadonnée de rotation ;
 * comme la conversion en WebP ne conserve pas l'EXIF, la rotation doit être appliquée aux pixels
 * avant, sous peine de photos affichées de travers après conversion). Ne gère que les rotations
 * pures (3/6/8) : les orientations avec effet miroir (2/4/5/7) sont trop rares en pratique
 * (retouche manuelle) pour justifier le code de gestion des symétries.
 * @return \GdImage|false false si le type n'est pas géré ou si le décodage échoue.
 */
/** Convertit une valeur ini memory_limit ("128M", "1G", "-1"...) en octets ; -1 = illimité. */
function image_parse_memory_limit(string $value): int
{
    $value = trim($value);
    if ($value === '' || $value === '-1') {
        return -1;
    }
    $unit = strtolower(substr($value, -1));
    $number = (int)$value;
    return match ($unit) {
        'g' => $number * 1024 ** 3,
        'm' => $number * 1024 ** 2,
        'k' => $number * 1024,
        default => $number,
    };
}

/**
 * Augmente si besoin la limite mémoire PHP pour le reste de la requête avant de décoder $path
 * avec GD : imagecreatefromxxx() garde l'image entière décompressée en mémoire, et l'encodage
 * WebP qui suit (image_save_webp()) en a besoin tout autant — une limite par défaut de 128 Mo
 * suffit à peine à une photo de smartphone récent et peut être largement dépassée par une
 * illustration haute résolution récupérée depuis un site tiers (voir signet_download_image()).
 * Plafonnée à 512 Mo pour rester raisonnable même si les dimensions annoncées par le fichier
 * sont invraisemblables ; sans effet si la limite est déjà suffisante, déjà illimitée, ou si
 * l'hébergement interdit ini_set() (le décodage échouera alors comme avant plutôt que de
 * planter avec une erreur moins claire).
 */
function image_ensure_memory_for(string $path): void
{
    $size = @getimagesize($path);
    if ($size === false) {
        return;
    }
    $bits = $size['bits'] ?? 8;
    $channels = $size['channels'] ?? 4;
    // Formule empirique (reprise de wp_raise_memory_limit()) : GD garde en mémoire la
    // décompression ET une copie de travail pendant les opérations (rotation, redimensionnement,
    // encodage WebP) — mais ce calcul n'estime que le poids de l'image elle-même, pas le reste
    // déjà en mémoire à ce stade de la requête (bootstrap, session, résultats SQL...). Un plancher
    // de 256 Mo dès qu'un décodage a lieu absorbe cette part invisible plutôt que de recoller de
    // justesse au besoin théorique et retomber dans le même dépassement.
    $needed = (int)round(($size[0] * $size[1] * $bits * $channels / 8 + 65536) * 1.7);
    $needed = max($needed, 256 * 1024 * 1024);
    $needed = min($needed, 512 * 1024 * 1024);

    $currentBytes = image_parse_memory_limit((string)ini_get('memory_limit'));
    if ($currentBytes !== -1 && $needed > $currentBytes) {
        @ini_set('memory_limit', (string)$needed);
    }
}

function image_load_oriented(string $path, int $imageType): \GdImage|false
{
    image_ensure_memory_for($path);

    $img = match ($imageType) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
        IMAGETYPE_PNG => @imagecreatefrompng($path),
        IMAGETYPE_WEBP => @imagecreatefromwebp($path),
        default => false,
    };
    if (!$img) {
        return false;
    }
    if ($imageType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($path);
        $orientation = (int)($exif['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle !== 0) {
            $rotated = imagerotate($img, $angle, 0);
            if ($rotated !== false) {
                imagedestroy($img);
                $img = $rotated;
            }
        }
    }
    return $img;
}

/** Enregistre une image GD en WebP, en préservant la transparence (PNG notamment). */
function image_save_webp(\GdImage $img, string $path, int $quality): bool
{
    imagepalettetotruecolor($img);
    imagealphablending($img, true);
    imagesavealpha($img, true);
    return imagewebp($img, $path, $quality);
}

/**
 * Copie redimensionnée d'une image GD, sa plus grande dimension ramenée à $maxDim (jamais
 * agrandie) — pour générer une vignette de vue liste. Retourne l'image d'origine telle quelle
 * si elle est déjà assez petite (évite une copie inutile).
 */
function image_resized_copy(\GdImage $img, int $maxDim): \GdImage
{
    $width = imagesx($img);
    $height = imagesy($img);
    $largest = max($width, $height);
    if ($largest <= $maxDim) {
        return $img;
    }

    $ratio = $maxDim / $largest;
    $newWidth = max(1, (int)round($width * $ratio));
    $newHeight = max(1, (int)round($height * $ratio));

    $resized = imagecreatetruecolor($newWidth, $newHeight);
    imagealphablending($resized, false);
    imagesavealpha($resized, true);
    imagecopyresampled($resized, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    return $resized;
}

/**
 * Convertit en place un fichier image existant vers WebP (même dossier, extension remplacée),
 * pour les photos importées avant l'ajout de la conversion automatique à l'upload (voir
 * Migrations.php). Génère aussi la vignette correspondante si $thumbPath est fourni. Retourne
 * le nouveau chemin absolu, ou null si la conversion échoue (fichier manquant, décodage
 * impossible) — l'appelant laisse alors l'ancien fichier tel quel et retentera plus tard.
 */
function image_migrate_file_to_webp(string $fullPath, ?string $thumbPath = null): ?string
{
    if (!is_file($fullPath)) {
        return null;
    }
    $imageInfo = @getimagesize($fullPath);
    if ($imageInfo === false) {
        return null;
    }
    $img = image_load_oriented($fullPath, $imageInfo[2]);
    if ($img === false) {
        return null;
    }

    $newPath = preg_replace('/\.[a-zA-Z0-9]+$/', '', $fullPath) . '.webp';
    $saved = image_save_webp($img, $newPath, IMAGE_WEBP_QUALITY);

    if ($thumbPath !== null) {
        $thumb = image_resized_copy($img, IMAGE_THUMB_MAX_DIM);
        image_save_webp($thumb, $thumbPath, IMAGE_THUMB_QUALITY);
        if ($thumb !== $img) {
            imagedestroy($thumb);
        }
    }
    imagedestroy($img);

    if (!$saved) {
        return null;
    }
    if ($newPath !== $fullPath) {
        @unlink($fullPath);
    }
    return $newPath;
}

/**
 * Génère (ou régénère) la vignette d'une image existante, sans toucher au fichier d'origine —
 * pour une photo déjà en WebP mais dépourvue de vignette (ex. photos d'exemple fournies avec
 * l'appli avant l'ajout des vignettes, voir Migrations.php). Retourne false si le fichier
 * source est manquant ou illisible.
 */
function image_ensure_thumbnail(string $fullPath, string $thumbPath): bool
{
    if (!is_file($fullPath)) {
        return false;
    }
    $imageInfo = @getimagesize($fullPath);
    if ($imageInfo === false) {
        return false;
    }
    $img = image_load_oriented($fullPath, $imageInfo[2]);
    if ($img === false) {
        return false;
    }
    $thumb = image_resized_copy($img, IMAGE_THUMB_MAX_DIM);
    $saved = image_save_webp($thumb, $thumbPath, IMAGE_THUMB_QUALITY);
    if ($thumb !== $img) {
        imagedestroy($thumb);
    }
    imagedestroy($img);
    return $saved;
}

/**
 * Supprime du disque les fichiers liés à un véhicule — photo, photos de galerie, illustrations de
 * signets et leurs vignettes (sous-dossier thumbs/ du même dossier d'upload). À appeler AVANT de
 * supprimer la ligne du véhicule : les chemins ne vivent que dans la base, et ses lignes liées
 * partent avec lui (ON DELETE CASCADE). Un fichier encore référencé par un autre véhicule est
 * conservé.
 */
function vehicule_delete_files(PDO $pdo, int $vehiculeId): void
{
    $requetes = [
        'SELECT photo FROM vehicules WHERE id = ?',
        'SELECT chemin FROM galerie_photos WHERE vehicule_id = ?',
        'SELECT image FROM signets WHERE vehicule_id = ?',
    ];
    $autresUsages = [
        'SELECT COUNT(*) FROM vehicules WHERE photo = ? AND id <> ?',
        'SELECT COUNT(*) FROM galerie_photos WHERE chemin = ? AND vehicule_id <> ?',
        'SELECT COUNT(*) FROM signets WHERE image = ? AND vehicule_id <> ?',
    ];

    foreach ($requetes as $i => $sql) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$vehiculeId]);
        $verif = $pdo->prepare($autresUsages[$i]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $chemin) {
            if (!is_string($chemin) || !str_starts_with($chemin, '/uploads/') || str_contains($chemin, '..')) {
                continue;
            }
            $verif->execute([$chemin, $vehiculeId]);
            if ((int)$verif->fetchColumn() > 0) {
                continue;
            }
            $vignette = preg_replace('#^(/uploads/[^/]+/)#', '$1thumbs/', $chemin);
            foreach ([$chemin, $vignette] as $web) {
                $full = project_root() . $web;
                if (is_file($full)) {
                    unlink($full);
                }
            }
        }
    }
}

/**
 * URL absolue de l'appli (schéma + hôte + base_path()), ex. "https://exemple.fr" ou
 * "https://exemple.fr/van" — nécessaire au bookmarklet Signets (voir signet_bookmarklet_href()),
 * qui doit pouvoir rouvrir l'appli depuis n'importe quel autre site.
 */
function absolute_base_url(): string
{
    $scheme = request_is_https() ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    return $scheme . '://' . $host . base_path();
}

/** Détecte si la requête courante arrive en HTTPS (direct ou via un proxy/reverse-proxy standard). */
function request_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    return strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/** Valeur d'un champ POST, coupée aux espaces, ou null si vide. */
function post_str(string $key, ?string $default = null): ?string
{
    $v = trim((string)($_POST[$key] ?? ''));
    return $v === '' ? $default : $v;
}

function post_float(string $key, float $default = 0.0): float
{
    $v = str_replace(',', '.', (string)($_POST[$key] ?? ''));
    return is_numeric($v) ? (float)$v : $default;
}

function post_int(string $key, int $default = 0): int
{
    $v = (string)($_POST[$key] ?? '');
    return ctype_digit(ltrim($v, '-')) ? (int)$v : $default;
}

function post_bool(string $key): bool
{
    return !empty($_POST[$key]);
}

/**
 * Valeurs d'un filtre multi-sélection en GET (ex. ?statut[]=Commandé&statut[]=Livré), pour les
 * pages de liste (Tâches, Pièces & coûts, Livraisons). Accepte aussi une valeur simple (ancien
 * lien ?statut=Commandé, ou navigateur sans JS) pour rester compatible avec les URLs existantes.
 * @return string[]
 */
function get_filter_values(string $key): array
{
    $raw = $_GET[$key] ?? [];
    if (!is_array($raw)) {
        $raw = $raw === '' ? [] : [$raw];
    }
    $values = array_map('strval', $raw);
    return array_values(array_unique(array_filter($values, fn($v) => $v !== '')));
}

/** Variante entière de get_filter_values(), pour les filtres par id (catégorie, phase…). */
function get_filter_int_values(string $key): array
{
    $ids = [];
    foreach (get_filter_values($key) as $v) {
        if (ctype_digit($v)) {
            $ids[] = (int)$v;
        }
    }
    return array_values(array_unique($ids));
}

/** Entier positif d'un paramètre GET simple (ex. ?ajouter_piece=123), ou null si absent/invalide. */
function get_int_param(string $key): ?int
{
    $v = $_GET[$key] ?? '';
    return ctype_digit((string)$v) ? (int)$v : null;
}

/**
 * Ajoute une clause "colonne IN (...)" à un tableau WHERE/args existant, si $values n'est pas
 * vide — évite de répéter ce motif dans chaque contrôleur de liste filtrable.
 * @param list<string> $where
 * @param list<mixed> $args
 * @param list<int|string> $values
 */
function add_in_clause(array &$where, array &$args, string $column, array $values): void
{
    if (!$values) {
        return;
    }
    $where[] = $column . ' IN (' . implode(',', array_fill(0, count($values), '?')) . ')';
    array_push($args, ...$values);
}

/** Valeur d'un filtre de date en GET (format ISO attendu d'un <input type="date">), ou null. */
function get_filter_date(string $key): ?string
{
    $v = (string)($_GET[$key] ?? '');
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
}

/**
 * Ajoute une ou deux bornes de date ("colonne >= min" / "colonne <= max") à un tableau
 * WHERE/args existant — pour les filtres de période des pages de liste (Tâches, Livraisons).
 * @param list<string> $where
 * @param list<mixed> $args
 */
function add_date_range_clause(array &$where, array &$args, string $column, ?string $min, ?string $max): void
{
    if ($min !== null) {
        $where[] = "$column >= ?";
        $args[] = $min;
    }
    if ($max !== null) {
        $where[] = "$column <= ?";
        $args[] = $max;
    }
}

/** Retourne la liste de valeurs (valeur => couleur) d'un type de liste administrable. */
function listes_valeurs(string $type): array
{
    static $cache = [];
    if (isset($cache[$type])) {
        return $cache[$type];
    }
    $stmt = db()->prepare('SELECT valeur, couleur FROM listes_valeurs WHERE type = ? ORDER BY ordre, valeur');
    $stmt->execute([$type]);
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[$row['valeur']] = $row['couleur'];
    }
    return $cache[$type] = $result;
}

/** Blanc ou ardoise foncé, selon ce qui se lit le mieux sur un fond de couleur hex donnée. */
function couleur_texte_sur(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return '#ffffff';
    }
    $lin = fn(string $c) => (($v = hexdec($c) / 255) <= .03928) ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4;
    $lum = .2126 * $lin(substr($hex, 0, 2)) + .7152 * $lin(substr($hex, 2, 2)) + .0722 * $lin(substr($hex, 4, 2));
    return $lum > .45 ? '#1e293b' : '#ffffff';
}

function badge(string $type, ?string $valeur): string
{
    if (!$valeur) {
        return '<span class="badge badge-muted">—</span>';
    }
    $couleur = listes_valeurs($type)[$valeur] ?? '#64748b';
    return sprintf(
        '<span class="badge" style="--badge-color:%s">%s</span>',
        h($couleur),
        h(__($valeur))
    );
}

/**
 * Variante interactive de badge() : un <select> coloré comme le badge statique, dans un
 * mini-formulaire qui se soumet seul au changement — pour changer un statut directement dans un
 * tableau sans ouvrir la fiche complète. $action doit pointer vers un contrôleur dédié qui
 * recharge l'enregistrement existant et ne remplace que le statut avant de rappeler sa fonction
 * de sauvegarde habituelle (voir piece_update_statut() etc.), pour préserver tous les effets de
 * bord déjà attachés au changement de statut (ex. création automatique d'une livraison).
 */
function badge_select(string $type, string $valeur, string $action, string $champ = 'statut'): string
{
    $couleurs = listes_valeurs($type);
    $options = '';
    foreach ($couleurs as $option => $couleur) {
        $options .= sprintf(
            '<option value="%s" data-couleur="%s" %s>%s</option>',
            h($option),
            h($couleur),
            $option === $valeur ? 'selected' : '',
            h(__($option))
        );
    }
    $couleurActuelle = $couleurs[$valeur] ?? '#64748b';
    // Menu déroulant stylé par assets/app.js.
    $titre = $type === 'priorite' ? __h('Priorité') : __h('Statut');
    return sprintf(
        '<form method="post" action="%s" class="statut-inline-form">%s' .
        '<input type="hidden" name="_retour" value="%s">' .
        '<span class="badge-select-wrap" style="--badge-color:%5$s">' .
        '<select name="%4$s" class="badge-select" style="--badge-color:%5$s" data-titre="%6$s" aria-label="%6$s" onchange="this.form.submit()">%7$s</select>' .
        '</span></form>',
        h($action),
        Csrf::field(),
        h(current_path_with_query()),
        h($champ),
        h($couleurActuelle),
        $titre,
        $options
    );
}

/**
 * Variante date de badge_select() : un <input type="date"> pour corriger une date directement dans
 * un tableau sans ouvrir la fiche complète. $action doit pointer vers un contrôleur dédié qui
 * recharge l'enregistrement existant et ne remplace que la ou les dates avant de rappeler sa
 * fonction de sauvegarde habituelle (voir phase_update_dates(), task_update_dates(),
 * livraison_update_dates()) — mêmes garanties que badge_select().
 * $autresChamps reprend les autres champs date attendus par cette action (ex. phase_update_dates()
 * remplace date_debut ET date_fin ensemble) en champs cachés avec leur valeur actuelle inchangée,
 * pour qu'éditer une seule colonne du tableau n'efface pas l'autre date faute d'avoir été soumise.
 * Pas d'onchange="this.form.submit()" en ligne comme pour badge_select() : un <input type="date">
 * déclenche 'change' à chaque segment de date qui devient valide pendant la frappe clavier (jour,
 * mois, puis année progressivement — "2", "20", "202" forment chacun une année valide), pas
 * seulement une fois la date entière saisie, et aucune temporisation ne s'est montrée fiable. La
 * soumission n'a donc lieu que sur Entrée ou perte de focus (voir assets/app.js), jamais sur
 * 'change' seul.
 * @param array<string,?string> $autresChamps name => valeur actuelle, hors $champ lui-même
 * @param bool $erreur Surligne le champ en rouge (voir set_field_error()/pull_field_error()) —
 *        distinct de .row-en-retard/.row-bloquee (bordure rouge déjà utilisée pour ces lignes) par
 *        un fond rouge clair en plus, pour ne pas se confondre avec un simple retard.
 */
function date_inline_input(string $champ, ?string $valeur, string $action, array $autresChamps = [], bool $erreur = false): string
{
    $hidden = '';
    foreach ($autresChamps as $name => $autreValeur) {
        $hidden .= sprintf('<input type="hidden" name="%s" value="%s">', h($name), h($autreValeur));
    }
    return sprintf(
        '<form method="post" action="%s" class="date-inline-form">%s%s' .
        '<input type="hidden" name="_retour" value="%s">' .
        '<input type="date" name="%s" value="%s" class="date-inline-input%s">' .
        '</form>',
        h($action),
        Csrf::field(),
        $hidden,
        h(current_path_with_query()),
        h($champ),
        h($valeur),
        $erreur ? ' date-inline-input-error' : ''
    );
}

/**
 * Variante poids de date_inline_input() : un <input type="number"> (kg) qui se soumet seul au
 * changement, pour ajuster le poids unitaire d'une pièce directement dans un tableau (page
 * Répartition des masses) sans ouvrir la fiche complète. $action doit pointer vers
 * piece_update_poids(), qui recharge la pièce existante et ne remplace que ce champ.
 * Affiché et posté dans l'unité choisie dans les réglages (kg ou lb) : piece_update_poids() reconvertit
 * en kg avec unit_parse('mass', …). $valeur reste en kg (valeur de la base).
 */
function poids_inline_input(?float $valeur, string $action): string
{
    $affiche = unit_input('mass', $valeur, 2);
    return sprintf(
        '<form method="post" action="%s" class="poids-inline-form">%s' .
        '<input type="hidden" name="_retour" value="%s">' .
        '<div class="input-with-suffix">' .
        '<input type="number" step="0.1" min="0" name="poids_unitaire_kg" class="input-short poids-inline-input" placeholder="—" value="%s" onchange="this.form.submit()">' .
        '<span class="input-suffix">%s</span>' .
        '</div></form>',
        h($action),
        Csrf::field(),
        h(current_path_with_query()),
        h($affiche),
        h(unit_label('mass'))
    );
}

/**
 * Case à cocher "Exclure du suivi de poids" qui se soumet seule au changement (même principe que
 * badge_select()/date_inline_input()) : $action doit pointer vers piece_update_poids_exclu(), qui
 * recharge la pièce existante et ne remplace que ce champ.
 */
function poids_exclu_inline_toggle(bool $exclu, string $action): string
{
    return sprintf(
        '<form method="post" action="%s" class="poids-inline-form">%s' .
        '<input type="hidden" name="_retour" value="%s">' .
        '<label class="toggle-switch" title="%s">' .
        '<input type="checkbox" name="poids_exclu" value="1" class="poids-exclu-toggle" %s onchange="this.form.submit()">' .
        '<span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>' .
        '</label></form>',
        h($action),
        Csrf::field(),
        h(current_path_with_query()),
        __h('Exclure cette pièce du suivi de poids'),
        $exclu ? 'checked' : ''
    );
}

/** Génère un <th> triable : lien qui bascule tri/direction en conservant les autres paramètres GET. */
function sort_th(string $label, string $key, string $currentTri, string $currentDirection, array $baseParams, string $class = '', string $title = ''): string
{
    $active = $currentTri === $key;
    $nextDirection = ($active && $currentDirection === 'asc') ? 'desc' : 'asc';
    $params = array_merge($baseParams, ['tri' => $key, 'direction' => $nextDirection]);
    $arrow = $active ? ($currentDirection === 'asc' ? ' ▲' : ' ▼') : '';
    $classes = trim('sortable' . ($active ? ' active' : '') . ($class !== '' ? " $class" : ''));
    return sprintf(
        '<th class="%s"%s><a href="?%s">%s%s</a></th>',
        h($classes),
        $title !== '' ? ' title="' . h($title) . '"' : '',
        h(http_build_query($params)),
        h($label),
        $arrow
    );
}

/**
 * Filtre à cases à cocher (multi-sélection) pour les pages de liste : un bouton façon <select>
 * qui ouvre un panneau de cases à cocher au lieu d'un choix unique. Soumis en GET comme
 * "{$name}[]" (voir get_filter_values()/get_filter_int_values()) ; auto-appliqué au changement
 * comme les <select> voisins du même formulaire (voir initMultiSelectFilter() dans app.js).
 * @param array<int|string,string> $options value => libellé affiché
 * @param array<int|string,string> $dots value => couleur hexadécimale : pastille affichée devant l'option (ex. catégories)
 * @param list<string> $selected valeurs cochées (comparaison en chaîne)
 * @param bool $autoSubmit false pour un usage dans un formulaire POST classique (ex. sélection de
 *        pièces d'une livraison) : "Appliquer"/fermeture du panneau ne soumettent alors plus le
 *        formulaire tout seul, ils déclenchent juste l'évènement "multiselect:apply" (voir
 *        initMultiSelectFilter() dans app.js).
 * @param bool $searchable remplace le bouton déclencheur par un champ de saisie façon combobox
 *        (voir initCombobox() dans app.js) : cliquer/le mettre au point ouvre le panneau, taper
 *        filtre les options affichées en direct (ex. sélection de pièces parmi une longue liste) —
 *        les cases cochées restent indépendantes de ce texte, purement un filtre d'affichage. Voir
 *        initMultiSelectFilter() dans app.js.
 * @param string $searchPlaceholder texte du champ quand $searchable est vrai.
 */
function multi_select_filter(string $name, string $allLabel, array $options, array $selected, bool $autoSubmit = true, bool $searchable = false, ?string $searchPlaceholder = null, array $dots = [], array $groupes = []): string
{
    $searchPlaceholder ??= __('Rechercher…');
    $selected = array_map('strval', $selected);
    $selectedLabels = [];
    foreach ($options as $value => $label) {
        if (in_array((string)$value, $selected, true)) {
            $selectedLabels[] = $label;
        }
    }
    if (!$selectedLabels) {
        $buttonLabel = $allLabel;
    } elseif (count($selectedLabels) <= 2) {
        $buttonLabel = implode(', ', $selectedLabels);
    } else {
        $buttonLabel = _nf('%d sélectionné', '%d sélectionnés', count($selectedLabels));
    }
    ob_start();
    ?>
    <div class="drop<?= $searchable ? '' : ' drop-inline' ?>" data-multi-select data-all-label="<?= h($allLabel) ?>" <?= $autoSubmit ? '' : 'data-auto-submit="0"' ?>>
        <?php if ($searchable): ?>
            <div class="drop-field">
                <input type="text" class="drop-input" placeholder="<?= h($searchPlaceholder) ?>" autocomplete="off" aria-haspopup="true" aria-expanded="false">
                <span class="drop-chevron"><?= icon('chevron-down') ?></span>
            </div>
        <?php else: ?>
            <button type="button" class="drop-btn" aria-haspopup="true" aria-expanded="false">
                <span class="drop-value" data-multi-select-label><?= h($buttonLabel) ?></span>
                <?= icon('chevron-down') ?>
            </button>
        <?php endif; ?>
        <div class="drop-menu drop-menu-anchored">
            <div class="drop-options">
                <?php $groupeCourant = null; foreach ($options as $value => $label): ?>
                    <?php if (isset($groupes[$value]) && $groupes[$value]['label'] !== $groupeCourant): $groupeCourant = $groupes[$value]['label']; ?>
                        <div class="drop-group"><?= categorie_pastille($groupes[$value]['couleur'] ?? null) ?> <?= h($groupeCourant) ?></div>
                    <?php endif; ?>
                    <label class="drop-option"<?= isset($groupes[$value]) ? ' data-groupe="' . h($groupes[$value]['label']) . '"' : '' ?>>
                        <input type="checkbox" name="<?= h($name) ?>[]" value="<?= h((string)$value) ?>" <?= in_array((string)$value, $selected, true) ? 'checked' : '' ?>>
                        <?php if (isset($dots[$value])): ?><?= categorie_pastille((string)$dots[$value]) ?><?php endif; ?>
                        <?= h($label) ?>
                    </label>
                <?php endforeach; ?>
                <div class="drop-empty" hidden><?= __h('Aucun résultat') ?></div>
            </div>
            <button type="button" class="btn btn-sm drop-apply"><?= __h('Appliquer') ?></button>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Liste déroulante à choix unique, apparence des filtres de liste (voir multi_select_filter()) : un bouton « Préfixe : valeur »
 * ouvre un panneau de choix ; le choix est appliqué aussitôt (le formulaire est soumis, voir assets/app.js).
 * @param array<string,string> $options valeur => libellé affiché
 */
function single_select_filter(string $name, string $prefix, array $options, string $selected): string
{
    $current = isset($options[$selected]) ? $selected : (string)array_key_first($options);
    ob_start();
    ?>
    <div class="drop drop-inline drop-single" data-single-select data-prefix="<?= h($prefix) ?> : ">
        <button type="button" class="drop-btn" aria-haspopup="listbox" aria-expanded="false">
            <span class="drop-value" data-single-select-label><?= h($prefix) ?> : <?= h($options[$current] ?? '') ?></span>
            <?= icon('chevron-down') ?>
        </button>
        <div class="drop-menu drop-menu-anchored">
            <div class="drop-options" role="listbox">
                <?php foreach ($options as $value => $label): ?>
                    <label class="drop-option">
                        <input type="radio" name="<?= h($name) ?>" value="<?= h((string)$value) ?>" <?= (string)$value === $current ? 'checked' : '' ?>>
                        <?= h($label) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function next_task_numero(int $vehiculeId): string
{
    $stmt = db()->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(numero, 3) AS UNSIGNED)), 0) AS m
        FROM tasks WHERE vehicule_id = ?");
    $stmt->execute([$vehiculeId]);
    $max = (int)$stmt->fetch()['m'];
    return sprintf('T-%03d', $max + 1);
}

/**
 * Tâches dont l'alerte est armée (voir le bascule "Alerte avant échéance" dans taches/_form.php)
 * et dont l'échéance est dans moins de 48h ou déjà dépassée, pas encore terminées, et pas en cours
 * de report ("Me rappeler plus tard", voir task_alerte_snooze() dans TaskController.php).
 * Affichées en bannière dans le layout (voir views/layout.php) à chaque visite tant qu'elles
 * correspondent à ces critères : une tâche échue non terminée garde donc son alerte.
 */
function taches_alertes_actives(int $vehiculeId): array
{
    $stmt = db()->prepare('SELECT id, numero, titre, echeance FROM tasks
        WHERE vehicule_id = ? AND alerte_active = 1 AND ' . Vocab::sqlIn('statut', ['done'], true) . ' AND echeance IS NOT NULL
            AND CURDATE() >= DATE_SUB(echeance, INTERVAL 2 DAY)
            AND (alerte_snooze_until IS NULL OR alerte_snooze_until <= NOW())
        ORDER BY echeance');
    $stmt->execute([$vehiculeId]);
    return $stmt->fetchAll();
}

/** Liste de tous les véhicules, pour le sélecteur et les pages de gestion. */
function all_vehicules(): array
{
    return db()->query('SELECT * FROM vehicules ORDER BY ordre, id')->fetchAll();
}

/**
 * Véhicule actuellement sélectionné (mémorisé en session). Retombe sur le
 * premier véhicule disponible si aucun n'est mémorisé ou si celui mémorisé
 * n'existe plus ; retourne null s'il n'existe aucun véhicule.
 */
function current_vehicule_id(): ?int
{
    $pdo = db();

    if (!empty($_SESSION['vehicule_id'])) {
        $stmt = $pdo->prepare('SELECT 1 FROM vehicules WHERE id = ?');
        $stmt->execute([$_SESSION['vehicule_id']]);
        if ($stmt->fetch()) {
            return (int)$_SESSION['vehicule_id'];
        }
    }

    $first = $pdo->query('SELECT id FROM vehicules ORDER BY ordre, id LIMIT 1')->fetch();
    $_SESSION['vehicule_id'] = $first ? (int)$first['id'] : null;

    return $_SESSION['vehicule_id'];
}

/**
 * Charge une ligne (pièce, tâche, livraison…) appartenant au véhicule actif, ou false si elle
 * n'existe pas ou appartient à un autre véhicule — même requête reprise par piece_find(),
 * task_find(), livraison_find(). $table n'est jamais dérivée d'une entrée utilisateur (toujours
 * un littéral au point d'appel), donc pas de risque d'injection malgré l'interpolation directe.
 */
function find_owned(string $table, int $id): array|false
{
    $stmt = db()->prepare("SELECT * FROM {$table} WHERE id = ? AND vehicule_id = ?");
    $stmt->execute([$id, current_vehicule_id()]);
    return $stmt->fetch();
}

/**
 * Supprime une ligne si elle appartient au véhicule actif (silencieusement sinon — même
 * comportement que les xxx_delete() qu'elle factorise), avec le message de succès habituel.
 */
function delete_owned(string $table, int $id, string $successMessage): void
{
    if (find_owned($table, $id)) {
        db()->prepare("DELETE FROM {$table} WHERE id = ?")->execute([$id]);
        Flash::success($successMessage);
    }
}

/** Nom d'affichage d'un véhicule : nom donné, sinon marque/modèle, sinon "Véhicule #id". */
function vehicule_label(array $v): string
{
    $nom = trim((string)($v['nom_van'] ?? ''));
    if ($nom !== '') {
        return $nom;
    }
    $marqueModele = trim(($v['marque'] ?? '') . ' ' . ($v['modele'] ?? ''));
    if ($marqueModele !== '') {
        return $marqueModele;
    }
    return __f('Véhicule #%s', $v['id']);
}

/** Hypothèse de poids par passager transporté (hors conducteur, déjà compté dans le poids à vide), en kg. */
const POIDS_PASSAGER_KG = 75.0;

/**
 * Clés de vocabulaire (voir Vocab::TERMS) des catégories par défaut dont les pièces n'ont typiquement
 * pas vocation à être pesées. Utiliser categorie_sans_poids() : la comparaison se fait par clé, donc
 * « Consumables » (base anglaise) est reconnue comme « Consommable ».
 */
const CATEGORIES_SANS_POIDS_CLES = [
    'cat_consumables', 'cat_documentation', 'cat_maintenance', 'cat_mechanics', 'cat_tools', 'cat_tests', 'cat_planning',
];

/** Clés de vocabulaire des catégories à consommation électrique (voir categorie_conso_w()). */
const CATEGORIES_CONSO_W_CLES = ['cat_electrical', 'cat_electronics', 'cat_appliances'];

/** La catégorie (par son nom, dans n'importe quelle langue du vocabulaire) n'est-elle pas censée être pesée ? */
function categorie_sans_poids(string $nom): bool
{
    return Vocab::isAny($nom, CATEGORIES_SANS_POIDS_CLES);
}

/** La catégorie (par son nom, dans n'importe quelle langue du vocabulaire) a-t-elle une consommation électrique à suivre ? */
function categorie_conso_w(string $nom): bool
{
    return Vocab::isAny($nom, CATEGORIES_CONSO_W_CLES);
}

/**
 * Couleur de repérage de chaque catégorie par défaut (pastille/liseré dans Pièces & coûts) : teintes
 * sobres et espacées, volontairement différentes des couleurs de statut (vert "Livré", rouge d'écart).
 * Table dans Vocab::CATEGORY_COLORS (par clé de catégorie, donc valable en français comme en anglais).
 * Modifiable ensuite catégorie par catégorie dans Paramètres ; les catégories ajoutées par l'utilisateur
 * reprennent cette palette dans l'ordre (voir categorie_couleur_suivante()).
 */

/** Couleur neutre quand une catégorie n'en a pas (ou une valeur invalide). */
const CATEGORIE_COULEUR_NEUTRE = '#9aa5b1';

/** Valide un code couleur #rrggbb ; null sinon (jamais de valeur libre dans un attribut style). */
function couleur_hex_valide(?string $couleur): ?string
{
    return $couleur !== null && preg_match('/^#[0-9a-fA-F]{6}$/', $couleur) ? strtolower($couleur) : null;
}

/**
 * Couleur à attribuer à une catégorie qui n'en a pas : celle de la palette par défaut portant son
 * nom si elle existe, sinon la première couleur de la palette qu'aucune catégorie n'utilise encore
 * (en repartant du début une fois toutes prises).
 * @param list<string> $dejaUtilisees couleurs déjà prises par les autres catégories
 */
function categorie_couleur_suivante(string $nom, array $dejaUtilisees): string
{
    // Reconnue par sa clé de vocabulaire : « Electrical » reçoit la couleur de « Électricité ».
    $parDefaut = Vocab::categoryColor($nom);
    if ($parDefaut !== null) {
        return $parDefaut;
    }
    $palette = array_values(Vocab::CATEGORY_COLORS);
    $dejaUtilisees = array_map('strtolower', $dejaUtilisees);
    foreach ($palette as $couleur) {
        if (!in_array($couleur, $dejaUtilisees, true)) {
            return $couleur;
        }
    }
    return $palette[count($dejaUtilisees) % count($palette)];
}

/** Pastille de couleur d'une catégorie (HTML), à placer devant son nom. */
function categorie_pastille(?string $couleur): string
{
    return '<span class="cat-dot" style="--cat-couleur:' . h(couleur_hex_valide($couleur) ?? CATEGORIE_COULEUR_NEUTRE) . '" aria-hidden="true"></span>';
}

/**
 * Grille des zones de répartition des masses dans le van (3 colonnes gauche/centre/droite
 * x 4 rangées avant→arrière), vue de dessus. Coordonnées calquées sur le schéma van.svg
 * (viewBox 0 0 332 620), partagées par le sélecteur du formulaire et le graphique du
 * tableau de bord pour qu'ils restent visuellement identiques.
 */
const ZONES_MASSE = [
    ['id' => 'G1', 'label' => 'Avant gauche', 'x' => 25, 'y' => 92, 'w' => 88, 'h' => 118],
    ['id' => 'C1', 'label' => 'Avant centre', 'x' => 123, 'y' => 92, 'w' => 88, 'h' => 118],
    ['id' => 'D1', 'label' => 'Avant droite', 'x' => 221, 'y' => 92, 'w' => 88, 'h' => 118],
    ['id' => 'G2', 'label' => 'Milieu-avant gauche', 'x' => 25, 'y' => 219, 'w' => 88, 'h' => 118],
    ['id' => 'C2', 'label' => 'Milieu-avant centre', 'x' => 123, 'y' => 219, 'w' => 88, 'h' => 118],
    ['id' => 'D2', 'label' => 'Milieu-avant droite', 'x' => 221, 'y' => 219, 'w' => 88, 'h' => 118],
    ['id' => 'G3', 'label' => 'Milieu-arrière gauche', 'x' => 25, 'y' => 346, 'w' => 88, 'h' => 118],
    ['id' => 'C3', 'label' => 'Milieu-arrière centre', 'x' => 123, 'y' => 346, 'w' => 88, 'h' => 118],
    ['id' => 'D3', 'label' => 'Milieu-arrière droite', 'x' => 221, 'y' => 346, 'w' => 88, 'h' => 118],
    ['id' => 'G4', 'label' => 'Arrière gauche', 'x' => 25, 'y' => 473, 'w' => 88, 'h' => 118],
    ['id' => 'C4', 'label' => 'Arrière centre', 'x' => 123, 'y' => 473, 'w' => 88, 'h' => 118],
    ['id' => 'D4', 'label' => 'Arrière droite', 'x' => 221, 'y' => 473, 'w' => 88, 'h' => 118],
];

/** Coque statique du schéma van (roues + carrosserie), partagée par le sélecteur de zones et le graphique du tableau de bord. */
function van_schema_shell(): string
{
    return '<rect y="94" width="23" height="96" rx="8" fill="#565656"/>'
        . '<rect y="443" width="23" height="96" rx="8" fill="#565656"/>'
        . '<rect x="309" y="94" width="23" height="96" rx="8" fill="#565656"/>'
        . '<rect x="309" y="443" width="23" height="96" rx="8" fill="#565656"/>'
        . '<path d="M11 50.3985C11 32.6718 23.2316 17.3359 40.6612 14.1047C72.6144 8.18095 125.064 -0.000940713 171 8.11255e-08C215.762 0.000916815 262.456 7.76919 291.379 13.6467C308.323 17.0899 320 32.1637 320 49.4543V582C320 602.987 302.987 620 282 620H49C28.0132 620 11 602.987 11 582V50.3985Z" fill="#D9D9D9"/>';
}

/**
 * Logos des marques du champ « Marque » (fichiers SVG monochromes de assets/marques/, issus du paquet « simple-icons », licence CC0) :
 * nom de la marque => chemin du fichier. Seuls les logos présents sur le disque sont renvoyés ; les marques sans logo restent en texte seul.
 * @return array<string,string>
 */
function marque_logos(): array
{
    $fichiers = [
        'Volkswagen' => 'volkswagen', 'Mercedes-Benz' => 'mercedes', 'Renault' => 'renault', 'Fiat' => 'fiat', 'Citroën' => 'citroen',
        'Peugeot' => 'peugeot', 'Ford' => 'ford', 'Opel' => 'opel', 'Iveco' => 'iveco', 'Toyota' => 'toyota', 'Nissan' => 'nissan',
        'MAN' => 'man', 'Volvo' => 'volvo',
    ];
    $logos = [];
    foreach ($fichiers as $marque => $fichier) {
        if (is_file(__DIR__ . '/../assets/marques/' . $fichier . '.svg')) {
            // Préfixé du chemin de base : en sous-dossier (ex. /van), « /assets/... » pointerait à côté de l'appli.
            $logos[$marque] = base_path() . '/assets/marques/' . $fichier . '.svg';
        }
    }
    return $logos;
}

/**
 * Onglets de la page Paramètres (id => [libellé, pictogramme]) : repris par le sous-menu du bouton « Paramètres » de la barre du haut
 * (voir layout.php) et par les onglets de la page (voir parametres/index.php).
 */
function parametres_onglets(): array
{
    return [
        'personnalisation' => [__('Personnalisation'), 'paint-roller'],
        'categories' => [__('Catégories et listes'), 'tag'],
        'securite' => [_x('Sécurité', 'onglet des paramètres'), 'shield-check'],
        'donnees' => [__("Données d'exemple"), 'sparkles'],
        'maj' => [__('Mise à jour'), 'refresh-cw'],
    ];
}

/** Ids de zone valides (pour validation des positions envoyées par le formulaire). */
function zones_masse_ids(): array
{
    return array_column(ZONES_MASSE, 'id');
}

/** Libellé de zone (ex. "Avant gauche") indexé par id, pour l'affichage (traduit : voir src/i18n-declare/core.php). */
function zones_masse_labels(): array
{
    return array_map(fn($label) => __($label), array_column(ZONES_MASSE, 'label', 'id'));
}

/**
 * URL qui bascule une zone dans le filtre de la page Répartition des masses : l'ajoute si absente
 * du filtre actuel, la retire sinon — voir Charts::vanSchemaWeights() ($zoneLinks, un clic par
 * zone du schéma) et masses_index() ($filtreZones, lu via get_filter_values('zones')). Soumis en
 * "zones[]" comme le multi_select_filter() voisin (voir masses/index.php) pour que schéma et
 * multi-select filtrent et s'affichent de façon identique. $autresParams (tri/direction/recherche
 * en pratique) est reporté tel quel pour ne pas les perdre en cliquant une zone du schéma.
 * @param array<int,string> $filtreActuel ids de zone actuellement filtrés
 * @param array<string,string> $autresParams autres paramètres GET à conserver
 */
function zone_filter_href(string $zoneId, array $filtreActuel, array $autresParams = []): string
{
    $nouveauFiltre = in_array($zoneId, $filtreActuel, true)
        ? array_values(array_diff($filtreActuel, [$zoneId]))
        : array_merge($filtreActuel, [$zoneId]);
    $params = ['onglet' => 'repartition'] + $autresParams;
    if ($nouveauFiltre) {
        $params['zones'] = $nouveauFiltre;
    }
    return '?' . http_build_query($params);
}

/**
 * Poids total ajouté par les pièces (quantité x poids unitaire), en kg, pour un véhicule — les
 * pièces marquées poids_exclu (consommables, outillage, documentation...) n'y comptent pas, au
 * même titre qu'une pièce sans poids renseigné. Utilisé par le dashboard et par la page
 * Répartition des masses pour la barre de charge utile (voir charge_utile_disponible()).
 */
function poids_ajoute_total(int $vehiculeId): float
{
    $stmt = db()->prepare('SELECT COALESCE(SUM(quantite * poids_unitaire_kg), 0) AS poids
        FROM pieces WHERE vehicule_id = ? AND poids_exclu = 0');
    $stmt->execute([$vehiculeId]);
    return (float)$stmt->fetch()['poids'];
}

/** Charge utile disponible (PTAC - poids à vide) en kg, ou null si l'un des deux n'est pas renseigné. */
function charge_utile_disponible(array $vehicule): ?int
{
    return (!empty($vehicule['ptac_kg']) && !empty($vehicule['poids_vide_kg']))
        ? (int)$vehicule['ptac_kg'] - (int)$vehicule['poids_vide_kg']
        : null;
}

/**
 * Répartition du poids par zone du van (voir ZONES_MASSE), en kg, pour un véhicule : pièces non
 * exclues du suivi de poids, avec un poids unitaire et au moins une zone renseignés — le poids
 * d'une pièce cochée sur plusieurs zones est réparti également entre elles. Indexé par id de
 * zone, toutes les zones présentes (à 0 si aucune pièce). Utilisé par le schéma du dashboard et
 * par la page Répartition des masses (voir Charts::vanSchemaWeights()).
 * @return array<string,float>
 */
function repartition_zones_masse(int $vehiculeId): array
{
    $stmt = db()->prepare("SELECT quantite, poids_unitaire_kg, zones_masse
        FROM pieces WHERE vehicule_id = ? AND poids_exclu = 0 AND zones_masse IS NOT NULL AND poids_unitaire_kg IS NOT NULL");
    $stmt->execute([$vehiculeId]);
    $zones = array_fill_keys(zones_masse_ids(), 0.0);
    foreach ($stmt->fetchAll() as $row) {
        $zoneIds = array_filter(explode(',', (string)$row['zones_masse']));
        if (empty($zoneIds)) {
            continue;
        }
        $poidsParZone = (float)$row['quantite'] * (float)$row['poids_unitaire_kg'] / count($zoneIds);
        foreach ($zoneIds as $zoneId) {
            if (isset($zones[$zoneId])) {
                $zones[$zoneId] += $poidsParZone;
            }
        }
    }
    return $zones;
}

/** Rendu du sélecteur interactif de zones (cases à cocher superposées au schéma du van), pour le formulaire pièce. */
function van_schema_picker(array $selectedZones, bool $disabled = false): string
{
    ob_start();
    ?>
    <div class="van-schema van-schema-picker<?= $disabled ? ' van-schema-picker-disabled' : '' ?>">
        <svg viewBox="0 0 332 620" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><?= van_schema_shell() ?></svg>
        <?php foreach (ZONES_MASSE as $zone): ?>
            <label class="van-schema-zone-label"
                   style="left:<?= round($zone['x'] / 332 * 100, 3) ?>%;top:<?= round($zone['y'] / 620 * 100, 3) ?>%;width:<?= round($zone['w'] / 332 * 100, 3) ?>%;height:<?= round($zone['h'] / 620 * 100, 3) ?>%">
                <input type="checkbox" class="van-schema-zone" name="zones_masse[]" value="<?= h($zone['id']) ?>"
                    <?= in_array($zone['id'], $selectedZones, true) ? 'checked' : '' ?> title="<?= h(__($zone['label'])) ?>">
            </label>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Mini schéma du van (mêmes coordonnées que van_schema_picker()/Charts::vanSchemaWeights(), sans
 * les totaux ni les libellés — trop petit pour rester lisible) mettant en évidence les zones
 * données. Remplace la liste textuelle d'ids de zone dans les tableaux de la page Répartition des
 * masses : une pièce peut couvrir plusieurs zones, et les libellés complets ("Milieu-arrière
 * droite"...) prenaient trop de place une fois mis bout à bout. Le détail reste consultable via le
 * <title> SVG (infobulle native au survol). Pivoté de 90° antihoraire (van vu de profil, avant à
 * gauche) plutôt que le portrait vertical du sélecteur/dashboard : plus adapté à une cellule de
 * tableau, large et basse, qu'à une colonne étroite.
 * @param array<int,string> $zoneIds ids de zone à mettre en évidence
 */
function van_schema_mini(array $zoneIds): string
{
    $labels = zones_masse_labels();
    $titre = implode(', ', array_map(fn($id) => $labels[$id] ?? $id, $zoneIds));

    $svg = sprintf(
        '<svg class="van-schema-mini" viewBox="0 0 620 332" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="%s"><title>%s</title>',
        h($titre),
        h($titre)
    );
    $svg .= '<g transform="translate(0,332) rotate(-90)">';
    $svg .= van_schema_shell();
    foreach (ZONES_MASSE as $zone) {
        $selectionnee = in_array($zone['id'], $zoneIds, true);
        $svg .= sprintf(
            '<rect x="%d" y="%d" width="%d" height="%d" rx="10" style="fill:%s;stroke:%s" stroke-width="%s" />',
            $zone['x'],
            $zone['y'],
            $zone['w'],
            $zone['h'],
            $selectionnee ? 'var(--primary)' : 'color-mix(in srgb, var(--text) 5%, var(--surface))',
            $selectionnee ? 'var(--primary)' : 'color-mix(in srgb, var(--text) 18%, var(--surface))',
            $selectionnee ? '3' : '1'
        );
    }
    $svg .= '</g>';
    return $svg . '</svg>';
}

function current_vehicule(): ?array
{
    $id = current_vehicule_id();
    if ($id === null) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM vehicules WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** La check-list d'homologation VASP est-elle activée pour le véhicule actif ? (réglage du van, voir vehicules.homologation_active) */
function homologation_active(): bool
{
    static $actif = null;
    if ($actif === null) {
        $v = Auth::check() ? current_vehicule() : null;
        $actif = $v !== null && !empty($v['homologation_active']);
    }
    return $actif;
}

/**
 * Indicateur de force + conseils sous un champ « nouveau mot de passe » (animé par app.js,
 * bloc [data-password-strength]). Même rendu à l'installation et dans Paramètres > Sécurité.
 */
function password_strength_block(string $inputId): string
{
    $niveaux = [__('Très faible'), __('Faible'), __('Moyen'), __('Fort'), __('Très fort')];
    $regles = [
        'len'    => __('au moins 8 caractères'),
        'long'   => __('12 caractères ou plus (idéal)'),
        'lower'  => __('des minuscules (a-z)'),
        'upper'  => __('des majuscules (A-Z)'),
        'digit'  => __('des chiffres (0-9)'),
        'symbol' => __('des symboles (! ? # % & * …)'),
    ];
    $html = '<div class="pw-strength" data-password-strength="' . h($inputId) . '"'
        . ' data-labels="' . h(json_encode($niveaux, JSON_UNESCAPED_UNICODE)) . '">'
        . '<div class="pw-strength-head"><span class="pw-strength-bar" aria-hidden="true"><span></span></span>'
        . '<span class="pw-strength-label" aria-live="polite">' . __h('Force du mot de passe') . '</span></div>'
        . '<p class="field-hint pw-strength-help">' . __h('Pour un mot de passe robuste, mélangez plusieurs types de caractères et privilégiez la longueur. Évitez les mots du dictionnaire, les dates de naissance, le nom du van ou un mot de passe déjà utilisé ailleurs. Une phrase de passe (plusieurs mots sans lien entre eux) est facile à retenir et très solide.') . '</p>'
        . '<ul class="pw-strength-rules">';
    foreach ($regles as $cle => $texte) {
        $html .= '<li data-rule="' . $cle . '">' . h($texte) . '</li>';
    }
    return $html . '</ul></div>';
}

/**
 * Équilibre du poids dans le van (Répartition des masses, tableau de bord) : verdict par axe, verdict d'ensemble et position du
 * centre de gravité sur la cible (échelle ±15 points autour du centre, bornée au bord).
 * @param array<string, float> $zones poids par zone (G1…D4)
 * @return array{axes: array, niveau: string, etat: string, detail: ?string, cx: float, cy: float}
 */
function masses_equilibre(array $zones): array
{
    $somme = fn(array $ids) => array_sum(array_map(fn($id) => $zones[$id] ?? 0.0, $ids));
    $total = array_sum($zones);
    $axe = function (string $titre, array $a, ?array $milieu, array $b, array $cotes) use ($somme, $total): array {
        $va = $somme($a[1]);
        $vm = $milieu ? $somme($milieu[1]) : 0.0;
        $vb = $somme($b[1]);
        $pos = $total > 0 ? ($vb + $vm / 2) / $total * 100 : 50.0;
        $ecart = abs($pos - 50);
        $cote = $pos > 50 ? $cotes[1] : $cotes[0];
        if ($total <= 0) {
            [$verdict, $niveau] = [__('Aucun poids renseigné'), 'neutre'];
        } elseif ($ecart < 3) {
            [$verdict, $niveau] = [__('Bien équilibré'), 'ok'];
        } elseif ($ecart < 8) {
            [$verdict, $niveau] = [__f('Légèrement plus chargé %s', $cote), 'attention'];
        } else {
            [$verdict, $niveau] = [__f('Nettement plus chargé %s', $cote), 'alerte'];
        }
        return ['titre' => $titre, 'pos' => $pos, 'verdict' => $verdict, 'niveau' => $niveau];
    };
    $axes = [
        $axe(__('Avant / arrière'), [_x('Avant', 'zone du van'), ['G1', 'C1', 'D1', 'G2', 'C2', 'D2']], null, [__('Arrière'), ['G3', 'C3', 'D3', 'G4', 'C4', 'D4']], [__("à l'avant"), __("à l'arrière")]),
        $axe(__('Gauche / droite'), [__('Gauche'), ['G1', 'G2', 'G3', 'G4']], [__('Centre'), ['C1', 'C2', 'C3', 'C4']], [__('Droite'), ['D1', 'D2', 'D3', 'D4']], [__('à gauche'), __('à droite')]),
    ];
    $rang = ['neutre' => 0, 'ok' => 1, 'attention' => 2, 'alerte' => 3];
    $pire = array_reduce($axes, fn($c, $x) => $c === null || $rang[$x['niveau']] > $rang[$c['niveau']] ? $x : $c);
    $etats = ['neutre' => __('Pas encore de poids'), 'ok' => __('Bien équilibré'), 'attention' => __('À surveiller'), 'alerte' => __('À rééquilibrer')];
    $sur = fn(float $pos) => (max(35.0, min(65.0, $pos)) - 35.0) / 30.0;
    return [
        'axes' => $axes,
        'niveau' => $pire['niveau'],
        'etat' => $etats[$pire['niveau']],
        'detail' => in_array($pire['niveau'], ['attention', 'alerte'], true) ? $pire['verdict'] : null,
        'cx' => 10 + $sur($axes[1]['pos']) * 80,
        'cy' => 10 + $sur($axes[0]['pos']) * 80,
    ];
}

/**
 * Icônes de l'appli installée (PWA), fabriquées aux couleurs de l'appli : fond = couleur principale, dessin en blanc
 * ou en noir selon le contraste (readable_text_color). Les formes viennent des masques assets/icons/mask-*.png
 * (blanc sur noir). Le résultat est gardé dans storage/cache, une copie par couleur.
 *  - icon-192, icon-512 : logo vertical Vantastik (c'est aussi lui qui s'affiche sur l'écran de démarrage) ;
 *  - maskable-512 : pictogramme du van, avec la marge de sécurité des icônes adaptatives d'Android ;
 *  - apple-touch-icon : pictogramme du van pour l'écran d'accueil d'iOS.
 */
function pwa_icon_png(string $name): ?string
{
    static $specs = [
        'icon-192' => [192, 'logo', .78],
        'icon-512' => [512, 'logo', .78],
        'maskable-512' => [512, 'van', .46],
        'apple-touch-icon' => [180, 'van', .62],
    ];
    if (!isset($specs[$name]) || !function_exists('imagecreatetruecolor')) {
        return null;
    }
    [$size, $dessin, $part] = $specs[$name];
    $primary = theme_colors()['primary'];
    $cache = project_root() . '/storage/cache/pwa-icon-' . $name . '-' . ltrim($primary, '#') . '.png';
    if (is_file($cache)) {
        return (string)file_get_contents($cache);
    }

    $rgb = fn(string $hex): array => [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    $fond = $rgb($primary);
    $trait = $rgb(readable_text_color($primary));
    $img = imagecreatetruecolor($size, $size);
    imagefill($img, 0, 0, imagecolorallocate($img, $fond[0], $fond[1], $fond[2]));

    // Pose un masque (blanc = forme) redimensionné à $w × $h au point ($x0, $y0), teinté en $trait avec l'opacité $opacite.
    $poser = function (string $masque, int $w, int $h, int $x0, int $y0, float $opacite) use ($img, $trait): void {
        $source = @imagecreatefrompng(project_root() . '/assets/icons/' . $masque);
        if (!$source) {
            return;
        }
        $m = imagecreatetruecolor($w, $h);
        imagecopyresampled($m, $source, 0, 0, 0, 0, $w, $h, imagesx($source), imagesy($source));
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $a = (imagecolorat($m, $x, $y) & 0xFF) / 255 * $opacite;
                if ($a <= 0) {
                    continue;
                }
                $px = imagecolorat($img, $x0 + $x, $y0 + $y);
                $r = (int)round((($px >> 16) & 0xFF) * (1 - $a) + $trait[0] * $a);
                $g = (int)round((($px >> 8) & 0xFF) * (1 - $a) + $trait[1] * $a);
                $b = (int)round(($px & 0xFF) * (1 - $a) + $trait[2] * $a);
                imagesetpixel($img, $x0 + $x, $y0 + $y, ($r << 16) | ($g << 8) | $b);
            }
        }
    };

    if ($dessin === 'logo') {
        $w = (int)round($size * $part);
        $h = (int)round($w * 647 / 1024);
        $poser('mask-logo.png', $w, $h, intdiv($size - $w, 2), intdiv($size - $h, 2), 1.0);
    } else {
        $w = (int)round($size * $part);
        $x0 = $y0 = intdiv($size - $w, 2);
        $poser('mask-van-detail.png', $w, $w, $x0, $y0, .55);
        $poser('mask-van-body.png', $w, $w, $x0, $y0, 1.0);
    }

    ob_start();
    imagepng($img);
    $png = (string)ob_get_clean();
    @file_put_contents($cache, $png);
    return $png;
}

/** Empreinte courte de la couleur principale : ajoutée aux adresses du manifeste et des icônes pour que le téléphone les relise quand la couleur change. */
function pwa_theme_version(): string
{
    return substr(md5(theme_colors()['primary']), 0, 6);
}
