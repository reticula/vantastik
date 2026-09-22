<?php

/**
 * Page Outils : calculateurs d'aménagement (électricité, gaz/aération, masses), rangés en cartes
 * par catégorie. Tous les calculs tournent côté navigateur (voir assets/outils.js) — rien n'est
 * enregistré en base, seules les valeurs saisies sont mémorisées localement par le navigateur.
 * Le contrôleur se contente de fournir les données déjà connues du véhicule actif (PTAC, poids
 * à vide, poids des aménagements) pour pré-remplir le calcul de charge utile.
 */
function outils_index(array $params): void
{
    $vehiculeId = current_vehicule_id();

    $stmt = db()->prepare('SELECT ptac_kg, poids_vide_kg FROM vehicules WHERE id = ?');
    $stmt->execute([$vehiculeId]);
    $vehicule = $stmt->fetch() ?: [];

    View::render('outils/index', [
        'pageTitle' => 'Outils',
        'ptac' => !empty($vehicule['ptac_kg']) ? (int)$vehicule['ptac_kg'] : null,
        'poidsVide' => !empty($vehicule['poids_vide_kg']) ? (int)$vehicule['poids_vide_kg'] : null,
        'poidsAjoute' => round(poids_ajoute_total($vehiculeId), 1),
    ]);
}
