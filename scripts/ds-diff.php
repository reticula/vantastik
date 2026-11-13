<?php
/**
 * Outil de développement (exclu du repack) : compare deux séries de captures d'écran (voir scripts/ds-capture.js)
 * et classe les pages par part de pixels différents, pour repérer une régression visuelle après un changement
 * transversal du design system.
 *
 *   php scripts/ds-diff.php base apres [--min=0.5] [--out=dossier-des-diffs]
 *
 * Les captures sont lues dans H:/Stratis/van-snapshots/ds/<série>/<largeur>-<thème>/<page>.png. Chaque image est
 * réduite au quart avant comparaison. Une page dont la hauteur change est signalée (écart en pixels). Avec --out,
 * une image « diff » (base | après | différences en rouge) est écrite pour chaque page au-dessus du seuil.
 * Un changement volontaire de quelques pixels d'espacement fait apparaître des différences : lire les images,
 * ne pas viser 0 %.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

ini_set('memory_limit', '3G');
$root = 'H:/Stratis/van-snapshots/ds';
$args = array_values(array_filter(array_slice($argv, 1), fn($a) => !str_starts_with($a, '--')));
$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--')) {
        $kv = explode('=', substr($a, 2), 2);
        $opts[$kv[0]] = $kv[1] ?? true;
    }
}
[$a, $b] = [$args[0] ?? 'base', $args[1] ?? 'apres'];
$min = (float)($opts['min'] ?? 0.5);
$out = $opts['out'] ?? null;
if ($out) {
    @mkdir($out, 0777, true);
}

$rows = [];
foreach (glob("$root/$a/*", GLOB_ONLYDIR) as $dirA) {
    $set = basename($dirA);
    foreach (glob("$dirA/*.png") as $fileA) {
        $name = basename($fileA);
        $fileB = "$root/$b/$set/$name";
        if (!is_file($fileB)) {
            $rows[] = [100.0, $set, $name, 'absent de la série ' . $b, 0];
            continue;
        }
        $ia = imagecreatefrompng($fileA);
        $ib = imagecreatefrompng($fileB);
        [$wa, $ha] = [imagesx($ia), imagesy($ia)];
        [$wb, $hb] = [imagesx($ib), imagesy($ib)];
        $w = min($wa, $wb);
        $h = min($ha, $hb);
        $sw = max(1, intdiv($w, 4));
        $sh = max(1, intdiv($h, 4));
        $sa = imagescale(imagecrop($ia, ['x' => 0, 'y' => 0, 'width' => $w, 'height' => $h]), $sw, $sh);
        $sb = imagescale(imagecrop($ib, ['x' => 0, 'y' => 0, 'width' => $w, 'height' => $h]), $sw, $sh);
        $diff = 0;
        $mask = $out ? imagecreatetruecolor($sw, $sh) : null;
        for ($y = 0; $y < $sh; $y++) {
            for ($x = 0; $x < $sw; $x++) {
                $pa = imagecolorat($sa, $x, $y);
                $pb = imagecolorat($sb, $x, $y);
                $d = abs((($pa >> 16) & 255) - (($pb >> 16) & 255)) + abs((($pa >> 8) & 255) - (($pb >> 8) & 255)) + abs(($pa & 255) - ($pb & 255));
                $bad = $d > 60;
                if ($bad) {
                    $diff++;
                }
                if ($mask) {
                    imagesetpixel($mask, $x, $y, $bad ? 0xFF0000 : $pa);
                }
            }
        }
        imagedestroy($ia);
        imagedestroy($ib);
        $pct = 100 * $diff / ($sw * $sh);
        $note = ($wa !== $wb || $ha !== $hb) ? "taille {$wa}x{$ha} → {$wb}x{$hb}" : '';
        $rows[] = [$pct + ($ha !== $hb ? 0.001 : 0), $set, $name, $note, $hb - $ha];
        if ($mask && ($pct >= $min || $ha !== $hb)) {
            $trio = imagecreatetruecolor($sw * 3 + 8, $sh);
            imagefill($trio, 0, 0, 0x888888);
            imagecopy($trio, $sa, 0, 0, 0, 0, $sw, $sh);
            imagecopy($trio, $sb, $sw + 4, 0, 0, 0, $sw, $sh);
            imagecopy($trio, $mask, 2 * $sw + 8, 0, 0, 0, $sw, $sh);
            imagepng($trio, "$out/" . $set . '__' . $name);
        }
    }
}
usort($rows, fn($x, $y) => $y[0] <=> $x[0]);
$over = 0;
foreach ($rows as [$pct, $set, $name, $note, $dh]) {
    if ($pct >= $min || $note !== '') {
        printf("%6.2f %%  %-12s %s  %s\n", $pct, $set, $name, $note);
        $over++;
    }
}
echo count($rows) . " captures comparées, $over au-dessus de $min % ou de taille différente\n";
