<?php

require_once __DIR__ . '/src/helpers.php';

// Site pas encore installé (pas de .env, ou admin pas encore créé) : renvoie vers
// l'installateur plutôt que de planter sur la connexion à une base non configurée.
// Vérification minimale et autonome — bootstrap.php n'est pas encore sûr d'être utilisable.
$envFile = __DIR__ . '/.env';
$envValues = [];
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $envValues[trim($key)] = trim($value);
    }
}
if (empty($envValues['DB_DATABASE']) || empty($envValues['ADMIN_EMAIL']) || empty($envValues['ADMIN_PASSWORD_HASH'])) {
    redirect('/install.php');
}

require_once __DIR__ . '/src/bootstrap.php';

require_once __DIR__ . '/src/Controllers/AuthController.php';
require_once __DIR__ . '/src/Controllers/DashboardController.php';
require_once __DIR__ . '/src/Controllers/PhaseController.php';
require_once __DIR__ . '/src/Controllers/TaskController.php';
require_once __DIR__ . '/src/Controllers/PieceController.php';
require_once __DIR__ . '/src/Controllers/LivraisonController.php';
require_once __DIR__ . '/src/Controllers/MassesController.php';
require_once __DIR__ . '/src/Controllers/VaspController.php';
require_once __DIR__ . '/src/Controllers/OutilsController.php';
require_once __DIR__ . '/src/Controllers/MenuiserieController.php';
require_once __DIR__ . '/src/Controllers/GalerieController.php';
require_once __DIR__ . '/src/Controllers/SignetController.php';
require_once __DIR__ . '/src/Controllers/BlocNotesController.php';
require_once __DIR__ . '/src/Controllers/RoiController.php';
require_once __DIR__ . '/src/Controllers/SettingsController.php';
require_once __DIR__ . '/src/Controllers/VehiculeController.php';
require_once __DIR__ . '/src/Controllers/AideController.php';

$router = new Router();

$router->get('/login', 'auth_login_show');
$router->post('/login', 'auth_login_submit');
$router->post('/logout', 'auth_logout');
$router->get('/mot-de-passe-oublie', 'auth_forgot_password_show');
$router->post('/mot-de-passe-oublie', 'auth_forgot_password_submit');
$router->get('/reinitialiser-mot-de-passe', 'auth_reset_password_show');
$router->post('/reinitialiser-mot-de-passe', 'auth_reset_password_submit');

$router->get('/', 'dashboard_index');

$router->get('/phases', 'phase_index');
$router->post('/phases', 'phase_create');
$router->post('/phases/reordonner', 'phase_reorder');
$router->get('/phases/{id}/edit', 'phase_edit');
$router->post('/phases/{id}/statut', 'phase_update_statut');
$router->post('/phases/{id}/dates', 'phase_update_dates');
$router->post('/phases/{id}/gantt-dates', 'phase_gantt_dates');
$router->post('/phases/{id}', 'phase_update');
$router->post('/phases/{id}/delete', 'phase_delete');

$router->get('/taches', 'task_index');
$router->post('/taches', 'task_create');
$router->get('/taches/{id}/edit', 'task_edit');
$router->post('/taches/{id}/statut', 'task_update_statut');
$router->post('/taches/{id}/priorite', 'task_update_priorite');
$router->post('/taches/{id}/dates', 'task_update_dates');
$router->post('/taches/{id}/gantt-dates', 'task_gantt_dates');
$router->post('/taches/{id}/gantt-attributs', 'task_gantt_attributs');
$router->post('/taches/{id}/gantt-supprimer', 'task_gantt_supprimer');
$router->post('/taches/{id}/alerte/reporter', 'task_alerte_snooze');
$router->post('/taches/{id}/alerte/desactiver', 'task_alerte_desactiver');
$router->post('/taches/{id}', 'task_update');
$router->post('/taches/{id}/delete', 'task_delete');

$router->get('/pieces', 'piece_index');
$router->post('/pieces/extraire', 'piece_extraire');
$router->post('/pieces', 'piece_create');
$router->get('/pieces/{id}/edit', 'piece_edit');
$router->post('/pieces/{id}/statut', 'piece_update_statut');
$router->post('/pieces/{id}/paye', 'piece_update_paye');
$router->post('/pieces/{id}/poids', 'piece_update_poids');
$router->post('/pieces/{id}/poids-exclu', 'piece_update_poids_exclu');
$router->post('/pieces/{id}', 'piece_update');
$router->post('/pieces/{id}/delete', 'piece_delete');

$router->get('/livraisons', 'livraison_index');
$router->post('/livraisons', 'livraison_create');
$router->get('/livraisons/{id}/edit', 'livraison_edit');
$router->post('/livraisons/{id}/statut', 'livraison_update_statut');
$router->post('/livraisons/{id}/dates', 'livraison_update_dates');
$router->post('/livraisons/{id}', 'livraison_update');
$router->post('/livraisons/{id}/delete', 'livraison_delete');

$router->get('/repartition-masses', 'masses_index');

$router->get('/homologation', 'vasp_index');
$router->post('/homologation/enregistrer', 'vasp_save');

$router->get('/outils', 'outils_index');
$router->get('/outils/{id}', 'outils_show');
$router->post('/outils/{id}/sauvegardes', 'outils_sauvegarde_create');
$router->post('/outils/sauvegardes/{id}/supprimer', 'outils_sauvegarde_delete');
$router->post('/outils/sauvegardes/{id}/renommer', 'outils_sauvegarde_rename');

$router->get('/menuiserie', 'menuiserie_index');
$router->post('/menuiserie/panneaux', 'menuiserie_panneaux_save');
$router->post('/menuiserie/decoupes', 'menuiserie_decoupes_save');
$router->post('/menuiserie/panneaux/{id}/synchroniser', 'menuiserie_panneau_synchroniser');
$router->post('/menuiserie/debits', 'menuiserie_debit_valider');
$router->post('/menuiserie/debits/{id}/annuler', 'menuiserie_debit_annuler');
$router->post('/menuiserie/reglages', 'menuiserie_reglages_save');
$router->post('/menuiserie/masse', 'menuiserie_masse_envoyer');
$router->post('/menuiserie/taches', 'menuiserie_tache_create');
$router->post('/menuiserie/calepinages', 'menuiserie_calepinage_save');
$router->get('/menuiserie/calepinages/{id}', 'menuiserie_calepinage_get');
$router->post('/menuiserie/calepinages/{id}/supprimer', 'menuiserie_calepinage_delete');
$router->post('/menuiserie/calepinages/{id}/renommer', 'menuiserie_calepinage_rename');

$router->get('/bloc-notes', 'pb_index');
$router->post('/bloc-notes/listes', 'pb_liste_create');
$router->post('/bloc-notes/listes/{id}/titre', 'pb_liste_titre');
$router->post('/bloc-notes/listes/{id}/delete', 'pb_liste_delete');
$router->post('/bloc-notes/listes/{id}/options', 'pb_liste_options');
$router->post('/bloc-notes/listes/{id}/dupliquer', 'pb_liste_dupliquer');
$router->post('/bloc-notes/listes/{id}/rappel-ok', 'pb_liste_rappel_ok');
$router->post('/bloc-notes/listes/{id}/items', 'pb_item_create');
$router->post('/bloc-notes/listes/{id}/ordre', 'pb_items_ordre');
$router->post('/bloc-notes/listes/{id}/images', 'pb_image_upload');
$router->post('/bloc-notes/images/{id}/delete', 'pb_image_delete');
$router->post('/bloc-notes/items/{id}/texte', 'pb_item_texte');
$router->post('/bloc-notes/items/{id}/fait', 'pb_item_fait');
$router->post('/bloc-notes/items/{id}/delete', 'pb_item_delete');
$router->post('/bloc-notes/items/{id}/vers-tache', 'pb_item_vers_tache');
$router->post('/bloc-notes/items/{id}/vers-piece', 'pb_item_vers_piece');

$router->get('/galerie', 'galerie_index');
$router->post('/galerie', 'galerie_upload');
$router->post('/galerie/supprimer-selection', 'galerie_delete_selection');
$router->post('/galerie/modifier-selection', 'galerie_bulk_update');
$router->post('/galerie/{id}', 'galerie_update');
$router->post('/galerie/{id}/delete', 'galerie_delete');
$router->post('/galerie/{id}/favori', 'galerie_favori');

$router->get('/signets', 'signet_index');
$router->post('/signets/extraire', 'signet_extraire');
$router->post('/signets', 'signet_create');
$router->post('/signets/{id}', 'signet_update');
$router->post('/signets/{id}/delete', 'signet_delete');
$router->post('/signets/{id}/statut', 'signet_update_statut');
$router->post('/signets/{id}/epingle', 'signet_toggle_epingle');
$router->post('/signets/{id}/categorie', 'signet_update_categorie');

$router->get('/roi', 'roi_index');
$router->post('/roi/hypotheses', 'roi_update_hypotheses');
$router->post('/roi/scenarios', 'roi_scenario_create');
$router->get('/roi/scenarios/{id}/edit', 'roi_scenario_edit');
$router->post('/roi/scenarios/{id}', 'roi_scenario_update');
$router->post('/roi/scenarios/{id}/delete', 'roi_scenario_delete');

$router->get('/aide', 'aide_index');

$router->get('/parametres', 'settings_index');
$router->post('/parametres/mot-de-passe', 'admin_password_update');
$router->post('/parametres/email', 'admin_email_update');
$router->post('/parametres/email/confirmer', 'admin_email_confirm');
$router->post('/parametres/email/annuler', 'admin_email_cancel');
$router->post('/parametres/categories', 'categorie_create');
$router->post('/parametres/enregistrer-listes', 'parametres_listes_save');
$router->post('/parametres/categories/reordonner', 'categorie_reorder');
$router->post('/parametres/categories/{id}', 'categorie_update');
$router->post('/parametres/categories/{id}/delete', 'categorie_delete');
$router->post('/parametres/listes', 'liste_valeur_create');
$router->post('/parametres/listes/reordonner', 'liste_valeur_reorder');
$router->post('/parametres/listes/{id}', 'liste_valeur_update');
$router->post('/parametres/listes/{id}/delete', 'liste_valeur_delete');
$router->post('/parametres/demo/charger', 'demo_data_load_action');
$router->post('/parametres/demo/supprimer', 'demo_data_clear_action');
$router->post('/parametres/demo/recharger', 'demo_data_reload_action');
$router->post('/parametres/regional', 'regional_update');
$router->post('/parametres/personnalisation', 'personnalisation_update');
$router->post('/parametres/personnalisation/reinitialiser', 'personnalisation_reset');
$router->post('/parametres/maj/uploader', 'maj_uploader');
$router->post('/parametres/maj/verifier', 'maj_verifier');
$router->post('/parametres/maj/installer', 'maj_installer');
$router->post('/parametres/maj/appliquer', 'maj_appliquer');
$router->post('/parametres/maj/supprimer', 'maj_supprimer');

$router->get('/vehicule/nouveau', 'vehicule_new_show');
$router->post('/vehicule/nouveau', 'vehicule_new_create');
$router->get('/vehicule/activer/{id}', 'vehicule_activer');
$router->get('/vehicule/decoder-vin', 'vehicule_decode_vin');
$router->get('/vehicule/{id}/edit', 'vehicule_edit');
$router->post('/vehicule/{id}', 'vehicule_update');
$router->post('/vehicule/{id}/delete', 'vehicule_delete');
$router->post('/vehicule/{id}/photo/supprimer', 'vehicule_photo_remove');
$router->post('/vehicule/{id}/kilometrage', 'kilometrage_create');
$router->post('/kilometrage/{id}', 'kilometrage_update');
$router->post('/kilometrage/{id}/delete', 'kilometrage_delete');

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
    if ($path === '') {
        $path = '/';
    }
}
$method = $_SERVER['REQUEST_METHOD'];

// Favicon coloré aux couleurs personnalisées du site (voir render_favicon_svg()) : servi avant
// les vérifications d'authentification/onboarding ci-dessous, un favicon étant demandé par le
// navigateur même sur la page de connexion ou avant qu'un véhicule existe.
if ($path === '/favicon.svg') {
    header('Content-Type: image/svg+xml');
    echo render_favicon_svg();
    exit;
}

// Catalogue de traduction + réglages de format pour le navigateur (voir assets/i18n.js) : servi
// avant l'authentification, car la page de connexion en a aussi besoin.
if ($path === '/i18n-data.js') {
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: public, max-age=31536000, immutable');
    echo 'window.I18N_DATA=' . json_encode(I18n::jsConfig(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';';
    exit;
}

// Appli installable (PWA) : manifeste et service worker, servis avant l'authentification (le navigateur les
// demande sans session). Le service worker doit être à la racine de l'appli pour couvrir toutes les pages ;
// son contenu vient de assets/sw.js, avec la version, le préfixe de sous-dossier et les textes substitués.
if (preg_match('~^/pwa-icon-([a-z0-9-]+)\.png$~', $path, $iconMatch)) {
    $png = pwa_icon_png($iconMatch[1]);
    if ($png === null) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=31536000, immutable'); // l'adresse change avec la couleur (?v=)
    echo $png;
    exit;
}
if ($path === '/manifest.webmanifest') {
    $theme = theme_colors();
    // Écran de démarrage (Android) : fond = couleur principale, icône « any » = logo vertical (blanc ou noir selon le contraste).
    $icone = fn(string $nom) => base_path() . '/pwa-icon-' . $nom . '.png?v=' . pwa_theme_version();
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: no-cache');
    echo json_encode([
        // Identité de l'appli installée : à changer (« pwa=2 », « pwa=3 »…) seulement si un téléphone s'obstine à garder
        // l'ancienne icône ou les anciennes couleurs après une réinstallation ; il faut alors réinstaller l'appli.
        'id' => base_path() . '/?pwa=2',
        'name' => APP_NAME,
        'short_name' => APP_NAME,
        'lang' => I18n::htmlLang(),
        'start_url' => base_path() . '/?pwa=2',
        'scope' => base_path() . '/',
        'display' => 'standalone',
        'background_color' => $theme['primary'],
        'theme_color' => $theme['primary'],
        'icons' => [
            ['src' => $icone('icon-192'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $icone('icon-512'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $icone('maskable-512'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if ($path === '/sw.js') {
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: no-cache');
    $js = (string)file_get_contents(__DIR__ . '/assets/sw.js');
    $textes = [
        '__VERSION__' => APP_VERSION . '-' . substr(md5($js), 0, 8),
        '__BASE__' => base_path(),
        '__OFFLINE_TITLE__' => __('Hors connexion'),
        '__OFFLINE_TEXT__' => __('Cette page n\'a pas été mise de côté. Seuls le Bloc-notes, les Tâches et les Outils sont consultables hors connexion.'),
        '__OFFLINE_LINK__' => __('Ouvrir le Bloc-notes'),
    ];
    echo strtr($js, array_map(fn($t) => str_replace(["\\", "'", '<', '>'], ["\\\\", "\\'", '&lt;', '&gt;'], $t), $textes));
    exit;
}

$publicPaths = ['/login', '/mot-de-passe-oublie', '/reinitialiser-mot-de-passe'];
if (!in_array($path, $publicPaths, true) && !Auth::check()) {
    redirect('/login');
}

$onboardingExempt = str_starts_with($path, '/vehicule') || $path === '/logout'
    || $path === '/parametres/demo/charger' || $path === '/parametres/demo/supprimer';
if (Auth::check() && !$onboardingExempt) {
    $aucunVehicule = (int)db()->query('SELECT COUNT(*) AS c FROM vehicules')->fetch()['c'] === 0;
    if ($aucunVehicule) {
        redirect('/vehicule/nouveau?onboarding=1');
    }
}

$router->dispatch($method, $path);
