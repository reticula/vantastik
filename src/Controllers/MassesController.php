<?php

/**
 * Page dédiée à la répartition des masses dans le van : où se trouve chaque kilo, zone par zone,
 * pour repérer les objets lourds à repositionner (batterie, réserves d'eau...) — complément du
 * petit aperçu déjà présent sur le dashboard (voir DashboardController::dashboard_index()), qui
 * n'a la place que pour le schéma, pas le détail des pièces derrière chaque zone.
 */

const MASSES_ONGLETS = ['synthese', 'repartition', 'a-completer', 'exclues'];

/** Colonnes triables du détail par poids (onglet Répartition — liste plate et détail par zone). */
const MASSES_SORT_COLUMNS = ['categorie', 'poids_unitaire', 'poids_total'];

/**
 * Sous-chaîne insensible à la casse ET aux accents (ex. "fenetre" doit retrouver "Fenêtre
 * latérale"), pour la recherche de masses_index() — table de correspondance explicite plutôt que
 * iconv(…//TRANSLIT…) : sur ce PHP (Windows), TRANSLIT ajoute des caractères parasites au lieu de
 * les retirer (ex. "ê" → "^e", "é" → "'e"), ce qui cassait toute comparaison.
 */
function masses_normalise_texte(string $s): string
{
    static $accents = [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a',
        'ç' => 'c',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i',
        'ô' => 'o', 'ö' => 'o',
        'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae',
    ];
    return strtr(mb_strtolower(trim($s), 'UTF-8'), $accents);
}

/**
 * Compare deux pièces selon la colonne de tri demandée, pour masses_index() — $poidsTotal permet
 * de trier sur le poids total (liste plate) ou sur la part attribuée à une zone (détail par zone),
 * selon l'appelant. Pièce homonyme laissée en dernier recours pour un ordre stable.
 */
function masses_compare_pieces(array $a, array $b, string $tri, string $direction, float $poidsTotalA, float $poidsTotalB): int
{
    $cmp = match ($tri) {
        'categorie' => strcasecmp((string)$a['categorie_nom'], (string)$b['categorie_nom']),
        'poids_unitaire' => ((float)$a['poids_unitaire_kg']) <=> ((float)$b['poids_unitaire_kg']),
        default => $poidsTotalA <=> $poidsTotalB,
    };
    if ($cmp === 0) {
        $cmp = strcasecmp((string)$a['nom'], (string)$b['nom']);
    }
    return $direction === 'asc' ? $cmp : -$cmp;
}

function masses_index(array $params): void
{
    $pdo = db();
    $vehiculeId = current_vehicule_id();

    $vehiculeStmt = $pdo->prepare('SELECT * FROM vehicules WHERE id = ?');
    $vehiculeStmt->execute([$vehiculeId]);
    $vehicule = $vehiculeStmt->fetch() ?: [];

    $ongletDemande = (string)($_GET['onglet'] ?? 'synthese');
    $onglet = in_array($ongletDemande, MASSES_ONGLETS, true) ? $ongletDemande : 'synthese';

    // Filtre par zone (onglet Répartition) : deux commandes équivalentes pour le même filtre — le
    // schéma (sélecteur cumulatif, un clic ajoute ou retire une zone, voir zone_filter_href() dans
    // helpers.php) et le multi-select "Zones" du formulaire ci-dessous (voir multi_select_filter()),
    // toutes deux soumises comme "zones[]" pour rester en phase. Sans filtre, la liste reste plate et
    // triée par poids ; avec un filtre, elle se regroupe par zone (voir plus bas).
    $filtreZones = array_values(array_intersect(get_filter_values('zones'), zones_masse_ids()));

    // Recherche texte (onglet Répartition uniquement, comme le champ de /pieces) : nom, fournisseur
    // ou notes, sous-chaîne insensible à la casse et aux accents — appliquée à $piecesActives avant
    // les calculs ci-dessous (liste plate, détail par zone), jamais au schéma/charge utile
    // (repartition_zones_masse() et poids_ajoute_total() interrogent la base indépendamment,
    // toujours sur l'ensemble réel).
    $recherche = trim((string)($_GET['recherche'] ?? ''));

    // Filtre par catégorie (onglet Répartition uniquement, comme le champ de /pieces) — même
    // principe que le filtre de zone ci-dessus : multi-select, appliqué à $piecesActives.
    $filtreCategories = get_filter_int_values('categorie_id');

    // Tri du détail par poids (liste plate et détail par zone) : par défaut du plus lourd au plus
    // léger (poids_total, desc), comme avant l'ajout du tri — cliquer une colonne l'inverse (voir
    // sort_th() dans helpers.php).
    $triDemande = (string)($_GET['tri'] ?? '');
    $tri = in_array($triDemande, MASSES_SORT_COLUMNS, true) ? $triDemande : 'poids_total';
    $directionDemandee = (string)($_GET['direction'] ?? '');
    $direction = in_array($directionDemandee, ['asc', 'desc'], true) ? $directionDemandee : ($tri === 'poids_total' ? 'desc' : 'asc');

    $piecesStmt = $pdo->prepare('SELECT p.*, c.nom AS categorie_nom, c.couleur AS categorie_couleur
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

    // Repères du haut de page (tuiles) : toujours sur l'ensemble des pièces suivies, jamais sur le filtre en cours.
    $sansPoidsOuZone = fn($p) => $p['poids_unitaire_kg'] === null || (float)$p['poids_unitaire_kg'] <= 0 || $p['zones_masse'] === null || trim((string)$p['zones_masse']) === '';
    $pesees = array_values(array_filter($piecesActives, fn($p) => $p['poids_unitaire_kg'] !== null && (float)$p['poids_unitaire_kg'] > 0));
    usort($pesees, fn($a, $b) => (float)$b['quantite'] * (float)$b['poids_unitaire_kg'] <=> (float)$a['quantite'] * (float)$a['poids_unitaire_kg']);
    $resume = [
        'nbActives' => count($piecesActives),
        'nbPesees' => count($pesees),
        'nbACompleter' => count(array_filter($piecesActives, $sansPoidsOuZone)),
        'nbExclues' => count($piecesExclues),
        'plusLourdes' => array_map(fn($p) => ['nom' => $p['nom'], 'poids' => (float)$p['quantite'] * (float)$p['poids_unitaire_kg'], 'categorie_couleur' => $p['categorie_couleur']], array_slice($pesees, 0, 5)),
    ];

    if ($filtreCategories) {
        $piecesActives = array_values(array_filter($piecesActives, fn($p) => in_array((int)$p['categorie_id'], $filtreCategories, true)));
    }

    if ($recherche !== '') {
        $needle = masses_normalise_texte($recherche);
        $piecesActives = array_values(array_filter($piecesActives, function ($p) use ($needle) {
            foreach (['nom', 'fournisseur', 'notes'] as $champ) {
                if (!empty($p[$champ]) && str_contains(masses_normalise_texte((string)$p[$champ]), $needle)) {
                    return true;
                }
            }
            return false;
        }));
    }

    $piecesACompleter = array_values(array_filter($piecesActives, function ($p) {
        $sansPoids = $p['poids_unitaire_kg'] === null || (float)$p['poids_unitaire_kg'] <= 0;
        $sansZone = $p['zones_masse'] === null || trim((string)$p['zones_masse']) === '';
        return $sansPoids || $sansZone;
    }));

    // Onglets « À compléter » et « Exclues » : mêmes filtres que « Par zone » (recherche et catégories
    // déjà appliquées à $piecesActives ci-dessus, à appliquer ici aux pièces exclues) + filtre de zone,
    // qui ne concerne que les pièces ayant au moins une des zones choisies.
    $surZones = fn($p) => !$filtreZones || array_intersect(array_filter(array_map('trim', explode(',', (string)($p['zones_masse'] ?? '')))), $filtreZones);
    $piecesACompleter = array_values(array_filter($piecesACompleter, $surZones));
    if ($filtreCategories) {
        $piecesExclues = array_values(array_filter($piecesExclues, fn($p) => in_array((int)$p['categorie_id'], $filtreCategories, true)));
    }
    if ($recherche !== '') {
        $needleExclues = masses_normalise_texte($recherche);
        $piecesExclues = array_values(array_filter($piecesExclues, function ($p) use ($needleExclues) {
            foreach (['nom', 'fournisseur', 'notes'] as $champ) {
                if (!empty($p[$champ]) && str_contains(masses_normalise_texte((string)$p[$champ]), $needleExclues)) {
                    return true;
                }
            }
            return false;
        }));
    }
    $piecesExclues = array_values(array_filter($piecesExclues, $surZones));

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
    usort($piecesPoidsConnu, fn($a, $b) => masses_compare_pieces($a, $b, $tri, $direction, $a['poids_total_piece'], $b['poids_total_piece']));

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
        usort($zd['pieces'], fn($a, $b) => masses_compare_pieces($a, $b, $tri, $direction, $a['poids_zone'], $b['poids_zone']));
    }
    unset($zd);

    // Simulation "2 passagers à l'avant" (onglet Répartition, désactivée par défaut) : purement
    // indicative — n'écrit rien en base, juste ajoutée à la volée au poids ajouté/à la charge utile
    // et répartie sur les 2 places passager avant du schéma (C1/D1 — G1 est la place conducteur,
    // déjà comptée dans le poids à vide), pour visualiser l'impact sans avoir à créer une fausse pièce.
    $simulerPassagers = !empty($_GET['passagers']);
    $poidsPassagers = $simulerPassagers ? POIDS_PASSAGER_KG * 2 : 0.0;

    $poidsAjoute = poids_ajoute_total($vehiculeId) + $poidsPassagers;
    $chargeUtileDisponible = charge_utile_disponible($vehicule);
    $repartitionZones = repartition_zones_masse($vehiculeId);
    if ($simulerPassagers) {
        foreach (['C1', 'D1'] as $zoneAvantId) {
            $repartitionZones[$zoneAvantId] += POIDS_PASSAGER_KG;
        }
    }
    $margeRestante = $chargeUtileDisponible !== null ? $chargeUtileDisponible - $poidsAjoute : null;

    View::render('masses/index', [
        'pageTitle' => __('Répartition des masses'),
        'vehicule' => $vehicule,
        'onglet' => $onglet,
        'tri' => $tri,
        'direction' => $direction,
        'recherche' => $recherche,
        'filtreCategories' => $filtreCategories,
        'filtreZones' => $filtreZones,
        'simulerPassagers' => $simulerPassagers,
        'zonesDetail' => $zonesDetail,
        'piecesPoidsConnu' => $piecesPoidsConnu,
        'piecesACompleter' => $piecesACompleter,
        'piecesExclues' => $piecesExclues,
        'repartitionZones' => $repartitionZones,
        'poidsAjoute' => $poidsAjoute,
        'chargeUtileDisponible' => $chargeUtileDisponible,
        'margeRestante' => $margeRestante,
        'resume' => $resume,
        'categories' => $pdo->query('SELECT id, nom, couleur FROM categories ORDER BY ordre')->fetchAll(),
        'statuts' => listes_valeurs('statut_piece'),
    ]);
}
