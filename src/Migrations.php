<?php

/**
 * Petits ajustements de schéma appliqués au démarrage sur les installations déjà en place
 * (le schéma de database/schema.sql, lui, ne sert qu'aux nouvelles installations puisqu'il
 * utilise CREATE TABLE IF NOT EXISTS). Chaque fonction vérifie l'état actuel avant d'agir,
 * pour rester sans effet — donc bon marché — une fois l'ajustement déjà en place.
 */

/**
 * Élargit fournisseur (pieces, livraisons) : un lien produit collé dépasse largement
 * l'ancienne limite de 150 caractères.
 */
function ensure_fournisseur_column_widened(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT TABLE_NAME, CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'fournisseur' AND TABLE_NAME IN ('pieces', 'livraisons')");
    $stmt->execute();
    foreach ($stmt->fetchAll() as $row) {
        if ((int)$row['CHARACTER_MAXIMUM_LENGTH'] < 2048) {
            $pdo->exec("ALTER TABLE `{$row['TABLE_NAME']}` MODIFY COLUMN fournisseur VARCHAR(2048) NULL");
        }
    }
}

/** Ajoute vehicules.gabarit (ex. L2H2) : absent des installations antérieures à cette fonctionnalité. */
function ensure_vehicule_gabarit_column(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehicules' AND COLUMN_NAME = 'gabarit'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE vehicules ADD COLUMN gabarit VARCHAR(20) NULL AFTER carburant");
    }
}

/**
 * Ajoute vehicules.longueur_hors_tout_m et vehicules.largeur_hors_tout_m : dimensions extérieures
 * déduites automatiquement de marque/modèle/gabarit (voir vehicule_dimensions_lookup() dans
 * VehiculeDimensions.php) et réutilisées ailleurs dans l'appli (ex. outil Aération). Absentes des
 * installations antérieures à cette fonctionnalité.
 */
function ensure_vehicule_dimensions_columns(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehicules' AND COLUMN_NAME = 'longueur_hors_tout_m'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE vehicules
            ADD COLUMN longueur_hors_tout_m DECIMAL(5,3) NULL AFTER gabarit,
            ADD COLUMN largeur_hors_tout_m DECIMAL(5,3) NULL AFTER longueur_hors_tout_m");
    }
}

/**
 * Ajoute vehicules.hauteur_hors_tout_m : hauteur extérieure déduite automatiquement de
 * marque/modèle/gabarit (voir vehicule_dimensions_lookup() dans VehiculeDimensions.php), ajoutée
 * après longueur_hors_tout_m/largeur_hors_tout_m une fois ces données disponibles. Absente des
 * installations antérieures à cette fonctionnalité.
 */
function ensure_vehicule_hauteur_column(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehicules' AND COLUMN_NAME = 'hauteur_hors_tout_m'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE vehicules
            ADD COLUMN hauteur_hors_tout_m DECIMAL(5,3) NULL AFTER largeur_hors_tout_m");
    }
}

/**
 * pieces.cout_unit_reel devient nullable : un coût réel non renseigné doit rester "inconnu"
 * (NULL) plutôt que d'être confondu avec un achat effectif à 0 €. Les lignes déjà à 0.00 ne
 * sont pas retouchées (impossible de distinguer un 0 saisi volontairement d'un défaut passé).
 */
function ensure_pieces_cout_reel_nullable(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pieces' AND COLUMN_NAME = 'cout_unit_reel'");
    $stmt->execute();
    $isNullable = $stmt->fetchColumn();
    if ($isNullable === 'NO') {
        $pdo->exec("ALTER TABLE pieces MODIFY COLUMN cout_unit_reel DECIMAL(10,2) NULL");
    }
}

/**
 * Ajoute pieces.poids_exclu : certaines pièces (consommables, outillage, documentation...) n'ont
 * pas vocation à être pesées — ce marqueur les sort du suivi de poids (page Répartition des
 * masses, total "poids ajouté" du dashboard) sans qu'il faille les supprimer ni les forcer à
 * renseigner un poids qui n'a pas de sens pour elles. Absent des installations antérieures à
 * cette fonctionnalité.
 */
function ensure_pieces_poids_exclu_column(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pieces' AND COLUMN_NAME = 'poids_exclu'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE pieces ADD COLUMN poids_exclu TINYINT(1) NOT NULL DEFAULT 0 AFTER zones_masse");
    }
}

/**
 * Ajoute pieces.conso_w : consommation électrique (en watts) d'une pièce, affichée dans le
 * formulaire uniquement pour les catégories électriques (voir categorie_conso_w() dans
 * helpers.php) — informatif, pas encore agrégé ailleurs dans l'appli. Absent des installations
 * antérieures à cette fonctionnalité.
 */
function ensure_pieces_conso_w_column(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pieces' AND COLUMN_NAME = 'conso_w'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE pieces ADD COLUMN conso_w DECIMAL(7,2) NULL AFTER poids_exclu");
    }
}

/**
 * Ajoute categories.couleur (pastille/liseré de repérage dans Pièces & coûts) et attribue une
 * couleur aux catégories qui n'en ont pas encore : celle de la palette par défaut pour les noms
 * connus, sinon la première couleur de la palette encore libre (voir categorie_couleur_suivante()
 * dans helpers.php). Sans effet une fois toutes les catégories colorées.
 */
function ensure_categories_couleur_column(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'couleur'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec('ALTER TABLE categories ADD COLUMN couleur CHAR(7) NULL AFTER notes');
    }

    $sansCouleur = $pdo->query('SELECT id, nom FROM categories WHERE couleur IS NULL ORDER BY ordre, id')->fetchAll();
    if (!$sansCouleur) {
        return;
    }
    $utilisees = $pdo->query('SELECT couleur FROM categories WHERE couleur IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN);
    $maj = $pdo->prepare('UPDATE categories SET couleur = ? WHERE id = ?');
    foreach ($sansCouleur as $row) {
        $couleur = categorie_couleur_suivante($row['nom'], $utilisees);
        $utilisees[] = $couleur;
        $maj->execute([$couleur, $row['id']]);
    }
}

/**
 * Retire le statut de pièce « En cours » (doublon de « Commandé » côté pièces : le suivi du transport
 * se fait dans les livraisons, qui ont « En transit »). Les pièces qui l'avaient passent à « Commandé »
 * — avec, comme pour un passage manuel (voir piece_save()), une livraison créée si elles n'en ont
 * aucune — puis la valeur disparaît de la liste et les positions restantes sont renumérotées. Sans
 * effet une fois la valeur retirée ; installations neuves : elle n'est plus semée (voir Vocab::LISTS).
 */
function ensure_statut_piece_en_cours_retire(PDO $pdo): void
{
    $valeurs = $pdo->query("SELECT id, valeur FROM listes_valeurs WHERE type = 'statut_piece'")->fetchAll();
    $aRetirer = array_values(array_filter($valeurs, fn($v) => Vocab::key((string)$v['valeur']) === 'in_progress'));
    if (!$aRetirer) {
        return;
    }

    $commande = Vocab::stored($pdo, 'statut_piece', 'ordered');
    $statutLivraison = Vocab::stored($pdo, 'statut_livraison', 'ordered');
    foreach ($aRetirer as $ancien) {
        $pieces = $pdo->prepare('SELECT id, vehicule_id, nom, fournisseur FROM pieces WHERE statut = ?');
        $pieces->execute([$ancien['valeur']]);
        $majPiece = $pdo->prepare('UPDATE pieces SET statut = ? WHERE id = ?');
        $aUneLivraison = $pdo->prepare('SELECT 1 FROM livraison_pieces WHERE piece_id = ? LIMIT 1');
        $creeLivraison = $pdo->prepare('INSERT INTO livraisons (vehicule_id, article, fournisseur, date_commande, statut) VALUES (?, ?, ?, CURDATE(), ?)');
        $lie = $pdo->prepare('INSERT INTO livraison_pieces (livraison_id, piece_id) VALUES (?, ?)');
        $coutReel = $pdo->prepare('UPDATE pieces SET cout_unit_reel = cout_unit_prevu WHERE id = ? AND cout_unit_reel IS NULL');
        foreach ($pieces->fetchAll() as $piece) {
            $majPiece->execute([$commande, $piece['id']]);
            $aUneLivraison->execute([$piece['id']]);
            if (!$aUneLivraison->fetch()) {
                $creeLivraison->execute([$piece['vehicule_id'], $piece['nom'], $piece['fournisseur'], $statutLivraison]);
                $lie->execute([(int)$pdo->lastInsertId(), $piece['id']]);
                $coutReel->execute([$piece['id']]);
            }
        }
        $pdo->prepare('DELETE FROM listes_valeurs WHERE id = ?')->execute([$ancien['id']]);
    }

    $restantes = $pdo->query("SELECT id FROM listes_valeurs WHERE type = 'statut_piece' ORDER BY ordre, id")->fetchAll(PDO::FETCH_COLUMN);
    $renumerote = $pdo->prepare('UPDATE listes_valeurs SET ordre = ? WHERE id = ?');
    foreach ($restantes as $i => $id) {
        $renumerote->execute([$i + 1, $id]);
    }
}

/**
 * Place « En attente » avant « En transit » dans les statuts de livraison (la commande attend d'être
 * expédiée avant d'être en route) : l'ordre par défaut était l'inverse. N'échange que deux positions
 * voisines encore dans l'ancien ordre — une liste que l'utilisateur a déjà réordonnée ou intercalée
 * d'autres statuts n'est pas touchée, et l'appel est sans effet une fois l'échange fait (voir
 * Vocab::LISTS pour les installations neuves).
 */
function ensure_statut_livraison_attente_avant_transit(PDO $pdo): void
{
    $lignes = $pdo->query("SELECT id, valeur, ordre FROM listes_valeurs WHERE type = 'statut_livraison' ORDER BY ordre, id")->fetchAll();
    foreach ($lignes as $i => $transit) {
        $attente = $lignes[$i + 1] ?? null;
        if ($attente
            && Vocab::key((string)$transit['valeur']) === 'in_transit'
            && Vocab::key((string)$attente['valeur']) === 'on_hold'
            && (int)$transit['ordre'] < (int)$attente['ordre']
        ) {
            $maj = $pdo->prepare('UPDATE listes_valeurs SET ordre = ? WHERE id = ?');
            $maj->execute([(int)$attente['ordre'], $transit['id']]);
            $maj->execute([(int)$transit['ordre'], $attente['id']]);
            Vocab::resetCache();
            return;
        }
    }
}

/**
 * Place « En attente » juste après « Non commencé » dans les statuts de tâche (avant « Planifié » et
 * « En cours »), comme pour les livraisons. Ne réordonne que les quatre statuts encore dans l'ancien
 * ordre par défaut, consécutifs (Non commencé, Planifié, En cours, En attente) : une liste déjà
 * réordonnée ou intercalée d'autres statuts n'est pas touchée, et l'appel est sans effet une fois fait
 * (voir Vocab::LISTS pour les installations neuves).
 */
function ensure_statut_tache_attente_apres_non_commence(PDO $pdo): void
{
    $lignes = $pdo->query("SELECT id, valeur, ordre FROM listes_valeurs WHERE type = 'statut_tache' ORDER BY ordre, id")->fetchAll();
    $ancien = ['not_started', 'scheduled', 'in_progress', 'on_hold'];
    for ($i = 0; $i + 3 < count($lignes); $i++) {
        $quatre = array_slice($lignes, $i, 4);
        if (array_map(fn($l) => Vocab::key((string)$l['valeur']), $quatre) !== $ancien) {
            continue;
        }
        $ordres = array_map(fn($l) => (int)$l['ordre'], $quatre);
        if (count(array_unique($ordres)) !== 4) {
            return;
        }
        // Nouvel ordre : Non commencé, En attente, Planifié, En cours — sur les mêmes valeurs d'ordre.
        $nouveau = [$quatre[0], $quatre[3], $quatre[1], $quatre[2]];
        $maj = $pdo->prepare('UPDATE listes_valeurs SET ordre = ? WHERE id = ?');
        foreach ($nouveau as $pos => $ligne) {
            $maj->execute([$ordres[$pos], $ligne['id']]);
        }
        Vocab::resetCache();
        return;
    }
}

/**
 * Convertit en WebP les photos de galerie encore en JPEG/PNG, et génère la vignette manquante
 * pour toute photo qui n'en a pas encore — que ce soit une photo tout juste convertie ci-dessus,
 * ou une photo déjà en WebP fournie avant l'ajout des vignettes (ex. photos d'exemple). Par
 * petits lots à chaque requête plutôt que d'un coup, pour ne pas allonger un chargement de page
 * en traitant des dizaines de photos en une fois. Le repérage de ce qu'il reste à faire se fait
 * sur le disque (extension du fichier + présence de la vignette), pas via une colonne dédiée,
 * donc sans effet une fois tout converti et vignetté.
 */
function ensure_galerie_photos_webp(PDO $pdo): void
{
    if (!extension_loaded('gd')) {
        return;
    }
    $rows = $pdo->query('SELECT id, chemin FROM galerie_photos ORDER BY id')->fetchAll();
    if (!$rows) {
        return;
    }

    $root = dirname(__DIR__);
    $thumbsDir = $root . '/uploads/galerie/thumbs';

    $traitees = 0;
    foreach ($rows as $row) {
        $thumbName = preg_replace('/\.[a-zA-Z0-9]+$/', '.webp', basename($row['chemin']));
        $thumbPath = $thumbsDir . '/' . $thumbName;
        $dejaWebp = str_ends_with($row['chemin'], '.webp');
        if ($dejaWebp && is_file($thumbPath)) {
            continue;
        }

        if (!is_dir($thumbsDir)) {
            mkdir($thumbsDir, 0775, true);
        }

        if ($dejaWebp) {
            image_ensure_thumbnail($root . $row['chemin'], $thumbPath);
        } else {
            $newPath = image_migrate_file_to_webp($root . $row['chemin'], $thumbPath);
            if ($newPath !== null) {
                $pdo->prepare('UPDATE galerie_photos SET chemin = ? WHERE id = ?')
                    ->execute(['/uploads/galerie/' . basename($newPath), $row['id']]);
            }
        }

        // Limite le nombre de photos réellement traitées (opération coûteuse), pas le nombre de
        // lignes parcourues (simple vérification disque, négligeable même sur plusieurs centaines).
        if (++$traitees >= 5) {
            break;
        }
    }
}

/**
 * Crée la table livraison_pieces (voir LivraisonController.php) pour les installations déjà en
 * place : une livraison ne pouvait référencer qu'une seule pièce via la colonne livraisons.piece_id
 * (FK simple) ; cette table de jonction permet désormais d'en lier plusieurs. Les associations
 * existantes sont reprises depuis piece_id avant que la colonne ne soit supprimée, pour ne rien
 * perdre. INSERT IGNORE + vérification de la colonne rendent la fonction sans effet une fois migrée.
 */
function ensure_livraison_pieces_table(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS livraison_pieces (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        livraison_id INT UNSIGNED NOT NULL,
        piece_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_livraison_piece (livraison_id, piece_id),
        CONSTRAINT fk_livraison_pieces_livraison FOREIGN KEY (livraison_id) REFERENCES livraisons(id) ON DELETE CASCADE,
        CONSTRAINT fk_livraison_pieces_piece FOREIGN KEY (piece_id) REFERENCES pieces(id) ON DELETE CASCADE,
        INDEX idx_livraison_pieces_piece (piece_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'livraisons' AND COLUMN_NAME = 'piece_id'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        return;
    }

    $pdo->exec('INSERT IGNORE INTO livraison_pieces (livraison_id, piece_id)
        SELECT id, piece_id FROM livraisons WHERE piece_id IS NOT NULL');
    $pdo->exec('ALTER TABLE livraisons DROP FOREIGN KEY fk_livraisons_piece');
    $pdo->exec('ALTER TABLE livraisons DROP INDEX idx_livraisons_piece');
    $pdo->exec('ALTER TABLE livraisons DROP COLUMN piece_id');
}

/**
 * Crée la table signets (voir SignetController.php) pour les installations déjà en place :
 * contrairement à database/schema.sql (qui ne sert qu'aux nouvelles installations), c'est le
 * seul moyen pour une table entièrement nouvelle d'apparaître sur un site existant. CREATE TABLE
 * IF NOT EXISTS la rend sans effet une fois en place.
 */
function ensure_signets_table(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS signets (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        vehicule_id INT UNSIGNED NOT NULL,
        categorie_id INT UNSIGNED NULL,
        titre VARCHAR(255) NOT NULL,
        url VARCHAR(2048) NOT NULL,
        site_nom VARCHAR(255) NULL,
        description TEXT NULL,
        image VARCHAR(255) NULL,
        notes TEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_signets_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
        CONSTRAINT fk_signets_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL,
        INDEX idx_signets_vehicule (vehicule_id),
        INDEX idx_signets_categorie (categorie_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/**
 * Ajoute à signets les colonnes de suivi d'achat (statut, prix repéré, épinglé, tâche liée) sur
 * les installations déjà en place — voir database/schema.sql pour la définition des nouvelles
 * installations. Sans effet une fois la colonne "statut" présente (les quatre sont ajoutées ensemble).
 */
function ensure_signets_suivi_columns(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'signets' AND COLUMN_NAME = 'statut'");
    $stmt->execute();
    if ($stmt->fetch()) {
        return;
    }
    $pdo->exec("ALTER TABLE signets
        ADD COLUMN statut VARCHAR(20) NOT NULL DEFAULT 'a_voir' AFTER image,
        ADD COLUMN prix DECIMAL(10,2) NULL AFTER statut,
        ADD COLUMN epingle TINYINT(1) NOT NULL DEFAULT 0 AFTER prix,
        ADD COLUMN task_id INT UNSIGNED NULL AFTER epingle,
        ADD CONSTRAINT fk_signets_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE SET NULL");
}

/**
 * Crée la table kilometrages (voir VehiculeController.php) pour les installations déjà en place :
 * contrairement à database/schema.sql (qui ne sert qu'aux nouvelles installations), c'est le seul
 * moyen pour une table entièrement nouvelle d'apparaître sur un site existant. CREATE TABLE IF NOT
 * EXISTS la rend sans effet une fois en place.
 */
function ensure_kilometrages_table(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS kilometrages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        vehicule_id INT UNSIGNED NOT NULL,
        date_releve DATE NOT NULL,
        kilometrage INT UNSIGNED NOT NULL,
        notes VARCHAR(255) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_kilometrages_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
        INDEX idx_kilometrages_vehicule_date (vehicule_id, date_releve)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kilometrages' AND COLUMN_NAME = 'notes'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec('ALTER TABLE kilometrages ADD COLUMN notes VARCHAR(255) NULL AFTER kilometrage');
    }
}

/**
 * Crée vasp_checklist : état de la check-list d'homologation VASP de chaque véhicule (outil
 * /outils/vasp, voir outils_vasp_save() dans OutilsController.php). Absente des installations
 * antérieures à cette fonctionnalité.
 */
function ensure_vasp_checklist_table(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS vasp_checklist (
        vehicule_id INT UNSIGNED NOT NULL PRIMARY KEY,
        donnees TEXT NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_vasp_checklist_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/**
 * Ajoute tasks.alerte_active et tasks.alerte_snooze_until (voir TaskController::task_alerte_snooze()/
 * task_alerte_desactiver()) : la notification d'échéance proche affichée dans le layout (voir
 * taches_alertes_actives() dans helpers.php) a besoin de savoir, par tâche, si l'alerte est armée
 * et jusqu'à quand elle doit rester reportée après un clic sur "Me rappeler plus tard". Absent des
 * installations antérieures à cette fonctionnalité.
 */
function ensure_tasks_alerte_columns(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks' AND COLUMN_NAME = 'alerte_active'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE tasks
            ADD COLUMN alerte_active TINYINT(1) NOT NULL DEFAULT 0 AFTER notes,
            ADD COLUMN alerte_snooze_until DATETIME NULL AFTER alerte_active");
    }
}

/**
 * Ajoute tasks.ligne : numéro de ligne (0 = la première) choisi à la main pour une tâche dans la vue
 * Gantt, quand l'utilisateur la glisse verticalement vers une autre ligne de sa phase (voir
 * Charts::gantt()). NULL = rangement automatique. Absent des installations antérieures.
 */
function ensure_tasks_ligne_column(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks' AND COLUMN_NAME = 'ligne'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE tasks ADD COLUMN ligne TINYINT UNSIGNED NULL AFTER alerte_snooze_until");
    }
}

/**
 * Même conversion que ensure_galerie_photos_webp(), pour la photo de couverture des véhicules
 * (voir VehiculeController::vehicule_photo_handle()) — sans vignette, cette photo n'est jamais
 * affichée en liste.
 */
function ensure_vehicule_photos_webp(PDO $pdo): void
{
    if (!extension_loaded('gd')) {
        return;
    }
    $stmt = $pdo->query("SELECT id, photo FROM vehicules WHERE photo IS NOT NULL AND photo NOT LIKE '%.webp' LIMIT 5");
    $rows = $stmt->fetchAll();
    if (!$rows) {
        return;
    }

    $root = dirname(__DIR__);
    foreach ($rows as $row) {
        $newPath = image_migrate_file_to_webp($root . $row['photo']);
        if ($newPath === null) {
            continue;
        }
        $pdo->prepare('UPDATE vehicules SET photo = ? WHERE id = ?')
            ->execute(['/uploads/vehicules/' . basename($newPath), $row['id']]);
    }
}

/**
 * Crée outils_sauvegardes : calculs nommés enregistrés depuis les outils (bloc « Sauvegarder »,
 * voir outils_sauvegarde_create() dans OutilsController.php), rattachés au véhicule. Ils vivaient
 * auparavant dans le navigateur (localStorage) ; assets/outils.js importe ceux déjà présents.
 * Absente des installations antérieures à cette fonctionnalité.
 */
function ensure_outils_sauvegardes_table(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS outils_sauvegardes (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        vehicule_id INT UNSIGNED NOT NULL,
        outil VARCHAR(40) NOT NULL,
        nom VARCHAR(60) NOT NULL,
        donnees MEDIUMTEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_outils_sauvegardes_vehicule_outil (vehicule_id, outil),
        CONSTRAINT fk_outils_sauvegardes_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/**
 * Ajoute galerie_photos.favori : cœur posé sur une photo de la galerie (filtre « Favoris » et
 * photo du jour). Absent des installations antérieures à cette fonctionnalité.
 */
function ensure_galerie_favori_column(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'galerie_photos' AND COLUMN_NAME = 'favori'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE galerie_photos ADD COLUMN favori TINYINT(1) NOT NULL DEFAULT 0 AFTER legende");
    }
}

/**
 * Ajoute vehicules.homologation_active : la check-list d'homologation VASP (/homologation) est
 * optionnelle et se règle par véhicule (un van peut être soumis à la réception, pas un autre). À
 * l'ajout de la colonne, les véhicules qui ont déjà une check-list enregistrée restent activés.
 * À appeler après ensure_vasp_checklist_table().
 */
function ensure_vehicule_homologation_column(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehicules' AND COLUMN_NAME = 'homologation_active'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE vehicules ADD COLUMN homologation_active TINYINT(1) NOT NULL DEFAULT 0 AFTER est_exemple");
        $pdo->exec("UPDATE vehicules SET homologation_active = 1 WHERE id IN (SELECT vehicule_id FROM vasp_checklist)");
    }
}

/**
 * Tables de la page Menuiserie (calepinage des découpes) : stock de panneaux — éventuellement lié à
 * une ligne de Pièces & coûts (piece_id : quantité et prix restent alors ceux de la pièce) —,
 * découpes à débiter et calepinages enregistrés (disposition en JSON). Absentes des installations
 * antérieures à cette fonctionnalité.
 */
function ensure_menuiserie_tables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS panneaux_stock (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        vehicule_id INT UNSIGNED NOT NULL,
        piece_id INT UNSIGNED NULL,
        nom VARCHAR(150) NOT NULL DEFAULT '',
        materiau VARCHAR(100) NOT NULL DEFAULT '',
        epaisseur_mm DECIMAL(5,1) NULL,
        longueur_mm DECIMAL(8,1) NOT NULL,
        largeur_mm DECIMAL(8,1) NOT NULL,
        quantite DECIMAL(10,2) NOT NULL DEFAULT 1,
        prix_unitaire DECIMAL(10,2) NULL,
        est_chute TINYINT(1) NOT NULL DEFAULT 0,
        utilise TINYINT(1) NOT NULL DEFAULT 1,
        ordre INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_panneaux_stock_vehicule (vehicule_id),
        CONSTRAINT fk_panneaux_stock_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
        CONSTRAINT fk_panneaux_stock_piece FOREIGN KEY (piece_id) REFERENCES pieces(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS decoupes (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        vehicule_id INT UNSIGNED NOT NULL,
        meuble VARCHAR(100) NOT NULL DEFAULT '',
        nom VARCHAR(150) NOT NULL DEFAULT '',
        longueur_mm DECIMAL(8,1) NOT NULL,
        largeur_mm DECIMAL(8,1) NOT NULL,
        quantite INT UNSIGNED NOT NULL DEFAULT 1,
        materiau VARCHAR(100) NOT NULL DEFAULT '',
        epaisseur_mm DECIMAL(5,1) NULL,
        rotation_autorisee TINYINT(1) NOT NULL DEFAULT 1,
        ordre INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_decoupes_vehicule (vehicule_id),
        CONSTRAINT fk_decoupes_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS calepinages (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        vehicule_id INT UNSIGNED NOT NULL,
        nom VARCHAR(80) NOT NULL,
        donnees MEDIUMTEXT NOT NULL,
        taux_chute DECIMAL(5,2) NULL,
        nb_panneaux INT UNSIGNED NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_calepinages_vehicule (vehicule_id),
        CONSTRAINT fk_calepinages_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Chants à poser par pièce (masque : 1 = 1er long côté, 2 = 2e long côté, 4 = 1er côté large, 8 = 2e côté large).
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'decoupes' AND COLUMN_NAME = 'chants'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec('ALTER TABLE decoupes ADD COLUMN chants TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER rotation_autorisee');
    }
    // Forme non rectangulaire d'une pièce (JSON : voir menuiserie_forme_clean()) ; NULL = rectangle.
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'decoupes' AND COLUMN_NAME = 'forme'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec('ALTER TABLE decoupes ADD COLUMN forme TEXT NULL AFTER chants');
    }
    // Libellé court (3 caractères, ex. TZK) des panneaux et des pièces : repère écrit sur le bois et affiché sur le plan.
    foreach (['panneaux_stock', 'decoupes'] as $table) {
        $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'code'");
        $stmt->execute([$table]);
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE $table ADD COLUMN code VARCHAR(3) NOT NULL DEFAULT ''");
        }
    }
    // Poids réel d'un panneau (stock non lié à une pièce) : facultatif, affiché/édité dans l'onglet Panneaux ;
    // un panneau lié reprend le poids de sa pièce (pieces.poids_unitaire_kg), rien à dupliquer ici.
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'panneaux_stock' AND COLUMN_NAME = 'poids_kg'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec('ALTER TABLE panneaux_stock ADD COLUMN poids_kg DECIMAL(10,2) NULL AFTER prix_unitaire');
    }
    // Poids réel d'un panneau (stock non lié à une pièce) : facultatif, affiché/édité dans l'onglet Panneaux ;
    // un panneau lié reprend le poids de sa pièce (pieces.poids_unitaire_kg), rien à dupliquer ici.
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'panneaux_stock' AND COLUMN_NAME = 'poids_kg'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $pdo->exec('ALTER TABLE panneaux_stock ADD COLUMN poids_kg DECIMAL(10,2) NULL AFTER prix_unitaire');
    }
    // Suivi des débits : pièces déjà débitées (decoupes.quantite_faite), panneaux déjà consommés (panneaux_stock.consomme)
    // et journal des débits validés (annulables).
    foreach ([['decoupes', 'quantite_faite', 'INT UNSIGNED NOT NULL DEFAULT 0'], ['panneaux_stock', 'consomme', 'DECIMAL(10,2) NOT NULL DEFAULT 0']] as [$table, $col, $def]) {
        $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $col]);
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE $table ADD COLUMN $col $def");
        }
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS menuiserie_debits (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        vehicule_id INT UNSIGNED NOT NULL,
        nom VARCHAR(80) NOT NULL DEFAULT '',
        donnees MEDIUMTEXT NOT NULL,
        annule_le DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_menuiserie_debits_vehicule (vehicule_id),
        CONSTRAINT fk_menuiserie_debits_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Réglages de la page (ouvertures du véhicule et cotes montées des meubles pour le contrôle de passage) : JSON.
    $pdo->exec("CREATE TABLE IF NOT EXISTS menuiserie_reglages (
        vehicule_id INT UNSIGNED NOT NULL PRIMARY KEY,
        donnees TEXT NOT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_menuiserie_reglages_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/**
 * Crée les tables du Bloc-notes (listes et leurs éléments, voir BlocNotesController.php) pour les
 * installations déjà en place ; CREATE TABLE IF NOT EXISTS la rend sans effet une fois en place.
 */
function ensure_bloc_notes_tables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS listes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    titre VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_listes_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
    INDEX idx_listes_vehicule (vehicule_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS liste_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    liste_id INT UNSIGNED NOT NULL,
    texte VARCHAR(500) NOT NULL,
    fait TINYINT(1) NOT NULL DEFAULT 0,
    ordre INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_liste_items_liste FOREIGN KEY (liste_id) REFERENCES listes(id) ON DELETE CASCADE,
    INDEX idx_liste_items_liste (liste_id, fait, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS liste_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    liste_id INT UNSIGNED NOT NULL,
    chemin VARCHAR(255) NOT NULL,
    ordre INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_liste_images_liste FOREIGN KEY (liste_id) REFERENCES listes(id) ON DELETE CASCADE,
    INDEX idx_liste_images_liste (liste_id, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/**
 * Ajoute aux listes du Bloc-notes leurs options (épinglée, couleur, rappel, archivée, libellés) sur les
 * installations où la table existait déjà sans elles.
 */
function ensure_listes_options_columns(PDO $pdo): void
{
    $existe = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'listes' AND COLUMN_NAME = 'epinglee'")->fetchColumn();
    if ((int)$existe > 0) {
        return;
    }
    $pdo->exec("ALTER TABLE listes
        ADD COLUMN epinglee TINYINT(1) NOT NULL DEFAULT 0 AFTER titre,
        ADD COLUMN couleur TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER epinglee,
        ADD COLUMN rappel_at DATETIME NULL AFTER couleur,
        ADD COLUMN rappel_vu TINYINT(1) NOT NULL DEFAULT 0 AFTER rappel_at,
        ADD COLUMN archivee TINYINT(1) NOT NULL DEFAULT 0 AFTER rappel_vu,
        ADD COLUMN libelles VARCHAR(500) NOT NULL DEFAULT '' AFTER archivee");
}
