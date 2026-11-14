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
    foreach ($listes as &$liste) {
        $liste['items'] = $parListe[$liste['id']] ?? [];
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
