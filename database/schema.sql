-- Suivi aménagement van — schéma de base de données
-- MariaDB / MySQL, charset utf8mb4

SET NAMES utf8mb4;

-- Véhicules suivis (un utilisateur peut gérer plusieurs vans en parallèle
-- ou dans le temps). Chaque véhicule porte son propre chantier complet
-- (phases, tâches, pièces & coûts, livraisons, ROI).
CREATE TABLE IF NOT EXISTS vehicules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom_van VARCHAR(100) NULL,
    marque VARCHAR(100) NULL,
    modele VARCHAR(100) NULL,
    motorisation VARCHAR(100) NULL,
    carburant VARCHAR(30) NULL,
    gabarit VARCHAR(20) NULL,
    longueur_hors_tout_m DECIMAL(5,3) NULL,
    largeur_hors_tout_m DECIMAL(5,3) NULL,
    hauteur_hors_tout_m DECIMAL(5,3) NULL,
    numero_chassis VARCHAR(17) NULL,
    plaque_immatriculation VARCHAR(20) NULL,
    date_premiere_immatriculation DATE NULL,
    date_achat DATE NULL,
    prix_achat DECIMAL(10,2) NULL,
    kilometrage_achat INT UNSIGNED NULL,
    ptac_kg INT UNSIGNED NULL,
    poids_vide_kg INT UNSIGNED NULL,
    photo VARCHAR(255) NULL,
    notes TEXT NULL,
    ordre INT NOT NULL DEFAULT 0,
    est_exemple TINYINT(1) NOT NULL DEFAULT 0,
    homologation_active TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Valeurs de listes déroulantes administrables (statuts, priorités...)
-- Partagées entre tous les véhicules : c'est du vocabulaire d'interface,
-- pas des données de chantier.
-- type: priorite | statut_tache | statut_piece | statut_livraison
CREATE TABLE IF NOT EXISTS listes_valeurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(30) NOT NULL,
    valeur VARCHAR(50) NOT NULL,
    couleur VARCHAR(20) NOT NULL DEFAULT '#64748b',
    ordre INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_type_valeur (type, valeur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Postes / catégories budgétaires (partagés entre tâches et pièces & coûts).
-- Communs à tous les véhicules : c'est une taxonomie de classement, pas des
-- données de chantier propres à un van.
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    ordre INT NOT NULL DEFAULT 0,
    notes TEXT NULL,
    couleur CHAR(7) NULL,
    UNIQUE KEY uniq_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Grandes phases du chantier
CREATE TABLE IF NOT EXISTS phases (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    nom VARCHAR(150) NOT NULL,
    ordre INT NOT NULL DEFAULT 0,
    statut VARCHAR(50) NOT NULL DEFAULT 'Non commencé',
    date_debut DATE NULL,
    date_fin DATE NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_phases_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
    INDEX idx_phases_vehicule (vehicule_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tâches unifiées : vue "Planning" (liées à une phase, avec dates de début/fin)
-- et vue "Liste" (liées à un poste/catégorie, avec échéance) sont deux lectures
-- de la même table, pour éviter la double-saisie de la version tableur.
CREATE TABLE IF NOT EXISTS tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    numero VARCHAR(10) NOT NULL,
    titre VARCHAR(255) NOT NULL,
    phase_id INT UNSIGNED NULL,
    categorie_id INT UNSIGNED NULL,
    priorite VARCHAR(50) NOT NULL DEFAULT 'Moyenne',
    statut VARCHAR(50) NOT NULL DEFAULT 'Non commencé',
    pct_termine TINYINT UNSIGNED NOT NULL DEFAULT 0,
    date_debut DATE NULL,
    echeance DATE NULL,
    ordre INT NOT NULL DEFAULT 0,
    notes TEXT NULL,
    alerte_active TINYINT(1) NOT NULL DEFAULT 0,
    alerte_snooze_until DATETIME NULL,
    ligne TINYINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_tasks_pct CHECK (pct_termine BETWEEN 0 AND 100),
    CONSTRAINT fk_tasks_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
    CONSTRAINT fk_tasks_phase FOREIGN KEY (phase_id) REFERENCES phases(id) ON DELETE SET NULL,
    CONSTRAINT fk_tasks_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL,
    UNIQUE KEY uniq_vehicule_numero (vehicule_id, numero),
    INDEX idx_tasks_phase (phase_id),
    INDEX idx_tasks_categorie (categorie_id),
    INDEX idx_tasks_echeance (echeance)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pièces & matériaux (budget prévu / réel)
CREATE TABLE IF NOT EXISTS pieces (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    categorie_id INT UNSIGNED NOT NULL,
    nom VARCHAR(255) NOT NULL,
    quantite DECIMAL(10,2) NOT NULL DEFAULT 1,
    cout_unit_prevu DECIMAL(10,2) NOT NULL DEFAULT 0,
    cout_unit_reel DECIMAL(10,2) NULL,
    poids_unitaire_kg DECIMAL(7,2) NULL,
    zones_masse VARCHAR(64) NULL,
    poids_exclu TINYINT(1) NOT NULL DEFAULT 0,
    conso_w DECIMAL(7,2) NULL,
    fournisseur VARCHAR(2048) NULL,
    statut VARCHAR(50) NOT NULL DEFAULT 'À prévoir',
    paye TINYINT(1) NOT NULL DEFAULT 0,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pieces_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
    CONSTRAINT fk_pieces_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id),
    INDEX idx_pieces_categorie (categorie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Suivi des livraisons / commandes
CREATE TABLE IF NOT EXISTS livraisons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    article VARCHAR(255) NOT NULL,
    fournisseur VARCHAR(2048) NULL,
    date_commande DATE NULL,
    date_livraison_prevue DATE NULL,
    date_livraison_reelle DATE NULL,
    statut VARCHAR(50) NOT NULL DEFAULT 'Commandé',
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_livraisons_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pièces liées à une livraison (une livraison peut regrouper plusieurs pièces)
CREATE TABLE IF NOT EXISTS livraison_pieces (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    livraison_id INT UNSIGNED NOT NULL,
    piece_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_livraison_piece (livraison_id, piece_id),
    CONSTRAINT fk_livraison_pieces_livraison FOREIGN KEY (livraison_id) REFERENCES livraisons(id) ON DELETE CASCADE,
    CONSTRAINT fk_livraison_pieces_piece FOREIGN KEY (piece_id) REFERENCES pieces(id) ON DELETE CASCADE,
    INDEX idx_livraison_pieces_piece (piece_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Galerie photos du chantier : chaque photo peut être liée à une phase et/ou une tâche.
-- Le classement de la galerie se fait sur phase_id si renseigné, sinon sur la phase de
-- la tâche liée (voir galerie_index()) ; date_prise pilote le tri (date de prise de vue,
-- pas la date d'ajout), avec repli sur la date d'upload si la photo n'a pas d'EXIF exploitable.
CREATE TABLE IF NOT EXISTS galerie_photos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    phase_id INT UNSIGNED NULL,
    task_id INT UNSIGNED NULL,
    chemin VARCHAR(255) NOT NULL,
    legende VARCHAR(255) NULL,
    favori TINYINT(1) NOT NULL DEFAULT 0,
    date_prise DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_galerie_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
    CONSTRAINT fk_galerie_phase FOREIGN KEY (phase_id) REFERENCES phases(id) ON DELETE SET NULL,
    CONSTRAINT fk_galerie_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE SET NULL,
    INDEX idx_galerie_vehicule (vehicule_id),
    INDEX idx_galerie_phase (phase_id),
    INDEX idx_galerie_task (task_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Signets web (idées, produits, tutoriels...) : liens vers des pages externes, avec un aperçu
-- (titre, description, illustration) extrait automatiquement de la page au moment de l'ajout
-- (voir SignetController.php) plutôt que ressaisi à la main.
CREATE TABLE IF NOT EXISTS signets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    categorie_id INT UNSIGNED NULL,
    titre VARCHAR(255) NOT NULL,
    url VARCHAR(2048) NOT NULL,
    site_nom VARCHAR(255) NULL,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'a_voir',
    prix DECIMAL(10,2) NULL,
    epingle TINYINT(1) NOT NULL DEFAULT 0,
    task_id INT UNSIGNED NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_signets_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
    CONSTRAINT fk_signets_categorie FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL,
    CONSTRAINT fk_signets_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE SET NULL,
    INDEX idx_signets_vehicule (vehicule_id),
    INDEX idx_signets_categorie (categorie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bloc-notes : listes libres (courses, à ne pas oublier...) dont les éléments se cochent, se réordonnent
-- et peuvent devenir une tâche ou une pièce (voir BlocNotesController.php).
CREATE TABLE IF NOT EXISTS listes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    titre VARCHAR(255) NOT NULL DEFAULT '',
    epinglee TINYINT(1) NOT NULL DEFAULT 0,
    couleur TINYINT UNSIGNED NOT NULL DEFAULT 0,
    rappel_at DATETIME NULL,
    rappel_vu TINYINT(1) NOT NULL DEFAULT 0,
    archivee TINYINT(1) NOT NULL DEFAULT 0,
    libelles VARCHAR(500) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_listes_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
    INDEX idx_listes_vehicule (vehicule_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS liste_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    liste_id INT UNSIGNED NOT NULL,
    texte VARCHAR(500) NOT NULL,
    fait TINYINT(1) NOT NULL DEFAULT 0,
    ordre INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_liste_items_liste FOREIGN KEY (liste_id) REFERENCES listes(id) ON DELETE CASCADE,
    INDEX idx_liste_items_liste (liste_id, fait, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS liste_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    liste_id INT UNSIGNED NOT NULL,
    chemin VARCHAR(255) NOT NULL,
    ordre INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_liste_images_liste FOREIGN KEY (liste_id) REFERENCES listes(id) ON DELETE CASCADE,
    INDEX idx_liste_images_liste (liste_id, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Relevés de kilométrage (un ou plusieurs par véhicule, pour suivre l'évolution dans le temps
-- et projeter le kilométrage annuel sur le dashboard — voir Charts::mileageLine()).
CREATE TABLE IF NOT EXISTS kilometrages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    date_releve DATE NOT NULL,
    kilometrage INT UNSIGNED NOT NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_kilometrages_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
    INDEX idx_kilometrages_vehicule_date (vehicule_id, date_releve)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Hypothèses de revente (une ligne par véhicule)
CREATE TABLE IF NOT EXISTS roi_hypotheses (
    vehicule_id INT UNSIGNED NOT NULL PRIMARY KEY,
    valeur_revente_estimee DECIMAL(10,2) NOT NULL DEFAULT 0,
    mois_possession INT NOT NULL DEFAULT 12,
    notes TEXT NULL,
    CONSTRAINT fk_roi_hypotheses_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Check-list d'homologation VASP (une ligne par véhicule, outil /outils/vasp) : statuts, notes et
-- points ajoutés par l'utilisateur, en JSON (la liste par défaut vit dans le code, voir
-- VASP_CHECKLIST dans OutilsController.php).
CREATE TABLE IF NOT EXISTS vasp_checklist (
    vehicule_id INT UNSIGNED NOT NULL PRIMARY KEY,
    donnees TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_vasp_checklist_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Calculs nommés enregistrés depuis les outils (bloc « Sauvegarder »), par véhicule : champs, lignes
-- de tableau et pièces du bilan en JSON.
CREATE TABLE IF NOT EXISTS outils_sauvegardes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    outil VARCHAR(40) NOT NULL,
    nom VARCHAR(60) NOT NULL,
    donnees MEDIUMTEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_outils_sauvegardes_vehicule_outil (vehicule_id, outil),
    CONSTRAINT fk_outils_sauvegardes_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Menuiserie : stock de panneaux (lié ou non à une pièce), découpes de meubles à débiter et
-- calepinages enregistrés (disposition en JSON).
CREATE TABLE IF NOT EXISTS panneaux_stock (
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
    poids_kg DECIMAL(10,2) NULL,
    est_chute TINYINT(1) NOT NULL DEFAULT 0,
    utilise TINYINT(1) NOT NULL DEFAULT 1,
    code VARCHAR(3) NOT NULL DEFAULT '',
    consomme DECIMAL(10,2) NOT NULL DEFAULT 0,
    ordre INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_panneaux_stock_vehicule (vehicule_id),
    CONSTRAINT fk_panneaux_stock_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE,
    CONSTRAINT fk_panneaux_stock_piece FOREIGN KEY (piece_id) REFERENCES pieces(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS decoupes (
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
    chants TINYINT UNSIGNED NOT NULL DEFAULT 0,
    forme TEXT NULL,
    code VARCHAR(3) NOT NULL DEFAULT '',
    quantite_faite INT UNSIGNED NOT NULL DEFAULT 0,
    ordre INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_decoupes_vehicule (vehicule_id),
    CONSTRAINT fk_decoupes_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS menuiserie_debits (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    nom VARCHAR(80) NOT NULL DEFAULT '',
    donnees MEDIUMTEXT NOT NULL,
    annule_le DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_menuiserie_debits_vehicule (vehicule_id),
    CONSTRAINT fk_menuiserie_debits_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS menuiserie_reglages (
    vehicule_id INT UNSIGNED NOT NULL PRIMARY KEY,
    donnees TEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_menuiserie_reglages_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS calepinages (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Scénarios de revente (multiplicateurs sur valeur de revente / coût total)
CREATE TABLE IF NOT EXISTS roi_scenarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id INT UNSIGNED NOT NULL,
    nom VARCHAR(150) NOT NULL,
    mult_valeur_revente DECIMAL(6,3) NOT NULL DEFAULT 1.000,
    mult_cout_total DECIMAL(6,3) NOT NULL DEFAULT 1.000,
    ordre INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_roi_scenarios_vehicule FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
