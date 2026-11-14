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

/* --------------------------------------------------------------------------------------------
 * Vérification d'une nouvelle version publiée sur GitHub (Paramètres > Mise à jour).
 *
 * Interroge l'API « dernière Release » du dépôt, au plus une fois toutes les 6 heures (le résultat est
 * mémorisé dans storage/update-check.json : l'API anonyme est limitée à 60 requêtes par heure et par
 * adresse, et une page Paramètres ne doit pas attendre GitHub à chaque ouverture). Une erreur est
 * mémorisée 15 minutes seulement. Ne télécharge ni n'installe rien : l'archive se récupère sur la page
 * de la Release puis se dépose comme d'habitude.
 *
 * Dépôt privé : l'API répond alors 404 sans jeton. UPDATE_GITHUB_TOKEN (dans .env) est un jeton GitHub en
 * lecture seule (permission « Contents : Read ») ; inutile pour un dépôt public. UPDATE_GITHUB_REPO
 * (« propriétaire/dépôt ») et UPDATE_GITHUB_API (tests) permettent de changer de source.
 * ------------------------------------------------------------------------------------------ */

const UPDATE_GITHUB_REPO = 'wvnz/vantastik';
const UPDATE_CHECK_TTL = 21600;
const UPDATE_CHECK_TTL_ERREUR = 900;

function update_github_repo(): string
{
    $repo = trim((string)getenv('UPDATE_GITHUB_REPO'));
    return preg_match('#^[\w.-]+/[\w.-]+$#', $repo) ? $repo : UPDATE_GITHUB_REPO;
}

function update_github_cache_path(): string
{
    $dir = project_root() . '/storage';
    if (!is_dir($dir)) {
        @mkdir($dir, 0770, true);
    }
    return $dir . '/update-check.json';
}

/** Requête GET vers l'API GitHub. Retourne [statut HTTP, corps] ; statut 0 : aucune réponse. */
function update_github_get(string $url): array
{
    $headers = ['Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28', 'User-Agent: Vantastik/' . APP_VERSION];
    $token = trim((string)getenv('UPDATE_GITHUB_TOKEN'));
    if ($token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $body === false ? [0, ''] : [$status, (string)$body];
    }

    if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        return [0, ''];
    }
    $context = stream_context_create(['http' => ['timeout' => 5, 'header' => implode("\r\n", $headers), 'ignore_errors' => true]]);
    // Pas de $http_response_header (déprécié en PHP 8.4, signalé dès la compilation du fichier) : les en-têtes
    // viennent des métadonnées du flux, valables sur toutes les versions.
    $flux = @fopen($url, 'r', false, $context);
    if ($flux === false) {
        return [0, ''];
    }
    $body = stream_get_contents($flux);
    $entetes = stream_get_meta_data($flux)['wrapper_data'] ?? [];
    fclose($flux);
    $status = 0;
    foreach ($entetes as $ligne) { // après une redirection, la dernière ligne « HTTP/… » est la réponse finale
        if (is_string($ligne) && preg_match('#^HTTP/\S+\s+(\d{3})#', $ligne, $m)) {
            $status = (int)$m[1];
        }
    }
    return $body === false ? [0, ''] : [$status, $body];
}

/**
 * Interroge GitHub (sans cache). Retourne ['ok' => true, 'release' => [version, url, date, notes]]
 * ou ['ok' => false, 'erreur' => reseau|indisponible|introuvable|refuse|reponse].
 */
function update_github_fetch(): array
{
    $api = rtrim(trim((string)getenv('UPDATE_GITHUB_API')), '/');
    $api = $api !== '' ? $api : 'https://api.github.com';
    [$status, $body] = update_github_get($api . '/repos/' . update_github_repo() . '/releases/latest');

    if ($status === 0) {
        $sortant = function_exists('curl_init') || filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN);
        return ['ok' => false, 'erreur' => $sortant ? 'reseau' : 'indisponible'];
    }
    if ($status === 404) {
        return ['ok' => false, 'erreur' => 'introuvable'];
    }
    if (in_array($status, [401, 403, 429], true)) {
        return ['ok' => false, 'erreur' => 'refuse'];
    }
    $d = $status === 200 ? json_decode($body, true) : null;
    $version = is_array($d) ? ltrim((string)($d['tag_name'] ?? ''), 'vV') : '';
    if (!preg_match('/^\d+(\.\d+){1,3}$/', $version)) {
        return ['ok' => false, 'erreur' => 'reponse'];
    }
    return ['ok' => true, 'release' => [
        'version' => $version,
        'url' => (string)($d['html_url'] ?? ''),
        'date' => substr((string)($d['published_at'] ?? ''), 0, 10),
        'notes' => (string)($d['body'] ?? ''),
    ]];
}

/**
 * Résultat de la vérification, depuis le cache s'il est encore frais (sauf $force). 'plus_recent' est
 * recalculé à chaque appel : une mise à jour appliquée entre-temps le repasse à faux sans nouvelle requête.
 * @return array{ok:bool, checked_at:int, erreur?:string, release?:array, plus_recent:bool}
 */
function update_github_check(bool $force = false): array
{
    $path = update_github_cache_path();
    $repo = update_github_repo();
    $res = null;

    if (!$force && is_file($path)) {
        $cache = json_decode((string)file_get_contents($path), true);
        if (is_array($cache) && ($cache['repo'] ?? '') === $repo && isset($cache['checked_at'])) {
            $ttl = !empty($cache['ok']) ? UPDATE_CHECK_TTL : UPDATE_CHECK_TTL_ERREUR;
            if (time() - (int)$cache['checked_at'] < $ttl) {
                $res = $cache;
            }
        }
    }
    if ($res === null) {
        $res = update_github_fetch() + ['repo' => $repo, 'checked_at' => time()];
        @file_put_contents($path, json_encode($res), LOCK_EX);
    }

    $res['plus_recent'] = !empty($res['ok']) && version_compare($res['release']['version'], APP_VERSION, '>');
    return $res;
}

/**
 * Pour la pastille « MAJ disponible » de la barre du haut, présente sur toutes les pages : ne lit que le cache
 * (aucune requête réseau pendant l'affichage). Si le cache est absent ou périmé, le renouvellement est fait
 * après l'envoi de la page. Retourne ['version' => …] si une version plus récente est publiée, sinon null.
 */
function update_github_badge(): ?array
{
    static $planifie = false;
    $path = update_github_cache_path();
    $cache = is_file($path) ? json_decode((string)file_get_contents($path), true) : null;
    $valide = is_array($cache) && ($cache['repo'] ?? '') === update_github_repo() && isset($cache['checked_at']);

    $ttl = $valide && !empty($cache['ok']) ? UPDATE_CHECK_TTL : UPDATE_CHECK_TTL_ERREUR;
    if (!$planifie && (!$valide || time() - (int)$cache['checked_at'] >= $ttl)) {
        $planifie = true;
        register_shutdown_function(function () {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            update_github_check(true);
        });
    }

    if ($valide && !empty($cache['ok']) && version_compare($cache['release']['version'], APP_VERSION, '>')) {
        return ['version' => $cache['release']['version']];
    }
    return null;
}

/** Notes d'une Release GitHub (lignes « - … » de sa section du journal), au format de changelog_html(). */
function update_github_changelog(array $release): array
{
    $lignes = array_values(array_filter(
        array_map('trim', preg_split('/\R/', $release['notes'])),
        fn($l) => str_starts_with($l, '- ')
    ));
    return [['version' => $release['version'], 'date' => $release['date'], 'lignes' => $lignes]];
}
