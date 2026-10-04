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
        'electricite' => ['Électricité', 'zap', [
            ['id' => 'wva', 'icon' => 'zap', 'nom' => 'Convertisseur W ↔ A', 'sous_titre' => 'Passer de la puissance à l\'intensité, en 12, 24 ou 230 V.'],
            ['id' => 'cable', 'icon' => 'cable', 'nom' => 'Section de câble', 'sous_titre' => 'Section conseillée selon l\'intensité et la longueur, avec le fusible adapté.'],
            ['id' => 'bilan', 'icon' => 'plug-zap', 'nom' => 'Bilan énergétique', 'sous_titre' => 'Consommation journalière de vos appareils, en Wh et en Ah.'],
            ['id' => 'batterie', 'icon' => 'battery-charging', 'nom' => 'Capacité de batterie', 'sous_titre' => 'Capacité minimale selon votre besoin et l\'autonomie visée.'],
            ['id' => 'solaire', 'icon' => 'sun', 'nom' => 'Panneaux solaires', 'sous_titre' => 'Puissance crête nécessaire selon la région et la saison.'],
            ['id' => 'recharge', 'icon' => 'timer', 'nom' => 'Temps de recharge', 'sous_titre' => 'Durée de recharge par booster, chargeur 230 V ou solaire.'],
            ['id' => 'onduleur', 'icon' => 'power', 'nom' => 'Convertisseur 12 V → 230 V', 'sous_titre' => 'Puissance du convertisseur et courant côté batterie selon vos appareils 230 V.'],
            ['id' => 'fusible', 'icon' => 'shield-check', 'nom' => 'Calibre de fusible', 'sous_titre' => 'Calibre adapté à un circuit, et vérification du câble déjà posé.'],
        ]],
        'masses' => ['Masses', 'weight', [
            ['id' => 'charge', 'icon' => 'weight', 'nom' => 'Charge utile restante', 'sous_titre' => 'Marge disponible une fois chargé : passagers, eau, gaz, bagages.'],
        ]],
        'aeration' => ['Gaz & aération', 'wind', [
            ['id' => 'aeration', 'icon' => 'wind', 'nom' => 'Aérations (VASP)', 'sous_titre' => 'Surfaces minimales NF EN 721 et vérification de vos ouvertures.'],
            ['id' => 'diametre', 'icon' => 'diameter', 'nom' => 'Surface ↔ diamètre', 'sous_titre' => 'Taille de trou ou nombre de trous pour une surface donnée.'],
        ]],
    ];
}

function outils_index(array $params): void
{
    View::render('outils/index', [
        'pageTitle' => 'Outils',
        'thematiques' => outils_catalogue(),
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
    foreach (outils_catalogue() as [, , $outils]) {
        foreach ($outils as $o) {
            if ($o['id'] === $id) {
                $outil = $o;
                break 2;
            }
        }
    }
    if (!$outil) {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'Page introuvable']);
        return;
    }

    $vehiculeId = current_vehicule_id();
    $stmt = db()->prepare('SELECT ptac_kg, poids_vide_kg, longueur_hors_tout_m, largeur_hors_tout_m, nom_van, marque, modele FROM vehicules WHERE id = ?');
    $stmt->execute([$vehiculeId]);
    $vehicule = $stmt->fetch() ?: [];
    $vehiculeNom = $vehicule ? vehicule_label($vehicule) : 'votre véhicule';

    // "Section de câble" propose d'ajouter directement le câble (rouge/noir) et le fusible
    // calculés à Pièces & coûts (voir la section Matériel dans views/outils/show.php), rangés sans
    // demander la catégorie : on est déjà dans la thématique Électricité, elle est donc déduite
    // automatiquement (par nom, ou la première catégorie à défaut).
    // Même principe pour "Capacité de batterie" (batterie dimensionnée), "Panneaux solaires"
    // (panneaux et régulateur de charge), "Temps de recharge" (booster, chargeur 230 V),
    // "Convertisseur 12 V → 230 V" (convertisseur, fusible) et "Calibre de fusible".
    $categorieDefautId = null;
    if (in_array($outil['id'], ['cable', 'batterie', 'solaire', 'recharge', 'onduleur', 'fusible'], true)) {
        $categories = db()->query('SELECT id, nom FROM categories ORDER BY ordre')->fetchAll();
        foreach ($categories as $c) {
            if (mb_stripos($c['nom'], 'lectri') !== false) {
                $categorieDefautId = (int)$c['id'];
                break;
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

    View::render('outils/show', [
        'pageTitle' => $outil['nom'],
        'outil' => $outil,
        'ptac' => !empty($vehicule['ptac_kg']) ? (int)$vehicule['ptac_kg'] : null,
        'poidsVide' => !empty($vehicule['poids_vide_kg']) ? (int)$vehicule['poids_vide_kg'] : null,
        'longueurHorsTout' => !empty($vehicule['longueur_hors_tout_m']) ? (float)$vehicule['longueur_hors_tout_m'] : null,
        'largeurHorsTout' => !empty($vehicule['largeur_hors_tout_m']) ? (float)$vehicule['largeur_hors_tout_m'] : null,
        'vehiculeNom' => $vehiculeNom,
        'poidsAjoute' => round(poids_ajoute_total($vehiculeId), 1),
        'categorieDefautId' => $categorieDefautId,
        'consoPieces' => $consoPieces,
        'edition' => $edition,
    ]);
}
