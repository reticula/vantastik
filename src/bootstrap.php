<?php

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/View.php';
require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/RememberMe.php';
require_once __DIR__ . '/PasswordReset.php';
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/LoginThrottle.php';
require_once __DIR__ . '/Flash.php';
require_once __DIR__ . '/Charts.php';
require_once __DIR__ . '/Router.php';
require_once __DIR__ . '/DemoData.php';
require_once __DIR__ . '/Migrations.php';
require_once __DIR__ . '/VehiculeDimensions.php';
require_once __DIR__ . '/Vin.php';
require_once __DIR__ . '/UpdateManager.php';

// En production, n'affiche jamais les erreurs PHP brutes (traces, chemins, éventuels
// identifiants de connexion) : elles sont journalisées côté serveur, et l'utilisateur
// voit une page générique.
if (getenv('APP_ENV') === 'production') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    set_exception_handler(function (Throwable $e): void {
        error_log((string)$e);
        http_response_code(500);
        echo __('Une erreur est survenue. Merci de réessayer, ou de vérifier les journaux du serveur si le problème persiste.');
    });
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('van_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => request_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

RememberMe::resume();

ensure_listes_valeurs_seeded(db());
// ensure_categories_seeded() n'est PAS appelée ici (contrairement à ensure_listes_valeurs_seeded,
// qui ne fait rien si la table n'est pas vide) : elle réinsère par nom via INSERT IGNORE, donc
// l'appeler à chaque requête ressuscitait silencieusement toute catégorie par défaut qu'on venait
// de supprimer. Elle reste appelée une fois à l'installation (install.php) et lors du chargement
// du van d'exemple (DemoData.php), les deux seuls moments où ces catégories doivent réapparaître.
ensure_fournisseur_column_widened(db());
ensure_vehicule_gabarit_column(db());
ensure_vehicule_dimensions_columns(db());
ensure_vehicule_hauteur_column(db());
ensure_pieces_cout_reel_nullable(db());
ensure_pieces_poids_exclu_column(db());
ensure_pieces_conso_w_column(db());
ensure_categories_couleur_column(db());
ensure_livraison_pieces_table(db());
ensure_statut_piece_en_cours_retire(db());
ensure_statut_livraison_attente_avant_transit(db());
ensure_statut_tache_attente_apres_non_commence(db());
ensure_galerie_favori_column(db());
ensure_galerie_photos_webp(db());
ensure_vehicule_photos_webp(db());
ensure_signets_table(db());
ensure_signets_suivi_columns(db());
ensure_bloc_notes_tables(db());
ensure_listes_options_columns(db());
ensure_kilometrages_table(db());
ensure_tasks_alerte_columns(db());
ensure_tasks_ligne_column(db());
ensure_vasp_checklist_table(db());
ensure_vehicule_homologation_column(db());
ensure_outils_sauvegardes_table(db());
ensure_menuiserie_tables(db());
