<?php

/**
 * Bloc-notes : listes libres (courses, à ne pas oublier…) d'un véhicule, façon Google Keep.
 * Chaque liste a un titre et des éléments qui se cochent (un élément coché passe en fin de liste,
 * barré, et peut être décoché), se modifient sur place et se réordonnent par glisser-déposer.
 * Un élément peut devenir une tâche ou une pièce : la fenêtre complète de saisie s'ouvre préremplie
 * (voir pb_item_vers_tache() et pb_item_vers_piece()), et l'élément disparaît de la liste une fois
 * l'enregistrement réussi. Les modifications sur place répondent en JSON (assets/bloc-notes.js).
 */

function pb_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function pb_texte(string $key, int $max): string
{
    return mb_substr(trim((string)post_str($key, '')), 0, $max);
}

/** Premier lien http(s) (ou www.) du texte d'un élément, prêt à ouvrir ; null s'il n'y en a pas. */
function pb_premier_lien(string $texte): ?string
{
    if (!preg_match('#(?:https?://|www\.)[^\s<>"\']+#iu', $texte, $m)) {
        return null;
    }
    $lien = rtrim($m[0], '.,;:!?)');
    return stripos($lien, 'www.') === 0 ? 'https://' . $lien : $lien;
}

/** Liste du véhicule actif ; réponse 404 JSON (et arrêt) si elle n'existe pas ou appartient à un autre. */
function pb_liste_ou_404(int $id): array
{
    $stmt = db()->prepare('SELECT * FROM listes WHERE id = ? AND vehicule_id = ?');
    $stmt->execute([$id, current_vehicule_id()]);
    $liste = $stmt->fetch();
    if (!$liste) {
        pb_json(['error' => 'not_found'], 404);
        exit;
    }
    return $liste;
}

function pb_item_ou_404(int $id): array
{
    $stmt = db()->prepare('SELECT i.* FROM liste_items i JOIN listes l ON l.id = i.liste_id
        WHERE i.id = ? AND l.vehicule_id = ?');
    $stmt->execute([$id, current_vehicule_id()]);
    $item = $stmt->fetch();
    if (!$item) {
        pb_json(['error' => 'not_found'], 404);
        exit;
    }
    return $item;
}

function pb_index(array $params): void
{
    $vehiculeId = current_vehicule_id();
    $vue = ($_GET['vue'] ?? '') === 'archives' ? 'archives' : 'listes';
    $stmt = db()->prepare('SELECT * FROM listes WHERE vehicule_id = ? AND archivee = ? ORDER BY epinglee DESC, id DESC');
    $stmt->execute([$vehiculeId, $vue === 'archives' ? 1 : 0]);
    $listes = $stmt->fetchAll();
    $nbArchives = $vue === 'archives' ? count($listes) : (int)db()->query('SELECT COUNT(*) FROM listes WHERE archivee = 1 AND vehicule_id = ' . (int)$vehiculeId)->fetchColumn();

    // Libellés connus (toutes les listes du véhicule) : proposés dans la fenêtre des libellés et en filtres.
    $libellesStmt = db()->prepare("SELECT libelles FROM listes WHERE vehicule_id = ? AND libelles <> ''");
    $libellesStmt->execute([$vehiculeId]);
    $libellesConnus = [];
    foreach ($libellesStmt->fetchAll(PDO::FETCH_COLUMN) as $csv) {
        foreach (pb_libelles_liste($csv) as $l) {
            $libellesConnus[mb_strtolower($l)] = $l;
        }
    }
    natcasesort($libellesConnus);

    $items = db()->prepare('SELECT i.id, i.liste_id, i.texte, i.fait FROM liste_items i
        JOIN listes l ON l.id = i.liste_id WHERE l.vehicule_id = ? ORDER BY i.fait, i.ordre, i.id');
    $items->execute([$vehiculeId]);
    $parListe = [];
    foreach ($items->fetchAll() as $item) {
        $parListe[$item['liste_id']][] = $item;
    }
    $imagesStmt = db()->prepare('SELECT g.id, g.liste_id, g.chemin FROM liste_images g
        JOIN listes l ON l.id = g.liste_id WHERE l.vehicule_id = ? ORDER BY g.ordre, g.id');
    $imagesStmt->execute([$vehiculeId]);
    $imagesParListe = [];
    foreach ($imagesStmt->fetchAll() as $image) {
        $imagesParListe[$image['liste_id']][] = $image;
    }
    foreach ($listes as &$liste) {
        $liste['items'] = $parListe[$liste['id']] ?? [];
        $liste['images'] = $imagesParListe[$liste['id']] ?? [];
    }
    unset($liste);

    $phasesStmt = db()->prepare('SELECT id, nom FROM phases WHERE vehicule_id = ? ORDER BY ordre');
    $phasesStmt->execute([$vehiculeId]);

    View::render('bloc-notes/index', [
        'pageTitle' => __('Bloc-notes'),
        'listes' => $listes,
        'vue' => $vue,
        'nbArchives' => $nbArchives,
        'libellesConnus' => array_values($libellesConnus),
        'statutsTache' => listes_valeurs('statut_tache'),
        'priorites' => listes_valeurs('priorite'),
        'statutsPiece' => listes_valeurs('statut_piece'),
        'phases' => $phasesStmt->fetchAll(),
        'categories' => db()->query('SELECT id, nom, couleur FROM categories ORDER BY ordre')->fetchAll(),
    ]);
}

/** Libellés d'une liste, stockés séparés par des virgules (la virgule est donc retirée à la saisie). */
function pb_libelles_liste(string $csv): array
{
    return array_values(array_filter(array_map('trim', explode(',', $csv)), static fn($l) => $l !== ''));
}

/** Liste des rappels échus et non encore acquittés (bannière de la mise en page). */
function bloc_notes_rappels_actifs(int $vehiculeId): array
{
    $stmt = db()->prepare('SELECT id, titre, rappel_at FROM listes
        WHERE vehicule_id = ? AND archivee = 0 AND rappel_vu = 0 AND rappel_at IS NOT NULL AND rappel_at <= NOW()
        ORDER BY rappel_at');
    $stmt->execute([$vehiculeId]);
    return $stmt->fetchAll();
}

function pb_liste_create(array $params): void
{
    Csrf::verifyOrFail();
    db()->prepare('INSERT INTO listes (vehicule_id, titre) VALUES (?, ?)')
        ->execute([current_vehicule_id(), pb_texte('titre', 255)]);
    redirect('/bloc-notes');
}

function pb_liste_titre(array $params): void
{
    Csrf::verifyOrFail();
    $liste = pb_liste_ou_404((int)$params['id']);
    db()->prepare('UPDATE listes SET titre = ? WHERE id = ?')->execute([pb_texte('titre', 255), $liste['id']]);
    pb_json(['ok' => true]);
}

function pb_liste_delete(array $params): void
{
    Csrf::verifyOrFail();
    $liste = pb_liste_ou_404((int)$params['id']);
    $chemins = db()->prepare('SELECT chemin FROM liste_images WHERE liste_id = ?');
    $chemins->execute([$liste['id']]);
    foreach ($chemins->fetchAll(PDO::FETCH_COLUMN) as $chemin) {
        pb_image_supprimer_fichiers($chemin);
    }
    db()->prepare('DELETE FROM listes WHERE id = ?')->execute([$liste['id']]);
    pb_json(['ok' => true]);
}

function pb_item_create(array $params): void
{
    Csrf::verifyOrFail();
    $liste = pb_liste_ou_404((int)$params['id']);
    $texte = pb_texte('texte', 500);
    if ($texte === '') {
        pb_json(['error' => 'empty'], 422);
        return;
    }
    // Nouvel élément : à la fin des éléments à faire.
    $stmt = db()->prepare('SELECT COALESCE(MAX(ordre), -1) + 1 FROM liste_items WHERE liste_id = ? AND fait = 0');
    $stmt->execute([$liste['id']]);
    $ordre = (int)$stmt->fetchColumn();
    db()->prepare('INSERT INTO liste_items (liste_id, texte, ordre) VALUES (?, ?, ?)')
        ->execute([$liste['id'], $texte, $ordre]);
    $item = ['id' => (int)db()->lastInsertId(), 'texte' => $texte, 'fait' => 0];
    ob_start();
    View::partial('bloc-notes/_item', ['item' => $item]);
    pb_json(['id' => $item['id'], 'html' => ob_get_clean()]);
}

function pb_items_ordre(array $params): void
{
    Csrf::verifyOrFail();
    $liste = pb_liste_ou_404((int)$params['id']);
    $ids = array_values(array_unique(array_map('intval', (array)($_POST['ids'] ?? []))));
    $stmt = db()->prepare('UPDATE liste_items SET ordre = ? WHERE id = ? AND liste_id = ?');
    foreach ($ids as $position => $id) {
        $stmt->execute([$position, $id, $liste['id']]);
    }
    pb_json(['ok' => true]);
}

function pb_item_texte(array $params): void
{
    Csrf::verifyOrFail();
    $item = pb_item_ou_404((int)$params['id']);
    $texte = pb_texte('texte', 500);
    if ($texte === '') {
        pb_json(['error' => 'empty', 'texte' => $item['texte']], 422);
        return;
    }
    db()->prepare('UPDATE liste_items SET texte = ? WHERE id = ?')->execute([$texte, $item['id']]);
    pb_json(['ok' => true]);
}

/** Coche ou décoche : l'élément passe en fin du groupe qu'il rejoint (décoché : fin de la liste à faire). */
function pb_item_fait(array $params): void
{
    Csrf::verifyOrFail();
    $item = pb_item_ou_404((int)$params['id']);
    $fait = post_bool('fait') ? 1 : 0;
    $stmt = db()->prepare('SELECT COALESCE(MAX(ordre), -1) + 1 FROM liste_items WHERE liste_id = ? AND fait = ?');
    $stmt->execute([$item['liste_id'], $fait]);
    db()->prepare('UPDATE liste_items SET fait = ?, ordre = ? WHERE id = ?')
        ->execute([$fait, (int)$stmt->fetchColumn(), $item['id']]);
    pb_json(['ok' => true]);
}

function pb_item_delete(array $params): void
{
    Csrf::verifyOrFail();
    $item = pb_item_ou_404((int)$params['id']);
    db()->prepare('DELETE FROM liste_items WHERE id = ?')->execute([$item['id']]);
    pb_json(['ok' => true]);
}

/** Enregistre la tâche saisie dans la fenêtre complète (mêmes champs que /taches), puis retire l'élément. */
function pb_item_vers_tache(array $params): void
{
    Csrf::verifyOrFail();
    $item = pb_item_ou_404((int)$params['id']);
    task_save(null);
    db()->prepare('DELETE FROM liste_items WHERE id = ?')->execute([$item['id']]);
    redirect('/bloc-notes');
}

/** Enregistre la pièce saisie dans la fenêtre complète (mêmes champs que /pieces), puis retire l'élément. */
function pb_item_vers_piece(array $params): void
{
    Csrf::verifyOrFail();
    $item = pb_item_ou_404((int)$params['id']);
    piece_save(null);
    db()->prepare('DELETE FROM liste_items WHERE id = ?')->execute([$item['id']]);
    redirect('/bloc-notes');
}

/**
 * Options d'une liste : seuls les champs présents dans la requête sont modifiés (epinglee, archivee,
 * couleur 0-6, rappel au format AAAA-MM-JJTHH:MM ou vide pour l'effacer, libelles[]).
 */
function pb_liste_options(array $params): void
{
    Csrf::verifyOrFail();
    $liste = pb_liste_ou_404((int)$params['id']);
    $set = [];
    $args = [];
    if (isset($_POST['epinglee'])) {
        $set[] = 'epinglee = ?';
        $args[] = post_bool('epinglee') ? 1 : 0;
    }
    if (isset($_POST['archivee'])) {
        $archivee = post_bool('archivee') ? 1 : 0;
        $set[] = 'archivee = ?';
        $args[] = $archivee;
        // Une liste archivée n'est plus épinglée (elle reviendra à sa place normale une fois restaurée).
        if ($archivee) {
            $set[] = 'epinglee = 0';
        }
    }
    if (isset($_POST['couleur'])) {
        $set[] = 'couleur = ?';
        $args[] = max(0, min(6, post_int('couleur')));
    }
    if (isset($_POST['rappel'])) {
        $quand = DateTime::createFromFormat('Y-m-d\TH:i', (string)post_str('rappel', ''));
        $set[] = 'rappel_at = ?';
        $args[] = $quand ? $quand->format('Y-m-d H:i:00') : null;
        $set[] = 'rappel_vu = 0';
    }
    if (isset($_POST['libelles_envoyes'])) {
        $libelles = [];
        foreach ((array)($_POST['libelles'] ?? []) as $l) {
            $l = mb_substr(trim(str_replace(',', ' ', (string)$l)), 0, 40);
            if ($l !== '') {
                $libelles[mb_strtolower($l)] = $l;
            }
        }
        $set[] = 'libelles = ?';
        $args[] = mb_substr(implode(',', $libelles), 0, 500);
    }
    if ($set) {
        $args[] = $liste['id'];
        db()->prepare('UPDATE listes SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($args);
    }
    pb_json(['ok' => true]);
}

/** Copie la liste (options et éléments, avec leurs coches) juste après l'originale, sans rappel. */
function pb_liste_dupliquer(array $params): void
{
    Csrf::verifyOrFail();
    $liste = pb_liste_ou_404((int)$params['id']);
    $pdo = db();
    $pdo->prepare('INSERT INTO listes (vehicule_id, titre, couleur, libelles) VALUES (?, ?, ?, ?)')
        ->execute([$liste['vehicule_id'], $liste['titre'] !== '' ? __f('%s (copie)', $liste['titre']) : '', $liste['couleur'], $liste['libelles']]);
    $nouvelle = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO liste_items (liste_id, texte, fait, ordre)
        SELECT ?, texte, fait, ordre FROM liste_items WHERE liste_id = ?')->execute([$nouvelle, $liste['id']]);
    $images = $pdo->prepare('SELECT chemin, ordre FROM liste_images WHERE liste_id = ? ORDER BY ordre, id');
    $images->execute([$liste['id']]);
    foreach ($images->fetchAll() as $image) {
        $copie = pb_image_copier($image['chemin']);
        if ($copie !== null) {
            $pdo->prepare('INSERT INTO liste_images (liste_id, chemin, ordre) VALUES (?, ?, ?)')
                ->execute([$nouvelle, $copie, $image['ordre']]);
        }
    }
    pb_json(['ok' => true]);
}

/** « Terminé » sur la bannière d'un rappel échu : il ne s'affiche plus. */
function pb_liste_rappel_ok(array $params): void
{
    Csrf::verifyOrFail();
    $stmt = db()->prepare('UPDATE listes SET rappel_vu = 1 WHERE id = ? AND vehicule_id = ?');
    $stmt->execute([(int)$params['id'], current_vehicule_id()]);
    redirect(safe_retour('/', '/bloc-notes'));
}


// --- Images d'une liste : WebP + vignette dans uploads/listes (mêmes réglages que la galerie et les signets).

function pb_images_dir(): string
{
    return dirname(__DIR__, 2) . '/uploads/listes';
}

function pb_image_vignette(string $chemin): string
{
    return str_replace('/uploads/listes/', '/uploads/listes/thumbs/', $chemin);
}

function pb_image_supprimer_fichiers(string $chemin): void
{
    foreach ([$chemin, pb_image_vignette($chemin)] as $c) {
        $full = dirname(__DIR__, 2) . $c;
        if (str_starts_with($c, '/uploads/listes/') && is_file($full)) {
            unlink($full);
        }
    }
}

/** Copie une image (et sa vignette) sous un nouveau nom, pour la duplication d'une liste. Null en cas d'échec. */
function pb_image_copier(string $chemin): ?string
{
    $source = dirname(__DIR__, 2) . $chemin;
    if (!str_starts_with($chemin, '/uploads/listes/') || !is_file($source)) {
        return null;
    }
    $nom = 'liste-' . bin2hex(random_bytes(5)) . '.' . pathinfo($chemin, PATHINFO_EXTENSION);
    $nouveau = '/uploads/listes/' . $nom;
    if (!copy($source, dirname(__DIR__, 2) . $nouveau)) {
        return null;
    }
    $vignette = dirname(__DIR__, 2) . pb_image_vignette($chemin);
    if (is_file($vignette)) {
        copy($vignette, dirname(__DIR__, 2) . pb_image_vignette($nouveau));
    }
    return $nouveau;
}

/** Enregistre un fichier image téléversé ; retourne le chemin web, ou null si ce n'est pas une image JPEG, PNG ou WebP valide. */
function pb_image_enregistrer(string $tmpPath, int $listeId): ?string
{
    $info = @getimagesize($tmpPath);
    if ($info === false || !isset(GALERIE_EXTENSIONS[$info[2]])) {
        return null;
    }
    $dir = pb_images_dir();
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    uploads_dir_protect($dir);
    $gd = extension_loaded('gd');
    $thumbs = $dir . '/thumbs';
    if ($gd && !is_dir($thumbs)) {
        mkdir($thumbs, 0775, true);
    }
    $base = 'liste-' . $listeId . '-' . bin2hex(random_bytes(5));
    $img = $gd ? image_load_oriented($tmpPath, $info[2]) : false;
    if ($img !== false) {
        $nom = $base . '.webp';
        $ok = image_save_webp($img, $dir . '/' . $nom, IMAGE_WEBP_QUALITY);
        $vignette = image_resized_copy($img, IMAGE_THUMB_MAX_DIM);
        image_save_webp($vignette, $thumbs . '/' . $nom, IMAGE_THUMB_QUALITY);
        if ($vignette !== $img) {
            imagedestroy($vignette);
        }
        imagedestroy($img);
        return $ok ? '/uploads/listes/' . $nom : null;
    }
    $nom = $base . '.' . GALERIE_EXTENSIONS[$info[2]];
    return copy($tmpPath, $dir . '/' . $nom) ? '/uploads/listes/' . $nom : null;
}

/** Ajoute une ou plusieurs images (champ « images[] ») à une liste ; répond avec le HTML des images ajoutées. */
function pb_image_upload(array $params): void
{
    Csrf::verifyOrFail();
    $liste = pb_liste_ou_404((int)$params['id']);
    $fichiers = $_FILES['images'] ?? null;
    if (!$fichiers || !is_array($fichiers['name'])) {
        pb_json(['error' => 'empty'], 422);
        return;
    }
    $stmt = db()->prepare('SELECT COALESCE(MAX(ordre), -1) + 1 FROM liste_images WHERE liste_id = ?');
    $stmt->execute([$liste['id']]);
    $ordre = (int)$stmt->fetchColumn();
    $html = '';
    $refus = [];
    foreach ($fichiers['name'] as $i => $nom) {
        $erreur = $fichiers['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($erreur === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($erreur !== UPLOAD_ERR_OK || $fichiers['size'][$i] > 8 * 1024 * 1024) {
            $refus[] = __f('« %s » dépasse 8 Mo ou n\'a pas pu être envoyée.', $nom);
            continue;
        }
        $chemin = pb_image_enregistrer($fichiers['tmp_name'][$i], (int)$liste['id']);
        if ($chemin === null) {
            $refus[] = __f('« %s » n\'est pas une image JPEG, PNG ou WebP valide.', $nom);
            continue;
        }
        db()->prepare('INSERT INTO liste_images (liste_id, chemin, ordre) VALUES (?, ?, ?)')
            ->execute([$liste['id'], $chemin, $ordre++]);
        ob_start();
        View::partial('bloc-notes/_image', ['image' => ['id' => (int)db()->lastInsertId(), 'chemin' => $chemin]]);
        $html .= ob_get_clean();
    }
    pb_json(['html' => rewrite_base_path($html), 'refus' => $refus], $html === '' && $refus ? 422 : 200);
}

function pb_image_delete(array $params): void
{
    Csrf::verifyOrFail();
    $stmt = db()->prepare('SELECT g.* FROM liste_images g JOIN listes l ON l.id = g.liste_id
        WHERE g.id = ? AND l.vehicule_id = ?');
    $stmt->execute([(int)$params['id'], current_vehicule_id()]);
    $image = $stmt->fetch();
    if (!$image) {
        pb_json(['error' => 'not_found'], 404);
        return;
    }
    pb_image_supprimer_fichiers($image['chemin']);
    db()->prepare('DELETE FROM liste_images WHERE id = ?')->execute([$image['id']]);
    pb_json(['ok' => true]);
}
