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
    echo __f('Seed terminé : %d tâches, %d pièces, %d livraisons, %d phases.', $stats['tasks'], $stats['pieces'], $stats['livraisons'], $stats['phases']) . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, __('Erreur seed : ') . $e->getMessage() . "\n");
    exit(1);
}
