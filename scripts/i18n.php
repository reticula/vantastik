<?php
/**
 * Outils de traduction (catalogue locale/en.po, texte français = msgid).
 *
 *   php scripts/i18n.php check [fichier|dossier ...]   textes utilisés dans le code mais absents du catalogue
 *   php scripts/i18n.php sync                          réécrit locale/en.po : références #: recalculées depuis le code,
 *                                                      entrées inutilisées retirées (--keep pour les conserver),
 *                                                      et génère locale/messages.pot (modèle vide)
 *   php scripts/i18n.php merge fichier.po ...          fusionne des .po partiels dans locale/en.po (conflits signalés)
 *   php scripts/i18n.php stats                         nombre de textes, traduits / manquants
 *   php scripts/i18n.php vocab [fichier|dossier ...]   libellés du vocabulaire (statuts, priorités, carburants, catégories par défaut)
 *                                                      encore écrits en dur dans la logique : doivent passer par Vocab (voir src/Vocab.php)
 *
 * Les appels reconnus : __() __h() __f() _x() _n() _nf() en PHP, __() _x() _n() en JavaScript.
 * Le texte doit être UN SEUL littéral (pas de concaténation) pour être détecté.
 * `check` charge aussi locale/parts/*.po (traductions en cours de rédaction).
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once __DIR__ . '/../src/I18n.php';

$root = dirname(__DIR__);
$poFile = $root . '/locale/en.po';
$potFile = $root . '/locale/messages.pot';

const SCAN_DIRS = ['src', 'views', 'assets', 'index.php', 'install.php', 'router.php', 'scripts'];
const SKIP_PARTS = ['/assets/libs/', '/vendor/', '/storage/', '/locale/', '/scripts/i18n.php', '/src/I18n.php'];

/** @return array<int,array{msgid:string,ctx:?string,plural:?string,file:string,line:int}> */
function extract_from_file(string $path, string $root): array
{
    $code = (string)file_get_contents($path);
    $rel = ltrim(str_replace('\\', '/', substr($path, strlen($root))), '/');
    $isJs = str_ends_with($path, '.js');
    $lit = '(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")';
    $found = [];

    $add = function (int $offset, string $msgid, ?string $ctx, ?string $plural) use (&$found, $code, $rel): void {
        // Exemples cités dans les commentaires : ignorés.
        $start = strrpos(substr($code, 0, $offset), "
");
        $lineText = ltrim(substr($code, $start === false ? 0 : $start + 1, $offset - ($start === false ? 0 : $start + 1)));
        if (preg_match('#^(\*|//|/\*|\#)#', $lineText)) {
            return;
        }
        $found[] = ['msgid' => $msgid, 'ctx' => $ctx, 'plural' => $plural, 'file' => $rel, 'line' => substr_count($code, "\n", 0, $offset) + 1];
    };
    $val = function (array $m, int $i, bool $js): ?string {
        if (isset($m[$i]) && $m[$i][1] >= 0 && $m[$i][0] !== '') {
            return decode_literal($m[$i][0], "'", $js);
        }
        if (isset($m[$i + 1]) && $m[$i + 1][1] >= 0) {
            return decode_literal($m[$i + 1][0], '"', $js);
        }
        return isset($m[$i]) && $m[$i][1] >= 0 ? '' : null;
    };

    $nameSimple = $isJs ? '__' : '(?:__|__h|__f)';
    // __('texte')
    if (preg_match_all('/(?<![\w$>:.])' . $nameSimple . '\s*\(\s*' . $lit . '/', $code, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        foreach ($mm as $m) {
            $add($m[0][1], $val($m, 1, $isJs) ?? '', null, null);
        }
    }
    // _x('texte', 'contexte')
    if (preg_match_all('/(?<![\w$>:.])_x\s*\(\s*' . $lit . '\s*,\s*' . $lit . '/', $code, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        foreach ($mm as $m) {
            $add($m[0][1], $val($m, 1, $isJs) ?? '', $val($m, 3, $isJs) ?? '', null);
        }
    }
    // _n('singulier', 'pluriel', n) / _nf(...)
    $nName = $isJs ? '_n' : '_nf?';
    if (preg_match_all('/(?<![\w$>:.])' . $nName . '\s*\(\s*' . $lit . '\s*,\s*' . $lit . '/', $code, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        foreach ($mm as $m) {
            $add($m[0][1], $val($m, 1, $isJs) ?? '', null, $val($m, 3, $isJs) ?? '');
        }
    }
    return $found;
}

/**
 * Les lignes du journal des modifications (CHANGELOG.txt, « - Texte ») sont traduites à l'affichage
 * par changelog_html() : chaque ligne est donc un msgid.
 * @return array<int,array{msgid:string,ctx:?string,plural:?string,file:string,line:int}>
 */
function extract_changelog(string $root): array
{
    $found = [];
    $file = $root . '/CHANGELOG.txt';
    if (!is_file($file)) {
        return $found;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $i => $line) {
        if (str_starts_with($line, '- ')) {
            $found[] = ['msgid' => ltrim($line, "- \t"), 'ctx' => null, 'plural' => null, 'file' => 'CHANGELOG.txt', 'line' => $i + 1];
        }
    }
    return $found;
}

function decode_literal(string $s, string $quote, bool $js): string
{
    if ($quote === "'" && !$js) {
        return preg_replace('/\\\\([\'\\\\])/', '$1', $s);
    }
    return preg_replace_callback('/\\\\(u[0-9a-fA-F]{4}|x[0-9a-fA-F]{2}|.)/s', function ($m) {
        $c = $m[1];
        if ($c[0] === 'u' && strlen($c) === 5) {
            return mb_convert_encoding(pack('H*', substr($c, 1)), 'UTF-8', 'UCS-2BE');
        }
        if ($c[0] === 'x' && strlen($c) === 3) {
            return chr(hexdec(substr($c, 1)));
        }
        return ['n' => "\n", 't' => "\t", 'r' => "\r"][$c] ?? $c;
    }, $s);
}

/** @return string[] */
function source_files(string $root, array $targets): array
{
    $files = [];
    foreach ($targets as $t) {
        $p = realpath($t) ?: realpath($root . '/' . $t) ?: $t;
        if (is_file($p)) {
            $files[] = realpath($p);
        } elseif (is_dir($p)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                $files[] = $f->getPathname();
            }
        }
    }
    $out = [];
    foreach ($files as $f) {
        $norm = str_replace('\\', '/', $f);
        if (!preg_match('/\.(php|js)$/', $norm)) {
            continue;
        }
        foreach (SKIP_PARTS as $skip) {
            if (str_contains($norm, $skip)) {
                continue 2;
            }
        }
        $out[] = $f;
    }
    sort($out);
    return $out;
}

/** Tous les textes à traduire trouvés dans les cibles (fichiers/dossiers) ; le journal des modifications est inclus pour les cibles par défaut ou si CHANGELOG.txt est demandé. */
function collect_uses(string $root, array $targets): array
{
    $uses = [];
    foreach (source_files($root, $targets) as $f) {
        foreach (extract_from_file($f, $root) as $u) {
            $uses[] = $u;
        }
    }
    $names = array_map(fn($t) => basename(str_replace('\\', '/', $t)), $targets);
    if ($targets === SCAN_DIRS || in_array('CHANGELOG.txt', $names, true)) {
        $uses = array_merge($uses, extract_changelog($root));
    }
    return $uses;
}

function po_escape(string $s): string
{
    return '"' . str_replace(["\\", '"', "\n", "\t", "\r"], ['\\\\', '\\"', '\\n', '\\t', '\\r'], $s) . '"';
}

/**
 * @param array<string,array{ctx:?string,msgid:string,plural:?string,str:string,forms:?array,refs:string[]}> $entries
 */
function po_write(string $file, array $entries, bool $template = false): void
{
    $out = "# English translation of Vantastik (source language: French, msgid = French text).\n"
        . "# Entries referenced from a .js file (\"#: assets/xxx.js\") are also sent to the browser.\n"
        . "# Maintained with: php scripts/i18n.php sync\n"
        . "msgid \"\"\nmsgstr \"\"\n"
        . "\"Project-Id-Version: Vantastik\\n\"\n\"Language: " . ($template ? '' : 'en') . "\\n\"\n"
        . "\"MIME-Version: 1.0\\n\"\n\"Content-Type: text/plain; charset=UTF-8\\n\"\n\"Content-Transfer-Encoding: 8bit\\n\"\n"
        . "\"Plural-Forms: nplurals=2; plural=(n != 1);\\n\"\n";
    foreach ($entries as $e) {
        $out .= "\n";
        if ($e['refs']) {
            $out .= '#: ' . implode(' ', $e['refs']) . "\n";
        }
        if ($e['ctx'] !== null) {
            $out .= 'msgctxt ' . po_escape($e['ctx']) . "\n";
        }
        $out .= 'msgid ' . po_escape($e['msgid']) . "\n";
        if ($e['plural'] !== null) {
            $out .= 'msgid_plural ' . po_escape($e['plural']) . "\n";
            $forms = $e['forms'] ?? ['', ''];
            foreach ([0, 1] as $i) {
                $out .= 'msgstr[' . $i . '] ' . po_escape($template ? '' : ($forms[$i] ?? '')) . "\n";
            }
        } else {
            $out .= 'msgstr ' . po_escape($template ? '' : $e['str']) . "\n";
        }
    }
    file_put_contents($file, $out);
}

/**
 * Relit un .po en conservant l'ordre, le msgid_plural et les références (I18n::parsePo ignore le msgid_plural).
 * @return array<string,array{ctx:?string,msgid:string,plural:?string,str:string,forms:?array,refs:string[]}>
 */
function po_read(string $file): array
{
    $entries = [];
    if (!is_file($file)) {
        return $entries;
    }
    $cur = null;
    $field = null;
    $idx = 0;
    $new = fn() => ['ctx' => null, 'msgid' => '', 'plural' => null, 'str' => '', 'forms' => null, 'refs' => []];
    $flush = function () use (&$entries, &$cur): void {
        if ($cur !== null && $cur['msgid'] !== '') {
            $entries[I18n::key($cur['msgid'], $cur['ctx'])] = $cur;
        }
        $cur = null;
    };
    $unq = function (string $s): string {
        return preg_replace_callback('/\\\\(.)/s', fn($m) => ['n' => "\n", 't' => "\t", 'r' => "\r", '"' => '"', '\\' => '\\'][$m[1]] ?? $m[1], substr($s, 1, -1));
    };
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        $line = trim($line);
        if ($line === '') {
            $flush();
            $field = null;
            continue;
        }
        if ($line[0] === '#') {
            $cur ??= $new();
            if (str_starts_with($line, '#:')) {
                foreach (preg_split('/\s+/', trim(substr($line, 2))) as $r) {
                    if ($r !== '') {
                        $cur['refs'][] = $r;
                    }
                }
            }
            continue;
        }
        if (preg_match('/^msgctxt\s+(".*")$/', $line, $m)) {
            $cur ??= $new();
            $cur['ctx'] = $unq($m[1]);
            $field = 'ctx';
        } elseif (preg_match('/^msgid_plural\s+(".*")$/', $line, $m)) {
            $cur['plural'] = $unq($m[1]);
            $field = 'plural';
        } elseif (preg_match('/^msgid\s+(".*")$/', $line, $m)) {
            $cur ??= $new();
            $cur['msgid'] = $unq($m[1]);
            $field = 'msgid';
        } elseif (preg_match('/^msgstr\[(\d+)\]\s+(".*")$/', $line, $m)) {
            $idx = (int)$m[1];
            $cur['forms'][$idx] = $unq($m[2]);
            $field = 'forms';
        } elseif (preg_match('/^msgstr\s+(".*")$/', $line, $m)) {
            $cur['str'] = $unq($m[1]);
            $field = 'str';
        } elseif ($line[0] === '"' && $cur !== null) {
            $chunk = $unq($line);
            if ($field === 'forms') {
                $cur['forms'][$idx] .= $chunk;
            } elseif ($field !== null) {
                $cur[$field] .= $chunk;
            }
        }
    }
    $flush();
    foreach ($entries as &$e) {
        if ($e['plural'] !== null) {
            $e['str'] = $e['forms'][0] ?? '';
        }
    }
    return $entries;
}

function translated(array $e): bool
{
    return $e['plural'] !== null ? (($e['forms'][0] ?? '') !== '' && ($e['forms'][1] ?? '') !== '') : $e['str'] !== '';
}

$cmd = $argv[1] ?? 'help';
$args = array_slice($argv, 2);
$keep = in_array('--keep', $args, true);
$args = array_values(array_filter($args, fn($a) => !str_starts_with($a, '--')));

if ($cmd === 'check') {
    $targets = $args ?: SCAN_DIRS;
    $have = po_read($poFile);
    foreach (glob($root . '/locale/parts/*.po') ?: [] as $part) {
        $have += po_read($part);
    }
    $missing = [];
    $empty = [];
    foreach (collect_uses($root, $targets) as $u) {
        $k = I18n::key($u['msgid'], $u['ctx']);
        if ($u['msgid'] === '') {
            continue;
        }
        if (!isset($have[$k])) {
            $missing[$k] = $u;
        } elseif (!translated($have[$k])) {
            $empty[$k] = $u;
        }
    }
    foreach (['MISSING' => $missing, 'EMPTY' => $empty] as $label => $list) {
        foreach ($list as $u) {
            echo $label . ' ' . $u['file'] . ':' . $u['line'] . ($u['ctx'] !== null ? ' [' . $u['ctx'] . ']' : '') . ' ' . json_encode($u['msgid'], JSON_UNESCAPED_UNICODE) . "\n";
        }
    }
    echo count($missing) . " missing, " . count($empty) . " untranslated\n";
    exit($missing || $empty ? 1 : 0);
}

if ($cmd === 'sync') {
    $old = po_read($poFile);
    $used = [];
    foreach (collect_uses($root, SCAN_DIRS) as $u) {
        if ($u['msgid'] === '') {
            continue;
        }
        $k = I18n::key($u['msgid'], $u['ctx']);
        $used[$k]['u'] = $used[$k]['u'] ?? $u;
        $used[$k]['refs'][] = $u['file'] . ':' . $u['line'];
        if ($u['plural'] !== null) {
            $used[$k]['u']['plural'] = $u['plural'];
        }
    }
    $entries = [];
    foreach ($used as $k => $info) {
        $u = $info['u'];
        $o = $old[$k] ?? null;
        $entries[$k] = [
            'ctx' => $u['ctx'], 'msgid' => $u['msgid'], 'plural' => $u['plural'],
            'str' => $o['str'] ?? '', 'forms' => $o['forms'] ?? null,
            'refs' => array_values(array_unique($info['refs'])),
        ];
    }
    $obsolete = array_diff_key($old, $entries);
    if ($keep) {
        foreach ($obsolete as $k => $o) {
            $o['refs'] = [];
            $entries[$k] = $o;
        }
    }
    uasort($entries, function ($a, $b) {
        $ra = $a['refs'][0] ?? '~';
        $rb = $b['refs'][0] ?? '~';
        [$fa, $la] = array_pad(explode(':', $ra), 2, 0);
        [$fb, $lb] = array_pad(explode(':', $rb), 2, 0);
        return [$fa, (int)$la] <=> [$fb, (int)$lb];
    });
    po_write($poFile, $entries);
    po_write($potFile, $entries, true);
    echo count($entries) . " entries written; " . count($obsolete) . ($keep ? ' obsolete kept' : ' obsolete removed') . "\n";
    exit(0);
}

if ($cmd === 'merge') {
    $base = po_read($poFile);
    $added = 0;
    $conflicts = 0;
    foreach ($args as $part) {
        foreach (po_read($part) as $k => $e) {
            if (!isset($base[$k])) {
                $base[$k] = $e;
                $added++;
            } elseif ($base[$k]['str'] !== $e['str'] && translated($e)) {
                if (!translated($base[$k])) {
                    $base[$k]['str'] = $e['str'];
                    $base[$k]['forms'] = $e['forms'];
                } else {
                    $conflicts++;
                    fwrite(STDERR, 'CONFLICT ' . json_encode($e['msgid'], JSON_UNESCAPED_UNICODE) . ' : ' . json_encode($base[$k]['str'], JSON_UNESCAPED_UNICODE) . ' <> ' . json_encode($e['str'], JSON_UNESCAPED_UNICODE) . "\n");
                }
            }
        }
    }
    po_write($poFile, $base);
    echo "$added entries added, $conflicts conflicts\n";
    exit(0);
}

if ($cmd === 'vocab') {
    // Littéraux entre guillemets égaux à un terme du vocabulaire (français ou anglais), hors affichage
    // (__('…'), _x…), hors commentaires, hors fichiers de données (Vocab, DemoData, déclarations de traduction).
    $terms = [];
    foreach (Vocab::TERMS as $key => $spellings) {
        foreach ($spellings as $sp) {
            $terms[$sp] = $key;
        }
    }
    // SignetController / VaspController : libellés d'affichage (statuts de signets, sections VASP), traduits à l'affichage.
    $skip = ['/src/Vocab.php', '/src/DemoData.php', '/src/i18n-declare/', '/scripts/', '/Controllers/SignetController.php', '/Controllers/VaspController.php'];
    $found = 0;
    foreach (source_files($root, $args ?: ['src', 'views', 'assets', 'index.php', 'install.php']) as $file) {
        $norm = str_replace('\\', '/', $file);
        foreach ($skip as $p) {
            if (str_contains($norm, $p)) {
                continue 2;
            }
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES) as $n => $line) {
            $trim = ltrim($line);
            if (str_starts_with($trim, '//') || str_starts_with($trim, '*') || str_starts_with($trim, '/*') || str_contains($trim, '*/')) {
                continue;
            }
            $clean = preg_replace('/\b_{1,2}[xhfn]*\(\s*([\'"]).*?(?<!\\\\)\1/u', '', $line);
            if (preg_match_all('/([\'"])((?:(?!\1).)+)\1/u', $clean, $m)) {
                foreach ($m[2] as $lit) {
                    if (isset($terms[trim($lit)])) {
                        echo substr($norm, strlen(str_replace('\\', '/', $root)) + 1) . ':' . ($n + 1) . '  ' . trim($line) . "\n";
                        $found++;
                        break;
                    }
                }
            }
        }
    }
    echo "--- $found ligne(s) avec un libellé du vocabulaire en dur\n";
    exit($found ? 1 : 0);
}

if ($cmd === 'stats') {
    $e = po_read($poFile);
    $ok = count(array_filter($e, 'translated'));
    echo count($e) . " entries, $ok translated, " . (count($e) - $ok) . " empty\n";
    exit(0);
}

echo "Usage: php scripts/i18n.php check|sync|merge|stats\n";
