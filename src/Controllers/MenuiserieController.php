<?php

/**
 * Page Menuiserie : calepinage des découpes de meubles dans des panneaux de bois.
 *
 * Le calcul (placement des pièces, statistiques, dessin) tourne côté navigateur (assets/calepinage-
 * core.js, calepinage-worker.js, calepinage.js). Le serveur ne fait que mémoriser :
 * - le stock de panneaux (panneaux_stock), éventuellement lié à une ligne de Pièces & coûts
 *   (piece_id : nom, quantité et prix restent alors ceux de la pièce, lus en direct) ;
 * - les découpes à débiter (decoupes) ;
 * - les calepinages enregistrés (calepinages.donnees : JSON opaque produit par le navigateur).
 *
 * Les deux tableaux s'enregistrent par lot (menuiserie_*_save) : le navigateur envoie la liste
 * complète des lignes, le serveur met à jour, ajoute et supprime en une transaction, puis renvoie
 * les lignes telles qu'enregistrées (avec leurs id).
 */

function menuiserie_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/**
 * Id de la catégorie « Mobilier » (clé cat_furniture : « Furniture » dans une base anglaise), 0 si elle
 * n'existe pas ; les catégories se comparent par clé, jamais par leur libellé.
 */
function menuiserie_categorie_mobilier(): int
{
    foreach (db()->query('SELECT id, nom FROM categories ORDER BY ordre, id')->fetchAll() as $c) {
        if (Vocab::is($c['nom'], 'cat_furniture')) {
            return (int)$c['id'];
        }
    }
    return 0;
}

/** Panneaux du véhicule, avec nom, quantité, prix et statut repris de la pièce liée le cas échéant. */
function menuiserie_panneaux_rows(int $vehiculeId): array
{
    $stmt = db()->prepare('SELECT ps.*, p.nom AS piece_nom, p.quantite AS piece_quantite,
            p.cout_unit_prevu AS piece_prevu, p.cout_unit_reel AS piece_reel, p.statut AS piece_statut
        FROM panneaux_stock ps
        LEFT JOIN pieces p ON p.id = ps.piece_id
        WHERE ps.vehicule_id = ?
        ORDER BY ps.ordre, ps.id');
    $stmt->execute([$vehiculeId]);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $lie = $r['piece_id'] !== null && $r['piece_nom'] !== null;
        $prix = $r['prix_unitaire'];
        if ($lie) {
            $prix = $r['piece_reel'] !== null ? $r['piece_reel'] : $r['piece_prevu'];
        }
        $rows[] = [
            'id' => (int)$r['id'],
            'piece_id' => $lie ? (int)$r['piece_id'] : null,
            'piece_statut' => $lie ? __($r['piece_statut']) : null,
            'nom' => $lie ? $r['piece_nom'] : $r['nom'],
            'materiau' => $r['materiau'],
            'epaisseur_mm' => $r['epaisseur_mm'] !== null ? (float)$r['epaisseur_mm'] : null,
            'longueur_mm' => (float)$r['longueur_mm'],
            'largeur_mm' => (float)$r['largeur_mm'],
            'quantite' => $lie ? (float)$r['piece_quantite'] : (float)$r['quantite'],
            'prix_unitaire' => $prix !== null ? (float)$prix : null,
            'est_chute' => (int)$r['est_chute'],
            'utilise' => (int)$r['utilise'],
            'code' => (string)$r['code'],
        ];
    }
    return $rows;
}

function menuiserie_decoupes_rows(int $vehiculeId): array
{
    $stmt = db()->prepare('SELECT * FROM decoupes WHERE vehicule_id = ? ORDER BY ordre, id');
    $stmt->execute([$vehiculeId]);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [
            'id' => (int)$r['id'],
            'meuble' => $r['meuble'],
            'nom' => $r['nom'],
            'longueur_mm' => (float)$r['longueur_mm'],
            'largeur_mm' => (float)$r['largeur_mm'],
            'quantite' => (int)$r['quantite'],
            'materiau' => $r['materiau'],
            'epaisseur_mm' => $r['epaisseur_mm'] !== null ? (float)$r['epaisseur_mm'] : null,
            'rotation_autorisee' => (int)$r['rotation_autorisee'],
            'chants' => (int)$r['chants'],
            'code' => (string)$r['code'],
            'forme' => $r['forme'] !== null ? json_decode((string)$r['forme'], true) : null,
        ];
    }
    return $rows;
}

function menuiserie_index(array $params): void
{
    $vehiculeId = current_vehicule_id();
    if (!$vehiculeId) {
        redirect('/vehicule/nouveau');
    }
    $onglet = (string)($_GET['onglet'] ?? 'preparation');
    // Panneaux et Découpes forment un seul onglet (« preparation ») : les anciens liens y mènent.
    if (in_array($onglet, ['panneaux', 'decoupes'], true)) {
        $onglet = 'preparation';
    }
    if (!in_array($onglet, ['preparation', 'calepinage'], true)) {
        $onglet = 'preparation';
    }

    // Pièces proposées à la reprise (onglet Panneaux) : le navigateur filtre et lit les dimensions
    // dans le nom et les notes (voir parseDimensions() dans assets/calepinage-core.js).
    $stmt = db()->prepare('SELECT p.id, p.nom, p.notes, p.quantite, p.statut, c.nom AS categorie
        FROM pieces p JOIN categories c ON c.id = p.categorie_id
        WHERE p.vehicule_id = ? ORDER BY c.ordre, p.nom');
    $stmt->execute([$vehiculeId]);
    $pieces = array_map(fn($p) => [
        'id' => (int)$p['id'],
        'nom' => $p['nom'],
        'notes' => (string)$p['notes'],
        'quantite' => (float)$p['quantite'],
        'statut' => __($p['statut']),
        'categorie' => __($p['categorie']),
    ], $stmt->fetchAll());

    $stmt = db()->prepare('SELECT id, nom, taux_chute, nb_panneaux, updated_at
        FROM calepinages WHERE vehicule_id = ? ORDER BY updated_at DESC, id DESC');
    $stmt->execute([$vehiculeId]);
    $calepinages = array_map(fn($c) => [
        'id' => (int)$c['id'],
        'nom' => $c['nom'],
        'taux_chute' => $c['taux_chute'] !== null ? (float)$c['taux_chute'] : null,
        'nb_panneaux' => $c['nb_panneaux'] !== null ? (int)$c['nb_panneaux'] : null,
        'maj' => format_date(substr((string)$c['updated_at'], 0, 10)),
    ], $stmt->fetchAll());

    $vehicule = current_vehicule();
    $vehiculeNom = $vehicule ? vehicule_label($vehicule) : '';

    $stmt = db()->prepare('SELECT id, nom FROM phases WHERE vehicule_id = ? ORDER BY ordre, id');
    $stmt->execute([$vehiculeId]);
    $phases = array_map(fn($p) => ['id' => (int)$p['id'], 'nom' => $p['nom']], $stmt->fetchAll());

    // Meubles déjà envoyés vers Pièces & coûts (repérés par la mention « menuiserie-meuble:NOM » des notes).
    $stmt = db()->prepare("SELECT id, notes, poids_unitaire_kg, zones_masse FROM pieces WHERE vehicule_id = ? AND notes LIKE 'menuiserie-meuble:%'");
    $stmt->execute([$vehiculeId]);
    $meublesEnvoyes = [];
    foreach ($stmt->fetchAll() as $r) {
        $nom = menuiserie_meuble_marqueur((string)$r['notes']);
        if ($nom !== null) {
            $meublesEnvoyes[$nom] = ['id' => (int)$r['id'], 'poids' => $r['poids_unitaire_kg'] !== null ? (float)$r['poids_unitaire_kg'] : null, 'zones' => (string)$r['zones_masse']];
        }
    }

    View::render('menuiserie/index', [
        'pageTitle' => __('Menuiserie'),
        'onglet' => $onglet,
        'etat' => [
            'panneaux' => menuiserie_panneaux_rows($vehiculeId),
            'decoupes' => menuiserie_decoupes_rows($vehiculeId),
            'pieces' => $pieces,
            'calepinages' => $calepinages,
            'phases' => $phases,
            'vehicule' => $vehiculeNom,
            'zones' => array_map(fn($z) => ['id' => $z['id'], 'label' => __($z['label'])], ZONES_MASSE),
            'meublesEnvoyes' => (object)$meublesEnvoyes,
            'reglages' => menuiserie_reglages_get($vehiculeId),
        ],
    ]);
}

/** Décode le JSON `donnees` posté (liste de lignes) ; null si absent ou invalide. */
function menuiserie_posted_rows(): ?array
{
    $donnees = (string)($_POST['donnees'] ?? '');
    if (strlen($donnees) > 500000) {
        return null;
    }
    $rows = json_decode($donnees, true);
    return is_array($rows) && array_is_list($rows) && count($rows) <= 2000 ? $rows : null;
}

function menuiserie_dim(mixed $v, float $max = 100000.0): float
{
    $f = is_numeric($v) ? (float)$v : 0.0;
    return max(0.0, min($max, round($f, 1)));
}

/** Libellé d'un panneau ou d'une pièce : 3 caractères au plus, lettres et chiffres, en majuscules. */
function menuiserie_code(mixed $v): string
{
    return substr(preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$v)), 0, 3);
}

function menuiserie_nullable_dim(mixed $v, float $max): ?float
{
    if ($v === null || $v === '' || !is_numeric($v)) {
        return null;
    }
    $f = round((float)$v, 1);
    return $f > 0 ? min($max, $f) : null;
}

function menuiserie_panneaux_save(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $rows = menuiserie_posted_rows();
    if (!$vehiculeId || $rows === null) {
        menuiserie_json(['ok' => false], 400);
        return;
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM pieces WHERE vehicule_id = ?');
    $stmt->execute([$vehiculeId]);
    $piecesValides = array_flip(array_map('intval', array_column($stmt->fetchAll(), 'id')));
    $stmt = $pdo->prepare('SELECT id FROM panneaux_stock WHERE vehicule_id = ?');
    $stmt->execute([$vehiculeId]);
    $existants = array_flip(array_map('intval', array_column($stmt->fetchAll(), 'id')));

    $pdo->beginTransaction();
    try {
        $gardes = [];
        $ordre = 0;
        foreach ($rows as $r) {
            if (!is_array($r)) {
                continue;
            }
            $pieceId = (int)($r['piece_id'] ?? 0);
            $pieceId = isset($piecesValides[$pieceId]) ? $pieceId : null;
            $nom = mb_substr(trim((string)($r['nom'] ?? '')), 0, 150);
            $materiau = mb_substr(trim((string)($r['materiau'] ?? '')), 0, 100);
            $longueur = menuiserie_dim($r['longueur_mm'] ?? 0);
            $largeur = menuiserie_dim($r['largeur_mm'] ?? 0);
            if ($pieceId === null && $nom === '' && $materiau === '' && $longueur == 0 && $largeur == 0) {
                continue; // ligne vide laissée dans le tableau
            }
            $data = [
                $pieceId,
                // Une pièce liée porte déjà le nom, la quantité et le prix : rien de redondant ici.
                $pieceId === null ? $nom : '',
                $materiau,
                menuiserie_nullable_dim($r['epaisseur_mm'] ?? null, 500),
                $longueur,
                $largeur,
                $pieceId === null ? max(0.0, min(100000.0, round((float)($r['quantite'] ?? 1), 2))) : 1,
                $pieceId === null && is_numeric($r['prix_unitaire'] ?? null) ? max(0.0, round((float)$r['prix_unitaire'], 2)) : null,
                !empty($r['est_chute']) ? 1 : 0,
                array_key_exists('utilise', $r) && empty($r['utilise']) ? 0 : 1,
                menuiserie_code($r['code'] ?? ''),
                $ordre++,
            ];
            $id = (int)($r['id'] ?? 0);
            if ($id && isset($existants[$id])) {
                $pdo->prepare('UPDATE panneaux_stock SET piece_id = ?, nom = ?, materiau = ?, epaisseur_mm = ?,
                        longueur_mm = ?, largeur_mm = ?, quantite = ?, prix_unitaire = ?,
                        est_chute = ?, utilise = ?, code = ?, ordre = ? WHERE id = ? AND vehicule_id = ?')
                    ->execute([...$data, $id, $vehiculeId]);
                $gardes[$id] = true;
            } else {
                $pdo->prepare('INSERT INTO panneaux_stock (piece_id, nom, materiau, epaisseur_mm, longueur_mm,
                        largeur_mm, quantite, prix_unitaire, est_chute, utilise, code, ordre, vehicule_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([...$data, $vehiculeId]);
                $gardes[(int)$pdo->lastInsertId()] = true;
            }
        }
        foreach (array_keys($existants) as $id) {
            if (!isset($gardes[$id])) {
                $pdo->prepare('DELETE FROM panneaux_stock WHERE id = ? AND vehicule_id = ?')->execute([$id, $vehiculeId]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        menuiserie_json(['ok' => false], 500);
        return;
    }
    menuiserie_json(['ok' => true, 'rows' => menuiserie_panneaux_rows($vehiculeId)]);
}

function menuiserie_decoupes_save(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $rows = menuiserie_posted_rows();
    if (!$vehiculeId || $rows === null) {
        menuiserie_json(['ok' => false], 400);
        return;
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM decoupes WHERE vehicule_id = ?');
    $stmt->execute([$vehiculeId]);
    $existants = array_flip(array_map('intval', array_column($stmt->fetchAll(), 'id')));

    $pdo->beginTransaction();
    try {
        $gardes = [];
        $ordre = 0;
        foreach ($rows as $r) {
            if (!is_array($r)) {
                continue;
            }
            $nom = mb_substr(trim((string)($r['nom'] ?? '')), 0, 150);
            $meuble = mb_substr(trim((string)($r['meuble'] ?? '')), 0, 100);
            $materiau = mb_substr(trim((string)($r['materiau'] ?? '')), 0, 100);
            $longueur = menuiserie_dim($r['longueur_mm'] ?? 0);
            $largeur = menuiserie_dim($r['largeur_mm'] ?? 0);
            if ($nom === '' && $meuble === '' && $materiau === '' && $longueur == 0 && $largeur == 0) {
                continue;
            }
            $data = [
                $meuble,
                $nom,
                $longueur,
                $largeur,
                max(1, min(10000, (int)($r['quantite'] ?? 1))),
                $materiau,
                menuiserie_nullable_dim($r['epaisseur_mm'] ?? null, 500),
                array_key_exists('rotation_autorisee', $r) && empty($r['rotation_autorisee']) ? 0 : 1,
                max(0, min(15, (int)($r['chants'] ?? 0))),
                ($forme = menuiserie_forme_clean($r['forme'] ?? null)) !== null ? json_encode($forme) : null,
                menuiserie_code($r['code'] ?? ''),
                $ordre++,
            ];
            $id = (int)($r['id'] ?? 0);
            if ($id && isset($existants[$id])) {
                $pdo->prepare('UPDATE decoupes SET meuble = ?, nom = ?, longueur_mm = ?, largeur_mm = ?, quantite = ?,
                        materiau = ?, epaisseur_mm = ?, rotation_autorisee = ?, chants = ?, forme = ?, code = ?, ordre = ? WHERE id = ? AND vehicule_id = ?')
                    ->execute([...$data, $id, $vehiculeId]);
                $gardes[$id] = true;
            } else {
                $pdo->prepare('INSERT INTO decoupes (meuble, nom, longueur_mm, largeur_mm, quantite, materiau,
                        epaisseur_mm, rotation_autorisee, chants, forme, code, ordre, vehicule_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([...$data, $vehiculeId]);
                $gardes[(int)$pdo->lastInsertId()] = true;
            }
        }
        foreach (array_keys($existants) as $id) {
            if (!isset($gardes[$id])) {
                $pdo->prepare('DELETE FROM decoupes WHERE id = ? AND vehicule_id = ?')->execute([$id, $vehiculeId]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        menuiserie_json(['ok' => false], 500);
        return;
    }
    menuiserie_json(['ok' => true, 'rows' => menuiserie_decoupes_rows($vehiculeId)]);
}

/**
 * Enregistre un calepinage (paramètres, disposition, statistiques : JSON opaque produit par
 * assets/calepinage.js). Avec un id appartenant au véhicule, met à jour ce calepinage ; sinon en crée un.
 */
function menuiserie_calepinage_save(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $nom = mb_substr(trim((string)($_POST['nom'] ?? '')), 0, 80);
    $donnees = (string)($_POST['donnees'] ?? '');
    $decode = json_decode($donnees, true);
    if (!$vehiculeId || $nom === '' || strlen($donnees) > 2000000 || !is_array($decode)) {
        menuiserie_json(['ok' => false], 400);
        return;
    }
    $taux = isset($decode['stats']['chutePct']) && is_numeric($decode['stats']['chutePct'])
        ? max(0, min(100, round((float)$decode['stats']['chutePct'], 2))) : null;
    $nb = isset($decode['stats']['nbPanneaux']) && is_numeric($decode['stats']['nbPanneaux'])
        ? max(0, (int)$decode['stats']['nbPanneaux']) : null;

    $id = (int)($_POST['id'] ?? 0);
    if ($id && find_owned('calepinages', $id)) {
        db()->prepare('UPDATE calepinages SET nom = ?, donnees = ?, taux_chute = ?, nb_panneaux = ? WHERE id = ? AND vehicule_id = ?')
            ->execute([$nom, $donnees, $taux, $nb, $id, $vehiculeId]);
    } else {
        db()->prepare('INSERT INTO calepinages (vehicule_id, nom, donnees, taux_chute, nb_panneaux) VALUES (?, ?, ?, ?, ?)')
            ->execute([$vehiculeId, $nom, $donnees, $taux, $nb]);
        $id = (int)db()->lastInsertId();
    }
    menuiserie_json(['ok' => true, 'id' => $id, 'nom' => $nom, 'taux_chute' => $taux, 'nb_panneaux' => $nb,
        'maj' => format_date(date('Y-m-d'))]);
}

function menuiserie_calepinage_get(array $params): void
{
    $c = find_owned('calepinages', (int)$params['id']);
    if (!$c) {
        menuiserie_json(['ok' => false], 404);
        return;
    }
    menuiserie_json(['ok' => true, 'id' => (int)$c['id'], 'nom' => $c['nom'], 'donnees' => json_decode($c['donnees'], true)]);
}

function menuiserie_calepinage_delete(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    if (find_owned('calepinages', $id)) {
        db()->prepare('DELETE FROM calepinages WHERE id = ?')->execute([$id]);
    }
    menuiserie_json(['ok' => true]);
}

function menuiserie_calepinage_rename(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $nom = mb_substr(trim((string)($_POST['nom'] ?? '')), 0, 80);
    if ($nom === '' || !find_owned('calepinages', $id)) {
        menuiserie_json(['ok' => false], 400);
        return;
    }
    db()->prepare('UPDATE calepinages SET nom = ? WHERE id = ?')->execute([$nom, $id]);
    menuiserie_json(['ok' => true, 'id' => $id, 'nom' => $nom]);
}

/**
 * Renvoie le calepinage vers Pièces & coûts pour un panneau du stock : met la quantité de la pièce
 * liée au nombre de panneaux nécessaires, ou crée la pièce (et la lie) s'il n'y en a pas encore.
 * Le poids unitaire proposé ne remplit qu'un poids encore vide : un poids saisi à la main reste.
 */
function menuiserie_panneau_synchroniser(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $panneau = $vehiculeId ? find_owned('panneaux_stock', (int)$params['id']) : false;
    $quantite = (float)($_POST['quantite'] ?? 0);
    if (!$panneau || $quantite < 0 || $quantite > 100000) {
        menuiserie_json(['ok' => false], 400);
        return;
    }
    $poids = isset($_POST['poids']) && is_numeric($_POST['poids']) && (float)$_POST['poids'] > 0 ? round((float)$_POST['poids'], 2) : null;

    $pieceId = $panneau['piece_id'] !== null ? (int)$panneau['piece_id'] : 0;
    $piece = $pieceId ? find_owned('pieces', $pieceId) : false;
    if ($piece) {
        db()->prepare('UPDATE pieces SET quantite = ?, poids_unitaire_kg = COALESCE(poids_unitaire_kg, ?) WHERE id = ?')
            ->execute([$quantite, $poids, $pieceId]);
        $nom = $piece['nom'];
        $prix = $piece['cout_unit_reel'] !== null ? (float)$piece['cout_unit_reel'] : (float)$piece['cout_unit_prevu'];
        $cree = false;
    } else {
        $categorieId = menuiserie_categorie_mobilier();
        if (!$categorieId) {
            $categorieId = (int)db()->query('SELECT id FROM categories ORDER BY ordre LIMIT 1')->fetchColumn();
        }
        if (!$categorieId) {
            menuiserie_json(['ok' => false], 400);
            return;
        }
        $dim = rtrim(rtrim(number_format((float)$panneau['longueur_mm'], 1, '.', ''), '0'), '.') . '×'
            . rtrim(rtrim(number_format((float)$panneau['largeur_mm'], 1, '.', ''), '0'), '.');
        $ep = $panneau['epaisseur_mm'] !== null ? ' ' . rtrim(rtrim(number_format((float)$panneau['epaisseur_mm'], 1, '.', ''), '0'), '.') . ' mm' : '';
        $base = trim($panneau['nom'] !== '' ? $panneau['nom'] : ($panneau['materiau'] !== '' ? $panneau['materiau'] : __('Panneau')));
        $nom = mb_substr($base . $ep . ' ' . $dim, 0, 255);
        $prix = $panneau['prix_unitaire'] !== null ? (float)$panneau['prix_unitaire'] : 0.0;
        db()->prepare('INSERT INTO pieces (vehicule_id, categorie_id, nom, quantite, cout_unit_prevu, poids_unitaire_kg, statut, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$vehiculeId, $categorieId, $nom, $quantite, $prix, $poids, Vocab::stored(db(), 'statut_piece', 'to_plan'), __('Créée depuis la page Menuiserie (calepinage).')]);
        $pieceId = (int)db()->lastInsertId();
        db()->prepare('UPDATE panneaux_stock SET piece_id = ?, nom = \'\' WHERE id = ?')->execute([$pieceId, (int)$panneau['id']]);
        $cree = true;
    }
    menuiserie_json(['ok' => true, 'piece_id' => $pieceId, 'nom' => $nom, 'quantite' => $quantite, 'prix' => $prix, 'cree' => $cree]);
}

/** Crée la tâche « découper » d'un calepinage (phase et échéance facultatives). */
function menuiserie_tache_create(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $titre = mb_substr(trim((string)($_POST['titre'] ?? '')), 0, 255);
    if (!$vehiculeId || $titre === '') {
        menuiserie_json(['ok' => false], 400);
        return;
    }
    $phaseId = (int)($_POST['phase_id'] ?? 0);
    $phase = $phaseId ? find_owned('phases', $phaseId) : false;
    $phaseId = $phase ? $phaseId : null;
    $echeance = (string)($_POST['echeance'] ?? '');
    $echeance = preg_match('/^\d{4}-\d{2}-\d{2}$/', $echeance) ? $echeance : null;
    $notes = mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 2000);

    $numero = next_task_numero($vehiculeId);
    db()->prepare('INSERT INTO tasks (vehicule_id, numero, titre, phase_id, priorite, statut, pct_termine, echeance, ordre, notes, alerte_active)
        VALUES (?, ?, ?, ?, ?, ?, 0, ?, 0, ?, 0)')
        ->execute([$vehiculeId, $numero, $titre, $phaseId, Vocab::stored(db(), 'priorite', 'medium'), Vocab::stored(db(), 'statut_tache', 'not_started'), $echeance, $notes !== '' ? $notes : null]);
    $id = (int)db()->lastInsertId();
    if ($phaseId !== null) {
        phase_recalculer_dates($phaseId);
    }
    menuiserie_json(['ok' => true, 'id' => $id, 'numero' => $numero]);
}

/** Nom du meuble porté par la première ligne « menuiserie-meuble:NOM » des notes d'une pièce, ou null. */
function menuiserie_meuble_marqueur(string $notes): ?string
{
    return preg_match('/^menuiserie-meuble:(.*)$/mu', $notes, $m) ? trim($m[1]) : null;
}

/**
 * Envoie le poids estimé d'un meuble (pièces débitées, volume × densité) vers Pièces & coûts, donc vers la page
 * Répartition des masses : la pièce « Meuble : NOM » est créée, ou mise à jour si elle existe déjà. Facultativement,
 * les panneaux liés du stock sont exclus du poids pour ne pas compter deux fois la même matière.
 */
function menuiserie_masse_envoyer(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $meuble = mb_substr(trim((string)($_POST['meuble'] ?? '')), 0, 200);
    $poids = is_numeric($_POST['poids'] ?? null) ? round((float)$_POST['poids'], 2) : 0.0;
    if (!$vehiculeId || $poids <= 0 || $poids > 100000) {
        menuiserie_json(['ok' => false], 400);
        return;
    }
    $zones = array_values(array_intersect(array_filter(explode(',', (string)($_POST['zones'] ?? ''))), zones_masse_ids()));
    $zonesSql = $zones ? implode(',', $zones) : null;
    $nomPiece = mb_substr(__f('Meuble : %s (panneaux)', $meuble !== '' ? $meuble : __('sans nom')), 0, 255);
    $marqueur = 'menuiserie-meuble:' . $meuble;

    $stmt = db()->prepare("SELECT id, notes FROM pieces WHERE vehicule_id = ? AND notes LIKE 'menuiserie-meuble:%'");
    $stmt->execute([$vehiculeId]);
    $id = 0;
    foreach ($stmt->fetchAll() as $r) {
        if (menuiserie_meuble_marqueur((string)$r['notes']) === $meuble) {
            $id = (int)$r['id'];
            break;
        }
    }
    $note = $marqueur . "\n" . __('Créée depuis la page Menuiserie : poids estimé des pièces à débiter (volume × densité).');
    if ($id) {
        db()->prepare('UPDATE pieces SET nom = ?, poids_unitaire_kg = ?, zones_masse = ?, poids_exclu = 0 WHERE id = ?')
            ->execute([$nomPiece, $poids, $zonesSql, $id]);
        $cree = false;
    } else {
        $categorieId = menuiserie_categorie_mobilier();
        if (!$categorieId) {
            $categorieId = (int)db()->query('SELECT id FROM categories ORDER BY ordre LIMIT 1')->fetchColumn();
        }
        if (!$categorieId) {
            menuiserie_json(['ok' => false], 400);
            return;
        }
        db()->prepare('INSERT INTO pieces (vehicule_id, categorie_id, nom, quantite, cout_unit_prevu, poids_unitaire_kg, zones_masse, statut, notes)
            VALUES (?, ?, ?, 1, 0, ?, ?, ?, ?)')
            ->execute([$vehiculeId, $categorieId, $nomPiece, $poids, $zonesSql, Vocab::stored(db(), 'statut_piece', 'to_plan'), $note]);
        $id = (int)db()->lastInsertId();
        $cree = true;
    }
    $exclus = 0;
    if (($_POST['exclure_panneaux'] ?? '') === '1') {
        $stmt = db()->prepare('UPDATE pieces SET poids_exclu = 1 WHERE vehicule_id = ? AND id IN (SELECT piece_id FROM panneaux_stock WHERE vehicule_id = ? AND piece_id IS NOT NULL)');
        $stmt->execute([$vehiculeId, $vehiculeId]);
        $exclus = $stmt->rowCount();
    }
    menuiserie_json(['ok' => true, 'piece_id' => $id, 'cree' => $cree, 'zones' => $zonesSql ?? '', 'exclus' => $exclus]);
}

/** Réglages du contrôle de passage : {ouvertures: [{nom, l, h}], meubles: {nom: [a, b, c]}} (cotes en mm). */
function menuiserie_reglages_get(int $vehiculeId): array
{
    $stmt = db()->prepare('SELECT donnees FROM menuiserie_reglages WHERE vehicule_id = ?');
    $stmt->execute([$vehiculeId]);
    $d = json_decode((string)$stmt->fetchColumn(), true);
    $d = is_array($d) ? $d : [];
    return [
        'ouvertures' => array_values(is_array($d['ouvertures'] ?? null) ? $d['ouvertures'] : []),
        'meubles' => (object)(is_array($d['meubles'] ?? null) ? $d['meubles'] : []),
    ];
}

function menuiserie_reglages_save(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $in = json_decode((string)($_POST['donnees'] ?? ''), true);
    if (!$vehiculeId || !is_array($in) || strlen((string)($_POST['donnees'] ?? '')) > 100000) {
        menuiserie_json(['ok' => false], 400);
        return;
    }
    $ouvertures = [];
    foreach (array_slice(is_array($in['ouvertures'] ?? null) ? $in['ouvertures'] : [], 0, 20) as $o) {
        if (is_array($o)) {
            $ouvertures[] = ['nom' => mb_substr(trim((string)($o['nom'] ?? '')), 0, 80), 'l' => menuiserie_dim($o['l'] ?? 0, 10000), 'h' => menuiserie_dim($o['h'] ?? 0, 10000)];
        }
    }
    $meubles = [];
    foreach (array_slice(is_array($in['meubles'] ?? null) ? $in['meubles'] : [], 0, 300, true) as $nom => $c) {
        if (is_array($c) && count($c) >= 3) {
            $meubles[mb_substr(trim((string)$nom), 0, 100)] = [menuiserie_dim($c[0], 100000), menuiserie_dim($c[1], 100000), menuiserie_dim($c[2], 100000)];
        }
    }
    db()->prepare('INSERT INTO menuiserie_reglages (vehicule_id, donnees) VALUES (?, ?) ON DUPLICATE KEY UPDATE donnees = VALUES(donnees)')
        ->execute([$vehiculeId, json_encode(['ouvertures' => $ouvertures, 'meubles' => (object)$meubles], JSON_UNESCAPED_UNICODE)]);
    menuiserie_json(['ok' => true]);
}

/**
 * Forme d'une pièce, validée : {t: chamfer|notch|round|round4|trap, a, b, c} (cotes en mm, c = coin nw|ne|se|sw)
 * ou {t: poly, p: [[x, y], …]} (contour en fractions 0–1 du rectangle englobant). Null pour un rectangle ou une valeur invalide.
 */
function menuiserie_forme_clean(mixed $f): ?array
{
    if (!is_array($f)) {
        return null;
    }
    $t = (string)($f['t'] ?? '');
    if ($t === 'poly') {
        $pts = [];
        foreach (array_slice(is_array($f['p'] ?? null) ? $f['p'] : [], 0, 300) as $q) {
            if (is_array($q) && count($q) >= 2 && is_numeric($q[0]) && is_numeric($q[1])) {
                $pts[] = [round(max(0.0, min(1.0, (float)$q[0])), 4), round(max(0.0, min(1.0, (float)$q[1])), 4)];
            }
        }
        return count($pts) >= 3 ? ['t' => 'poly', 'p' => $pts] : null;
    }
    if (!in_array($t, ['chamfer', 'notch', 'round', 'round4', 'trap'], true)) {
        return null;
    }
    $c = (string)($f['c'] ?? 'nw');
    return ['t' => $t, 'a' => menuiserie_dim($f['a'] ?? 0), 'b' => menuiserie_dim($f['b'] ?? 0), 'c' => in_array($c, ['nw', 'ne', 'se', 'sw'], true) ? $c : 'nw'];
}
