<?php

function dashboard_index(array $params): void
{
    $pdo = db();
    $vehiculeId = current_vehicule_id();

    $vehiculeStmt = $pdo->prepare('SELECT * FROM vehicules WHERE id = ?');
    $vehiculeStmt->execute([$vehiculeId]);
    $vehicule = $vehiculeStmt->fetch() ?: [];

    $budgetStmt = $pdo->prepare('SELECT
            COALESCE(SUM(quantite * cout_unit_prevu), 0) AS prevu,
            COALESCE(SUM(quantite * cout_unit_reel), 0) AS reel
        FROM pieces WHERE vehicule_id = ?');
    $budgetStmt->execute([$vehiculeId]);
    $budget = $budgetStmt->fetch();
    $budgetPrevu = (float)$budget['prevu'];
    $depenseReelle = (float)$budget['reel'];

    // Avancement du chantier = moyenne de l'avancement des tâches rattachées à une phase (une tâche terminée
    // compte pour 100 %, voir aussi phase_index()).
    $avancementStmt = $pdo->prepare("SELECT
            COUNT(*) AS total,
            SUM(" . Vocab::sqlIn('statut', ['done']) . ") AS termine,
            COALESCE(AVG(CASE WHEN " . Vocab::sqlIn('statut', ['done']) . " THEN 100 ELSE LEAST(100, GREATEST(0, pct_termine)) END), 0) AS pct_moyen
        FROM tasks WHERE vehicule_id = ? AND phase_id IS NOT NULL");
    $avancementStmt->execute([$vehiculeId]);
    $avancement = $avancementStmt->fetch();
    $avancementChantier = $avancement['total'] > 0 ? (float)$avancement['pct_moyen'] : 0.0;

    $tachesStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM tasks WHERE vehicule_id = ? AND ' . Vocab::sqlIn('statut', ['done'], true));
    $tachesStmt->execute([$vehiculeId]);
    $tachesOuvertes = (int)$tachesStmt->fetch()['c'];

    // Un remboursement (en cours ou effectué) n'attend plus rien : la livraison est close, elle ne
    // doit pas compter comme "en attente" au même titre qu'une commande encore active.
    $livraisonsStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM livraisons
        WHERE vehicule_id = ? AND ' . Vocab::sqlIn('statut', ['delivered', 'refunded', 'refund_pending'], true));
    $livraisonsStmt->execute([$vehiculeId]);
    $livraisonsEnAttente = (int)$livraisonsStmt->fetch()['c'];

    // Compteurs d'alerte du tableau de bord : tâches et livraisons en retard, pièces pas encore commandées.
    $tachesRetardStmt = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE vehicule_id = ? AND echeance IS NOT NULL AND echeance < CURDATE() AND ' . Vocab::sqlIn('statut', ['done'], true));
    $tachesRetardStmt->execute([$vehiculeId]);
    $tachesEnRetard = (int)$tachesRetardStmt->fetchColumn();
    $livraisonsRetardStmt = $pdo->prepare('SELECT COUNT(*) FROM livraisons WHERE vehicule_id = ? AND date_livraison_prevue IS NOT NULL AND date_livraison_prevue < CURDATE() AND ' . Vocab::sqlIn('statut', ['delivered', 'refunded', 'refund_pending'], true));
    $livraisonsRetardStmt->execute([$vehiculeId]);
    $livraisonsEnRetard = (int)$livraisonsRetardStmt->fetchColumn();
    $aCommanderStmt = $pdo->prepare('SELECT COUNT(*) FROM pieces WHERE vehicule_id = ? AND paye = 0 AND ' . Vocab::sqlIn('statut', ['to_plan']));
    $aCommanderStmt->execute([$vehiculeId]);
    $piecesACommander = (int)$aCommanderStmt->fetchColumn();

    $depassementStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM (
            SELECT p.categorie_id, SUM(p.quantite * p.cout_unit_reel) AS reel, SUM(p.quantite * p.cout_unit_prevu) AS prevu
            FROM pieces p WHERE p.vehicule_id = ? GROUP BY p.categorie_id HAVING reel > prevu
        ) x");
    $depassementStmt->execute([$vehiculeId]);
    $postesEnDepassement = (int)$depassementStmt->fetch()['c'];

    $statutStmt = $pdo->prepare('SELECT statut, COUNT(*) AS c FROM tasks WHERE vehicule_id = ? GROUP BY statut');
    $statutStmt->execute([$vehiculeId]);
    $statutRows = $statutStmt->fetchAll();
    $statutColors = listes_valeurs('statut_tache');
    $statutSegments = [];
    foreach ($statutColors as $valeur => $couleur) {
        $count = 0;
        foreach ($statutRows as $row) {
            if ($row['statut'] === $valeur) {
                $count = (int)$row['c'];
            }
        }
        if ($count > 0) {
            $statutSegments[] = ['label' => $valeur, 'value' => $count, 'color' => $couleur];
        }
    }

    $photosStmt = $pdo->prepare('SELECT g.id, g.chemin, g.legende, g.date_prise, t.titre AS task_titre
        FROM galerie_photos g
        LEFT JOIN tasks t ON t.id = g.task_id
        WHERE g.vehicule_id = ?
        ORDER BY g.date_prise DESC, g.id DESC
        LIMIT 4');
    $photosStmt->execute([$vehiculeId]);
    $dernieresPhotos = $photosStmt->fetchAll();
    foreach ($dernieresPhotos as &$photo) {
        $thumbChemin = galerie_thumb_chemin($photo['chemin']);
        $photo['chemin_miniature'] = is_file(dirname(__DIR__, 2) . $thumbChemin) ? $thumbChemin : $photo['chemin'];
    }
    unset($photo);
    $photosCountStmt = $pdo->prepare('SELECT COUNT(*) FROM galerie_photos WHERE vehicule_id = ?');
    $photosCountStmt->execute([$vehiculeId]);
    $totalPhotos = (int)$photosCountStmt->fetchColumn();

    $homologation = null;
    if (homologation_active()) {
        $vaspStmt = $pdo->prepare('SELECT donnees FROM vasp_checklist WHERE vehicule_id = ?');
        $vaspStmt->execute([$vehiculeId]);
        $vaspBrut = $vaspStmt->fetchColumn();
        $homologation = vasp_resume(vasp_donnees_nettoyer($vaspBrut !== false ? json_decode((string)$vaspBrut, true) : []));
    }

    // Avancement des achats (carte "Pièces à payer") : pièces payées sur le total, reste à payer
    // (coût prévu) et les plus gros achats encore à faire.
    $achatsStmt = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(paye = 1), 0) AS payees,
            COALESCE(SUM(CASE WHEN paye = 0 THEN quantite * cout_unit_prevu END), 0) AS reste_prevu
        FROM pieces WHERE vehicule_id = ?');
    $achatsStmt->execute([$vehiculeId]);
    $achatsResume = $achatsStmt->fetch();
    // Ligne complète (SELECT *) : chaque pièce s'édite dans une popover au clic, voir pieces/_form.
    $topAchatsStmt = $pdo->prepare('SELECT *, quantite * cout_unit_prevu AS total_prevu
        FROM pieces WHERE vehicule_id = ? AND paye = 0
        ORDER BY total_prevu DESC, nom LIMIT 6');
    $topAchatsStmt->execute([$vehiculeId]);
    $achats = [
        'total' => (int)$achatsResume['total'],
        'payees' => (int)$achatsResume['payees'],
        'reste_prevu' => (float)$achatsResume['reste_prevu'],
        'top' => $topAchatsStmt->fetchAll(),
    ];

    $coutsStmt = $pdo->prepare('SELECT c.nom AS label,
            COALESCE(SUM(p.quantite * p.cout_unit_prevu), 0) AS prevu,
            COALESCE(SUM(p.quantite * p.cout_unit_reel), 0) AS reel
        FROM categories c
        JOIN pieces p ON p.categorie_id = c.id
        WHERE p.vehicule_id = ?
        GROUP BY c.id, c.nom
        ORDER BY prevu DESC');
    $coutsStmt->execute([$vehiculeId]);
    $coutsParPoste = $coutsStmt->fetchAll();

    $poidsAjoute = poids_ajoute_total($vehiculeId);
    $chargeUtileDisponible = charge_utile_disponible($vehicule);
    $repartitionZones = repartition_zones_masse($vehiculeId);
    $margeRestante = $chargeUtileDisponible !== null ? $chargeUtileDisponible - $poidsAjoute : null;

    // Phase(s) en cours (ou, à défaut, la prochaine à venir) — donne un repère "où en est-on ?"
    // que le statut agrégé des tâches ne montre pas. Plusieurs phases peuvent être menées en
    // parallèle (ex. carrosserie et électricité en même temps) : on les affiche toutes plutôt que
    // de n'en retenir qu'une arbitrairement.
    $phasesEnCoursStmt = $pdo->prepare('SELECT * FROM phases WHERE vehicule_id = ? AND ' . Vocab::sqlIn('statut', ['in_progress']) . ' ORDER BY ordre ASC');
    $phasesEnCoursStmt->execute([$vehiculeId]);
    $phasesEnCours = $phasesEnCoursStmt->fetchAll();

    $phaseSuivante = null;
    if (!$phasesEnCours) {
        $phaseSuivanteStmt = $pdo->prepare('SELECT * FROM phases WHERE vehicule_id = ? AND ' . Vocab::sqlIn('statut', ['not_started']) . ' ORDER BY ordre ASC LIMIT 1');
        $phaseSuivanteStmt->execute([$vehiculeId]);
        $phaseSuivante = $phaseSuivanteStmt->fetch() ?: null;
    }

    // Tâches de chaque phase en cours, pour la popover ouverte au clic sur la phase.
    $tachesParPhaseEnCours = [];
    if ($phasesEnCours) {
        $placeholdersTaches = implode(',', array_fill(0, count($phasesEnCours), '?'));
        $tachesPhasesStmt = $pdo->prepare("SELECT * FROM tasks WHERE phase_id IN ($placeholdersTaches) ORDER BY ordre, echeance");
        $tachesPhasesStmt->execute(array_column($phasesEnCours, 'id'));
        foreach ($tachesPhasesStmt->fetchAll() as $t) {
            $tachesParPhaseEnCours[(int)$t['phase_id']][] = $t;
        }
    }

    $phaseTachesProgressParPhase = [];
    if ($phasesEnCours) {
        $placeholders = implode(',', array_fill(0, count($phasesEnCours), '?'));
        $ptStmt = $pdo->prepare('SELECT phase_id, COUNT(*) AS total, SUM(' . Vocab::sqlIn('statut', ['done']) . ') AS termine,
                AVG(CASE WHEN ' . Vocab::sqlIn('statut', ['done']) . " THEN 100 ELSE LEAST(100, GREATEST(0, pct_termine)) END) AS pct_moyen
            FROM tasks WHERE phase_id IN ($placeholders) GROUP BY phase_id");
        $ptStmt->execute(array_column($phasesEnCours, 'id'));
        foreach ($ptStmt->fetchAll() as $pt) {
            if ((int)$pt['total'] > 0) {
                $phaseTachesProgressParPhase[(int)$pt['phase_id']] = ['total' => (int)$pt['total'], 'termine' => (int)$pt['termine'], 'pct' => (int)round((float)$pt['pct_moyen'])];
            }
        }
    }

    // Prochaines échéances : tâches et livraisons non terminées les plus proches dans le temps,
    // fusionnées et triées ensemble par simple ordre chronologique (les compteurs du haut disent
    // "combien", pas "lesquelles") — une échéance en retard reste une échéance plus ancienne que
    // les autres, donc en tête de liste, pas un cas à part.
    $prochainesTachesStmt = $pdo->prepare('SELECT id, titre, echeance, statut FROM tasks
        WHERE vehicule_id = ? AND echeance IS NOT NULL AND ' . Vocab::sqlIn('statut', ['done'], true) . '
        ORDER BY echeance ASC LIMIT 8');
    $prochainesTachesStmt->execute([$vehiculeId]);

    // Une livraison remboursée (en cours ou effectuée) n'a plus d'échéance active à surveiller.
    $prochainesLivraisonsStmt = $pdo->prepare('SELECT id, article, date_livraison_prevue, statut FROM livraisons
        WHERE vehicule_id = ? AND date_livraison_prevue IS NOT NULL
            AND ' . Vocab::sqlIn('statut', ['delivered', 'refunded', 'refund_pending'], true) . '
        ORDER BY date_livraison_prevue ASC LIMIT 8');
    $prochainesLivraisonsStmt->execute([$vehiculeId]);

    $prochainesEcheances = [];
    foreach ($prochainesTachesStmt->fetchAll() as $t) {
        $prochainesEcheances[] = [
            'type' => 'tache', 'id' => (int)$t['id'], 'label' => $t['titre'],
            'date' => $t['echeance'], 'statut' => $t['statut'],
        ];
    }
    foreach ($prochainesLivraisonsStmt->fetchAll() as $l) {
        $prochainesEcheances[] = [
            'type' => 'livraison', 'id' => (int)$l['id'], 'label' => $l['article'],
            'date' => $l['date_livraison_prevue'], 'statut' => $l['statut'],
        ];
    }
    usort($prochainesEcheances, fn($a, $b) => $a['date'] <=> $b['date']);
    $prochainesEcheances = array_slice($prochainesEcheances, 0, 8);

    // Chaque échéance s'édite dans une popover au clic (voir taches/index.php et
    // livraisons/index.php pour le même principe) : on prépare ici les mêmes données que ces
    // pages fournissent à taches/_form et livraisons/_form, mais seulement pour les quelques
    // tâches/livraisons affichées, pas la liste entière.
    $echeanceTacheIds = array_column(array_filter($prochainesEcheances, fn($e) => $e['type'] === 'tache'), 'id');
    $echeanceLivraisonIds = array_column(array_filter($prochainesEcheances, fn($e) => $e['type'] === 'livraison'), 'id');

    $echeanceTaches = [];
    if ($echeanceTacheIds) {
        $placeholders = implode(',', array_fill(0, count($echeanceTacheIds), '?'));
        $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id IN ($placeholders)");
        $stmt->execute($echeanceTacheIds);
        foreach ($stmt->fetchAll() as $t) {
            $echeanceTaches[(int)$t['id']] = $t;
        }
    }

    $echeanceLivraisons = [];
    if ($echeanceLivraisonIds) {
        $placeholders = implode(',', array_fill(0, count($echeanceLivraisonIds), '?'));
        $stmt = $pdo->prepare("SELECT * FROM livraisons WHERE id IN ($placeholders)");
        $stmt->execute($echeanceLivraisonIds);
        foreach ($stmt->fetchAll() as $l) {
            $echeanceLivraisons[(int)$l['id']] = $l;
        }
    }

    // Suivi du kilométrage : la courbe part du kilométrage à l'achat (voir kilometrage_avec_achat())
    // quand il est renseigné, complété des relevés manuels. La projection à un an (voir
    // kilometrage_projection()) ne s'appuie que sur les points postérieurs ou égaux à la date
    // d'achat — des relevés antérieurs reflètent l'usage d'un précédent propriétaire, pas le
    // rythme actuel.
    $kilometrages = kilometrage_liste($vehiculeId);
    $kilometragesGraphique = kilometrage_avec_achat($kilometrages, $vehicule);
    $kilometragesPourProjection = !empty($vehicule['date_achat'])
        ? array_values(array_filter($kilometragesGraphique, fn($k) => $k['date_releve'] >= $vehicule['date_achat']))
        : $kilometragesGraphique;
    $projectionKilometrage = kilometrage_projection($kilometragesPourProjection);

    $phasesStmt = $pdo->prepare('SELECT id, nom FROM phases WHERE vehicule_id = ? ORDER BY ordre');
    $phasesStmt->execute([$vehiculeId]);
    $categoriesStmt = $pdo->query('SELECT id, nom FROM categories ORDER BY ordre');

    View::render('dashboard', [
        'pageTitle' => __('Tableau de bord'),
        'vehicule' => $vehicule,
        'budgetPrevu' => $budgetPrevu,
        'depenseReelle' => $depenseReelle,
        'budgetRestant' => $budgetPrevu - $depenseReelle,
        'avancementChantier' => $avancementChantier,
        'tachesOuvertes' => $tachesOuvertes,
        'livraisonsEnAttente' => $livraisonsEnAttente,
        'tachesEnRetard' => $tachesEnRetard,
        'livraisonsEnRetard' => $livraisonsEnRetard,
        'piecesACommander' => $piecesACommander,
        'postesEnDepassement' => $postesEnDepassement,
        'statutSegments' => $statutSegments,
        'dernieresPhotos' => $dernieresPhotos,
        'totalPhotos' => $totalPhotos,
        'homologation' => $homologation,
        'achats' => $achats,
        'coutsParPoste' => $coutsParPoste,
        'poidsAjoute' => $poidsAjoute,
        'chargeUtileDisponible' => $chargeUtileDisponible,
        'margeRestante' => $margeRestante,
        'repartitionZones' => $repartitionZones,
        'phasesEnCours' => $phasesEnCours,
        'phaseSuivante' => $phaseSuivante,
        'tachesParPhaseEnCours' => $tachesParPhaseEnCours,
        'statutsPiece' => listes_valeurs('statut_piece'),
        'phaseTachesProgressParPhase' => $phaseTachesProgressParPhase,
        'prochainesEcheances' => $prochainesEcheances,
        'echeanceTaches' => $echeanceTaches,
        'echeanceLivraisons' => $echeanceLivraisons,
        'statutsTache' => listes_valeurs('statut_tache'),
        'prioritesTache' => listes_valeurs('priorite'),
        'phases' => $phasesStmt->fetchAll(),
        'categories' => $categoriesStmt->fetchAll(),
        'statutsLivraison' => listes_valeurs('statut_livraison'),
        'pieces' => livraison_pieces_proposees($vehiculeId),
        'pieceLieesParLivraison' => livraisons_pieces_map($echeanceLivraisonIds),
        'kilometrages' => $kilometrages,
        'kilometragesGraphique' => $kilometragesGraphique,
        'projectionKilometrage' => $projectionKilometrage,
    ]);
}
