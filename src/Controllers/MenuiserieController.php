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
            p.cout_unit_prevu AS piece_prevu, p.cout_unit_reel AS piece_reel, p.statut AS piece_statut, p.poids_unitaire_kg AS piece_poids
        FROM panneaux_stock ps
        LEFT JOIN pieces p ON p.id = ps.piece_id
        WHERE ps.vehicule_id = ?
        ORDER BY ps.ordre, ps.id');
    $stmt->execute([$vehiculeId]);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $lie = $r['piece_id'] !== null && $r['piece_nom'] !== null;
        $prix = $r['prix_unitaire'];
        $poidsPanneau = $r['poids_kg'];
        if ($lie) {
            $prix = $r['piece_reel'] !== null ? $r['piece_reel'] : $r['piece_prevu'];
            $poidsPanneau = $r['piece_poids'];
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
            'poids_kg' => $poidsPanneau !== null ? (float)$poidsPanneau : null,
            'est_chute' => (int)$r['est_chute'],
            'utilise' => (int)$r['utilise'],
            'code' => (string)$r['code'],
            'consomme' => (float)$r['consomme'],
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
            'quantite_faite' => (int)$r['quantite_faite'],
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
    if (!in_array($onglet, ['preparation', 'calepinage', 'suivi'], true)) {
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

    // Ouvertures du véhicule (contrôle de passage) : portes connues de sa fiche constructeur (marque/modèle/
    // gabarit), proposées en complément de ce que l'utilisateur saisit lui-même — voir VehiculeDimensions.php.
    $dimensionsUtiles = $vehicule
        ? (vehicule_dimensions_lookup($vehicule['marque'] ?? null, $vehicule['modele'] ?? null, $vehicule['gabarit'] ?? null)['utile'] ?? null)
        : null;
    $ouverturesConstructeur = [];
    if ($dimensionsUtiles) {
        foreach ([
            ['porte_laterale_largeur_m', 'porte_laterale_hauteur_m', __('Porte latérale coulissante')],
            ['porte_arriere_largeur_m', 'porte_arriere_hauteur_m', __('Porte arrière')],
        ] as [$cleL, $cleH, $nom]) {
            if (($dimensionsUtiles[$cleL] ?? 0) > 0 && ($dimensionsUtiles[$cleH] ?? 0) > 0) {
                $ouverturesConstructeur[] = ['nom' => $nom, 'l' => round($dimensionsUtiles[$cleL] * 1000, 1), 'h' => round($dimensionsUtiles[$cleH] * 1000, 1)];
            }
        }
    }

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
            'zones' => array_map(fn($z) => ['id' => $z['id'], 'label' => __($z['label']), 'x' => $z['x'], 'y' => $z['y'], 'w' => $z['w'], 'h' => $z['h']], ZONES_MASSE),
            'vanSchemaShell' => van_schema_shell(),
            'meublesEnvoyes' => (object)$meublesEnvoyes,
            'reglages' => menuiserie_reglages_get($vehiculeId),
            'ouverturesConstructeur' => $ouverturesConstructeur,
            'debits' => menuiserie_debits_rows($vehiculeId),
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
                $pieceId === null && is_numeric($r['poids_kg'] ?? null) ? max(0.0, min(100000.0, round((float)$r['poids_kg'], 2))) : null,
                !empty($r['est_chute']) ? 1 : 0,
                array_key_exists('utilise', $r) && empty($r['utilise']) ? 0 : 1,
                menuiserie_code($r['code'] ?? ''),
                max(0.0, min(100000.0, round((float)($r['consomme'] ?? 0), 2))),
                $ordre++,
            ];
            $id = (int)($r['id'] ?? 0);
            if ($id && isset($existants[$id])) {
                $pdo->prepare('UPDATE panneaux_stock SET piece_id = ?, nom = ?, materiau = ?, epaisseur_mm = ?,
                        longueur_mm = ?, largeur_mm = ?, quantite = ?, prix_unitaire = ?, poids_kg = ?,
                        est_chute = ?, utilise = ?, code = ?, consomme = ?, ordre = ? WHERE id = ? AND vehicule_id = ?')
                    ->execute([...$data, $id, $vehiculeId]);
                $gardes[$id] = true;
            } else {
                $pdo->prepare('INSERT INTO panneaux_stock (piece_id, nom, materiau, epaisseur_mm, longueur_mm,
                        largeur_mm, quantite, prix_unitaire, poids_kg, est_chute, utilise, code, consomme, ordre, vehicule_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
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
            $quantite = max(1, min(10000, (int)($r['quantite'] ?? 1)));
            $data = [
                $meuble,
                $nom,
                $longueur,
                $largeur,
                $quantite,
                $materiau,
                menuiserie_nullable_dim($r['epaisseur_mm'] ?? null, 500),
                array_key_exists('rotation_autorisee', $r) && empty($r['rotation_autorisee']) ? 0 : 1,
                max(0, min(15, (int)($r['chants'] ?? 0))),
                ($forme = menuiserie_forme_clean($r['forme'] ?? null)) !== null ? json_encode($forme) : null,
                menuiserie_code($r['code'] ?? ''),
                max(0, min($quantite, (int)($r['quantite_faite'] ?? 0))),
                $ordre++,
            ];
            $id = (int)($r['id'] ?? 0);
            if ($id && isset($existants[$id])) {
                $pdo->prepare('UPDATE decoupes SET meuble = ?, nom = ?, longueur_mm = ?, largeur_mm = ?, quantite = ?,
                        materiau = ?, epaisseur_mm = ?, rotation_autorisee = ?, chants = ?, forme = ?, code = ?, quantite_faite = ?, ordre = ? WHERE id = ? AND vehicule_id = ?')
                    ->execute([...$data, $id, $vehiculeId]);
                $gardes[$id] = true;
            } else {
                $pdo->prepare('INSERT INTO decoupes (meuble, nom, longueur_mm, largeur_mm, quantite, materiau,
                        epaisseur_mm, rotation_autorisee, chants, forme, code, quantite_faite, ordre, vehicule_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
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
    // Sans zone, le meuble n'a pas sa place dans la Répartition des masses : il en sort (onglet « Exclues »), sans perdre
    // son poids ni son lien (menuiserie-meuble:…) — un envoi ultérieur avec une zone l'y fait réapparaître.
    $poidsExclu = $zonesSql === null ? 1 : 0;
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
        db()->prepare('UPDATE pieces SET nom = ?, poids_unitaire_kg = ?, zones_masse = ?, poids_exclu = ? WHERE id = ?')
            ->execute([$nomPiece, $poids, $zonesSql, $poidsExclu, $id]);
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
        db()->prepare('INSERT INTO pieces (vehicule_id, categorie_id, nom, quantite, cout_unit_prevu, poids_unitaire_kg, zones_masse, poids_exclu, statut, notes)
            VALUES (?, ?, ?, 1, 0, ?, ?, ?, ?, ?)')
            ->execute([$vehiculeId, $categorieId, $nomPiece, $poids, $zonesSql, $poidsExclu, Vocab::stored(db(), 'statut_piece', 'to_plan'), $note]);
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
        'ouverturesAuto' => !empty($d['ouverturesAuto']),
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
        ->execute([$vehiculeId, json_encode(['ouvertures' => $ouvertures, 'meubles' => (object)$meubles, 'ouverturesAuto' => !empty($in['ouverturesAuto'])], JSON_UNESCAPED_UNICODE)]);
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

/** Un débit du journal, prêt pour le navigateur (totaux et détail ; `annule` : débit annulé depuis). */
function menuiserie_debit_row(array $r): array
{
    $d = json_decode((string)$r['donnees'], true);
    $d = is_array($d) ? $d : [];
    $pieces = is_array($d['pieces'] ?? null) ? $d['pieces'] : [];
    $panneaux = is_array($d['panneaux'] ?? null) ? $d['panneaux'] : [];
    $chutes = is_array($d['chutes'] ?? null) ? $d['chutes'] : [];
    return [
        'id' => (int)$r['id'],
        'nom' => (string)$r['nom'],
        'date' => format_datetime((string)$r['created_at']),
        'annule' => $r['annule_le'] !== null,
        'pieces' => (int)array_sum(array_column($pieces, 'qte')),
        'panneaux' => (float)array_sum(array_column($panneaux, 'qte')),
        'chutes' => count($chutes),
        'detail' => ['pieces' => $pieces, 'panneaux' => $panneaux, 'chutes' => $chutes, 'cid' => $d['cid'] ?? null, 'uids' => $d['uids'] ?? [], 'feuilles' => $d['feuilles'] ?? []],
    ];
}

/** Journal des débits du véhicule, du plus récent au plus ancien (50 au plus). */
function menuiserie_debits_rows(int $vehiculeId): array
{
    $stmt = db()->prepare('SELECT * FROM menuiserie_debits WHERE vehicule_id = ? ORDER BY id DESC LIMIT 50');
    $stmt->execute([$vehiculeId]);
    return array_map('menuiserie_debit_row', $stmt->fetchAll());
}

/**
 * Valide un débit réalisé : les pièces placées passent en « débitées » (quantite_faite), les panneaux utilisés en
 * « consommés » (consomme ; le stock d'un panneau non lié suit si l'on a débité plus que prévu) et les chutes
 * retenues entrent au stock. Tout est écrit dans une transaction, avec le détail exact du journal pour pouvoir l'annuler.
 * `donnees` : {calepinage, pieces: [{id, qte}], panneaux: [{id, qte}], chutes: [{nom, materiau, epaisseur_mm, longueur_mm, largeur_mm}]}.
 */
function menuiserie_debit_valider(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $brut = (string)($_POST['donnees'] ?? '');
    $in = json_decode($brut, true);
    if (!$vehiculeId || !is_array($in) || strlen($brut) > 200000) {
        menuiserie_json(['ok' => false], 400);
        return;
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $journal = ['pieces' => [], 'panneaux' => [], 'chutes' => []];
        foreach (array_slice(is_array($in['pieces'] ?? null) ? $in['pieces'] : [], 0, 500) as $x) {
            $qte = (int)($x['qte'] ?? 0);
            $stmt = $pdo->prepare('SELECT id, nom, meuble, quantite, quantite_faite FROM decoupes WHERE id = ? AND vehicule_id = ? FOR UPDATE');
            $stmt->execute([(int)($x['id'] ?? 0), $vehiculeId]);
            $r = $stmt->fetch();
            $appliquee = $r ? min($qte, (int)$r['quantite'] - (int)$r['quantite_faite']) : 0;
            if ($appliquee <= 0) {
                continue;
            }
            $pdo->prepare('UPDATE decoupes SET quantite_faite = quantite_faite + ? WHERE id = ?')->execute([$appliquee, (int)$r['id']]);
            $journal['pieces'][] = ['id' => (int)$r['id'], 'nom' => $r['nom'], 'meuble' => $r['meuble'], 'qte' => $appliquee];
        }
        foreach (array_slice(is_array($in['panneaux'] ?? null) ? $in['panneaux'] : [], 0, 100) as $x) {
            $qte = max(0.0, round((float)($x['qte'] ?? 0), 2));
            $stmt = $pdo->prepare('SELECT ps.id, ps.nom, ps.piece_id, ps.quantite, ps.consomme, ps.materiau, p.nom AS piece_nom
                FROM panneaux_stock ps LEFT JOIN pieces p ON p.id = ps.piece_id
                WHERE ps.id = ? AND ps.vehicule_id = ? FOR UPDATE');
            $stmt->execute([(int)($x['id'] ?? 0), $vehiculeId]);
            $r = $stmt->fetch();
            if (!$r || $qte <= 0) {
                continue;
            }
            $nouveau = round((float)$r['consomme'] + $qte, 2);
            // Un panneau non lié dont on a consommé plus que le stock : la quantité suit (achat fait entre-temps). Un panneau lié garde la quantité de sa pièce.
            $ajoute = $r['piece_id'] === null && $nouveau > (float)$r['quantite'] ? round($nouveau - (float)$r['quantite'], 2) : 0.0;
            $pdo->prepare('UPDATE panneaux_stock SET consomme = ?, quantite = quantite + ? WHERE id = ?')->execute([$nouveau, $ajoute, (int)$r['id']]);
            $nom = $r['piece_id'] !== null ? (string)$r['piece_nom'] : (string)$r['nom'];
            $journal['panneaux'][] = ['id' => (int)$r['id'], 'nom' => $nom !== '' ? $nom : (string)$r['materiau'], 'qte' => $qte, 'ajoute' => $ajoute];
        }
        if (!$journal['pieces'] && !$journal['panneaux']) {
            $pdo->rollBack();
            menuiserie_json(['ok' => false], 400);
            return;
        }
        $ordre = (int)$pdo->query('SELECT COALESCE(MAX(ordre), 0) FROM panneaux_stock WHERE vehicule_id = ' . (int)$vehiculeId)->fetchColumn();
        foreach (array_slice(is_array($in['chutes'] ?? null) ? $in['chutes'] : [], 0, 60) as $c) {
            $longueur = menuiserie_dim($c['longueur_mm'] ?? 0);
            $largeur = menuiserie_dim($c['largeur_mm'] ?? 0);
            if ($longueur <= 0 || $largeur <= 0) {
                continue;
            }
            $nom = mb_substr(trim((string)($c['nom'] ?? '')), 0, 150);
            $pdo->prepare('INSERT INTO panneaux_stock (vehicule_id, nom, materiau, epaisseur_mm, longueur_mm, largeur_mm, quantite, est_chute, utilise, ordre)
                VALUES (?, ?, ?, ?, ?, ?, 1, 1, 1, ?)')
                ->execute([$vehiculeId, $nom, mb_substr(trim((string)($c['materiau'] ?? '')), 0, 100), menuiserie_nullable_dim($c['epaisseur_mm'] ?? null, 500), $longueur, $largeur, ++$ordre]);
            $journal['chutes'][] = ['id' => (int)$pdo->lastInsertId(), 'nom' => $nom];
        }
        // Repères du calepinage affiché (id, pièces et panneaux marqués) : ils permettent de retrouver les débits à sa réouverture.
        $journal['cid'] = isset($in['cid']) && is_numeric($in['cid']) ? (int)$in['cid'] : null;
        $journal['uids'] = array_values(array_map('intval', array_slice(array_filter(is_array($in['uids'] ?? null) ? $in['uids'] : [], 'is_numeric'), 0, 1000)));
        $journal['feuilles'] = array_values(array_slice(array_filter(is_array($in['feuilles'] ?? null) ? $in['feuilles'] : [], fn($k) => is_string($k) && preg_match('/^\d+\|\d+$/', $k)), 0, 200));
        $nomCalepinage = mb_substr(trim((string)($in['calepinage'] ?? '')), 0, 80);
        $pdo->prepare('INSERT INTO menuiserie_debits (vehicule_id, nom, donnees) VALUES (?, ?, ?)')
            ->execute([$vehiculeId, $nomCalepinage, json_encode($journal, JSON_UNESCAPED_UNICODE)]);
        $debitId = (int)$pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        menuiserie_json(['ok' => false], 500);
        return;
    }
    $stmt = $pdo->prepare('SELECT * FROM menuiserie_debits WHERE id = ?');
    $stmt->execute([$debitId]);
    menuiserie_json(['ok' => true, 'debit' => menuiserie_debit_row($stmt->fetch()),
        'decoupes' => menuiserie_decoupes_rows($vehiculeId), 'panneaux' => menuiserie_panneaux_rows($vehiculeId)]);
}

/**
 * Annule un débit validé : rend les quantités faites et consommées, retire du stock les quantités ajoutées et supprime
 * les chutes créées (sauf celles déjà consommées depuis : elles restent, `chutes_gardees` les compte).
 */
function menuiserie_debit_annuler(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM menuiserie_debits WHERE id = ? AND vehicule_id = ? AND annule_le IS NULL FOR UPDATE');
        $stmt->execute([(int)($params['id'] ?? 0), (int)$vehiculeId]);
        $debit = $vehiculeId ? $stmt->fetch() : false;
        if (!$debit) {
            $pdo->rollBack();
            menuiserie_json(['ok' => false], 404);
            return;
        }
        $d = json_decode((string)$debit['donnees'], true);
        $d = is_array($d) ? $d : [];
        foreach ((array)($d['pieces'] ?? []) as $x) {
            $pdo->prepare('UPDATE decoupes SET quantite_faite = GREATEST(0, quantite_faite - ?) WHERE id = ? AND vehicule_id = ?')
                ->execute([(int)$x['qte'], (int)$x['id'], $vehiculeId]);
        }
        foreach ((array)($d['panneaux'] ?? []) as $x) {
            $pdo->prepare('UPDATE panneaux_stock SET consomme = GREATEST(0, consomme - ?), quantite = GREATEST(0, quantite - ?) WHERE id = ? AND vehicule_id = ?')
                ->execute([(float)$x['qte'], (float)($x['ajoute'] ?? 0), (int)$x['id'], $vehiculeId]);
        }
        $gardees = 0;
        foreach ((array)($d['chutes'] ?? []) as $x) {
            $del = $pdo->prepare('DELETE FROM panneaux_stock WHERE id = ? AND vehicule_id = ? AND est_chute = 1 AND consomme = 0');
            $del->execute([(int)$x['id'], $vehiculeId]);
            if (!$del->rowCount()) {
                $gardees++;
            }
        }
        $pdo->prepare('UPDATE menuiserie_debits SET annule_le = NOW() WHERE id = ?')->execute([(int)$debit['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        menuiserie_json(['ok' => false], 500);
        return;
    }
    $stmt = $pdo->prepare('SELECT * FROM menuiserie_debits WHERE id = ?');
    $stmt->execute([(int)$debit['id']]);
    menuiserie_json(['ok' => true, 'debit' => menuiserie_debit_row($stmt->fetch()), 'chutes_gardees' => $gardees,
        'decoupes' => menuiserie_decoupes_rows($vehiculeId), 'panneaux' => menuiserie_panneaux_rows($vehiculeId)]);
}
