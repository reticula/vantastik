<?php

/**
 * Page Aide : documentation statique du fonctionnement de chaque page de l'application (voir
 * views/aide/index.php). Aucune donnée à charger — le contenu est entièrement dans la vue.
 */
function aide_index(array $params): void
{
    View::render('aide/index', [
        'pageTitle' => __('Aide'),
    ]);
}
