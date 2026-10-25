<?php

/**
 * Mise à jour de l'application depuis une archive zip ayant la même structure que les zips
 * de livraison (voir le processus de packaging) : compare la version qu'elle contient à
 * APP_VERSION, extrait ses fichiers par-dessus l'installation courante puis supprime le zip.
 *
 * Ne touche jamais à .env, storage/ ou uploads/ (voir UPDATE_EXCLUDED_PREFIXES) : aucun secret,
 * donnée de session ni photo déjà envoyée ne peut donc être écrasé par une mise à jour. Le
 * schéma applique lui-même ses migrations idempotentes au prochain chargement (voir
 * bootstrap.php) — une mise à jour n'ajoute et ne modifie jamais que du code, jamais les
 * lignes déjà enregistrées en base.
 */

const UPDATE_EXCLUDED_PREFIXES = ['.env', 'storage/', 'uploads/'];

/** Cherche un fichier .zip à la racine du site (le plus récent si plusieurs sont présents). */
function update_zip_path(): ?string
{
    $candidates = glob(project_root() . '/*.zip') ?: [];
    if (!$candidates) {
        return null;
    }
    usort($candidates, fn($a, $b) => filemtime($b) <=> filemtime($a));
    return $candidates[0];
}

/** Lit la version embarquée dans un zip (via src/helpers.php), sans rien extraire sur disque. */
function zip_peek_version(string $zipPath): ?string
{
    if (!class_exists('ZipArchive')) {
        return null;
    }
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        return null;
    }
    $contents = $zip->getFromName('src/helpers.php');
    $zip->close();
    if ($contents === false || !preg_match("/const APP_VERSION = '([\\d.]+)'/", $contents, $m)) {
        return null;
    }
    return $m[1];
}

/**
 * Zip disponible à la racine et strictement plus récent que la version installée, ou null.
 * Mémorisé pour la durée de la requête (glob + lecture zip à chaque appel serait superflu).
 */
function update_available(): ?array
{
    static $cache = null;
    static $done = false;
    if ($done) {
        return $cache;
    }
    $done = true;

    $path = update_zip_path();
    if (!$path) {
        return $cache = null;
    }
    $version = zip_peek_version($path);
    if (!$version || version_compare($version, APP_VERSION, '<=')) {
        return $cache = null;
    }
    $changelog = changelog_since(APP_VERSION, zip_peek_changelog($path));
    return $cache = ['path' => $path, 'filename' => basename($path), 'version' => $version, 'changelog' => $changelog];
}

/**
 * Extrait le zip par-dessus l'installation courante puis le supprime.
 * @throws RuntimeException message présentable tel quel à l'utilisateur
 */
function apply_update(string $zipPath): void
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException(__('L\'extension PHP « zip » n\'est pas disponible sur ce serveur : impossible d\'appliquer la mise à jour automatiquement.'));
    }
    if (!is_file($zipPath)) {
        throw new RuntimeException(__('Archive introuvable.'));
    }

    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        throw new RuntimeException(__('Archive zip invalide ou corrompue.'));
    }

    $newVersion = zip_peek_version($zipPath);
    if (!$newVersion) {
        $zip->close();
        throw new RuntimeException(__('Cette archive ne ressemble pas à une mise à jour valide (version introuvable dans src/helpers.php).'));
    }
    if (version_compare($newVersion, APP_VERSION, '<=')) {
        $zip->close();
        throw new RuntimeException(__f('Cette archive (v%1$s) n\'est pas plus récente que la version installée (v%2$s).', $newVersion, APP_VERSION));
    }

    $root = project_root();
    $written = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = $zip->getNameIndex($i);
        if ($entry === false || str_ends_with($entry, '/')) {
            continue;
        }
        $relative = ltrim(str_replace('\\', '/', $entry), '/');

        // Zip-slip : rejette toute entrée qui tenterait de sortir du dossier cible.
        if (str_contains($relative, '../')) {
            continue;
        }
        $excluded = false;
        foreach (UPDATE_EXCLUDED_PREFIXES as $prefix) {
            if ($relative === $prefix || str_starts_with($relative, $prefix)) {
                $excluded = true;
                break;
            }
        }
        if ($excluded) {
            continue;
        }

        $contents = $zip->getFromIndex($i);
        if ($contents === false) {
            continue;
        }
        $destination = $root . '/' . $relative;
        $destinationDir = dirname($destination);
        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0775, true);
        }
        file_put_contents($destination, $contents);
        $written++;
    }
    $zip->close();

    if ($written === 0) {
        throw new RuntimeException(__('L\'archive ne contenait aucun fichier à installer.'));
    }

    // Sans ça, un serveur avec opcache activé (fréquent en hébergement mutualisé) peut continuer
    // à exécuter le bytecode PHP de l'ancienne version après la mise à jour, jusqu'à expiration
    // naturelle du cache — d'où des pages qui mélangent ancien et nouveau code après un update.
    if (function_exists('opcache_reset')) {
        opcache_reset();
    }

    @unlink($zipPath);
}

/**
 * Journal des modifications au format : "## X.Y.Z (AAAA-MM-JJ)" suivi de lignes "- ...".
 * @return array<int, array{version:string, date:string, lignes:array<int,string>}>
 */
function parse_changelog_content(string $content): array
{
    if (!preg_match_all('/^## ([\d.]+) \(([^)]+)\)\R((?:(?!^## ).*\R?)*)/m', $content, $matches, PREG_SET_ORDER)) {
        return [];
    }

    $entries = [];
    foreach ($matches as $m) {
        $lignes = array_values(array_filter(
            array_map('trim', preg_split('/\R/', $m[3])),
            fn($l) => $l !== ''
        ));
        $entries[] = ['version' => $m[1], 'date' => $m[2], 'lignes' => $lignes];
    }
    return $entries;
}

/** Journal des modifications installé (CHANGELOG.txt à la racine). Retourne [] si absent. */
function parse_changelog(): array
{
    $path = project_root() . '/CHANGELOG.txt';
    if (!is_file($path)) {
        return [];
    }
    $content = file_get_contents($path);
    return $content === false ? [] : parse_changelog_content($content);
}

/**
 * Journal des modifications embarqué dans une archive de mise à jour (pas encore appliquée) —
 * pour afficher les nouveautés d'un correctif AVANT de l'installer, puisque CHANGELOG.txt sur
 * disque est encore l'ancienne version tant que la mise à jour n'a pas été appliquée.
 */
function zip_peek_changelog(string $zipPath): array
{
    if (!class_exists('ZipArchive')) {
        return [];
    }
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        return [];
    }
    $contents = $zip->getFromName('CHANGELOG.txt');
    $zip->close();
    return $contents === false ? [] : parse_changelog_content($contents);
}

/** Filtre une liste d'entrées de changelog pour ne garder que celles plus récentes qu'une version. */
function changelog_since(string $version, array $entries): array
{
    return array_values(array_filter(
        $entries,
        fn($entry) => version_compare($entry['version'], $version, '>')
    ));
}
