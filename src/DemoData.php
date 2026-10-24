<?php

/**
 * Véhicule + chantier d'exemple, pour découvrir l'application. Le tout vit
 * sous un unique véhicule marqué `est_exemple = 1`, indépendant des autres
 * véhicules de l'utilisateur : le charger ou le supprimer ne touche jamais
 * aux véhicules réels.
 */

/**
 * Date du chantier d'exemple exprimée en jours relatifs à aujourd'hui (négatif = passé,
 * positif = futur), pour que la démo reste toujours d'actualité quel que soit le jour où
 * elle est chargée — au lieu de dates calendaires figées qui se décaleraient de la réalité
 * (statuts de phase qui ne correspondraient plus à leurs propres dates, etc.) au fil du temps.
 */
function demo_date(?int $offsetDays): ?string
{
    if ($offsetDays === null) {
        return null;
    }
    return (new DateTime('today'))->modify("{$offsetDays} days")->format('Y-m-d');
}

/**
 * Copie une illustration du van d'exemple depuis demo-assets/ (suivi par git, livré par les
 * mises à jour) vers uploads/ (exclu des mises à jour, voir UPDATE_EXCLUDED_PREFIXES dans
 * UpdateManager.php, pour ne jamais écraser une vraie photo de l'utilisateur). Sans cette copie,
 * une nouvelle image de démo livrée par une mise à jour resterait invisible : le code référence
 * uploads/, jamais mis à jour, tandis que demo-assets/ (bien mis à jour) n'est jamais servi
 * directement. Rappelée à chaque chargement du van d'exemple, donc toujours à jour après une
 * mise à jour de l'application (voir maj_appliquer() dans SettingsController.php).
 */
function demo_asset_copy(string $sousDossier, string $fichier): void
{
    $source = project_root() . "/demo-assets/{$sousDossier}/{$fichier}";
    $destinationDir = project_root() . "/uploads/{$sousDossier}";
    if (!is_dir($destinationDir)) {
        mkdir($destinationDir, 0775, true);
    }
    copy($source, "{$destinationDir}/{$fichier}");
}

/**
 * Vocabulaire d'interface (statuts, priorités) commun à tous les véhicules.
 * Indépendant du van d'exemple : sans lui, tous les menus déroulants de
 * statut/priorité seraient vides. Idempotent (ne fait rien si déjà rempli).
 */
function ensure_listes_valeurs_seeded(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) AS c FROM listes_valeurs')->fetch()['c'];
    if ($count > 0) {
        return;
    }

    $listes = [
        ['priorite', 'Basse', '#d8b4fe', 1],
        ['priorite', 'Moyenne', '#9333ea', 2],
        ['priorite', 'Haute', '#701a75', 3],
        ['priorite', 'Urgente', '#2e1065', 4],

        ['statut_tache', 'Non commencé', '#64748b', 1],
        ['statut_tache', 'Planifié', '#0ea5e9', 2],
        ['statut_tache', 'En cours', '#2563eb', 3],
        ['statut_tache', 'En attente', '#d97706', 4],
        ['statut_tache', 'Bloqué', '#dc2626', 5],
        ['statut_tache', 'Terminé', '#16a34a', 6],

        ['statut_piece', 'À prévoir', '#94a3b8', 1],
        ['statut_piece', 'Commandé', '#0ea5e9', 2],
        ['statut_piece', 'En cours', '#2563eb', 3],
        ['statut_piece', 'Livré', '#16a34a', 4],

        ['statut_livraison', 'Commandé', '#0ea5e9', 1],
        ['statut_livraison', 'En transit', '#2563eb', 2],
        ['statut_livraison', 'En attente', '#d97706', 3],
        ['statut_livraison', 'En retard', '#dc2626', 4],
        ['statut_livraison', 'Livré', '#16a34a', 5],
        ['statut_livraison', 'Remb. en cours', '#f472b6', 6],
        ['statut_livraison', 'Remboursé', '#db2777', 7],
    ];
    $stmt = $pdo->prepare('INSERT INTO listes_valeurs (type, valeur, couleur, ordre) VALUES (?, ?, ?, ?)');
    foreach ($listes as $l) {
        $stmt->execute($l);
    }
}

/**
 * Postes / catégories budgétaires par défaut, communs à tous les véhicules.
 * Idempotent : n'insère que les noms qui n'existent pas encore, pour ne
 * jamais dupliquer une catégorie déjà personnalisée par l'utilisateur.
 */
function ensure_categories_seeded(PDO $pdo): void
{
    // Ordre alphabétique : "ordre" (donc l'affichage) part triée par défaut, jusqu'à ce que
    // l'utilisateur réordonne lui-même par glisser-déposer (categorie_reorder), qui prévaut alors.
    $categories = [
        'Confort', 'Consommable', 'Documentation', 'Électricité', 'Électroménager',
        'Electronique', 'Entretien', 'Extérieur', 'Finitions', 'Fixations', 'Isolation',
        'Mécanique', 'Mobilier', 'Outillage', 'Panneaux solaires', 'Planification',
        'Plomberie', 'Sécurité', 'Sol', 'Tests', 'Ventilation', 'Vitrage',
    ];
    $stmt = $pdo->prepare('INSERT IGNORE INTO categories (nom, ordre, couleur) VALUES (?, ?, ?)');
    foreach ($categories as $i => $nom) {
        $stmt->execute([$nom, $i + 1, CATEGORIES_COULEURS_PAR_DEFAUT[$nom] ?? null]);
    }
}

function demo_vehicule_id(PDO $pdo): ?int
{
    $row = $pdo->query('SELECT id FROM vehicules WHERE est_exemple = 1 LIMIT 1')->fetch();
    return $row ? (int)$row['id'] : null;
}

function demo_vehicule_exists(PDO $pdo): bool
{
    return demo_vehicule_id($pdo) !== null;
}

/** @return array<string,int> compte de lignes du chantier d'exemple, pour affichage. */
function demo_vehicule_counts(PDO $pdo): array
{
    $vehiculeId = demo_vehicule_id($pdo);
    if ($vehiculeId === null) {
        return ['phases' => 0, 'tasks' => 0, 'pieces' => 0, 'livraisons' => 0];
    }

    $count = function (string $table) use ($pdo, $vehiculeId): int {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM `$table` WHERE vehicule_id = ?");
        $stmt->execute([$vehiculeId]);
        return (int)$stmt->fetch()['c'];
    };

    return [
        'phases' => $count('phases'),
        'tasks' => $count('tasks'),
        'pieces' => $count('pieces'),
        'livraisons' => $count('livraisons'),
        'photos' => $count('galerie_photos'),
        'signets' => $count('signets'),
        'kilometrages' => $count('kilometrages'),
    ];
}

/**
 * Supprime le véhicule d'exemple et tout son chantier (cascade en base).
 * N'affecte aucun autre véhicule.
 */
function clear_demo_data(PDO $pdo): void
{
    $vehiculeId = demo_vehicule_id($pdo);
    if ($vehiculeId === null) {
        return;
    }
    vehicule_delete_files($pdo, $vehiculeId);
    $pdo->prepare('DELETE FROM vehicules WHERE id = ?')->execute([$vehiculeId]);

    if (session_status() === PHP_SESSION_ACTIVE && ($_SESSION['vehicule_id'] ?? null) == $vehiculeId) {
        unset($_SESSION['vehicule_id']);
    }
}

/**
 * Crée le véhicule d'exemple et charge son chantier complet.
 * Échoue si un véhicule d'exemple existe déjà (utiliser clear_demo_data() avant).
 *
 * @return array<string,int> compte des lignes insérées, par type
 * @throws RuntimeException si un véhicule d'exemple est déjà présent
 */
function load_demo_data(PDO $pdo): array
{
    if (demo_vehicule_exists($pdo)) {
        throw new RuntimeException(
            "Un véhicule d'exemple existe déjà. Supprimez-le d'abord si vous voulez le recharger."
        );
    }

    $pdo->beginTransaction();

    try {
        // --- Véhicule d'exemple ---
        demo_asset_copy('vehicules', 'demo-t6.webp');
        $pdo->prepare('INSERT INTO vehicules
            (nom_van, marque, modele, motorisation, carburant, gabarit, numero_chassis, plaque_immatriculation,
             date_premiere_immatriculation, date_achat, prix_achat, kilometrage_achat, ptac_kg, poids_vide_kg,
             longueur_hors_tout_m, largeur_hors_tout_m, photo, notes, ordre, est_exemple)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)')
            ->execute([
                'Bertha (exemple)',
                'Volkswagen',
                'Transporter T6 (2015-2019)',
                '2.0 TDI 150',
                'Diesel',
                'L2H1',
                'WV1ZZZ7HZBH000001',
                'AB-123-CD',
                demo_date(-820),
                demo_date(-370),
                18500.0,
                35000,
                3080,
                2150,
                5.30,
                1.90,
                '/uploads/vehicules/demo-t6.webp',
                'Véhicule de démonstration.',
                0,
            ]);
        $vehiculeId = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE vehicules SET homologation_active = 1 WHERE id = ?')->execute([$vehiculeId]);

        // --- Catégories / postes budgétaires (partagées entre tous les véhicules) ---
        ensure_categories_seeded($pdo);
        $categorieId = [];
        foreach ($pdo->query('SELECT id, nom FROM categories')->fetchAll() as $row) {
            $categorieId[$row['nom']] = (int)$row['id'];
        }

        // --- Phases ---
        $phases = [
            ['Planification', 'Terminé', -14, -12, 'Tout est validé'],
            ['Carrosserie & isolation', 'En cours', -11, 4, 'Isolation et vitrages'],
            ['Électricité', 'Planifié', 5, 18, 'Tirage des lignes principales'],
            ['Aménagement intérieur', 'Planifié', 19, 40, 'Meubles et lit peigne'],
            ['Finitions', 'Planifié', 41, 51, 'Murs, sol, plafond'],
            ['Contrôles finaux', 'Non commencé', 52, 54, 'Test avant premier voyage'],
        ];
        $stmt = $pdo->prepare('INSERT INTO phases (vehicule_id, nom, ordre, statut, date_debut, date_fin, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $phaseId = [];
        foreach ($phases as $i => $p) {
            [$nom, $statut, $debut, $fin, $notes] = $p;
            $stmt->execute([$vehiculeId, $nom, $i + 1, $statut, demo_date($debut), demo_date($fin), $notes]);
            $phaseId[$nom] = (int)$pdo->lastInsertId();
        }

        // --- Tâches : vue planning (liées à une phase) ---
        $planning = [
            ['Plan d\'aménagement', 'Planification', 0, 8, 'En attente', 0, 'Haute', 'Mesures verrouillées'],
            ['Plan électrique', 'Planification', 0, 8, 'En attente', 0, 'Haute', 'Voir avec l\'électricien'],
            ['Vérifier l\'état du véhicule (rouille, étanchéité)', 'Planification', -23, -16, 'Terminé', 100, 'Haute', 'Avant isolation'],
            ['Traitement anti-rouille et nettoyage', 'Carrosserie & isolation', -16, -1, 'Terminé', 100, 'Haute', 'Avant pose isolation'],
            ['Pose vitres latérales', 'Carrosserie & isolation', 8, 22, 'En attente', 0, 'Haute', 'Basculante G et fixe D - Tester l\'étanchéité !'],
            ['Aération haute et basse', 'Carrosserie & isolation', 8, 22, 'En attente', 0, 'Haute', 'Type et emplacement à déterminer'],
            ['Pose isolation sol + plancher', 'Carrosserie & isolation', null, null, 'En attente', 0, 'Haute', 'Biofib'],
            ['Pose isolation parois et plafond', 'Carrosserie & isolation', null, null, 'En attente', 0, 'Haute', 'Armaflex AF 19mm et 10mm'],
            ['Tirer les gaines électriques', 'Électricité', null, null, 'Non commencé', 0, 'Haute', 'Laisser des accès'],
            ['Installer les panneaux solaires', 'Électricité', null, null, 'Non commencé', 0, 'Moyenne', 'Dépend de la météo'],
            ['Câbler le tableau électrique', 'Électricité', null, null, 'Non commencé', 0, 'Haute', 'Après les panneaux'],
            ['Pose embase pivotante banquette', 'Aménagement intérieur', null, null, 'En attente', 0, 'Moyenne', 'Et dossier rabattable ?'],
            ['Construire le meuble cuisine', 'Aménagement intérieur', null, null, 'Non commencé', 0, 'Moyenne', 'Contreplaqué bouleau'],
            ['Installer le lit peigne', 'Aménagement intérieur', null, null, 'Non commencé', 0, 'Haute', 'Mesurer deux fois'],
            ['Poser le revêtement de sol', 'Aménagement intérieur', null, null, 'Non commencé', 0, 'Moyenne', 'Après les meubles'],
            ['Installer le point d\'eau', 'Aménagement intérieur', null, null, 'Non commencé', 0, 'Moyenne', 'Attente livraison pompe'],
            ['Habillage murs et plafond', 'Finitions', null, null, 'Non commencé', 0, 'Basse', 'Après l\'électricité'],
            ['Joints et finitions', 'Finitions', null, null, 'Non commencé', 0, 'Basse', 'Étanchéité générale'],
            ['Test étanchéité et premier voyage', 'Contrôles finaux', null, null, 'Non commencé', 0, 'Urgente', 'Avant le grand départ'],
        ];

        // --- Tâches : vue liste (liées à un poste/catégorie) ---
        $todo = [
            ['Confirmer le plan définitif du van', 'Planification', 'Haute', -14, 'Terminé', 100, 'Ready for matériaux'],
            ['Tester l\'étanchéité', 'Isolation', 'Haute', null, 'Non commencé', 0, ''],
            ['Commander joints de porte', 'Isolation', 'Basse', null, 'Non commencé', 0, ''],
            ['Commander les vitres', 'Vitrage', 'Haute', null, 'Non commencé', 0, ''],
            ['Commander embase pivotante', 'Mobilier', 'Moyenne', null, 'Non commencé', 0, ''],
            ['Commander les rouleaux d\'isolation', 'Isolation', 'Haute', -12, 'Terminé', 100, 'Fournisseur confirmé'],
            ['Choisir le motif du sol', 'Sol', 'Basse', -9, 'Terminé', 100, 'Vinyle sélectionné'],
            ['Rassembler les factures dans un dossier', 'Documentation', 'Urgente', -4, 'En cours', 55, 'Pour le suivi budget'],
            ['Étiqueter les zones électriques', 'Électricité', 'Haute', 6, 'En cours', 55, 'Utiliser des étiquettes'],
            ['Acheter le mastic pour le ventilateur de toit', 'Ventilation', 'Moyenne', 9, 'Non commencé', 0, 'Butyle + adhésif'],
            ['Vérifier les points de fixation solaire', 'Panneaux solaires', 'Moyenne', 11, 'En attente', 25, 'Dépend de la météo'],
            ['Photographier l\'avancement du chantier', 'Documentation', 'Basse', 12, 'En cours', 55, 'Un dossier par étape'],
            ['Faire le gabarit de découpe fenêtre', 'Vitrage', 'Haute', 13, 'Non commencé', 0, 'Mesurer deux fois'],
            ['Pré-découper les panneaux du lit', 'Mobilier', 'Moyenne', 25, 'Non commencé', 0, 'Contreplaqué léger'],
            ['Lister les pièces de plomberie', 'Plomberie', 'Moyenne', 27, 'Non commencé', 0, 'Vérifier diamètre tuyaux'],
            ['Confirmer les dimensions du frigo', 'Électroménager', 'Moyenne', 32, 'Bloqué', 5, 'En attente de livraison'],
            ['Créer la liste des dernières finitions', 'Finitions', 'Basse', 47, 'Non commencé', 0, 'Après le gros œuvre'],
            ['Planifier le premier week-end test', 'Tests', 'Haute', 55, 'Non commencé', 0, 'Vérifier avant le grand départ'],
        ];

        $stmt = $pdo->prepare('INSERT INTO tasks
            (vehicule_id, numero, titre, phase_id, categorie_id, priorite, statut, pct_termine, date_debut, echeance, ordre, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

        $num = 1;
        $taskId = [];
        foreach ($planning as $i => $t) {
            [$titre, $phaseNom, $debut, $fin, $statut, $pct, $priorite, $notes] = $t;
            $stmt->execute([
                $vehiculeId,
                sprintf('T-%03d', $num++),
                $titre,
                $phaseId[$phaseNom],
                null,
                $priorite,
                $statut,
                $pct,
                demo_date($debut),
                demo_date($fin),
                $i + 1,
                $notes,
            ]);
            $taskId[$titre] = (int)$pdo->lastInsertId();
        }
        foreach ($todo as $i => $t) {
            [$titre, $catNom, $priorite, $echeance, $statut, $pct, $notes] = $t;
            $stmt->execute([
                $vehiculeId,
                sprintf('T-%03d', $num++),
                $titre,
                null,
                $categorieId[$catNom] ?? null,
                $priorite,
                $statut,
                $pct,
                null,
                demo_date($echeance),
                $i + 1,
                $notes,
            ]);
            $taskId[$titre] = (int)$pdo->lastInsertId();
        }

        // --- Pièces & coûts ---
        $pieces = [
            ['Isolation', 'Rouleaux laine de bois', 6.0, 45.0, 47.0, 'Isodev', 'Livré', 1, 'Murs et plafond', 4.5, 'C2,C3', 0, null],
            ['Électricité', 'Coffret + disjoncteurs', 1.0, 140.0, 145.0, 'Solar Store', 'Livré', 1, 'Distribution principale', 6.0, 'G1', 0, null],
            ['Panneaux solaires', 'Kit panneau 200W', 2.0, 210.0, 205.0, 'SolarPro', 'Commandé', 1, 'Montage toit', 12.0, 'C1', 0, null],
            ['Ventilation', 'Ventilateur de toit', 1.0, 250.0, null, 'VentCo', 'À prévoir', 0, 'Découpe à prévoir', 3.5, 'C4', 0, null],
            ['Mobilier', 'Panneaux contreplaqué bouleau', 8.0, 38.0, 40.0, 'Menuiserie Store', 'En cours', 1, 'Meuble + plateforme lit', 9.0, 'D3,D4', 0, null],
            ['Plomberie', 'Kit pompe + réservoir eau', 1.0, 175.0, 180.0, 'VanWater', 'Commandé', 0, 'Circuit eau fraîche', 18.0, 'G2', 0, null],
            ['Sol', 'Revêtement vinyle', 1.0, 220.0, 200.0, 'FloorDirect', 'Livré', 1, 'Résistant aux rayures', 15.0, 'C1,C2,C3,C4', 0, null],
            ['Vitrage', 'Fenêtre latérale', 2.0, 300.0, 310.0, 'WindowPro', 'En cours', 0, 'Vérifier les cotes', 8.0, 'D2', 0, null],
            ['Sécurité', 'Extincteur + détecteur gaz', 1.0, 80.0, 78.0, 'SafeRoad', 'Livré', 1, 'Kit sécurité', 2.5, 'G1', 0, null],
            ['Outillage', 'Kit sertissage rivnuts', 1.0, 75.0, 72.0, 'FixIt', 'Livré', 1, 'Réutilisable', 3.0, 'D1', 0, null],
            ['Fixations', 'Assortiment vis inox', 1.0, 60.0, 63.0, 'FixIt', 'Livré', 1, 'Pour panneaux', 1.5, 'D1', 0, null],
            ['Finitions', 'Kit habillage et joints', 1.0, 130.0, null, 'InteriorPro', 'À prévoir', 0, 'Phase finale', 5.0, 'C3', 0, null],
            ['Électroménager', 'Réfrigérateur portable', 1.0, 550.0, null, 'CoolVan', 'Commandé', 0, 'Basse consommation', 25.0, 'G4', 0, 45.0],
            ['Extérieur', 'Galerie de toit', 1.0, 160.0, null, 'RackWorks', 'À prévoir', 0, 'Support solaire', 14.0, 'C1', 0, null],
            ['Documentation', 'Pochette dossier technique', 1.0, 40.0, 38.0, 'OfficeSupply', 'Livré', 1, 'Factures + photos', 0.5, 'D1', 0, null],
            ['Tests', 'Multimètre de test', 1.0, 25.0, null, 'ElecTools', 'À prévoir', 0, 'Reçu endommagé, renvoyé pour remboursement', 0.3, null, 0, null],
            ['Confort', 'Coussins et housses banquette', 1.0, 95.0, 89.0, 'CoziVan', 'Livré', 1, 'Tissu déperlant, mousse HR', 4.0, 'C3', 0, null],
            ['Consommable', 'Visserie et consommables d\'atelier', 1.0, 35.0, 32.0, 'FixIt', 'Livré', 1, 'Vis, colle, silicone... réapprovisionné au fil du chantier', 2.0, null, 1, null],
            ['Electronique', 'Multiprise 12V + chargeurs USB', 1.0, 45.0, null, 'Solar Store', 'Commandé', 0, 'Pour le poste de charge', 0.6, 'C2', 0, 36.0],
            ['Entretien', 'Nécessaire d\'entretien courant', 1.0, 25.0, null, 'AutoPieces', 'À prévoir', 0, 'Filtres, liquides, chiffons', null, null, 0, null],
            ['Mécanique', 'Kit de réparation courroie', 1.0, 55.0, null, 'AutoPieces', 'À prévoir', 0, 'Pour un dépannage sur la route', null, null, 0, null],
        ];
        $stmt = $pdo->prepare('INSERT INTO pieces
            (vehicule_id, categorie_id, nom, quantite, cout_unit_prevu, cout_unit_reel, fournisseur, statut, paye, notes, poids_unitaire_kg, zones_masse, poids_exclu, conso_w)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $pieceIdByCategorie = [];
        foreach ($pieces as $p) {
            [$catNom, $nom, $qte, $prevu, $reel, $fourn, $statut, $paye, $notes, $poids, $zones, $poidsExclu, $consoW] = $p;
            $stmt->execute([$vehiculeId, $categorieId[$catNom], $nom, $qte, $prevu, $reel, $fourn, $statut, $paye, $notes, $poids, $zones, $poidsExclu, $consoW]);
            $pieceIdByCategorie[$catNom] = (int)$pdo->lastInsertId();
        }

        // --- Menuiserie : panneaux (le contreplaqué est lié à sa ligne de Pièces) et découpes ---
        $pdo->prepare('INSERT INTO panneaux_stock
            (vehicule_id, piece_id, materiau, epaisseur_mm, longueur_mm, largeur_mm, ordre) VALUES (?, ?, ?, ?, ?, ?, 0)')
            ->execute([$vehiculeId, $pieceIdByCategorie['Mobilier'], 'Contreplaqué bouleau', 18, 2500, 1250]);
        $decoupes = [
            ['Meuble cuisine', 'Côté', 720, 560, 2], ['Meuble cuisine', 'Dessus', 1200, 560, 1],
            ['Meuble cuisine', 'Étagère', 1160, 520, 2], ['Meuble cuisine', 'Façade', 700, 590, 2],
            ['Lit', 'Plateau', 1900, 700, 2], ['Lit', 'Traverse', 1900, 300, 2], ['Lit', 'Pied', 400, 380, 4],
        ];
        $stmt = $pdo->prepare('INSERT INTO decoupes
            (vehicule_id, meuble, nom, longueur_mm, largeur_mm, quantite, materiau, epaisseur_mm, ordre) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($decoupes as $i => [$meuble, $nom, $longueur, $largeur, $quantite]) {
            $stmt->execute([$vehiculeId, $meuble, $nom, $longueur, $largeur, $quantite, 'Contreplaqué bouleau', 18, $i]);
        }

        // --- Suivi des livraisons ---
        $livraisons = [
            ['Rouleaux isolation', 'Isolation', 'Isodev', -23, -16, -16, 'Livré', 'Arrivé complet'],
            ['Coffret + disjoncteurs', 'Électricité', 'Solar Store', -22, -14, -15, 'Livré', 'Arrivée anticipée'],
            ['Kit panneau solaire 200W', 'Panneaux solaires', 'SolarPro', -19, -4, null, 'En retard', 'Suivi SP-2026 — déjà en retard'],
            ['Ventilateur de toit', 'Ventilation', 'VentCo', -18, -12, null, 'En retard', 'Relancer le fournisseur'],
            ['Panneaux contreplaqué bouleau', 'Mobilier', 'Menuiserie Store', -17, -13, -13, 'Livré', 'Retrait en magasin'],
            ['Kit pompe + réservoir eau', 'Plomberie', 'VanWater', -16, 1, null, 'En attente', 'Attente d\'expédition'],
            ['Revêtement vinyle', 'Sol', 'FloorDirect', -15, -8, -8, 'Livré', 'Aucun dommage'],
            ['Fenêtre latérale', 'Vitrage', 'WindowPro', -14, 4, null, 'Commandé', 'Fabrication en cours'],
            ['Extincteur + détecteur gaz', 'Sécurité', 'SafeRoad', -13, -9, -9, 'Livré', 'Prêt pour installation'],
            ['Kit sertissage rivnuts', 'Outillage', 'FixIt', -12, -8, -7, 'Livré', 'Retard mineur à la réception'],
            ['Assortiment vis inox', 'Fixations', 'FixIt', -4, 5, null, 'En transit', 'Avec les outils'],
            ['Réfrigérateur portable', 'Électroménager', 'CoolVan', -3, 12, null, 'Commandé', 'Vérifier les dimensions'],
            ['Galerie de toit', 'Extérieur', 'RackWorks', -2, 9, null, 'En attente', 'Nécessaire pour le solaire'],
            ['Dossier d\'inspection', 'Documentation', 'OfficeSupply', -11, -9, -9, 'Livré', 'Papiers rangés'],
            ['Multimètre de test', 'Tests', 'ElecTools', -25, -19, -19, 'Remboursé', 'Endommagé à la réception, retourné puis remboursé'],
            ['Rondelles inox M5 (retour)', null, 'FixIt', -9, -4, -4, 'Remb. en cours', 'Mauvaise référence reçue, retour en cours de traitement'],
        ];
        $stmt = $pdo->prepare('INSERT INTO livraisons
            (vehicule_id, article, fournisseur, date_commande, date_livraison_prevue, date_livraison_reelle, statut, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $lienStmt = $pdo->prepare('INSERT INTO livraison_pieces (livraison_id, piece_id) VALUES (?, ?)');
        foreach ($livraisons as $l) {
            [$article, $catNom, $fourn, $cmd, $prevue, $reelle, $statut, $notes] = $l;
            $stmt->execute([
                $vehiculeId,
                $article,
                $fourn,
                demo_date($cmd),
                demo_date($prevue),
                demo_date($reelle),
                $statut,
                $notes,
            ]);
            $pieceId = $pieceIdByCategorie[$catNom] ?? null;
            if ($pieceId !== null) {
                $lienStmt->execute([(int)$pdo->lastInsertId(), $pieceId]);
            }
        }

        // --- Galerie photos ---
        // Classement par phase : soit renseignée directement sur la photo, soit reprise de la
        // tâche liée (ex. la photo anti-rouille n'a pas de phase propre, seulement une tâche).
        $photos = [
            ['demo-plan.webp', $phaseId['Planification'], null, "Plan d'aménagement — v1", -22, 1],
            ['demo-anti-rouille.webp', null, $taskId['Traitement anti-rouille et nettoyage'], 'Traitement anti-rouille avant isolation', -11],
            ['demo-isolation-mur.webp', $phaseId['Carrosserie & isolation'], null, 'Isolation des parois — laine de bois', -6],
            ['demo-electricite.webp', $phaseId['Électricité'], null, 'Préparation du tableau électrique (avant pose)', -1],
            ['demo-chantier.webp', null, null, 'Vue générale du chantier', -19],
            ['demo-atelier.webp', $phaseId['Planification'], null, "Visite d'un atelier d'aménagement pour s'inspirer", -24],
            ['demo-sprinter-diy.webp', $phaseId['Planification'], null, 'Un aménagement maison qui nous a donné des idées', -21, 1],
            ['demo-amenagement-t6.webp', $phaseId['Aménagement intérieur'], null, 'Inspiration : agencement compact type Transporter', -9],
            ['demo-finitions-bois.webp', $phaseId['Finitions'], null, 'Inspiration : finitions bois clair', -4, 1],
            ['demo-couchage.webp', $phaseId['Aménagement intérieur'], null, 'Le coin couchage idéal, version rêvée', -3],
            ['demo-sprinter-4x4.webp', null, null, 'Cap sur le premier départ !', -2, 1],
            ['demo-etape-route.webp', null, null, 'Première étape imaginée', -1],
        ];
        $stmt = $pdo->prepare('INSERT INTO galerie_photos (vehicule_id, phase_id, task_id, chemin, legende, favori, date_prise) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($photos as $photo) {
            [$fichier, $pId, $tId, $legende, $datePriseOffset] = $photo;
            $favori = $photo[5] ?? 0;
            demo_asset_copy('galerie', $fichier);
            $stmt->execute([$vehiculeId, $pId, $tId, '/uploads/galerie/' . $fichier, $legende, $favori, demo_date($datePriseOffset)]);
        }

        // --- Signets ---
        // Pages volontairement imaginaires (domaines en .example, réservé par la RFC 2606 : jamais
        // résolu, donc aucun risque de pointer vers un vrai site ni de dépendre d'un accès réseau)
        // et illustrations dessinées pour l'occasion (demo-assets/signets/demo-signet-*.webp), sous
        // un nom stable plutôt que le nom aléatoire habituel de signet_download_image().
        $signets = [
            ['Isolation', 'Isoler un van avec de la laine de bois : épaisseurs, pose et pare-vapeur',
                'https://isolation-nomade.example/guides/laine-de-bois-panneaux', 'isolation-nomade.example',
                'Le guide pas à pas pour isoler parois et plafond d\'un fourgon : choix des panneaux, découpe, collage et traitement des ponts thermiques.',
                'demo-signet-isolation.webp'],
            ['Électricité', 'Dimensionner son installation 12 V : câbles, fusibles et batterie',
                'https://courant-continu.example/dimensionner-installation-12v', 'courant-continu.example',
                'Section de câble selon l\'intensité et la longueur, calibre des fusibles, capacité de batterie : toutes les formules avec des exemples chiffrés.',
                'demo-signet-electricite.webp'],
            ['Mobilier', 'Plans d\'un lit transversal avec grand coffre de rangement',
                'https://atelier-du-fourgon.example/plans/lit-transversal-coffre', 'atelier-du-fourgon.example',
                'Plans cotés, liste de découpe du contreplaqué et astuces de montage pour un couchage fixe de 140 cm avec soute accessible par le dessus.',
                'demo-signet-mobilier.webp'],
            ['Panneaux solaires', 'Combien de panneaux solaires pour un van ? Le calculateur',
                'https://soleil-en-route.example/calculateur-panneaux', 'soleil-en-route.example',
                'Estimez la puissance crête nécessaire selon votre consommation, votre région et la saison, et comparez panneaux rigides et souples.',
                'demo-signet-solaire.webp'],
            ['Ventilation', 'Poser un aérateur de toit sans fuite : tutoriel en 8 étapes',
                'https://air-de-voyage.example/tutoriels/aerateur-de-toit', 'air-de-voyage.example',
                'Découpe de la tôle, traitement anti-rouille des bords, mastic d\'étanchéité et câblage du ventilateur, avec la liste du matériel.',
                'demo-signet-ventilation.webp'],
            ['Documentation', 'Homologation VASP : les étapes et les pièces à fournir',
                'https://reglement-fourgon.example/homologation/vasp-etapes', 'reglement-fourgon.example',
                'Du dossier technique à la réception en DREAL : ce qu\'il faut préparer avant de faire reconnaître un fourgon aménagé en camping-car.',
                'demo-signet-documentation.webp'],
        ];
        // Statut, prix repéré et épinglage de chaque signet (même ordre que $signets ci-dessus), pour que la
        // démo montre le suivi d'achat (badges, budget retenu, section Épinglés) et pas seulement des liens.
        $suivis = [
            ['retenu', 189.00, 0],
            ['commande', 64.90, 0],
            ['a_voir', null, 0],
            ['retenu', 329.00, 1],
            ['a_voir', 49.00, 0],
            ['a_voir', null, 0],
        ];
        $stmt = $pdo->prepare('INSERT INTO signets (vehicule_id, categorie_id, titre, url, site_nom, description, image, statut, prix, epingle)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($signets as $i => [$catNom, $titre, $url, $siteNom, $description, $image]) {
            demo_asset_copy('signets', $image);
            [$statut, $prix, $epingle] = $suivis[$i];
            $stmt->execute([$vehiculeId, $categorieId[$catNom] ?? null, $titre, $url, $siteNom, $description, '/uploads/signets/' . $image, $statut, $prix, $epingle]);
        }

        // --- Suivi du kilométrage ---
        // Le point de départ de la courbe au jour de l'achat (-370) vient du kilometrage_achat
        // déjà renseigné sur le véhicule (voir kilometrage_avec_achat()), pas d'un relevé manuel
        // ici. Les relevés à -700/-550/-420 sont antérieurs à la date d'achat : historique du
        // précédent propriétaire (véhicule mis en circulation à -820) repris depuis le carnet
        // d'entretien, volontairement exclus de la projection annuelle (voir
        // kilometrage_projection() dans VehiculeController.php, appelée depuis dashboard_index()
        // sur les seuls relevés postérieurs ou égaux à date_achat) mais affichés sur la courbe du
        // tableau de bord (voir Charts::mileageLine()).
        $kilometrages = [
            [-700, 12000],
            [-550, 22000],
            [-420, 31000],
            [-340, 36200],
            [-300, 37100],
            [-250, 38300],
            [-200, 39400],
            [-150, 40300],
            [-100, 41100],
            [-50, 41800],
            [-10, 42300],
        ];
        $stmt = $pdo->prepare('INSERT INTO kilometrages (vehicule_id, date_releve, kilometrage) VALUES (?, ?, ?)');
        foreach ($kilometrages as [$offset, $km]) {
            $stmt->execute([$vehiculeId, demo_date($offset), $km]);
        }

        // --- Prévision ROI ---
        $pdo->prepare('INSERT INTO roi_hypotheses (vehicule_id, valeur_revente_estimee, mois_possession, notes) VALUES (?, ?, ?, ?)')
            ->execute([
                $vehiculeId,
                16500.0,
                24,
                'Valeur de revente de base saisie manuellement (estimation à ajuster selon le marché de l\'occasion au moment de la revente). Non vérifié — à confirmer avant toute décision.',
            ]);

        $scenarios = [
            ['Base', 1.0, 1.0],
            ['Revente optimiste (+10%)', 1.1, 1.0],
            ['Coûts maîtrisés (-5%)', 1.0, 0.95],
            ['Coûts serrés (-15%)', 1.0, 0.85],
            ['Finition premium (+coût/+valeur)', 1.15, 1.1],
            ['Budget économe (-10% coût)', 1.0, 0.9],
            ['Revente rapide (-5%)', 0.95, 1.0],
            ['Conservateur (-10% valeur)', 0.9, 1.05],
        ];
        $stmt = $pdo->prepare('INSERT INTO roi_scenarios (vehicule_id, nom, mult_valeur_revente, mult_cout_total, ordre) VALUES (?, ?, ?, ?, ?)');
        foreach ($scenarios as $i => $s) {
            [$nom, $mv, $mc] = $s;
            $stmt->execute([$vehiculeId, $nom, $mv, $mc, $i + 1]);
        }

        $pdo->commit();

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['vehicule_id'] = $vehiculeId;
        }

        return [
            'phases' => count($phases),
            'tasks' => count($planning) + count($todo),
            'pieces' => count($pieces),
            'livraisons' => count($livraisons),
            'photos' => count($photos),
            'signets' => count($signets),
            'kilometrages' => count($kilometrages),
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
