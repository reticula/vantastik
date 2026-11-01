<?php

/**
 * Véhicule + chantier d'exemple, pour découvrir l'application. Le tout vit
 * sous un unique véhicule marqué `est_exemple = 1`, indépendant des autres
 * véhicules de l'utilisateur : le charger ou le supprimer ne touche jamais
 * aux véhicules réels.
 *
 * Les textes descriptifs (noms, notes, légendes…) passent par __() : le van d'exemple chargé dans une
 * autre langue crée des données dans cette langue. Les statuts, priorités, carburants et catégories sont
 * écrits ci-dessous sous leur forme française canonique, puis convertis à l'insertion vers l'orthographe
 * déjà présente en base (Vocab::stored) : une base anglaise reçoit des données 100 % anglaises, et le
 * code reconnaît chaque valeur par sa clé (voir Vocab), jamais par son libellé.
 */

require_once __DIR__ . '/I18n.php';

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
    if (demo_simulation()) {
        return;
    }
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

    // Langue du vocabulaire : celle de l'application au moment du semis (l'installation écrit APP_LANG avant).
    $listes = Vocab::listeRows(I18n::lang());
    $stmt = $pdo->prepare('INSERT INTO listes_valeurs (type, valeur, couleur, ordre) VALUES (?, ?, ?, ?)');
    foreach ($listes as $l) {
        $stmt->execute($l);
    }
    Vocab::resetCache();
}

/**
 * Postes / catégories budgétaires par défaut, communs à tous les véhicules.
 * Idempotent : n'insère que les noms qui n'existent pas encore, pour ne
 * jamais dupliquer une catégorie déjà personnalisée par l'utilisateur.
 */
function ensure_categories_seeded(PDO $pdo): void
{
    // Ordre alphabétique (dans la langue du vocabulaire) : "ordre" (donc l'affichage) part trié par défaut,
    // jusqu'à ce que l'utilisateur réordonne par glisser-déposer (categorie_reorder), qui prévaut alors.
    // Une catégorie déjà présente sous une autre orthographe (« Electrical » pour « Électricité ») est reconnue
    // par sa clé et n'est pas recréée.
    $existantes = [];
    foreach ($pdo->query('SELECT nom FROM categories')->fetchAll(PDO::FETCH_COLUMN) as $nom) {
        $existantes[(string)Vocab::key((string)$nom)] = true;
    }
    $stmt = $pdo->prepare('INSERT IGNORE INTO categories (nom, ordre, couleur) VALUES (?, ?, ?)');
    $i = 0;
    foreach (Vocab::categories(Vocab::dataLang($pdo)) as $cle => $nom) {
        $i++;
        if (isset($existantes[$cle])) {
            continue;
        }
        $stmt->execute([$nom, $i, Vocab::categoryColor($nom)]);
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

/** Date de chargement du van d'exemple (création de son véhicule), ou null s'il n'est pas chargé. */
function demo_vehicule_cree_le(PDO $pdo): ?string
{
    $row = $pdo->query('SELECT created_at FROM vehicules WHERE est_exemple = 1 LIMIT 1')->fetch();
    return $row ? (string)$row['created_at'] : null;
}

/** Vrai pendant un chargement « à blanc » (voir demo_volumes_prevus()) : aucune image n'est copiée. */
function demo_simulation(?bool $actif = null): bool
{
    static $enCours = false;
    if ($actif !== null) {
        $enCours = $actif;
    }
    return $enCours;
}

/**
 * Volumes que créerait le chargement du van d'exemple (phases, tâches, pièces…), pour l'aperçu de
 * l'onglet « Données d'exemple » quand il n'est pas encore chargé. Le chargement est joué à blanc
 * (transaction annulée), puis le résultat est gardé en cache jusqu'à la prochaine mise à jour du code.
 *
 * @return array<string,int>|null null si le calcul est impossible (l'aperçu affiche alors des tirets)
 */
function demo_volumes_prevus(PDO $pdo): ?array
{
    if (demo_vehicule_exists($pdo)) {
        return null;
    }
    $cache = sys_get_temp_dir() . '/vantastik-demo-volumes-' . md5(filemtime(__FILE__) . '|' . I18n::lang()) . '.json';
    $enCache = is_file($cache) ? json_decode((string)file_get_contents($cache), true) : null;
    if (is_array($enCache)) {
        return $enCache;
    }
    try {
        demo_simulation(true);
        $volumes = load_demo_data($pdo, true);
    } catch (Throwable $e) {
        return null;
    } finally {
        demo_simulation(false);
    }
    @file_put_contents($cache, json_encode($volumes));
    return $volumes;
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
 * Avec $simulation, le chargement est annulé à la fin (rien n'est conservé) : il sert à compter les lignes.
 *
 * @return array<string,int> compte des lignes insérées, par type
 * @throws RuntimeException si un véhicule d'exemple est déjà présent
 */
function load_demo_data(PDO $pdo, bool $simulation = false): array
{
    if (demo_vehicule_exists($pdo)) {
        throw new RuntimeException(
            __("Un véhicule d'exemple existe déjà. Supprimez-le d'abord si vous voulez le recharger.")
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
                __('Bertha (exemple)'),
                'Volkswagen',
                'Transporter T6 (2015-2019)',
                '2.0 TDI 150',
                Vocab::term('fuel_diesel', Vocab::dataLang($pdo)),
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
                __('Véhicule de démonstration.'),
                0,
            ]);
        $vehiculeId = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE vehicules SET homologation_active = 1 WHERE id = ?')->execute([$vehiculeId]);

        // --- Catégories / postes budgétaires (partagées entre tous les véhicules) ---
        ensure_categories_seeded($pdo);
        // Index par nom français canonique (clé des tableaux ci-dessous), quelle que soit la langue stockée.
        $categorieId = [];
        foreach ($pdo->query('SELECT id, nom FROM categories')->fetchAll() as $row) {
            $cle = Vocab::key($row['nom']);
            $categorieId[$cle !== null ? Vocab::term($cle, 'fr') : $row['nom']] = (int)$row['id'];
        }

        // Statut / priorité canoniques (français) → valeur stockée dans les listes de la base.
        $stocke = fn(string $liste, string $canonique): string => Vocab::stored($pdo, $liste, Vocab::key($canonique) ?? $canonique);

        // --- Phases ---
        $phases = [
            // Noms de phases : clés canoniques (références ci-dessous), traduites à l'insertion (voir src/i18n-declare/demo.php).
            ['Planification', 'Terminé', -14, -12, __('Tout est validé')],
            ['Carrosserie & isolation', 'En cours', -11, 4, __('Isolation et vitrages')],
            ['Électricité', 'Planifié', 5, 18, __('Tirage des lignes principales')],
            ['Aménagement intérieur', 'Planifié', 19, 40, __('Meubles et lit peigne')],
            ['Finitions', 'Planifié', 41, 51, __('Murs, sol, plafond')],
            ['Contrôles finaux', 'Non commencé', 52, 54, __('Test avant premier voyage')],
        ];
        $stmt = $pdo->prepare('INSERT INTO phases (vehicule_id, nom, ordre, statut, date_debut, date_fin, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $phaseId = [];
        foreach ($phases as $i => $p) {
            [$nom, $statut, $debut, $fin, $notes] = $p;
            $stmt->execute([$vehiculeId, __($nom), $i + 1, $stocke('statut_tache', $statut), demo_date($debut), demo_date($fin), $notes]);
            $phaseId[$nom] = (int)$pdo->lastInsertId();
        }

        // --- Tâches : vue planning (liées à une phase) ---
        $planning = [
            [__('Plan d\'aménagement'), 'Planification', 0, 8, 'En attente', 0, 'Haute', __('Mesures verrouillées')],
            [__('Plan électrique'), 'Planification', 0, 8, 'En attente', 0, 'Haute', __('Voir avec l\'électricien')],
            [__('Vérifier l\'état du véhicule (rouille, étanchéité)'), 'Planification', -23, -16, 'Terminé', 100, 'Haute', __('Avant isolation')],
            [__('Traitement anti-rouille et nettoyage'), 'Carrosserie & isolation', -16, -1, 'Terminé', 100, 'Haute', __('Avant pose isolation')],
            [__('Pose vitres latérales'), 'Carrosserie & isolation', 8, 22, 'En attente', 0, 'Haute', __('Basculante G et fixe D - Tester l\'étanchéité !')],
            [__('Aération haute et basse'), 'Carrosserie & isolation', 8, 22, 'En attente', 0, 'Haute', __('Type et emplacement à déterminer')],
            [__('Pose isolation sol + plancher'), 'Carrosserie & isolation', null, null, 'En attente', 0, 'Haute', 'Biofib'],
            [__('Pose isolation parois et plafond'), 'Carrosserie & isolation', null, null, 'En attente', 0, 'Haute', __('Armaflex AF 19mm et 10mm')],
            [__('Tirer les gaines électriques'), 'Électricité', null, null, 'Non commencé', 0, 'Haute', __('Laisser des accès')],
            [__('Installer les panneaux solaires'), 'Électricité', null, null, 'Non commencé', 0, 'Moyenne', __('Dépend de la météo')],
            [__('Câbler le tableau électrique'), 'Électricité', null, null, 'Non commencé', 0, 'Haute', __('Après les panneaux')],
            [__('Pose embase pivotante banquette'), 'Aménagement intérieur', null, null, 'En attente', 0, 'Moyenne', __('Et dossier rabattable ?')],
            [__('Construire le meuble cuisine'), 'Aménagement intérieur', null, null, 'Non commencé', 0, 'Moyenne', __('Contreplaqué bouleau')],
            [__('Installer le lit peigne'), 'Aménagement intérieur', null, null, 'Non commencé', 0, 'Haute', __('Mesurer deux fois')],
            [__('Poser le revêtement de sol'), 'Aménagement intérieur', null, null, 'Non commencé', 0, 'Moyenne', __('Après les meubles')],
            [__('Installer le point d\'eau'), 'Aménagement intérieur', null, null, 'Non commencé', 0, 'Moyenne', __('Attente livraison pompe')],
            [__('Habillage murs et plafond'), 'Finitions', null, null, 'Non commencé', 0, 'Basse', __('Après l\'électricité')],
            [__('Joints et finitions'), 'Finitions', null, null, 'Non commencé', 0, 'Basse', __('Étanchéité générale')],
            [__('Test étanchéité et premier voyage'), 'Contrôles finaux', null, null, 'Non commencé', 0, 'Urgente', __('Avant le grand départ')],
        ];

        // --- Tâches : vue liste (liées à un poste/catégorie) ---
        $todo = [
            [__('Confirmer le plan définitif du van'), 'Planification', 'Haute', -14, 'Terminé', 100, __('Ready for matériaux')],
            [__('Tester l\'étanchéité'), 'Isolation', 'Haute', null, 'Non commencé', 0, ''],
            [__('Commander joints de porte'), 'Isolation', 'Basse', null, 'Non commencé', 0, ''],
            [__('Commander les vitres'), 'Vitrage', 'Haute', null, 'Non commencé', 0, ''],
            [__('Commander embase pivotante'), 'Mobilier', 'Moyenne', null, 'Non commencé', 0, ''],
            [__('Commander les rouleaux d\'isolation'), 'Isolation', 'Haute', -12, 'Terminé', 100, __('Fournisseur confirmé')],
            [__('Choisir le motif du sol'), 'Sol', 'Basse', -9, 'Terminé', 100, __('Vinyle sélectionné')],
            [__('Rassembler les factures dans un dossier'), 'Documentation', 'Urgente', -4, 'En cours', 55, __('Pour le suivi budget')],
            [__('Étiqueter les zones électriques'), 'Électricité', 'Haute', 6, 'En cours', 55, __('Utiliser des étiquettes')],
            [__('Acheter le mastic pour le ventilateur de toit'), 'Ventilation', 'Moyenne', 9, 'Non commencé', 0, __('Butyle + adhésif')],
            [__('Vérifier les points de fixation solaire'), 'Panneaux solaires', 'Moyenne', 11, 'En attente', 25, __('Dépend de la météo')],
            [__('Photographier l\'avancement du chantier'), 'Documentation', 'Basse', 12, 'En cours', 55, __('Un dossier par étape')],
            [__('Faire le gabarit de découpe fenêtre'), 'Vitrage', 'Haute', 13, 'Non commencé', 0, __('Mesurer deux fois')],
            [__('Pré-découper les panneaux du lit'), 'Mobilier', 'Moyenne', 25, 'Non commencé', 0, __('Contreplaqué léger')],
            [__('Lister les pièces de plomberie'), 'Plomberie', 'Moyenne', 27, 'Non commencé', 0, __('Vérifier diamètre tuyaux')],
            [__('Confirmer les dimensions du frigo'), 'Électroménager', 'Moyenne', 32, 'Bloqué', 5, __('En attente de livraison')],
            [__('Créer la liste des dernières finitions'), 'Finitions', 'Basse', 47, 'Non commencé', 0, __('Après le gros œuvre')],
            [__('Planifier le premier week-end test'), 'Tests', 'Haute', 55, 'Non commencé', 0, __('Vérifier avant le grand départ')],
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
                $stocke('priorite', $priorite),
                $stocke('statut_tache', $statut),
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
                $stocke('priorite', $priorite),
                $stocke('statut_tache', $statut),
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
            ['Isolation', __('Rouleaux laine de bois'), 6.0, 45.0, 47.0, 'Isodev', 'Livré', 1, __('Murs et plafond'), 4.5, 'C2,C3', 0, null],
            ['Électricité', __('Coffret + disjoncteurs'), 1.0, 140.0, 145.0, 'Solar Store', 'Livré', 1, __('Distribution principale'), 6.0, 'G1', 0, null],
            ['Panneaux solaires', __('Kit panneau 200W'), 2.0, 210.0, 205.0, 'SolarPro', 'Commandé', 1, __('Montage toit'), 12.0, 'C1', 0, null],
            ['Ventilation', __('Ventilateur de toit'), 1.0, 250.0, null, 'VentCo', 'À prévoir', 0, __('Découpe à prévoir'), 3.5, 'C4', 0, null],
            ['Mobilier', __('Panneaux contreplaqué bouleau'), 8.0, 38.0, 40.0, __('Menuiserie Store'), 'Livré', 1, __('Meuble + plateforme lit'), 9.0, 'D3,D4', 0, null],
            ['Plomberie', __('Kit pompe + réservoir eau'), 1.0, 175.0, 180.0, 'VanWater', 'Commandé', 0, __('Circuit eau fraîche'), 18.0, 'G2', 0, null],
            ['Sol', __('Revêtement vinyle'), 1.0, 220.0, 200.0, 'FloorDirect', 'Livré', 1, __('Résistant aux rayures'), 15.0, 'C1,C2,C3,C4', 0, null],
            ['Vitrage', __('Fenêtre latérale'), 2.0, 300.0, 310.0, 'WindowPro', 'Commandé', 0, __('Vérifier les cotes'), 8.0, 'D2', 0, null],
            ['Sécurité', __('Extincteur + détecteur gaz'), 1.0, 80.0, 78.0, 'SafeRoad', 'Livré', 1, __('Kit sécurité'), 2.5, 'G1', 0, null],
            ['Outillage', __('Kit sertissage rivnuts'), 1.0, 75.0, 72.0, 'FixIt', 'Livré', 1, __('Réutilisable'), 3.0, 'D1', 0, null],
            ['Fixations', __('Assortiment vis inox'), 1.0, 60.0, 63.0, 'FixIt', 'Livré', 1, __('Pour panneaux'), 1.5, 'D1', 0, null],
            ['Finitions', __('Kit habillage et joints'), 1.0, 130.0, null, 'InteriorPro', 'À prévoir', 0, __('Phase finale'), 5.0, 'C3', 0, null],
            ['Électroménager', __('Réfrigérateur portable'), 1.0, 550.0, null, 'CoolVan', 'Commandé', 0, __('Basse consommation'), 25.0, 'G4', 0, 45.0],
            ['Extérieur', __('Galerie de toit'), 1.0, 160.0, null, 'RackWorks', 'À prévoir', 0, __('Support solaire'), 14.0, 'C1', 0, null],
            ['Documentation', __('Pochette dossier technique'), 1.0, 40.0, 38.0, 'OfficeSupply', 'Livré', 1, __('Factures + photos'), 0.5, 'D1', 0, null],
            ['Tests', __('Multimètre de test'), 1.0, 25.0, null, 'ElecTools', 'À prévoir', 0, __('Reçu endommagé, renvoyé pour remboursement'), 0.3, null, 0, null],
            ['Confort', __('Coussins et housses banquette'), 1.0, 95.0, 89.0, 'CoziVan', 'Livré', 1, __('Tissu déperlant, mousse HR'), 4.0, 'C3', 0, null],
            ['Consommable', __('Visserie et consommables d\'atelier'), 1.0, 35.0, 32.0, 'FixIt', 'Livré', 1, __('Vis, colle, silicone... réapprovisionné au fil du chantier'), 2.0, null, 1, null],
            ['Electronique', __('Multiprise 12V + chargeurs USB'), 1.0, 45.0, null, 'Solar Store', 'Commandé', 0, __('Pour le poste de charge'), 0.6, 'C2', 0, 36.0],
            ['Entretien', __('Nécessaire d\'entretien courant'), 1.0, 25.0, null, __('AutoPieces'), 'À prévoir', 0, __('Filtres, liquides, chiffons'), null, null, 0, null],
            ['Mécanique', __('Kit de réparation courroie'), 1.0, 55.0, null, __('AutoPieces'), 'À prévoir', 0, __('Pour un dépannage sur la route'), null, null, 0, null],
        ];
        $stmt = $pdo->prepare('INSERT INTO pieces
            (vehicule_id, categorie_id, nom, quantite, cout_unit_prevu, cout_unit_reel, fournisseur, statut, paye, notes, poids_unitaire_kg, zones_masse, poids_exclu, conso_w)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $pieceIdByCategorie = [];
        foreach ($pieces as $p) {
            [$catNom, $nom, $qte, $prevu, $reel, $fourn, $statut, $paye, $notes, $poids, $zones, $poidsExclu, $consoW] = $p;
            $stmt->execute([$vehiculeId, $categorieId[$catNom], $nom, $qte, $prevu, $reel, $fourn, $stocke('statut_piece', $statut), $paye, $notes, $poids, $zones, $poidsExclu, $consoW]);
            $pieceIdByCategorie[$catNom] = (int)$pdo->lastInsertId();
        }

        // --- Menuiserie : panneaux (le contreplaqué est lié à sa ligne de Pièces) et découpes ---
        $pdo->prepare('INSERT INTO panneaux_stock
            (vehicule_id, piece_id, materiau, epaisseur_mm, longueur_mm, largeur_mm, ordre) VALUES (?, ?, ?, ?, ?, ?, 0)')
            ->execute([$vehiculeId, $pieceIdByCategorie['Mobilier'], __('Contreplaqué bouleau'), 18, 2500, 1250]);
        $decoupes = [
            [__('Meuble cuisine'), __('Côté'), 720, 560, 2], [__('Meuble cuisine'), __('Dessus'), 1200, 560, 1],
            [__('Meuble cuisine'), __('Étagère'), 1160, 520, 2], [__('Meuble cuisine'), __('Façade'), 700, 590, 2],
            [__('Lit'), __('Plateau'), 1900, 700, 2], [__('Lit'), __('Traverse'), 1900, 300, 2], [__('Lit'), __('Pied'), 400, 380, 4],
        ];
        $stmt = $pdo->prepare('INSERT INTO decoupes
            (vehicule_id, meuble, nom, longueur_mm, largeur_mm, quantite, materiau, epaisseur_mm, ordre) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($decoupes as $i => [$meuble, $nom, $longueur, $largeur, $quantite]) {
            $stmt->execute([$vehiculeId, $meuble, $nom, $longueur, $largeur, $quantite, __('Contreplaqué bouleau'), 18, $i]);
        }

        // --- Suivi des livraisons ---
        $livraisons = [
            [__('Rouleaux isolation'), 'Isolation', 'Isodev', -23, -16, -16, 'Livré', __('Arrivé complet')],
            [__('Coffret + disjoncteurs'), 'Électricité', 'Solar Store', -22, -14, -15, 'Livré', __('Arrivée anticipée')],
            [__('Kit panneau solaire 200W'), 'Panneaux solaires', 'SolarPro', -19, -4, null, 'En retard', __('Suivi SP-2026 — déjà en retard')],
            [__('Ventilateur de toit'), 'Ventilation', 'VentCo', -18, -12, null, 'En retard', __('Relancer le fournisseur')],
            [__('Panneaux contreplaqué bouleau'), 'Mobilier', __('Menuiserie Store'), -17, -13, -13, 'Livré', __('Retrait en magasin')],
            [__('Kit pompe + réservoir eau'), 'Plomberie', 'VanWater', -16, 1, null, 'En attente', __('Attente d\'expédition')],
            [__('Revêtement vinyle'), 'Sol', 'FloorDirect', -15, -8, -8, 'Livré', __('Aucun dommage')],
            [__('Fenêtre latérale'), 'Vitrage', 'WindowPro', -14, 4, null, 'Commandé', __('Fabrication en cours')],
            [__('Extincteur + détecteur gaz'), 'Sécurité', 'SafeRoad', -13, -9, -9, 'Livré', __('Prêt pour installation')],
            [__('Kit sertissage rivnuts'), 'Outillage', 'FixIt', -12, -8, -7, 'Livré', __('Retard mineur à la réception')],
            [__('Assortiment vis inox'), 'Fixations', 'FixIt', -4, 5, null, 'En transit', __('Avec les outils')],
            [__('Réfrigérateur portable'), 'Électroménager', 'CoolVan', -3, 12, null, 'Commandé', __('Vérifier les dimensions')],
            [__('Galerie de toit'), 'Extérieur', 'RackWorks', -2, 9, null, 'En attente', __('Nécessaire pour le solaire')],
            [__('Multiprise 12V + chargeurs USB'), 'Electronique', 'Solar Store', -1, 7, null, 'Commandé', __('Pour le poste de charge')],
            [__('Dossier d\'inspection'), 'Documentation', 'OfficeSupply', -11, -9, -9, 'Livré', __('Papiers rangés')],
            [__('Multimètre de test'), 'Tests', 'ElecTools', -25, -19, -19, 'Remboursé', __('Endommagé à la réception, retourné puis remboursé')],
            [__('Rondelles inox M5 (retour)'), null, 'FixIt', -9, -4, -4, 'Remb. en cours', __('Mauvaise référence reçue, retour en cours de traitement')],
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
                $stocke('statut_livraison', $statut),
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
            ['demo-plan.webp', $phaseId['Planification'], null, __("Plan d'aménagement — v1"), -22, 1],
            ['demo-anti-rouille.webp', null, $taskId[__('Traitement anti-rouille et nettoyage')], __('Traitement anti-rouille avant isolation'), -11],
            ['demo-isolation-mur.webp', $phaseId['Carrosserie & isolation'], null, __('Isolation des parois — laine de bois'), -6],
            ['demo-electricite.webp', $phaseId['Électricité'], null, __('Préparation du tableau électrique (avant pose)'), -1],
            ['demo-chantier.webp', null, null, __('Vue générale du chantier'), -19],
            ['demo-atelier.webp', $phaseId['Planification'], null, __("Visite d'un atelier d'aménagement pour s'inspirer"), -24],
            ['demo-sprinter-diy.webp', $phaseId['Planification'], null, __('Un aménagement maison qui nous a donné des idées'), -21, 1],
            ['demo-amenagement-t6.webp', $phaseId['Aménagement intérieur'], null, __('Inspiration : agencement compact type Transporter'), -9],
            ['demo-finitions-bois.webp', $phaseId['Finitions'], null, __('Inspiration : finitions bois clair'), -4, 1],
            ['demo-couchage.webp', $phaseId['Aménagement intérieur'], null, __('Le coin couchage idéal, version rêvée'), -3],
            ['demo-sprinter-4x4.webp', null, null, __('Cap sur le premier départ !'), -2, 1],
            ['demo-etape-route.webp', null, null, __('Première étape imaginée'), -1],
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
            ['Isolation', __('Isoler un van avec de la laine de bois : épaisseurs, pose et pare-vapeur'),
                'https://isolation-nomade.example/guides/laine-de-bois-panneaux', 'isolation-nomade.example',
                __('Le guide pas à pas pour isoler parois et plafond d\'un fourgon : choix des panneaux, découpe, collage et traitement des ponts thermiques.'),
                'demo-signet-isolation.webp'],
            ['Électricité', __('Dimensionner son installation 12 V : câbles, fusibles et batterie'),
                'https://courant-continu.example/dimensionner-installation-12v', 'courant-continu.example',
                __('Section de câble selon l\'intensité et la longueur, calibre des fusibles, capacité de batterie : toutes les formules avec des exemples chiffrés.'),
                'demo-signet-electricite.webp'],
            ['Mobilier', __('Plans d\'un lit transversal avec grand coffre de rangement'),
                'https://atelier-du-fourgon.example/plans/lit-transversal-coffre', 'atelier-du-fourgon.example',
                __('Plans cotés, liste de découpe du contreplaqué et astuces de montage pour un couchage fixe de 140 cm avec soute accessible par le dessus.'),
                'demo-signet-mobilier.webp'],
            ['Panneaux solaires', __('Combien de panneaux solaires pour un van ? Le calculateur'),
                'https://soleil-en-route.example/calculateur-panneaux', 'soleil-en-route.example',
                __('Estimez la puissance crête nécessaire selon votre consommation, votre région et la saison, et comparez panneaux rigides et souples.'),
                'demo-signet-solaire.webp'],
            ['Ventilation', __('Poser un aérateur de toit sans fuite : tutoriel en 8 étapes'),
                'https://air-de-voyage.example/tutoriels/aerateur-de-toit', 'air-de-voyage.example',
                __('Découpe de la tôle, traitement anti-rouille des bords, mastic d\'étanchéité et câblage du ventilateur, avec la liste du matériel.'),
                'demo-signet-ventilation.webp'],
            ['Documentation', __('Homologation VASP : les étapes et les pièces à fournir'),
                'https://reglement-fourgon.example/homologation/vasp-etapes', 'reglement-fourgon.example',
                __('Du dossier technique à la réception en DREAL : ce qu\'il faut préparer avant de faire reconnaître un fourgon aménagé en camping-car.'),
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
                __('Valeur de revente de base saisie manuellement (estimation à ajuster selon le marché de l\'occasion au moment de la revente). Non vérifié — à confirmer avant toute décision.'),
            ]);

        $scenarios = [
            [__('Base'), 1.0, 1.0],
            [__('Revente optimiste (+10%)'), 1.1, 1.0],
            [__('Coûts maîtrisés (-5%)'), 1.0, 0.95],
            [__('Coûts serrés (-15%)'), 1.0, 0.85],
            [__('Finition premium (+coût/+valeur)'), 1.15, 1.1],
            [__('Budget économe (-10% coût)'), 1.0, 0.9],
            [__('Revente rapide (-5%)'), 0.95, 1.0],
            [__('Conservateur (-10% valeur)'), 0.9, 1.05],
        ];
        $stmt = $pdo->prepare('INSERT INTO roi_scenarios (vehicule_id, nom, mult_valeur_revente, mult_cout_total, ordre) VALUES (?, ?, ?, ?, ?)');
        foreach ($scenarios as $i => $s) {
            [$nom, $mv, $mc] = $s;
            $stmt->execute([$vehiculeId, $nom, $mv, $mc, $i + 1]);
        }

        if ($simulation) {
            // Comptage en base (les pièces et livraisons liées s'ajoutent aux listes ci-dessus), avant l'annulation.
            $enBase = demo_vehicule_counts($pdo);
            $pdo->rollBack();
            return $enBase;
        } else {
            $pdo->commit();
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['vehicule_id'] = $vehiculeId;
            }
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
