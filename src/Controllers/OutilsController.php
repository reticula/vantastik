<?php

/**
 * Page Outils : calculateurs d'aménagement (électricité, gaz/aération, masses). Tous les calculs
 * tournent côté navigateur (voir assets/outils.js) — rien n'est enregistré en base, seules les
 * valeurs saisies sont mémorisées localement par le navigateur.
 *
 * outils_index() liste les calculateurs (grille de vignettes par thématique) ; chacun s'ouvre
 * ensuite dans sa propre page dédiée (/outils/{id}, outils_show()) plutôt que dans une popover.
 */

/**
 * Catalogue des calculateurs, partagé entre la grille (outils_index) et la page dédiée de chaque
 * outil (outils_show) : ancre de thématique => [libellé, icône, [outils...]].
 */
function outils_catalogue(): array
{
    return [
        'electricite' => [_x('Électricité', 'thématique d\'outils'), 'zap', [
            ['id' => 'wva', 'icon' => 'zap', 'nom' => __('Convertisseur W ↔ A'), 'sous_titre' => __('Passer de la puissance à l\'intensité, en 12, 24 ou 230 V.')],
            ['id' => 'cable', 'icon' => 'cable', 'nom' => __('Section de câble'), 'sous_titre' => __('Section conseillée selon l\'intensité et la longueur, avec le fusible adapté.')],
            ['id' => 'bilan', 'icon' => 'plug-zap', 'nom' => __('Bilan énergétique'), 'sous_titre' => __('Consommation journalière de vos appareils, en Wh et en Ah.')],
            ['id' => 'batterie', 'icon' => 'battery-charging', 'nom' => __('Capacité de batterie'), 'sous_titre' => __('Capacité minimale selon votre besoin et l\'autonomie visée.')],
            ['id' => 'solaire', 'icon' => 'sun', 'nom' => __('Panneaux solaires'), 'sous_titre' => __('Puissance crête nécessaire selon la région et la saison.')],
            ['id' => 'recharge', 'ajout' => '2026-10-05', 'icon' => 'timer', 'nom' => __('Temps de recharge'), 'sous_titre' => __('Durée de recharge par booster, chargeur 230 V ou solaire.')],
            ['id' => 'onduleur', 'ajout' => '2026-10-05', 'icon' => 'unplug', 'nom' => __('Convertisseur 12 V → 230 V'), 'sous_titre' => __('Puissance du convertisseur et courant côté batterie selon vos appareils 230 V.')],
            ['id' => 'eclairage', 'ajout' => '2026-10-08', 'icon' => 'lightbulb', 'nom' => __('Éclairage'), 'sous_titre' => __('Nombre de spots LED, puissance et consommation selon la zone et l\'éclairement visé.')],
            ['id' => 'fusible', 'ajout' => '2026-10-05', 'icon' => 'shield-check', 'nom' => __('Calibre de fusible'), 'sous_titre' => __('Calibre adapté à un circuit, et vérification du câble déjà posé.')],
            ['id' => 'differentiel', 'ajout' => '2026-10-08', 'icon' => 'zap-off', 'nom' => __('Disjoncteur différentiel'), 'sous_titre' => __('Calibre du disjoncteur, différentiel 30 mA et section de câble pour le circuit 230 V.')],
        ], __('Câbles, batterie, solaire, protections : dimensionnez toute l\'installation.')],
        'aeration' => [__('Gaz & aération'), 'wind', [
            ['id' => 'aeration', 'icon' => 'wind', 'nom' => __('Aérations (VASP)'), 'sous_titre' => __('Surfaces minimales NF EN 721 et vérification de vos ouvertures.')],
            ['id' => 'diametre', 'icon' => 'diameter', 'nom' => __('Surface ↔ diamètre'), 'sous_titre' => __('Taille de trou ou nombre de trous pour une surface donnée.')],
            ['id' => 'ventilation', 'ajout' => '2026-10-08', 'icon' => 'fan', 'nom' => __('Ventilation et condensation'), 'sous_titre' => __('Débit d\'air à renouveler, point de rosée et risque de condensation sur les parois.')],
            ['id' => 'chauffage', 'ajout' => '2026-10-08', 'icon' => 'heater', 'nom' => __('Chauffage'), 'sous_titre' => __('Pertes thermiques, puissance du chauffage et consommation de diesel ou de gaz.')],
            ['id' => 'gaz', 'ajout' => '2026-10-05', 'icon' => 'flame', 'nom' => __('Autonomie gaz'), 'sous_titre' => __('Durée d\'une bouteille de gaz selon la cuisine, l\'eau chaude, le chauffage et le frigo.')],
        ], __('Aération, ventilation, chauffage et gaz : l\'air et la sécurité à bord.')],
        'eau' => [__('Eau'), 'droplet', [
            ['id' => 'eau', 'ajout' => '2026-10-08', 'icon' => 'droplet', 'nom' => __('Réserve d\'eau'), 'sous_titre' => __('Volume d\'eau propre à emporter, eaux grises à stocker et poids selon l\'équipage et l\'autonomie.')],
        ], __('Réserves d\'eau propre et eaux grises selon l\'équipage.')],
        'isolation' => [__('Isolation & finitions'), 'paint-roller', [
            ['id' => 'isolant', 'ajout' => '2026-10-05', 'icon' => 'thermometer', 'nom' => __('Revêtement isolant'), 'sous_titre' => __('Quantité d\'Armaflex, de liège (en panneaux ou projeté), de laine de mouton ou de XPS pour isoler le van, avec accessoires.')],
            ['id' => 'feutrine', 'ajout' => '2026-10-05', 'icon' => 'scroll', 'nom' => __('Feutrine & colle'), 'sous_titre' => __('Feutrine à commander pour recouvrir l\'intérieur du van, et colle néoprène nécessaire.')],
        ], __('Isolant, feutrine et colle : les quantités à commander.')],
        'masses' => [__('Masses'), 'weight', [
            ['id' => 'charge', 'icon' => 'weight', 'nom' => __('Charge utile restante'), 'sous_titre' => __('Marge disponible une fois chargé : passagers, eau, gaz, bagages.')],
        ], __('La marge de charge utile une fois le van chargé.')],
    ];
}

/**
 * Grille des outils. Chaque vignette peut porter, en plus de son nom :
 * - un badge « Nouveau » pour la dernière fournée d'outils ajoutés ('ajout' du catalogue, dans
 *   les 2 jours du plus récent et depuis moins de 30 jours) ;
 * - des indicateurs tirés du véhicule actif (consommateurs déjà saisis dans les pièces, charge
 *   utile disponible, calculs enregistrés) ;
 * - l'aperçu du dernier résultat calculé sur cet appareil, ajouté côté navigateur (voir
 *   « Aperçus » dans assets/outils.js).
 */
function outils_index(array $params): void
{
    $thematiques = outils_catalogue();
    $vehiculeId = current_vehicule_id();

    $dernierAjout = '';
    foreach ($thematiques as [, , $outils]) {
        foreach ($outils as $o) {
            $dernierAjout = max($dernierAjout, $o['ajout'] ?? '');
        }
    }
    $seuilNouveau = '';
    if ($dernierAjout !== '' && strtotime($dernierAjout) >= strtotime('-30 days')) {
        $seuilNouveau = date('Y-m-d', strtotime($dernierAjout . ' -2 days'));
    }

    $stmt = db()->prepare('SELECT outil, COUNT(*) AS n FROM outils_sauvegardes WHERE vehicule_id = ? GROUP BY outil');
    $stmt->execute([$vehiculeId]);
    $sauvegardes = array_map('intval', array_column($stmt->fetchAll(), 'n', 'outil'));

    $stmt = db()->prepare('SELECT COUNT(*) FROM pieces WHERE vehicule_id = ? AND conso_w IS NOT NULL AND conso_w > 0');
    $stmt->execute([$vehiculeId]);
    $nbConso = (int)$stmt->fetchColumn();

    $stmt = db()->prepare('SELECT ptac_kg, poids_vide_kg FROM vehicules WHERE id = ?');
    $stmt->execute([$vehiculeId]);
    $vehicule = $stmt->fetch() ?: [];

    // Indicateurs par outil : [texte, ton (ok / warn / danger / null)].
    $indicateurs = [];
    if ($nbConso > 0) {
        $texte = _nf('%d consommateur dans vos pièces', '%d consommateurs dans vos pièces', $nbConso);
        $indicateurs['bilan'][] = [$texte, null];
    }
    if (!empty($vehicule['ptac_kg']) && !empty($vehicule['poids_vide_kg'])) {
        $chargeUtile = (float)$vehicule['ptac_kg'] - (float)$vehicule['poids_vide_kg'];
        $dispo = $chargeUtile - poids_ajoute_total($vehiculeId);
        $ton = $dispo < 0 ? 'danger' : ($dispo < $chargeUtile * 0.1 ? 'warn' : 'ok');
        $indicateurs['charge'][] = [__f('%s avant chargement', ($dispo > 0 ? '+' : '') . str_replace(' ', "\u{202F}", format_number(unit_val('mass', $dispo), 0)) . ' ' . unit_label('mass')), $ton];
    }
    foreach ($sauvegardes as $outil => $n) {
        $indicateurs[$outil][] = [_nf('%d calcul enregistré', '%d calculs enregistrés', $n), null];
    }

    View::render('outils/index', [
        'pageTitle' => __('Outils'),
        'thematiques' => $thematiques,
        'seuilNouveau' => $seuilNouveau,
        'indicateurs' => $indicateurs,
    ]);
}

/**
 * Page dédiée d'un calculateur. Le contrôleur ne fournit que les données déjà connues du véhicule
 * actif (PTAC, poids à vide, poids des aménagements), utiles pour pré-remplir le calcul de charge
 * utile ; tout le reste est calculé côté navigateur.
 */
function outils_show(array $params): void
{
    $id = $params['id'] ?? '';
    // La check-list VASP a d'abord été un outil, avant de devenir une fonctionnalité à part
    // (voir VaspController.php) : les anciens liens y mènent toujours.
    if ($id === 'vasp') {
        redirect('/homologation');
    }
    $outil = null;
    $theme = '';
    foreach (outils_catalogue() as $ancre => [, , $outils]) {
        foreach ($outils as $o) {
            if ($o['id'] === $id) {
                $outil = $o;
                $theme = $ancre;
                break 2;
            }
        }
    }
    if (!$outil) {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => __('Page introuvable')]);
        return;
    }

    $vehiculeId = current_vehicule_id();
    $stmt = db()->prepare('SELECT ptac_kg, poids_vide_kg, longueur_hors_tout_m, largeur_hors_tout_m, nom_van, marque, modele, gabarit FROM vehicules WHERE id = ?');
    $stmt->execute([$vehiculeId]);
    $vehicule = $stmt->fetch() ?: [];
    $vehiculeNom = $vehicule ? vehicule_label($vehicule) : __('votre véhicule');

    // Dimensions intérieures (zone de chargement) du gabarit, quand le constructeur les publie —
    // reprises par "Feutrine & colle". Sans entrée dans VEHICULE_DIMENSIONS, null : l'utilisateur
    // saisit lui-même ses cotes.
    $dimensionsUtiles = $vehicule
        ? (vehicule_dimensions_lookup($vehicule['marque'] ?? null, $vehicule['modele'] ?? null, $vehicule['gabarit'] ?? null)['utile'] ?? null)
        : null;

    // "Section de câble" propose d'ajouter directement le câble (rouge/noir) et le fusible
    // calculés à Pièces & coûts (voir la section Matériel dans views/outils/show.php), rangés sans
    // demander la catégorie : on est déjà dans la thématique Électricité, elle est donc déduite
    // automatiquement (par nom, ou la première catégorie à défaut).
    // Même principe pour "Capacité de batterie" (batterie dimensionnée), "Panneaux solaires"
    // (panneaux et régulateur de charge), "Temps de recharge" (booster, chargeur 230 V),
    // "Convertisseur 12 V → 230 V" (convertisseur, fusible) et "Calibre de fusible".
    // "Feutrine & colle" (feutrine, colle néoprène) et "Revêtement isolant" (isolant, accessoires)
    // proposent la même chose, rangée dans Finitions et Isolation (catégories créées par défaut).
    // Les catégories par défaut se reconnaissent par leur clé (Vocab::is : « Électricité » comme
    // « Electrical »), la base étant dans la langue choisie à l'installation ; la recherche par mot
    // reste le repli pour une catégorie renommée par l'utilisateur.
    $categorieDefautId = null;
    $clesCategorie = ['cat_electrical'];
    $motsCategorie = null;
    if (in_array($outil['id'], ['cable', 'batterie', 'solaire', 'recharge', 'onduleur', 'fusible', 'eclairage', 'differentiel'], true)) {
        $motsCategorie = ['lectri'];
    } elseif ($outil['id'] === 'eau') {
        $motsCategorie = ['plomb'];
        $clesCategorie = ['cat_plumbing'];
    } elseif ($outil['id'] === 'feutrine') {
        $motsCategorie = ['finition', 'isol'];
        $clesCategorie = ['cat_finishes', 'cat_insulation'];
    } elseif ($outil['id'] === 'isolant') {
        $motsCategorie = ['isol'];
        $clesCategorie = ['cat_insulation'];
    }
    // Nom proposé dans l'invite « Créez une catégorie … » : celui de la langue des données.
    $categorieAttendue = Vocab::term($clesCategorie[0], Vocab::dataLang());
    if ($motsCategorie) {
        $categories = db()->query('SELECT id, nom FROM categories ORDER BY ordre')->fetchAll();
        foreach ($clesCategorie as $cle) {
            foreach ($categories as $c) {
                if (Vocab::is($c['nom'], $cle)) {
                    $categorieDefautId = (int)$c['id'];
                    break 2;
                }
            }
        }
        if ($categorieDefautId === null) {
            foreach ($motsCategorie as $mot) {
                foreach ($categories as $c) {
                    if (mb_stripos($c['nom'], $mot) !== false) {
                        $categorieDefautId = (int)$c['id'];
                        break 2;
                    }
                }
            }
        }
        if ($categorieDefautId === null && $categories) {
            $categorieDefautId = (int)$categories[0]['id'];
        }
    }

    // Consommateurs électriques déjà saisis dans Pièces & coûts (consommation en W renseignée, voir
    // pieces.conso_w) : en tête du catalogue de consommateurs (W ↔ A, section de câble) et repris
    // automatiquement dans le bilan énergétique. Fournis à toutes les pages d'outils, pas seulement
    // au bilan : batterie et solaire recalculent eux aussi le total du bilan pour s'y synchroniser.
    $consoStmt = db()->prepare('SELECT * FROM pieces
        WHERE vehicule_id = ? AND conso_w IS NOT NULL AND conso_w > 0
        ORDER BY nom');
    $consoStmt->execute([$vehiculeId]);
    $consoPiecesCompletes = $consoStmt->fetchAll();

    // Bilan : chaque consommateur issu des pièces s'ouvre en popover d'édition (même formulaire que
    // /pieces, voir views/pieces/_form.php), d'où les pièces complètes, catégories et statuts.
    $edition = [];
    if ($outil['id'] === 'bilan' && $consoPiecesCompletes) {
        $edition = [
            'pieces' => $consoPiecesCompletes,
            'categories' => db()->query('SELECT id, nom FROM categories ORDER BY ordre')->fetchAll(),
            'statuts' => listes_valeurs('statut_piece'),
        ];
    }

    $consoPieces = array_map(fn($p) => [
        'id' => (int)$p['id'],
        'nom' => (string)$p['nom'],
        'qte' => (float)$p['quantite'] > 0 ? (float)$p['quantite'] : 1.0,
        'w' => (float)$p['conso_w'],
    ], $consoPiecesCompletes);

    // Calculs nommés du bloc « Sauvegarder », propres au véhicule actif (voir outils_sauvegarde_create()).
    $sauvegardes = [];
    if ($vehiculeId) {
        $sStmt = db()->prepare('SELECT id, nom, donnees, created_at FROM outils_sauvegardes
            WHERE vehicule_id = ? AND outil = ? ORDER BY created_at DESC, id DESC');
        $sStmt->execute([$vehiculeId, $outil['id']]);
        foreach ($sStmt->fetchAll() as $r) {
            $d = json_decode((string)$r['donnees'], true);
            if (!is_array($d)) {
                continue;
            }
            $sauvegardes[] = [
                'id' => (int)$r['id'],
                'nom' => (string)$r['nom'],
                'savedAt' => date('c', strtotime((string)$r['created_at'])),
                'fields' => $d['fields'] ?? new stdClass(),
                'rows' => $d['rows'] ?? null,
                'bilanPieces' => $d['bilanPieces'] ?? null,
            ];
        }
    }

    View::render('outils/show', [
        'pageTitle' => $outil['nom'],
        'outil' => $outil,
        'theme' => $theme,
        'ptac' => !empty($vehicule['ptac_kg']) ? (int)$vehicule['ptac_kg'] : null,
        'poidsVide' => !empty($vehicule['poids_vide_kg']) ? (int)$vehicule['poids_vide_kg'] : null,
        'longueurHorsTout' => !empty($vehicule['longueur_hors_tout_m']) ? (float)$vehicule['longueur_hors_tout_m'] : null,
        'largeurHorsTout' => !empty($vehicule['largeur_hors_tout_m']) ? (float)$vehicule['largeur_hors_tout_m'] : null,
        'vehiculeNom' => $vehiculeNom,
        'dimensionsUtiles' => $dimensionsUtiles,
        'poidsAjoute' => round(poids_ajoute_total($vehiculeId), 1),
        'categorieDefautId' => $categorieDefautId,
        'categorieAttendue' => $categorieAttendue,
        'consoPieces' => $consoPieces,
        'sauvegardes' => $sauvegardes,
        'edition' => $edition,
    ]);
}

/** Réponse JSON des points d'accès « Sauvegarder » (appelés en arrière-plan par assets/outils.js). */
function outils_sauvegarde_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
}

/**
 * Enregistre un calcul nommé (champs, lignes de tableau, pièces du bilan : JSON opaque produit par
 * assets/outils.js) pour l'outil {id} et le véhicule actif. saved_at, facultatif, conserve la date
 * d'origine d'un calcul importé depuis l'ancien stockage du navigateur.
 */
function outils_sauvegarde_create(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $outilId = (string)($params['id'] ?? '');
    $connu = false;
    foreach (outils_catalogue() as [, , $outils]) {
        foreach ($outils as $o) {
            if ($o['id'] === $outilId) {
                $connu = true;
            }
        }
    }
    $nom = mb_substr(trim((string)($_POST['nom'] ?? '')), 0, 60);
    $donnees = (string)($_POST['donnees'] ?? '');
    $decode = json_decode($donnees, true);
    if (!$vehiculeId || !$connu || $nom === '' || strlen($donnees) > 500000 || !is_array($decode)) {
        outils_sauvegarde_json(['ok' => false], 400);
        return;
    }

    $ts = strtotime((string)($_POST['saved_at'] ?? ''));
    if ($ts === false || $ts < strtotime('2000-01-01') || $ts > time() + 86400) {
        $ts = time();
    }
    $stmt = db()->prepare('INSERT INTO outils_sauvegardes (vehicule_id, outil, nom, donnees, created_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$vehiculeId, $outilId, $nom, $donnees, date('Y-m-d H:i:s', $ts)]);

    outils_sauvegarde_json(['ok' => true, 'id' => (int)db()->lastInsertId(), 'savedAt' => date('c', $ts)]);
}

/** Renomme un calcul enregistré — seulement s'il appartient au véhicule actif. */
function outils_sauvegarde_rename(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $nom = mb_substr(trim((string)($_POST['nom'] ?? '')), 0, 60);
    if (!$vehiculeId || $nom === '') {
        outils_sauvegarde_json(['ok' => false], 400);
        return;
    }
    $stmt = db()->prepare('UPDATE outils_sauvegardes SET nom = ? WHERE id = ? AND vehicule_id = ?');
    $stmt->execute([$nom, (int)($params['id'] ?? 0), $vehiculeId]);
    $existe = db()->prepare('SELECT COUNT(*) FROM outils_sauvegardes WHERE id = ? AND vehicule_id = ?');
    $existe->execute([(int)($params['id'] ?? 0), $vehiculeId]);
    if (!(int)$existe->fetchColumn()) {
        outils_sauvegarde_json(['ok' => false], 404);
        return;
    }
    outils_sauvegarde_json(['ok' => true, 'nom' => $nom]);
}

/** Supprime un calcul enregistré — seulement s'il appartient au véhicule actif. */
function outils_sauvegarde_delete(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    if (!$vehiculeId) {
        outils_sauvegarde_json(['ok' => false], 400);
        return;
    }
    $stmt = db()->prepare('DELETE FROM outils_sauvegardes WHERE id = ? AND vehicule_id = ?');
    $stmt->execute([(int)($params['id'] ?? 0), $vehiculeId]);
    outils_sauvegarde_json(['ok' => true]);
}
