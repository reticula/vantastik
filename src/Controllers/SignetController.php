<?php

/**
 * Signets web (idées, produits, tutoriels...) : voir database/schema.sql pour la table.
 * L'extraction auto (titre/description/illustration) réutilise GALERIE_EXTENSIONS et les
 * helpers image_*() de GalerieController.php/helpers.php plutôt que de dupliquer la conversion
 * WebP + vignette.
 */

const SIGNET_STATUTS = [
    'a_voir' => ['À voir', '#64748b'],
    'retenu' => ['Retenu', '#16a34a'],
    'commande' => ['Commandé', '#2563eb'],
    'ecarte' => ['Écarté', '#dc2626'],
];

const SIGNET_TRIS = [
    'recent' => ['Plus récents', 's.created_at DESC, s.id DESC'],
    'titre' => ['Titre (A→Z)', 's.titre ASC, s.id DESC'],
    'site' => ['Site (A→Z)', '(s.site_nom IS NULL), s.site_nom ASC, s.titre ASC'],
    'prix' => ['Prix croissant', '(s.prix IS NULL), s.prix ASC, s.titre ASC'],
];

function signet_index(array $params): void
{
    $vehiculeId = current_vehicule_id();
    $filtreCategories = get_filter_int_values('categorie_id');
    $filtreStatuts = array_values(array_intersect(get_filter_values('statut'), array_keys(SIGNET_STATUTS)));
    $recherche = trim((string)($_GET['recherche'] ?? ''));
    $vue = ($_GET['vue'] ?? '') === 'liste' ? 'liste' : 'grille';
    $tri = (string)($_GET['tri'] ?? '');
    if (!isset(SIGNET_TRIS[$tri])) {
        $tri = 'recent';
    }

    $where = ['s.vehicule_id = ?'];
    $args = [$vehiculeId];
    add_in_clause($where, $args, 's.categorie_id', $filtreCategories);
    add_in_clause($where, $args, 's.statut', $filtreStatuts);
    if ($recherche !== '') {
        $where[] = '(s.titre LIKE ? OR s.site_nom LIKE ? OR s.description LIKE ? OR s.notes LIKE ?)';
        $like = '%' . $recherche . '%';
        array_push($args, $like, $like, $like, $like);
    }
    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $sql = "SELECT s.*, c.nom AS categorie_nom, c.ordre AS categorie_ordre,
            t.titre AS task_titre, t.numero AS task_numero
        FROM signets s
        LEFT JOIN categories c ON c.id = s.categorie_id
        LEFT JOIN tasks t ON t.id = s.task_id
        $whereSql
        ORDER BY (c.ordre IS NULL), c.ordre, " . SIGNET_TRIS[$tri][1];
    $stmt = db()->prepare($sql);
    $stmt->execute($args);

    // Groupé par catégorie (comme galerie_index() par phase) : "Sans catégorie" reste en
    // dernier grâce au tri SQL ci-dessus (c.ordre IS NULL trié avant les valeurs non nulles).
    // Les signets épinglés sont sortis de leur catégorie pour former une section "Épinglés" en tête.
    $groupes = [];
    $epingles = [];
    foreach ($stmt->fetchAll() as $s) {
        $s = signet_prepare_row($s);
        if ($s['epingle']) {
            $epingles[] = $s;
        } else {
            $groupes[$s['categorie_nom'] ?? 'Sans catégorie'][] = $s;
        }
    }

    $categoriesStmt = db()->query('SELECT id, nom, couleur FROM categories ORDER BY ordre');

    // Compteurs des puces de filtre : toujours sur l'ensemble des signets du véhicule, pour que le
    // nombre affiché ne bouge pas quand on filtre (sinon il serait toujours égal à la sélection).
    $countsCat = db()->prepare('SELECT categorie_id, COUNT(*) AS n FROM signets WHERE vehicule_id = ? GROUP BY categorie_id');
    $countsCat->execute([$vehiculeId]);
    $compteCategories = [];
    foreach ($countsCat->fetchAll() as $row) {
        $compteCategories[(int)($row['categorie_id'] ?? 0)] = (int)$row['n'];
    }
    $countsStatut = db()->prepare('SELECT statut, COUNT(*) AS n, COALESCE(SUM(prix), 0) AS total FROM signets WHERE vehicule_id = ? GROUP BY statut');
    $countsStatut->execute([$vehiculeId]);
    $compteStatuts = [];
    foreach ($countsStatut->fetchAll() as $row) {
        $compteStatuts[$row['statut']] = ['n' => (int)$row['n'], 'total' => (float)$row['total']];
    }

    $tasksStmt = db()->prepare("SELECT t.id, t.titre, t.numero, ph.nom AS phase_nom
        FROM tasks t LEFT JOIN phases ph ON ph.id = t.phase_id
        WHERE t.vehicule_id = ? ORDER BY (ph.ordre IS NULL), ph.ordre, t.ordre");
    $tasksStmt->execute([$vehiculeId]);

    View::render('signets/index', [
        'pageTitle' => __('Signets'),
        'epingles' => $epingles,
        'groupes' => $groupes,
        'categories' => $categoriesStmt->fetchAll(),
        'tasks' => $tasksStmt->fetchAll(),
        'filtreCategories' => $filtreCategories,
        'filtreStatuts' => $filtreStatuts,
        'recherche' => $recherche,
        'vue' => $vue,
        'tri' => $tri,
        'compteCategories' => $compteCategories,
        'compteStatuts' => $compteStatuts,
    ]);
}

/**
 * Complète une ligne signets avec ce dont la vue a besoin : miniature (repli sur l'image complète
 * si la vignette n'existe pas), teinte du dégradé de repli sans illustration, lien "Créer une
 * pièce" (réutilise le fragment #piece-fournisseur= lu par assets/app.js sur /pieces, voir
 * piece_bookmarklet_href()) et données JSON de la fenêtre d'édition partagée.
 */
function signet_prepare_row(array $s): array
{
    $s['image_miniature'] = $s['image'] ? signet_thumb_chemin($s['image']) : null;
    if ($s['image_miniature'] !== null && !is_file(dirname(__DIR__, 2) . $s['image_miniature'])) {
        $s['image_miniature'] = $s['image'];
    }
    $s['teinte'] = crc32((string)($s['site_nom'] ?: $s['titre'])) % 360;
    $s['epingle'] = (int)$s['epingle'] === 1;
    $s['prix'] = $s['prix'] !== null ? (float)$s['prix'] : null;
    if (!isset(SIGNET_STATUTS[$s['statut']])) {
        $s['statut'] = 'a_voir';
    }

    $piece = ['url' => $s['url'], 'nom' => $s['titre']];
    if (!empty($s['categorie_nom'])) {
        $piece['categorie'] = $s['categorie_nom'];
    }
    if ($s['prix'] !== null) {
        $piece['prix'] = $s['prix'];
    }
    $s['piece_href'] = '/pieces#piece-fournisseur=' . rawurlencode((string)json_encode($piece, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    $s['edit_data'] = [
        'id' => (int)$s['id'],
        'titre' => $s['titre'],
        'url' => $s['url'],
        'description' => $s['description'],
        'notes' => $s['notes'],
        'categorie_id' => $s['categorie_id'] !== null ? (int)$s['categorie_id'] : null,
        'statut' => $s['statut'],
        'prix' => $s['prix'],
        'epingle' => $s['epingle'],
        'task_id' => $s['task_id'] !== null ? (int)$s['task_id'] : null,
        'image' => $s['image_miniature'],
    ];
    return $s;
}

/** Montant "12,50 €" (ou "1 234 €" si rond) affiché sur les cartes. */
function signet_prix_display(?float $prix): string
{
    if ($prix === null) {
        return '';
    }
    $decimales = abs($prix - round($prix)) < 0.005 ? 0 : 2;
    if (I18n::lang() === 'en') {
        return '€' . number_format($prix, $decimales, '.', ',');
    }
    return number_format($prix, $decimales, ',', "\u{202F}") . "\u{00A0}€";
}

/** Champs de suivi postés par les formulaires de création/modification : statut, prix, tâche liée. */
function signet_posted_suivi(int $vehiculeId): array
{
    $statut = (string)post_str('statut', 'a_voir');
    if (!isset(SIGNET_STATUTS[$statut])) {
        $statut = 'a_voir';
    }

    $prixBrut = str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], (string)post_str('prix', ''));
    $prix = ($prixBrut !== '' && is_numeric($prixBrut) && (float)$prixBrut >= 0) ? round((float)$prixBrut, 2) : null;

    $taskId = post_int('task_id') ?: null;
    if ($taskId !== null) {
        $task = find_owned('tasks', $taskId);
        $taskId = ($task && (int)$task['vehicule_id'] === $vehiculeId) ? $taskId : null;
    }

    return ['statut' => $statut, 'prix' => $prix, 'task_id' => $taskId];
}


/**
 * Endpoint JSON appelé par la zone de dépôt (assets/app.js) : récupère la page visée et en
 * extrait titre/description/illustrations, sans rien enregistrer — la sauvegarde n'a lieu que
 * si l'utilisateur confirme via signet_create().
 */
function signet_extraire(array $params): void
{
    Csrf::verifyOrFail();
    header('Content-Type: application/json');

    $url = trim((string)($_POST['url'] ?? ''));
    if ($url !== '' && !preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL) || !signet_is_safe_url($url)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'erreur' => __('Cette adresse n\'est pas valide ou n\'est pas accessible.')]);
        return;
    }

    $html = signet_http_get($url, 3 * 1024 * 1024);
    if ($html === null) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'erreur' => __('Impossible de récupérer cette page.')]);
        return;
    }

    $categories = db()->query('SELECT id, nom FROM categories ORDER BY ordre')->fetchAll();
    echo json_encode(['ok' => true, 'url' => $url] + signet_parse_html($html, $url, $categories));
}

function signet_create(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $titre = post_str('titre');
    $url = post_str('url');
    if (!$titre || !$url || !$vehiculeId || !filter_var($url, FILTER_VALIDATE_URL)) {
        Flash::error(__('Le titre et une adresse valide sont obligatoires.'));
        redirect(safe_retour('/signets', '/signets'));
    }

    // L'image proposée vient de la page tierce analysée : revalidée (pas seulement re-servie
    // telle quelle) avant téléchargement, comme n'importe quelle URL saisie côté client.
    $imageUrl = post_str('image_url');
    $image = ($imageUrl && signet_is_safe_url($imageUrl)) ? signet_download_image($imageUrl, $vehiculeId) : null;

    $suivi = signet_posted_suivi($vehiculeId);
    db()->prepare('INSERT INTO signets (vehicule_id, categorie_id, titre, url, site_nom, description, image, statut, prix, task_id, notes)
        VALUES (:vehicule_id, :categorie_id, :titre, :url, :site_nom, :description, :image, :statut, :prix, :task_id, :notes)')
        ->execute([
            'vehicule_id' => $vehiculeId,
            'categorie_id' => post_int('categorie_id') ?: null,
            'titre' => $titre,
            'url' => $url,
            'site_nom' => signet_site_nom($url),
            'description' => post_str('description'),
            'image' => $image,
            'statut' => $suivi['statut'],
            'prix' => $suivi['prix'],
            'task_id' => $suivi['task_id'],
            'notes' => post_str('notes'),
        ]);

    Flash::success(__('Signet ajouté.'));
    redirect(safe_retour('/signets', '/signets'));
}

function signet_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $signet = signet_find($id);
    if (!$signet) {
        redirect(safe_retour('/signets', '/signets'));
    }

    $titre = post_str('titre');
    $url = post_str('url');
    if (!$titre || !$url || !filter_var($url, FILTER_VALIDATE_URL)) {
        Flash::error(__('Le titre et une adresse valide sont obligatoires.'));
        redirect(safe_retour('/signets', '/signets'));
    }

    $image = $signet['image'];
    $nouvelleImage = signet_uploaded_image((int)$signet['vehicule_id']);
    if ($nouvelleImage !== null) {
        // Un fichier envoyé remplace l'illustration actuelle : prioritaire sur la case
        // "Retirer l'illustration", qui n'a alors plus d'effet (les deux dans le même envoi
        // n'a pas de sens, mais autant se comporter de façon prévisible plutôt que de planter).
        if ($image) {
            signet_delete_image_files($image);
        }
        $image = $nouvelleImage;
    } elseif (post_bool('supprimer_image') && $image) {
        signet_delete_image_files($image);
        $image = null;
    }

    $suivi = signet_posted_suivi((int)$signet['vehicule_id']);
    db()->prepare('UPDATE signets SET categorie_id = :categorie_id, titre = :titre, url = :url,
            site_nom = :site_nom, description = :description, image = :image, statut = :statut,
            prix = :prix, epingle = :epingle, task_id = :task_id, notes = :notes
        WHERE id = :id')
        ->execute([
            'id' => $id,
            'categorie_id' => post_int('categorie_id') ?: null,
            'titre' => $titre,
            'url' => $url,
            'site_nom' => signet_site_nom($url),
            'description' => post_str('description'),
            'image' => $image,
            'statut' => $suivi['statut'],
            'prix' => $suivi['prix'],
            'epingle' => post_bool('epingle') ? 1 : 0,
            'task_id' => $suivi['task_id'],
            'notes' => post_str('notes'),
        ]);

    Flash::success(__('Signet mis à jour.'));
    redirect(safe_retour('/signets', '/signets'));
}

/** Changement rapide de statut depuis la carte (liste déroulante colorée qui se soumet seule). */
function signet_update_statut(array $params): void
{
    Csrf::verifyOrFail();
    $signet = signet_find((int)$params['id']);
    $statut = (string)post_str('statut', '');
    if ($signet && isset(SIGNET_STATUTS[$statut])) {
        db()->prepare('UPDATE signets SET statut = ? WHERE id = ?')->execute([$statut, $signet['id']]);
    }
    redirect(safe_retour('/signets', '/signets'));
}

/** Épingle/désépingle un signet (section "Épinglés" en tête de page). */
function signet_toggle_epingle(array $params): void
{
    Csrf::verifyOrFail();
    $signet = signet_find((int)$params['id']);
    if ($signet) {
        db()->prepare('UPDATE signets SET epingle = ? WHERE id = ?')->execute([(int)$signet['epingle'] === 1 ? 0 : 1, $signet['id']]);
    }
    redirect(safe_retour('/signets', '/signets'));
}

/**
 * Reclassement par glisser-déposer d'une carte sur une puce/section de catégorie (voir
 * assets/app.js) : endpoint JSON, la page se recharge ensuite côté client. categorie_id = 0 retire
 * la catégorie.
 */
function signet_update_categorie(array $params): void
{
    Csrf::verifyOrFail();
    header('Content-Type: application/json');
    $signet = signet_find((int)$params['id']);
    $categorieId = post_int('categorie_id');
    if (!$signet || ($categorieId > 0 && !db()->query('SELECT 1 FROM categories WHERE id = ' . $categorieId)->fetch())) {
        http_response_code(422);
        echo json_encode(['ok' => false]);
        return;
    }
    db()->prepare('UPDATE signets SET categorie_id = ? WHERE id = ?')->execute([$categorieId ?: null, $signet['id']]);
    echo json_encode(['ok' => true]);
}

function signet_delete(array $params): void
{
    Csrf::verifyOrFail();
    $signet = signet_find((int)$params['id']);
    if ($signet) {
        if ($signet['image']) {
            signet_delete_image_files($signet['image']);
        }
        db()->prepare('DELETE FROM signets WHERE id = ?')->execute([$signet['id']]);
        Flash::success(__('Signet supprimé.'));
    }
    redirect(safe_retour('/signets', '/signets'));
}

function signet_find(int $id): array|false
{
    return find_owned('signets', $id);
}

/** Nom de domaine affiché pour un signet (ex. "aliexpress.com"), ou null si l'URL est invalide. */
function signet_site_nom(string $url): ?string
{
    $host = parse_url($url, PHP_URL_HOST);
    return $host ? strip_subdomains($host) : null;
}

function signet_delete_image_files(string $chemin): void
{
    $full = dirname(__DIR__, 2) . $chemin;
    if (is_file($full)) {
        unlink($full);
    }
    $thumb = dirname(__DIR__, 2) . signet_thumb_chemin($chemin);
    if (is_file($thumb)) {
        unlink($thumb);
    }
}

/** Dossier local de stockage des illustrations de signets. */
function signet_images_dir(): string
{
    return dirname(__DIR__, 2) . '/uploads/signets';
}

/** Chemin web de la vignette correspondant à une illustration, même convention que la galerie. */
function signet_thumb_chemin(string $chemin): string
{
    return str_replace('/uploads/signets/', '/uploads/signets/thumbs/', $chemin);
}

/**
 * Bookmarklet "+ Ajouter à Signets" : contourne les sites qui bloquent la récupération
 * automatique côté serveur (protection anti-robot type DataDome/Cloudflare — voir
 * signet_http_get(), qui ne peut pas franchir un défi JS) en lisant titre/description/
 * illustrations directement dans la page réelle ouverte dans le navigateur de l'utilisateur :
 * puisque c'est lui qui la consulte, elle a déjà passé toute protection anti-bot du site.
 * Les infos sont transmises au navigateur en rouvrant /signets avec un fragment d'URL
 * (#signet=...) — jamais envoyé au serveur, lu et traité par assets/app.js exactement comme un
 * résultat de /signets/extraire (même structure de données, même fonction de rendu de l'aperçu).
 */
function signet_bookmarklet_href(): string
{
    $target = json_encode(absolute_base_url() . '/signets');
    $js = <<<JS
        (function () {
            function meta(p) {
                var e = document.querySelector('meta[property="' + p + '"]') || document.querySelector('meta[name="' + p + '"]');
                var v = e ? (e.getAttribute('content') || '').trim() : '';
                return v || null;
            }
            function estSvg(src) { return /\.svg(\?|#|$)/i.test(src.split('/').pop()); }
            var titre = meta('og:title') || meta('twitter:title') || document.title || location.hostname;
            var description = meta('og:description') || meta('description') || meta('twitter:description') || '';
            var images = [];
            var og = meta('og:image') || meta('twitter:image');
            if (og && !estSvg(og)) images.push(og);
            var imgs = document.images;
            for (var i = 0; i < imgs.length && images.length < 24; i++) {
                var src = imgs[i].currentSrc || imgs[i].src;
                if (!src || images.indexOf(src) !== -1) continue;
                if (imgs[i].naturalWidth && imgs[i].naturalWidth < 48) continue;
                if (estSvg(src)) continue;
                images.push(src);
            }
            function prixPage() {
                var p = meta('product:price:amount') || meta('og:price:amount');
                if (p) return p;
                var ld = document.querySelectorAll('script[type="application/ld+json"]');
                for (var k = 0; k < ld.length; k++) {
                    try {
                        var d = JSON.parse(ld[k].textContent);
                        var items = d['@graph'] || (Array.isArray(d) ? d : [d]);
                        for (var m = 0; m < items.length; m++) {
                            var o = items[m] && items[m].offers;
                            if (Array.isArray(o)) o = o[0];
                            if (o && o.price) return String(o.price);
                        }
                    } catch (e) {}
                }
                return null;
            }
            var payload = { url: location.href, titre: titre, description: description, site_nom: location.hostname, images: images, prix: prixPage() };
            window.open({$target} + '#signet=' + encodeURIComponent(JSON.stringify(payload)), '_blank');
        })();
        JS;
    // Minifié en une seule ligne : un javascript: URI conserve mal les retours à la ligne une
    // fois posé dans un attribut href, et la longueur importe peu ici (jamais affiché).
    $js = trim((string)preg_replace('/\s+/', ' ', $js));
    return 'javascript:' . $js;
}

/* --------------------------------------------------------------------------------------------
 * Extraction : récupération réseau (avec garde-fou SSRF) et analyse du HTML de la page visée.
 * ------------------------------------------------------------------------------------------ */

/**
 * Vérifie qu'une URL est http(s) et ne pointe pas vers une adresse privée/locale/réservée
 * (boucle locale, réseaux internes RFC1918, lien-local...) avant d'aller la chercher côté
 * serveur — cette page tourne derrière un login mais reste exposée à une URL fournie par
 * l'utilisateur, donc un minimum de garde-fou contre le SSRF (accès forcé à une adresse interne
 * du réseau/serveur via ce champ) reste de mise.
 */
function signet_is_safe_url(string $url): bool
{
    $parts = parse_url($url);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }
    if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
        return false;
    }

    $host = $parts['host'];
    $isLiteralIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
    $ip = $isLiteralIp ? $host : gethostbyname($host);
    if (!$isLiteralIp && $ip === $host) {
        return false; // Résolution DNS échouée.
    }

    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

/**
 * Récupère le corps d'une URL http(s), tronqué à $maxBytes (le HTML d'une page suffit très
 * largement à contenir ses balises meta et premières images, pas la peine de tout charger).
 * curl si disponible (hébergements mutualisés l'ont presque toujours), repli sur
 * file_get_contents() si seul allow_url_fopen est activé ; retourne null si aucun des deux
 * n'est utilisable ou si la requête échoue.
 */
function signet_http_get(string $url, int $maxBytes): ?string
{
    if (!signet_is_safe_url($url)) {
        return null;
    }

    $userAgent = 'Mozilla/5.0 (compatible; VanConversionPlanner/1.0; +signet)';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_USERAGENT => $userAgent,
            CURLOPT_RANGE => '0-' . $maxBytes,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $status >= 400) {
            return null;
        }
        return substr((string)$body, 0, $maxBytes);
    }

    if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        return null;
    }
    $context = stream_context_create([
        'http' => [
            'timeout' => 8,
            'follow_location' => 1,
            'max_redirects' => 3,
            'header' => "User-Agent: $userAgent\r\n",
            'ignore_errors' => true,
        ],
    ]);
    $body = @file_get_contents($url, false, $context, 0, $maxBytes);
    return $body !== false ? $body : null;
}

/**
 * Résout une URL potentiellement relative (ex. og:image="/img/photo.jpg") en URL absolue par
 * rapport à la page qui la contient. Retourne null si $base n'est pas une URL http(s) exploitable.
 */
function signet_resolve_url(string $base, string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }

    $baseParts = parse_url($base);
    if (!$baseParts || empty($baseParts['scheme']) || empty($baseParts['host'])) {
        return null;
    }
    $root = $baseParts['scheme'] . '://' . $baseParts['host'] . (isset($baseParts['port']) ? ':' . $baseParts['port'] : '');

    if (str_starts_with($url, '//')) {
        return $baseParts['scheme'] . ':' . $url;
    }
    if (str_starts_with($url, '/')) {
        return $root . $url;
    }

    $basePath = $baseParts['path'] ?? '/';
    $dir = substr($basePath, 0, strrpos($basePath, '/') + 1) ?: '/';
    $segments = explode('/', $dir . $url);
    $resolved = [];
    foreach ($segments as $segment) {
        if ($segment === '' || $segment === '.') {
            continue;
        }
        if ($segment === '..') {
            array_pop($resolved);
            continue;
        }
        $resolved[] = $segment;
    }
    return $root . '/' . implode('/', $resolved);
}

/** Vrai si l'URL pointe vers un fichier .svg (à l'extension, avant toute requête réseau). */
function signet_is_svg_url(string $url): bool
{
    $path = (string)parse_url($url, PHP_URL_PATH);
    return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg';
}

/**
 * Extrait titre/description/nom de site/illustrations candidates du HTML d'une page — priorité
 * aux balises Open Graph (bien plus fiables qu'un simple <title>/<img>, et c'est justement ce
 * que ces balises sont faites pour fournir aux aperçus de lien), avec repli sur le contenu brut
 * de la page si elles sont absentes.
 */
function signet_parse_html(string $html, string $baseUrl, array $categories = []): array
{
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    // Force l'interprétation en UTF-8 : sans cette déclaration, DOMDocument suppose souvent
    // Latin-1 par défaut quand la page ne précise pas son charset assez tôt dans le <head>.
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    $xpath = new DOMXPath($doc);

    $meta = function (string $name) use ($xpath): ?string {
        $node = $xpath->query("//meta[@property='$name']/@content | //meta[@name='$name']/@content")->item(0);
        $value = $node ? trim($node->nodeValue) : '';
        return $value !== '' ? $value : null;
    };

    $siteNom = signet_site_nom($baseUrl);

    $ogTitre = $meta('og:title') ?? $meta('twitter:title');
    $titre = $ogTitre;
    if (!$titre) {
        $titleNode = $xpath->query('//title')->item(0);
        $titre = $titleNode ? trim(preg_replace('/\s+/', ' ', $titleNode->nodeValue)) : null;
    }

    $description = $meta('og:description') ?? $meta('description') ?? $meta('twitter:description');

    // Illustration Open Graph en tête de liste (c'est celle que le site met lui-même en avant),
    // puis les images du corps de page dans leur ordre d'apparition, en écartant les doublons.
    // Les SVG sont écartés dès ici : le téléchargement (signet_download_image() ->
    // signet_store_image_file()) ne sait pas les enregistrer (getimagesize() ne reconnaît pas ce
    // format) et échouerait silencieusement une fois l'utilisateur son choix fait — autant ne pas
    // proposer une image qui ne pourra jamais être enregistrée.
    $images = [];
    $ogImage = $meta('og:image') ?? $meta('twitter:image');
    if ($ogImage) {
        $resolved = signet_resolve_url($baseUrl, $ogImage);
        if ($resolved && !signet_is_svg_url($resolved)) {
            $images[] = $resolved;
        }
    }
    foreach ($xpath->query('//img/@src') as $node) {
        if (count($images) >= 16) {
            break;
        }
        $resolved = signet_resolve_url($baseUrl, trim($node->nodeValue));
        if ($resolved && !signet_is_svg_url($resolved) && !in_array($resolved, $images, true)) {
            $images[] = $resolved;
        }
    }

    // Une page sans la moindre balise Open Graph/Twitter Card, description ou image exploitable a
    // de très fortes chances d'être un mur anti-robot (captcha, "active JavaScript"...) plutôt
    // qu'une vraie page produit — le <title> brut y est souvent quand même présent (donc pas un
    // indicateur fiable à lui seul : DataDome, par exemple, pose <title>nomdedomaine</title>).
    $pauvre = $ogTitre === null && $description === null && empty($images);

    // Prix et catégorie suggérée : mêmes heuristiques que les fiches Pièces (JSON-LD Product, balises
    // meta, fil d'ariane — voir piece_parse_html()), pour préremplir l'aperçu sans rien imposer.
    $produit = piece_jsonld_product($xpath);
    $prix = $produit['prix'] ?? piece_price_from_string((string)($meta('product:price:amount') ?? $meta('og:price:amount') ?? ''));
    $categorieCandidats = $produit['categorie_candidats']
        ?? piece_split_categorie($meta('product:category'))
        ?? piece_breadcrumb_labels($xpath);
    $categorieId = ($categories && $categorieCandidats) ? piece_match_categorie($categorieCandidats, $categories) : null;

    return [
        'titre' => $titre ?: ($siteNom ?? $baseUrl),
        'description' => $description,
        'site_nom' => $siteNom,
        'images' => $images,
        'prix' => $prix,
        'categorie_id' => $categorieId,
        'pauvre' => $pauvre,
    ];
}

/**
 * Télécharge l'illustration choisie par l'utilisateur parmi celles proposées (extraction ou
 * bookmarklet) et l'enregistre en WebP + vignette. Retourne le chemin web enregistré, ou null si
 * le téléchargement échoue ou si le fichier récupéré n'est pas une image reconnue.
 */
function signet_download_image(string $imageUrl, int $vehiculeId): ?string
{
    $data = signet_http_get($imageUrl, 8 * 1024 * 1024);
    if ($data === null || $data === '') {
        return null;
    }

    $tmp = tempnam(sys_get_temp_dir(), 'signet');
    file_put_contents($tmp, $data);
    $saved = signet_store_image_file($tmp, $vehiculeId);
    @unlink($tmp);
    return $saved;
}

/**
 * Enregistre le fichier uploadé via le champ "image_fichier" du formulaire d'édition (voir
 * signets/_form.php et signet_update()) comme nouvelle illustration — pour remplacer
 * manuellement une illustration auto-extraite, notamment quand aucune n'a pu être récupérée
 * automatiquement (site protégé). Retourne null (et pose un message d'erreur) si aucun fichier
 * n'a été choisi, s'il dépasse 8 Mo, ou s'il n'est pas une image JPEG/PNG/WebP valide.
 */
function signet_uploaded_image(int $vehiculeId): ?string
{
    $file = $_FILES['image_fichier'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        Flash::error(__('L\'illustration n\'a pas pu être envoyée, réessayez.'));
        return null;
    }
    if ($file['size'] > 8 * 1024 * 1024) {
        Flash::error(__f('« %s » dépasse 8 Mo et n\'a pas été utilisée comme illustration.', $file['name']));
        return null;
    }

    $saved = signet_store_image_file($file['tmp_name'], $vehiculeId);
    if ($saved === null) {
        Flash::error(__f('« %s » n\'est pas une image JPEG, PNG ou WebP valide.', $file['name']));
    }
    return $saved;
}

/**
 * Enregistre un fichier image local quelconque (téléchargé depuis le web par
 * signet_download_image(), ou uploadé par signet_uploaded_image()) en WebP + vignette dans le
 * dossier des illustrations de signets (mêmes réglages que la galerie photo, voir
 * GALERIE_EXTENSIONS et IMAGE_WEBP_QUALITY/IMAGE_THUMB_*). Ne supprime jamais $tmpPath, à la
 * charge de l'appelant. Retourne le chemin web enregistré, ou null si le fichier n'est pas une
 * image reconnue ou si l'enregistrement échoue.
 */
function signet_store_image_file(string $tmpPath, int $vehiculeId): ?string
{
    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false || !isset(GALERIE_EXTENSIONS[$imageInfo[2]])) {
        return null;
    }

    $dir = signet_images_dir();
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    uploads_dir_protect($dir);

    $gdOk = extension_loaded('gd');
    $thumbsDir = $dir . '/thumbs';
    if ($gdOk && !is_dir($thumbsDir)) {
        mkdir($thumbsDir, 0775, true);
    }

    $basename = 'signet-' . $vehiculeId . '-' . bin2hex(random_bytes(5));
    $img = $gdOk ? image_load_oriented($tmpPath, $imageInfo[2]) : false;
    if ($img !== false) {
        $filename = $basename . '.webp';
        $saved = image_save_webp($img, $dir . '/' . $filename, IMAGE_WEBP_QUALITY);
        $thumb = image_resized_copy($img, IMAGE_THUMB_MAX_DIM);
        image_save_webp($thumb, $thumbsDir . '/' . $filename, IMAGE_THUMB_QUALITY);
        if ($thumb !== $img) {
            imagedestroy($thumb);
        }
        imagedestroy($img);
        return $saved ? '/uploads/signets/' . $filename : null;
    }

    $filename = $basename . '.' . GALERIE_EXTENSIONS[$imageInfo[2]];
    return copy($tmpPath, $dir . '/' . $filename) ? '/uploads/signets/' . $filename : null;
}
