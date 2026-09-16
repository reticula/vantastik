<?php

/**
 * Charge les données d'exemple dans une base vide. Usage : php database/seed.php
 * (la même action est aussi disponible depuis la page Paramètres de l'appli)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/DemoData.php';

try {
    ensure_listes_valeurs_seeded(db());
    ensure_categories_seeded(db());
    $stats = load_demo_data(db());
    echo "Seed terminé : {$stats['tasks']} tâches, {$stats['pieces']} pièces, "
        . "{$stats['livraisons']} livraisons, {$stats['phases']} phases.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Erreur seed : ' . $e->getMessage() . "\n");
    exit(1);
}
