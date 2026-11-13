<?php
/**
 * Outil de développement (exclu du repack) : applique une liste de remplacements à un fichier PARTAGÉ (assets/style.css,
 * assets/app.js, src/Charts.php…) sous verrou exclusif, pour que plusieurs agents puissent le modifier en parallèle sans
 * qu'une écriture n'en écrase une autre (l'outil Edit relit puis réécrit le fichier : deux éditions simultanées peuvent
 * se perdre). À utiliser pour tout fichier qu'un autre agent peut toucher ; l'outil Edit reste bon pour un fichier à soi.
 *
 *   php scripts/ds-edit.php <fichier> <patch.json>
 *
 * patch.json : [{"old": "texte exact", "new": "remplacement", "count": 1}, …]  (count : nombre d'occurrences attendu,
 * 1 par défaut ; 0 pour « n'importe lequel mais au moins une »). Tout ou rien : si une occurrence attendue manque, rien
 * n'est écrit et le détail est affiché. Les remplacements s'appliquent dans l'ordre, sur le résultat du précédent.
 * Un JSON écrit à la main : \n pour un saut de ligne, \" pour un guillemet, \\ pour une barre oblique inverse.
 */

if (PHP_SAPI !== 'cli' || $argc < 3) {
    fwrite(STDERR, "Usage : php scripts/ds-edit.php <fichier> <patch.json>\n");
    exit(2);
}
$root = dirname(__DIR__);
$target = $argv[1];
if (!preg_match('#^([A-Za-z]:|/)#', $target)) {
    $target = $root . '/' . $target;
}
$patch = json_decode((string)file_get_contents($argv[2]), true);
if (!is_file($target) || !is_array($patch)) {
    fwrite(STDERR, "Fichier ou patch illisible.\n");
    exit(2);
}

$lock = fopen($target . '.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX)) {
    fwrite(STDERR, "Verrou indisponible.\n");
    exit(3);
}
$text = (string)file_get_contents($target);
$errors = [];
foreach ($patch as $i => $p) {
    $old = (string)($p['old'] ?? '');
    $new = (string)($p['new'] ?? '');
    $want = (int)($p['count'] ?? 1);
    $found = $old === '' ? 0 : substr_count($text, $old);
    if (($want === 0 && $found === 0) || ($want > 0 && $found !== $want)) {
        $errors[] = "#$i : " . $found . ' occurrence(s) au lieu de ' . ($want === 0 ? '≥ 1' : $want) . ' pour « ' . mb_substr($old, 0, 70) . ' »';
        continue;
    }
    $text = str_replace($old, $new, $text);
}
if ($errors) {
    fwrite(STDERR, "Rien d'écrit :\n  " . implode("\n  ", $errors) . "\n");
    flock($lock, LOCK_UN);
    fclose($lock);
    exit(1);
}
$tmp = $target . '.tmp' . getmypid();
file_put_contents($tmp, $text);
if (!@rename($tmp, $target)) {
    file_put_contents($target, $text); // Windows : fichier ouvert ailleurs, on écrit en place (toujours sous verrou)
    @unlink($tmp);
}
flock($lock, LOCK_UN);
fclose($lock);
echo count($patch) . " remplacement(s) appliqué(s) à " . basename($target) . "\n";
