<?php

function couts_index(array $params): void
{
    $stmt = db()->prepare("SELECT c.nom AS label, c.couleur,
            COALESCE(SUM(p.quantite * p.cout_unit_prevu), 0) AS prevu,
            COALESCE(SUM(p.quantite * p.cout_unit_reel), 0) AS reel,
            COUNT(p.cout_unit_reel) AS reel_count
        FROM categories c
        LEFT JOIN pieces p ON p.categorie_id = c.id AND p.vehicule_id = ?
        GROUP BY c.id, c.nom, c.couleur
        HAVING prevu > 0 OR reel > 0
        ORDER BY prevu DESC");
    $stmt->execute([current_vehicule_id()]);
    $rows = $stmt->fetchAll();

    $totalPrevu = array_sum(array_column($rows, 'prevu'));
    $totalReel = array_sum(array_column($rows, 'reel'));
    $totalReelCount = array_sum(array_column($rows, 'reel_count'));

    View::render('couts/index', [
        'pageTitle' => __('Coûts par poste'),
        'rows' => $rows,
        'totalPrevu' => $totalPrevu,
        'totalReel' => $totalReel,
        'totalReelCount' => $totalReelCount,
    ]);
}
