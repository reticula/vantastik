<?php
/**
 * Outil de développement (exclu du repack) : repère, et retire avec --apply, les sélecteurs de assets/style.css qui
 * ne peuvent plus rien cibler parce qu'une de leurs classes n'apparaît nulle part dans les vues, le PHP ou le JS.
 *
 *   php scripts/ds-unused.php            liste les classes mortes et les règles concernées
 *   php scripts/ds-unused.php --apply    retire les sélecteurs morts (et les règles vides, @keyframes orphelins)
 *
 * Une classe est « vivante » si son nom apparaît dans une vue, un fichier PHP ou JS, ou si elle commence par un préfixe
 * construit dynamiquement (« 'kpi-' . $ton », « badge-<?= $x ?> »). Seules les classes hors parenthèses comptent
 * (:not(.x), :is(.x), :has(.x) n'imposent pas la présence de .x). À contrôler par captures avant/après (ds-diff.php).
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
ini_set('memory_limit', '1G');
$root = dirname(__DIR__);
$apply = in_array('--apply', $argv, true);

// --- Sources ---
$src = '';
$dirs = ['views', 'src', 'assets', 'index.php', 'install.php'];
foreach ($dirs as $d) {
    $p = $root . '/' . $d;
    $files = is_dir($p) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, FilesystemIterator::SKIP_DOTS)) : [new SplFileInfo($p)];
    foreach ($files as $f) {
        $n = str_replace('\\', '/', $f->getPathname());
        if (!preg_match('/\.(php|js|html|svg)$/', $n) || str_contains($n, '/libs/') || str_contains($n, 'i18n-declare') || str_ends_with($n, '/style.css')) {
            continue;
        }
        $src .= file_get_contents($n) . "\n";
    }
}
$words = array_flip(array_unique(preg_split('/[^A-Za-z0-9_-]+/', $src, -1, PREG_SPLIT_NO_EMPTY)));
// Préfixes construits dynamiquement
$prefixes = [];
preg_match_all('/[\'"`]([a-z][a-z0-9_]*(?:-[a-z0-9_]+)*-)[\'"`]?\s*[.+]/', $src, $m);
foreach ($m[1] as $p) {
    $prefixes[$p] = true;
}
preg_match_all('/([a-z][a-z0-9_]*(?:-[a-z0-9_]+)*-)(?:\{\$|\$\{|<\?=|\$)/', $src, $m);
foreach ($m[1] as $p) {
    $prefixes[$p] = true;
}
// Classes conservées sans balisage actuel (fonctionnalité prévue) : lien d'évitement clavier (WCAG 2.4.1), à rebrancher dans layout.php.
$keep = ['skip-link' => true];
$isLive = function (string $cls) use ($words, $prefixes, $keep): bool {
    if (isset($keep[$cls]) || isset($words[$cls])) {
        return true;
    }
    foreach ($prefixes as $p => $_) {
        if (str_starts_with($cls, $p)) {
            return true;
        }
    }
    return false;
};

// --- Feuille de style : découpe en règles ---
$cssFile = $root . '/assets/style.css';
$css = (string)file_get_contents($cssFile);
$len = strlen($css);
$dead = [];

/** Classes imposées par un sélecteur (hors parenthèses). */
function required_classes(string $sel): array
{
    $flat = '';
    $depth = 0;
    for ($i = 0, $n = strlen($sel); $i < $n; $i++) {
        $c = $sel[$i];
        if ($c === '(' || $c === '[') {
            $depth++;
        } elseif ($c === ')' || $c === ']') {
            $depth = max(0, $depth - 1);
        } elseif ($depth === 0) {
            $flat .= $c;
        }
    }
    preg_match_all('/\.(-?[_a-zA-Z][\w-]*)/', $flat, $m);
    return $m[1];
}

/** Sépare une liste de sélecteurs sur les virgules hors parenthèses. */
function split_selectors(string $list): array
{
    $out = [];
    $depth = 0;
    $cur = '';
    for ($i = 0, $n = strlen($list); $i < $n; $i++) {
        $c = $list[$i];
        if ($c === '(' || $c === '[') {
            $depth++;
        } elseif ($c === ')' || $c === ']') {
            $depth--;
        }
        if ($c === ',' && $depth === 0) {
            $out[] = $cur;
            $cur = '';
            continue;
        }
        $cur .= $c;
    }
    $out[] = $cur;
    return $out;
}

$removedRules = 0;
$removedSelectors = 0;
$process = function (string $text) use (&$process, $isLive, &$dead, &$removedRules, &$removedSelectors): string {
    $out = '';
    $i = 0;
    $n = strlen($text);
    while ($i < $n) {
        // commentaire : recopié tel quel
        if (substr($text, $i, 2) === '/*') {
            $e = strpos($text, '*/', $i + 2);
            $e = $e === false ? $n : $e + 2;
            $out .= substr($text, $i, $e - $i);
            $i = $e;
            continue;
        }
        $o = strpos($text, '{', $i);
        if ($o === false) {
            $out .= substr($text, $i);
            break;
        }
        $prelude = substr($text, $i, $o - $i);
        // accolade fermante correspondante
        $depth = 1;
        $j = $o + 1;
        while ($j < $n && $depth > 0) {
            if (substr($text, $j, 2) === '/*') {
                $e = strpos($text, '*/', $j + 2);
                $j = $e === false ? $n : $e + 2;
                continue;
            }
            if ($text[$j] === '{') {
                $depth++;
            } elseif ($text[$j] === '}') {
                $depth--;
            }
            $j++;
        }
        $body = substr($text, $o + 1, $j - $o - 2);
        $head = trim(preg_replace('#/\*.*?\*/#s', '', $prelude));
        if ($head !== '' && $head[0] === '@') {
            if (str_starts_with($head, '@media') || str_starts_with($head, '@supports') || str_starts_with($head, '@container') || str_starts_with($head, '@layer')) {
                $inner = $process($body);
                if (trim(preg_replace('#/\*.*?\*/#s', '', $inner)) === '') {
                    $removedRules++;
                } else {
                    $out .= $prelude . '{' . $inner . '}';
                }
            } else {
                $out .= $prelude . '{' . $body . '}';
            }
        } else {
            $keep = [];
            foreach (split_selectors($head) as $sel) {
                $classes = required_classes($sel);
                $bad = array_filter($classes, fn($c) => !$isLive($c));
                if ($bad) {
                    foreach ($bad as $c) {
                        $dead[$c] = ($dead[$c] ?? 0) + 1;
                    }
                    $removedSelectors++;
                } else {
                    $keep[] = trim($sel);
                }
            }
            if ($keep) {
                $lead = preg_match('/^\s*/', $prelude, $mm) ? $mm[0] : '';
                $out .= $lead . implode(",\n", $keep) . ' {' . $body . '}';
            } else {
                $removedRules++;
            }
        }
        $i = $j;
    }
    return $out;
};
$new = $process($css);

// @keyframes dont plus aucune règle ne fait usage
$keyframesRemoved = 0;
$new = preg_replace_callback('/@keyframes\s+([\w-]+)\s*\{(?:[^{}]|\{[^{}]*\})*\}\s*/', function ($m) use ($new, &$keyframesRemoved) {
    $uses = preg_match_all('/animation[^;{}]*\b' . preg_quote($m[1], '/') . '\b/', $new);
    if ($uses === 0) {
        $keyframesRemoved++;
        return '';
    }
    return $m[0];
}, $new);

arsort($dead);
echo count($dead) . " classes mortes, $removedSelectors sélecteurs et $removedRules règles retirés, $keyframesRemoved @keyframes orphelins\n";
echo implode(' ', array_keys($dead)) . "\n";
if ($apply) {
    // lignes vides en excès laissées par les retraits
    $new = preg_replace("/\n{3,}/", "\n\n", $new);
    file_put_contents($cssFile, $new);
    echo 'écrit : ' . strlen($css) . ' → ' . strlen($new) . " octets\n";
}
