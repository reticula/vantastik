<?php
/**
 * Contrôle du design system (voir DESIGN.md) : compte les écarts de assets/style.css et des vues par rapport
 * aux jetons, et échoue si l'un d'eux dépasse la limite enregistrée dans scripts/design-check.baseline.json.
 * La limite ne fait que baisser : elle se resserre à chaque vague de nettoyage, jamais l'inverse.
 *
 *   php scripts/design-check.php                      compare aux limites (code de sortie 1 si dépassement)
 *   php scripts/design-check.php --list=hex           liste les lignes fautives d'une mesure (fichier:ligne)
 *   php scripts/design-check.php --update-baseline    réécrit les limites avec les valeurs actuelles (après nettoyage)
 *
 * Mesures (toutes à ramener à 0 à terme) :
 *   hex, rgb          couleurs en dur hors définitions de variables (#fff et #000 sont admis dans color-mix, masques…) ;
 *                     voiles et reflets passent par --scrim-* / --glass-*, les ombres par --shadow-*
 *   font_size, line_height, letter_spacing, radius, shadow, spacing, zindex, duration, easing
 *                     valeurs numériques au lieu des jetons (--fs-*, --lh-*, --ls-*, --radius*, --shadow*, --sp-*,
 *                     couches de z-index, --dur-*, --ease*) ; z-index ≤ 9 admis (empilement local)
 *   breakpoint        largeur de @media hors des 4 points (700, 900, 1180, 1440 ; max = min − 1)
 *   uppercase         text-transform: uppercase (réservé aux identifiants saisis ou imprimés : VIN, plaque, code, tampon ;
 *                     jamais un surtitre ni une étiquette)
 *   important         !important
 *   inline_style      attribut style="…" statique dans les vues (les valeurs dynamiques <?= … ?> sont admises)
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
$baselineFile = __DIR__ . '/design-check.baseline.json';
$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--')) {
        $kv = explode('=', substr($a, 2), 2);
        $opts[$kv[0]] = $kv[1] ?? true;
    }
}

/** Remplace commentaires et url(...) par du vide en gardant les retours à la ligne (numéros de ligne intacts). */
function mask_css(string $css): string
{
    $css = preg_replace_callback('#/\*.*?\*/#s', fn($m) => str_repeat("\n", substr_count($m[0], "\n")), $css);
    return preg_replace_callback('#url\([^)]*\)#', fn($m) => 'url()' . str_repeat("\n", substr_count($m[0], "\n")), $css);
}

function line_of(string $text, int $offset): int
{
    return substr_count($text, "\n", 0, $offset) + 1;
}

$hits = []; // mesure => [[fichier, ligne, extrait], …]
$add = function (string $metric, string $file, int $line, string $snippet) use (&$hits): void {
    $hits[$metric][] = [$file, $line, trim(preg_replace('/\s+/', ' ', $snippet))];
};

// --- Feuille de style ---
$cssFile = $root . '/assets/style.css';
$css = mask_css((string)file_get_contents($cssFile));
// Les définitions de variables (--x: valeur) sont l'endroit où les valeurs brutes ont leur place.
$noVars = preg_replace_callback('/(?<=[{;\s])--[a-z0-9-]+\s*:[^;{}]*(;|(?=\}))/i', fn($m) => str_repeat("\n", substr_count($m[0], "\n")), $css);

preg_match_all('/(?<=[{;\s])((?:-webkit-|-moz-)?[a-z-]+)\s*:\s*([^;{}]+)(?=[;}])/i', $noVars, $decls, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
$rel = 'assets/style.css';
foreach ($decls as $d) {
    $prop = strtolower($d[1][0]);
    $val = trim($d[2][0]);
    $line = line_of($noVars, $d[0][1]);
    $snippet = "$prop: $val";
    $bare = preg_replace('/\s*!important$/', '', $val);

    if (preg_match('/!important/', $val)) {
        $add('important', $rel, $line, $snippet);
    }
    // Couleurs
    if (preg_match_all('/#[0-9a-fA-F]{3,8}\b/', $val, $hx)) {
        foreach ($hx[0] as $h) {
            if (!in_array(strtolower($h), ['#fff', '#ffffff', '#000', '#000000'], true)) {
                $add('hex', $rel, $line, $snippet);
                break;
            }
        }
    }
    if (preg_match('/\b(?:rgba?|hsla?)\((?!var\(|calc\()/i', $val)) {
        $add('rgb', $rel, $line, $snippet);
    }
    if ($prop === 'text-transform' && $bare === 'uppercase') {
        $add('uppercase', $rel, $line, $snippet);
    }
    // Typographie
    if ($prop === 'font-size' && preg_match('/^\d*\.?\d+(?:rem|px)$/', $bare)) {
        $add('font_size', $rel, $line, $snippet);
    }
    if ($prop === 'line-height' && preg_match('/^(?:\d*\.?\d+(?:rem|px)|(?!0$)\d*\.?\d+)$/', $bare) && $bare !== '0') {
        $add('line_height', $rel, $line, $snippet);
    }
    if ($prop === 'letter-spacing' && preg_match('/^-?\d*\.?\d+em$/', $bare) && (float)$bare != 0.0) {
        $add('letter_spacing', $rel, $line, $snippet);
    }
    // Formes
    if (preg_match('/^border(?:-[a-z]+)*-radius$/', $prop) && preg_match('/(?<![\w.-])\d*\.?\d+(?:rem|px)\b/', $val) && !str_starts_with($bare, '0 ')) {
        $add('radius', $rel, $line, $snippet);
    }
    if ($prop === 'box-shadow' && preg_match('/\brgba?\(|#(?!(?:fff|000)\b)[0-9a-fA-F]{3,8}\b/', $val)) {
        $add('shadow', $rel, $line, $snippet);
    }
    // Espacements
    if (preg_match('/^(?:padding|margin|gap|row-gap|column-gap)(?:-[a-z]+)?$/', $prop) && !str_contains($val, 'calc(')
        && preg_match('/(?<![\w.-])-?\d*\.?\d+(?:rem|px)\b/', preg_replace('/\b0(?:rem|px)\b/', '0', $val))) {
        $add('spacing', $rel, $line, $snippet);
    }
    if ($prop === 'z-index' && preg_match('/^\d+$/', $bare) && (int)$bare > 9) {
        $add('zindex', $rel, $line, $snippet);
    }
    // Mouvement
    if (preg_match('/^(?:transition|animation)(?:-duration|-timing-function)?$/', $prop)) {
        if (preg_match_all('/(?<![\w.-])(\d*\.?\d+)s(?![\w-])/', $val, $du)) {
            foreach ($du[1] as $s) {
                if ((float)$s > 0 && (float)$s <= .7) {
                    $add('duration', $rel, $line, $snippet);
                    break;
                }
            }
        }
        if (preg_match('/cubic-bezier\(|(?<![\w-])ease(?![\w-])/', $val)) {
            $add('easing', $rel, $line, $snippet);
        }
    }
}

// Points de rupture
$allowedBp = [699, 700, 899, 900, 1179, 1180, 1439, 1440];
preg_match_all('/@media[^{]*/', $css, $mqs, PREG_OFFSET_CAPTURE);
foreach ($mqs[0] as [$mq, $off]) {
    if (preg_match_all('/\((?:max|min)-width:\s*(\d+)px\)/', $mq, $w)) {
        foreach ($w[1] as $px) {
            if (!in_array((int)$px, $allowedBp, true)) {
                $add('breakpoint', $rel, line_of($css, $off), trim($mq));
                break;
            }
        }
    }
}

// --- Vues : styles en ligne statiques ---
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/views', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if ($f->getExtension() !== 'php') {
        continue;
    }
    $src = (string)file_get_contents($f->getPathname());
    $relView = 'views/' . str_replace('\\', '/', substr($f->getPathname(), strlen($root . '/views') + 1));
    if (preg_match_all('/\sstyle="([^"]*)"/', $src, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        foreach ($m as $x) {
            if (!str_contains($x[1][0], '<?') && trim($x[1][0]) !== '') {
                $add('inline_style', $relView, line_of($src, $x[0][1]), 'style="' . $x[1][0] . '"');
            }
        }
    }
}

$metrics = ['hex', 'rgb', 'font_size', 'line_height', 'letter_spacing', 'radius', 'shadow', 'spacing', 'zindex', 'duration', 'easing', 'breakpoint', 'uppercase', 'important', 'inline_style'];
$counts = [];
foreach ($metrics as $k) {
    $counts[$k] = count($hits[$k] ?? []);
}

if (isset($opts['list'])) {
    foreach ($hits[$opts['list']] ?? [] as [$file, $line, $snippet]) {
        echo "$file:$line  " . mb_substr($snippet, 0, 140) . "\n";
    }
    exit(0);
}

if (isset($opts['update-baseline'])) {
    file_put_contents($baselineFile, json_encode($counts, JSON_PRETTY_PRINT) . "\n");
    echo "Limites réécrites : " . json_encode($counts) . "\n";
    exit(0);
}

$baseline = is_file($baselineFile) ? json_decode((string)file_get_contents($baselineFile), true) : [];
$fail = false;
foreach ($metrics as $k) {
    $limit = $baseline[$k] ?? 0;
    $state = $counts[$k] > $limit ? 'TROP' : ($counts[$k] < $limit ? 'mieux' : 'ok');
    if ($counts[$k] > $limit) {
        $fail = true;
    }
    printf("%-15s %5d  (limite %5d)  %s\n", $k, $counts[$k], $limit, $state);
}
echo $fail
    ? "\nÉCHEC : une mesure dépasse sa limite. Voir « php scripts/design-check.php --list=<mesure> » et DESIGN.md.\n"
    : "\nOK. Après un nettoyage, resserrer les limites avec --update-baseline.\n";
exit($fail ? 1 : 0);
