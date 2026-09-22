<?php

/**
 * Page dédiée à la répartition des masses dans le van : où se trouve chaque kilo, zone par zone,
 * pour repérer les objets lourds à repositionner (batterie, réserves d'eau...) — complément du
 * petit aperçu déjà présent sur le dashboard (voir DashboardController::dashboard_index()), qui
 * n'a la place que pour le schéma, pas le détail des pièces derrière chaque zone.
 */

const MASSES_ONGLETS = ['repartition', 'a-completer', 'exclues'];

function masses_index(array $params): void
{
    $pdo = db();
    $vehiculeId = current_vehicule_id();

    $vehiculeStmt = $pdo->prepare('SELECT * FROM vehicules WHERE id = ?');
    $vehiculeStmt->execute([$vehiculeId]);
    $vehicule = $vehiculeStmt->fetch() ?: [];

    $ongletDemande = (string)($_GET['onglet'] ?? 'repartition');
    $onglet = in_array($ongletDemande, MASSES_ONGLETS, true) ? $ongletDemande : 'repartition';

    // Filtre par zone (onglet Répartition) : le schéma agit comme un sélecteur cumulatif, chaque
    // clic ajoute ou retire une zone (voir zone_filter_href() dans helpers.php) — sans filtre, la
    // liste reste plate et triée par poids ; avec un filtre, elle se regroupe par zone (voir plus
    // bas), uniquement sur les zones sélectionnées.
    $filtreZonesDemande = array_filter(explode(',', (string)($_GET['zones'] ?? '')));
    $filtreZones = array_values(array_intersect($filtreZonesDemande, zones_masse_ids()));

    $piecesStmt = $pdo->prepare('SELECT p.*, c.nom AS categorie_nom
        FROM pieces p
        JOIN categories c ON c.id = p.categorie_id
        WHERE p.vehicule_id = ?
        ORDER BY c.ordre, p.nom');
    $piecesStmt->execute([$vehiculeId]);
    $pieces = $piecesStmt->fetchAll();

    $piecesExclues = [];
    $piecesActives = [];
    foreach ($pieces as $p) {
        if ($p['poids_exclu']) {
            $piecesExclues[] = $p;
        } else {
            $piecesActives[] = $p;
        }
    }

    $piecesACompleter = array_values(array_filter($piecesActives, function ($p) {
        $sansPoids = $p['poids_unitaire_kg'] === null || (float)$p['poids_unitaire_kg'] <= 0;
        $sansZone = $p['zones_masse'] === null || trim((string)$p['zones_masse']) === '';
        return $sansPoids || $sansZone;
    }));

    // Liste plate "poids connu" (onglet Répartition, sans filtre de zone) : toute pièce active
    // avec un poids renseigné, qu'elle ait déjà une zone ou non — contrairement au détail par zone
    // ci-dessous, elle n'exige pas d'emplacement pour apparaître, triée du plus lourd au plus léger.
    $piecesPoidsConnu = array_values(array_filter($piecesActives, fn($p) =>
        $p['poids_unitaire_kg'] !== null && (float)$p['poids_unitaire_kg'] > 0
    ));
    foreach ($piecesPoidsConnu as &$p) {
        $p['poids_total_piece'] = (float)$p['quantite'] * (float)$p['poids_unitaire_kg'];
    }
    unset($p);
    usort($piecesPoidsConnu, fn($a, $b) => $b['poids_total_piece'] <=> $a['poids_total_piece']);

    // Détail par zone (ordre du schéma, voir ZONES_MASSE) : seules les pièces avec poids ET zone
    // renseignés y figurent — les autres sont à traiter dans l'onglet "À compléter" avant de
    // pouvoir être localisées. Le poids d'une pièce cochée sur plusieurs zones est réparti
    // également entre elles, comme dans repartition_zones_masse() (même logique, mais gardant ici
    // le détail par pièce plutôt que la seule somme).
    $zonesDetail = [];
    foreach (ZONES_MASSE as $zone) {
        $zonesDetail[$zone['id']] = ['zone' => $zone, 'pieces' => [], 'total' => 0.0];
    }
    foreach ($piecesActives as $p) {
        if ($p['poids_unitaire_kg'] === null || (float)$p['poids_unitaire_kg'] <= 0 || empty($p['zones_masse'])) {
            continue;
        }
        $zoneIds = array_filter(explode(',', (string)$p['zones_masse']));
        if (!$zoneIds) {
            continue;
        }
        $poidsParZone = (float)$p['quantite'] * (float)$p['poids_unitaire_kg'] / count($zoneIds);
        foreach ($zoneIds as $zoneId) {
            if (!isset($zonesDetail[$zoneId])) {
                continue;
            }
            $zonesDetail[$zoneId]['pieces'][] = $p + ['poids_zone' => $poidsParZone];
            $zonesDetail[$zoneId]['total'] += $poidsParZone;
        }
    }
    foreach ($zonesDetail as &$zd) {
        usort($zd['pieces'], fn($a, $b) => $b['poids_zone'] <=> $a['poids_zone']);
    }
    unset($zd);

    $poidsAjoute = poids_ajoute_total($vehiculeId);
    $chargeUtileDisponible = charge_utile_disponible($vehicule);
    $repartitionZones = repartition_zones_masse($vehiculeId);
    $margeRestante = $chargeUtileDisponible !== null ? $chargeUtileDisponible - $poidsAjoute : null;

    View::render('masses/index', [
        'pageTitle' => 'Répartition des masses',
        'vehicule' => $vehicule,
        'onglet' => $onglet,
        'filtreZones' => $filtreZones,
        'zonesDetail' => $zonesDetail,
        'piecesPoidsConnu' => $piecesPoidsConnu,
        'piecesACompleter' => $piecesACompleter,
        'piecesExclues' => $piecesExclues,
        'repartitionZones' => $repartitionZones,
        'poidsAjoute' => $poidsAjoute,
        'chargeUtileDisponible' => $chargeUtileDisponible,
        'margeRestante' => $margeRestante,
        'categories' => $pdo->query('SELECT id, nom FROM categories ORDER BY ordre')->fetchAll(),
        'statuts' => listes_valeurs('statut_piece'),
    ]);
}
