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

    $avancementStmt = $pdo->prepare("SELECT
            COUNT(*) AS total,
            SUM(statut = 'Terminé') AS termine
        FROM tasks WHERE vehicule_id = ? AND phase_id IS NOT NULL");
    $avancementStmt->execute([$vehiculeId]);
    $avancement = $avancementStmt->fetch();
    $avancementChantier = $avancement['total'] > 0
        ? (float)$avancement['termine'] / (float)$avancement['total'] * 100
        : 0.0;

    $tachesStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM tasks WHERE vehicule_id = ? AND statut != 'Terminé'");
    $tachesStmt->execute([$vehiculeId]);
    $tachesOuvertes = (int)$tachesStmt->fetch()['c'];

    // Un remboursement (en cours ou effectué) n'attend plus rien : la livraison est close, elle ne
    // doit pas compter comme "en attente" au même titre qu'une commande encore active.
    $livraisonsStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM livraisons
        WHERE vehicule_id = ? AND statut NOT IN ('Livré', 'Remboursé', 'Remb. en cours')");
    $livraisonsStmt->execute([$vehiculeId]);
    $livraisonsEnAttente = (int)$livraisonsStmt->fetch()['c'];

    $depassementStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM (
            SELECT p.categorie_id, SUM(p.quantite * p.cout_unit_reel) AS reel, SUM(p.quantite * p.cout_unit_prevu) AS prevu
            FROM pieces p WHERE p.vehicule_id = ? GROUP BY p.categorie_id HAVING reel > prevu
        ) x");
    $depassementStmt->execute([$vehiculeId]);
    $postesEnDepassement = (int)$depassementStmt->fetch()['c'];

    $roiStmt = $pdo->prepare('SELECT valeur_revente_estimee FROM roi_hypotheses WHERE vehicule_id = ?');
    $roiStmt->execute([$vehiculeId]);
    $valeurRevente = (float)($roiStmt->fetch()['valeur_revente_estimee'] ?? 0);
    $roiBase = $depenseReelle > 0 ? ($valeurRevente - $depenseReelle) / $depenseReelle * 100 : 0.0;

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
    $phasesEnCoursStmt = $pdo->prepare("SELECT * FROM phases WHERE vehicule_id = ? AND statut = 'En cours' ORDER BY ordre ASC");
    $phasesEnCoursStmt->execute([$vehiculeId]);
    $phasesEnCours = $phasesEnCoursStmt->fetchAll();

    $phaseSuivante = null;
    if (!$phasesEnCours) {
        $phaseSuivanteStmt = $pdo->prepare("SELECT * FROM phases WHERE vehicule_id = ? AND statut = 'Non commencé' ORDER BY ordre ASC LIMIT 1");
        $phaseSuivanteStmt->execute([$vehiculeId]);
        $phaseSuivante = $phaseSuivanteStmt->fetch() ?: null;
    }

    $phaseTachesProgressParPhase = [];
    if ($phasesEnCours) {
        $placeholders = implode(',', array_fill(0, count($phasesEnCours), '?'));
        $ptStmt = $pdo->prepare("SELECT phase_id, COUNT(*) AS total, SUM(statut = 'Terminé') AS termine
            FROM tasks WHERE phase_id IN ($placeholders) GROUP BY phase_id");
        $ptStmt->execute(array_column($phasesEnCours, 'id'));
        foreach ($ptStmt->fetchAll() as $pt) {
            if ((int)$pt['total'] > 0) {
                $phaseTachesProgressParPhase[(int)$pt['phase_id']] = ['total' => (int)$pt['total'], 'termine' => (int)$pt['termine']];
            }
        }
    }

    // Prochaines échéances : tâches et livraisons non terminées les plus proches dans le temps,
    // fusionnées et triées ensemble (les compteurs du haut disent "combien", pas "lesquelles").
    // Les échéances à venir passent avant celles en retard (ORDER BY (date < aujourd'hui) ASC,
    // repris à l'identique dans le tri PHP ci-dessous) : un simple tri par date pure ferait
    // toujours remonter les plus en retard en premier (dates les plus petites), au point de
    // masquer complètement toute échéance à venir dès qu'il y a plus de 6 éléments en retard —
    // vidant le widget de son utilité ("prochaines" échéances) au profit d'un pur inventaire de
    // retard. À nombre égal de créneaux, celles en retard remplissent le reste, les plus
    // anciennes en premier.
    $today = date('Y-m-d');
    $prochainesTachesStmt = $pdo->prepare("SELECT id, titre, echeance, statut FROM tasks
        WHERE vehicule_id = ? AND echeance IS NOT NULL AND statut != 'Terminé'
        ORDER BY (echeance < ?) ASC, echeance ASC LIMIT 6");
    $prochainesTachesStmt->execute([$vehiculeId, $today]);

    // Une livraison remboursée (en cours ou effectuée) n'a plus d'échéance active à surveiller.
    $prochainesLivraisonsStmt = $pdo->prepare("SELECT id, article, date_livraison_prevue, statut FROM livraisons
        WHERE vehicule_id = ? AND date_livraison_prevue IS NOT NULL
            AND statut NOT IN ('Livré', 'Remboursé', 'Remb. en cours')
        ORDER BY (date_livraison_prevue < ?) ASC, date_livraison_prevue ASC LIMIT 6");
    $prochainesLivraisonsStmt->execute([$vehiculeId, $today]);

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
    usort($prochainesEcheances, fn($a, $b) => [$a['date'] < $today, $a['date']] <=> [$b['date'] < $today, $b['date']]);
    // Au moins une place réservée à l'échéance en retard la plus ancienne, s'il y en a : sans ça,
    // dès qu'il y a 6 échéances à venir ou plus, aucun retard n'apparaît plus jamais dans ce
    // widget, alors qu'un retard mérite justement d'y rester visible, pas seulement dans les
    // listes complètes. Les places à venir non utilisées (peu d'échéances à venir) profitent aux
    // retards suivants plutôt que de rester vides, comme avant ce correctif.
    $enRetard = array_values(array_filter($prochainesEcheances, fn($e) => $e['date'] < $today));
    $aVenir = array_values(array_filter($prochainesEcheances, fn($e) => $e['date'] >= $today));
    $slotsAVenir = min(count($aVenir), $enRetard ? 5 : 6);
    $prochainesEcheances = array_merge(array_slice($aVenir, 0, $slotsAVenir), array_slice($enRetard, 0, 6 - $slotsAVenir));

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
    $piecesStmt = $pdo->prepare('SELECT id, nom, fournisseur, cout_unit_reel FROM pieces WHERE vehicule_id = ? ORDER BY nom');
    $piecesStmt->execute([$vehiculeId]);

    View::render('dashboard', [
        'pageTitle' => 'Tableau de bord',
        'vehicule' => $vehicule,
        'budgetPrevu' => $budgetPrevu,
        'depenseReelle' => $depenseReelle,
        'budgetRestant' => $budgetPrevu - $depenseReelle,
        'avancementChantier' => $avancementChantier,
        'tachesOuvertes' => $tachesOuvertes,
        'livraisonsEnAttente' => $livraisonsEnAttente,
        'postesEnDepassement' => $postesEnDepassement,
        'roiBase' => $roiBase,
        'statutSegments' => $statutSegments,
        'coutsParPoste' => $coutsParPoste,
        'poidsAjoute' => $poidsAjoute,
        'chargeUtileDisponible' => $chargeUtileDisponible,
        'margeRestante' => $margeRestante,
        'repartitionZones' => $repartitionZones,
        'phasesEnCours' => $phasesEnCours,
        'phaseSuivante' => $phaseSuivante,
        'phaseTachesProgressParPhase' => $phaseTachesProgressParPhase,
        'prochainesEcheances' => $prochainesEcheances,
        'echeanceTaches' => $echeanceTaches,
        'echeanceLivraisons' => $echeanceLivraisons,
        'statutsTache' => listes_valeurs('statut_tache'),
        'prioritesTache' => listes_valeurs('priorite'),
        'phases' => $phasesStmt->fetchAll(),
        'categories' => $categoriesStmt->fetchAll(),
        'statutsLivraison' => listes_valeurs('statut_livraison'),
        'pieces' => $piecesStmt->fetchAll(),
        'pieceLieesParLivraison' => livraisons_pieces_map($echeanceLivraisonIds),
        'kilometrages' => $kilometrages,
        'kilometragesGraphique' => $kilometragesGraphique,
        'projectionKilometrage' => $projectionKilometrage,
    ]);
}
