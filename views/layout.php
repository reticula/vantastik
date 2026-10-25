<?php
/** @var string $content */
/** @var string|null $pageTitle */

$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = base_path();
if ($base !== '' && str_starts_with($currentPath, $base)) {
    $currentPath = substr($currentPath, strlen($base));
}
$currentPath = rtrim($currentPath, '/');
if ($currentPath === '') {
    $currentPath = '/';
}

$vehicules = [];
$vehiculeActifId = null;
$updateAvailable = null;
$alertesActives = [];
if (Auth::check()) {
    $vehicules = all_vehicules();
    $vehiculeActifId = current_vehicule_id();
    $updateAvailable = update_available();
    if ($vehiculeActifId) {
        $alertesActives = taches_alertes_actives($vehiculeActifId);
    }
}

$vehiculeEditPath = $vehiculeActifId ? "/vehicule/{$vehiculeActifId}/edit" : '/vehicule/nouveau';

$navItems = [
    '/' => [__('Tableau de bord'), 'layout-dashboard'],
    $vehiculeEditPath => [__('Véhicule'), 'van'],
    '/phases' => [__('Phases'), 'layers'],
    '/taches' => [__('Tâches'), 'list-checks'],
    '/pieces' => [__('Pièces & coûts'), 'shopping-cart'],
    '/livraisons' => [__('Livraisons'), 'package'],
    '/couts-par-poste' => [__('Coûts par poste'), 'euro'],
    '/repartition-masses' => [__('Répartition des masses'), 'weight'],
    '/homologation' => [__('Homologation'), 'clipboard-check'],
    '/menuiserie' => [__('Menuiserie'), 'pencil-ruler'],
    '/outils' => [__('Outils'), 'wrench'],
    '/galerie' => [__('Galerie photos'), 'image'],
    '/signets' => [__('Signets'), 'bookmark'],
    // Prévision ROI masquée du menu (pas d'usage pour le moment) : la page reste accessible sur /roi,
    // réajouter ici '/roi' => [__('Prévision ROI'), 'trending-up'] pour la réafficher.
];
if (!homologation_active()) {
    unset($navItems['/homologation']);
}
?><!doctype html>
<html lang="<?= h(I18n::htmlLang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= h(Csrf::token()) ?>">
<title><?= h($pageTitle ?? APP_NAME) ?></title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<link rel="stylesheet" href="/assets/style.css?v=<?= @filemtime(dirname(__DIR__) . '/assets/style.css') ?: time() ?>">
<script src="/i18n-data.js?v=<?= I18n::version() ?>"></script>
<script src="/assets/i18n.js?v=<?= @filemtime(dirname(__DIR__) . '/assets/i18n.js') ?: time() ?>"></script>
<?php $theme = theme_colors(); ?>
<style>
:root {
    --primary: <?= h($theme['primary']) ?>;
    --primary-dark: <?= h($theme['primary_dark']) ?>;
    --primary-text: <?= h($theme['primary_text']) ?>;
    --primary-accent: <?= h($theme['primary_accent']) ?>;
    --bg: <?= h($theme['bg']) ?>;
    --table-stripe: <?= h($theme['table_stripe']) ?>;
    --border: <?= h($theme['border']) ?>;
}
:root[data-theme="dark"] {
    --primary: <?= h($theme['dark_primary']) ?>;
    --primary-dark: <?= h($theme['dark_primary_dark']) ?>;
    --primary-text: <?= h($theme['dark_primary_text']) ?>;
    --primary-accent: <?= h($theme['dark_primary_accent']) ?>;
    --bg: <?= h($theme['dark_bg']) ?>;
    --table-stripe: <?= h($theme['dark_table_stripe']) ?>;
    --border: <?= h($theme['dark_border']) ?>;
}
</style>
<script>
(function () {
    try {
        if (localStorage.getItem('sidenav_collapsed') === '1') {
            document.documentElement.classList.add('sidenav-collapsed');
        }
        var theme = localStorage.getItem('theme');
        if (theme !== 'dark' && theme !== 'light') {
            theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', theme);
    } catch (e) {}
})();

// Persistance des filtres/recherche/tri entre deux visites d'une même page filtrable (ex.
// revenir sur Tâches depuis un autre lien du menu) : la query string y est mémorisée à chaque
// chargement où elle en contient une, et réappliquée (avant même que la page ne s'affiche, pour
// éviter un flash de la liste non filtrée) si on y revient sans aucun paramètre dans l'URL —
// jusqu'à un clic explicite sur "Réinitialiser" (voir data-reset-filters plus bas dans
// assets/app.js), qui efface la mémorisation avant de suivre le lien. Uniquement les pages qui
// ont réellement des filtres/recherche/tri (pas Phases ni Galerie, qui n'en ont pas).
// Les filtres mémorisés sont aussi oubliés après 2 h sans aucune action de l'utilisateur
// (chargement de page, clic ou frappe clavier), pour repartir d'une vue complète.
(function () {
    var FILTER_PAGES = ['/taches', '/pieces', '/livraisons', '/signets', '/repartition-masses'];
    var IDLE_MS = 2 * 60 * 60 * 1000;
    var ACTIVITY_KEY = 'filters:last_activity';
    try {
        var now = Date.now();
        var last = parseInt(localStorage.getItem(ACTIVITY_KEY), 10);
        if (last && now - last > IDLE_MS) {
            for (var k = localStorage.length - 1; k >= 0; k--) {
                var name = localStorage.key(k);
                if (name && name.indexOf('filters:') === 0 && name !== ACTIVITY_KEY) {
                    localStorage.removeItem(name);
                }
            }
        }
        localStorage.setItem(ACTIVITY_KEY, String(now));
        var lastWrite = now;
        var touch = function () {
            var t = Date.now();
            if (t - lastWrite < 30000) return;
            lastWrite = t;
            try { localStorage.setItem(ACTIVITY_KEY, String(t)); } catch (e) {}
        };
        document.addEventListener('click', touch, true);
        document.addEventListener('keydown', touch, true);
    } catch (e) {}
    var path = location.pathname;
    var page = null;
    for (var i = 0; i < FILTER_PAGES.length; i++) {
        if (path === FILTER_PAGES[i] || path.slice(-FILTER_PAGES[i].length) === FILTER_PAGES[i]) {
            page = FILTER_PAGES[i];
            break;
        }
    }
    if (!page) return;
    try {
        var key = 'filters:' + page;
        if (location.search) {
            localStorage.setItem(key, location.search);
        } else {
            var saved = localStorage.getItem(key);
            if (saved) location.replace(path + saved + location.hash);
        }
    } catch (e) {}
})();
</script>
</head>
<body>
<div class="app-shell <?= Auth::check() ? '' : 'app-shell-guest' ?>">
    <?php if ($currentPath !== '/login'): ?>
    <header class="topbar">
        <a class="brand" href="/"><?= app_logo('horizontal') ?></a>

        <?php if (Auth::check()): ?>
        <div class="topbar-actions">
            <div class="vehicule-switcher">
                <?php if (!empty($vehicules)): ?>
                <select class="vehicule-switcher-select" aria-label="<?= __h('Véhicule actif') ?>">
                    <?php foreach ($vehicules as $v): ?>
                        <option value="<?= $v['id'] ?>" <?= (int)$v['id'] === $vehiculeActifId ? 'selected' : '' ?>><?= h(vehicule_label($v)) ?></option>
                    <?php endforeach; ?>
                    <option value="nouveau"><?= __h('+ Ajouter un véhicule') ?></option>
                </select>
                <?php endif; ?>
            </div>
            <a href="/aide" class="link-button <?= $currentPath === '/aide' ? 'active' : '' ?>" title="<?= __h('Aide') ?>">
                <?= icon('help-circle') ?> <?= __h('Aide') ?>
            </a>
            <a href="/parametres" class="link-button <?= $currentPath === '/parametres' ? 'active' : '' ?>" title="<?= __h('Paramètres') ?>">
                <?= icon('settings') ?> <?= __h('Paramètres') ?>
            </a>
            <?php if ($updateAvailable): ?>
                <a href="/parametres#maj" class="update-badge" title="<?= h(__f('Mise à jour v%s disponible', $updateAvailable['version'])) ?>">
                    <?= icon('arrow-up-circle') ?> <?= __h('MAJ disponible') ?>
                </a>
            <?php endif; ?>
            <form method="post" action="/logout" class="logout-form" data-confirm="<?= __h('Se déconnecter ?') ?>">
                <?= Csrf::field() ?>
                <button type="submit" class="link-button"><?= icon('log-out') ?> <?= __h('Déconnexion') ?></button>
            </form>
        </div>
        <button type="button" class="burger-toggle" id="burger-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="<?= __h('Menu') ?>">
            <?= icon('menu') ?>
        </button>
        <?php endif; ?>
    </header>
    <?php endif; ?>

    <?php if (Auth::check()): ?>
    <div class="sidenav-backdrop" id="sidenav-backdrop"></div>
    <nav class="sidenav" id="main-nav">
        <button type="button" class="sidenav-close sidenav-mobile-only" id="sidenav-close" aria-label="<?= __h('Fermer le menu') ?>">
            <?= icon('x') ?>
        </button>
        <?php if (!empty($vehicules)): ?>
        <div class="sidenav-mobile-only sidenav-vehicule">
            <select class="vehicule-switcher-select" aria-label="<?= __h('Véhicule actif') ?>">
                <?php foreach ($vehicules as $v): ?>
                    <option value="<?= $v['id'] ?>" <?= (int)$v['id'] === $vehiculeActifId ? 'selected' : '' ?>><?= h(vehicule_label($v)) ?></option>
                <?php endforeach; ?>
                <option value="nouveau"><?= __h('+ Ajouter un véhicule') ?></option>
            </select>
        </div>
        <?php endif; ?>
        <div class="sidenav-links">
            <?php foreach ($navItems as $path => [$label, $icon]): ?>
                <a href="<?= h($path) ?>" class="<?= $currentPath === $path ? 'active' : '' ?>">
                    <span class="nav-icon"><?= icon($icon) ?></span> <?= h($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="sidenav-mobile-only sidenav-account">
            <a href="/aide" class="sidenav-account-link <?= $currentPath === '/aide' ? 'active' : '' ?>">
                <span class="nav-icon"><?= icon('help-circle') ?></span> <?= __h('Aide') ?>
            </a>
            <a href="/parametres" class="sidenav-account-link <?= $currentPath === '/parametres' ? 'active' : '' ?>">
                <span class="nav-icon"><?= icon('settings') ?></span> <?= __h('Paramètres') ?>
            </a>
            <?php if ($updateAvailable): ?>
                <a href="/parametres#maj" class="sidenav-account-link update-badge">
                    <span class="nav-icon"><?= icon('arrow-up-circle') ?></span> <?= __h('MAJ disponible') ?>
                </a>
            <?php endif; ?>
            <form method="post" action="/logout" data-confirm="<?= __h('Se déconnecter ?') ?>">
                <?= Csrf::field() ?>
                <button type="submit" class="sidenav-account-link sidenav-account-button">
                    <span class="nav-icon"><?= icon('log-out') ?></span> <?= __h('Déconnexion') ?>
                </button>
            </form>
        </div>
        <div class="sidenav-footer">
            <label class="toggle-switch theme-toggle-switch" title="<?= __h('Basculer le thème clair/sombre') ?>">
                <input type="checkbox" data-theme-toggle aria-label="<?= __h('Thème sombre') ?>">
                <span class="toggle-switch-track">
                    <span class="toggle-switch-thumb">
                        <?= icon('sun', 'icon-sun') ?><?= icon('moon', 'icon-moon') ?>
                    </span>
                </span>
            </label>
            <button type="button" class="sidenav-version" data-open-popover="changelog-popover" title="<?= __h('Voir le journal des modifications') ?>">v<?= h(APP_VERSION) ?></button>
        </div>
    </nav>

    <dialog id="changelog-popover" class="popover">
        <div class="popover-header">
            <h3><?= __h('Journal des modifications') ?></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <?= changelog_html(parse_changelog()) ?>
        </div>
    </dialog>
    <button type="button" class="sidenav-toggle" id="sidenav-toggle" aria-expanded="true" aria-controls="main-nav"
            data-tooltip-expanded="<?= __h('Réduire le panneau latéral') ?>" data-tooltip-collapsed="<?= __h('Afficher le panneau latéral') ?>"
            data-tooltip="<?= __h('Réduire le panneau latéral') ?>">
        <?= icon('chevron-left', 'icon-expanded') ?>
        <?= icon('chevron-right', 'icon-collapsed') ?>
    </button>
    <?php endif; ?>

    <main class="content">
        <?php if (!empty($alertesActives)): ?>
        <div class="alerte-echeance-banner">
            <?php foreach ($alertesActives as $a): $echue = $a['echeance'] < date('Y-m-d'); ?>
                <div class="alerte-echeance-item">
                    <span class="alerte-echeance-icon"><?= icon('alert-triangle') ?></span>
                    <div class="alerte-echeance-text">
                        <a href="/taches#tache-<?= $a['id'] ?>"><strong><?= h($a['titre']) ?></strong></a>
                        <span><?= h($echue ? __f('Échéance dépassée : %s', french_date($a['echeance'])) : __f('Échéance %s', french_date($a['echeance']))) ?></span>
                    </div>
                    <div class="alerte-echeance-actions">
                        <form method="post" action="/taches/<?= $a['id'] ?>/alerte/reporter">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                            <button type="submit" class="btn btn-sm"><?= __h('Me rappeler plus tard') ?></button>
                        </form>
                        <form method="post" action="/taches/<?= $a['id'] ?>/alerte/desactiver">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                            <button type="submit" class="btn btn-sm"><?= __h('Désactiver l\'alerte') ?></button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?= $content ?>
    </main>
</div>

<div class="toast-container" id="toast-container">
    <?php foreach (Flash::pull() as $flash): ?>
        <div class="toast toast-<?= h($flash['type']) ?>">
            <span class="toast-message"><?= h($flash['message']) ?></span>
            <?php if (!empty($flash['action'])): ?>
                <a href="<?= h($flash['action']['url']) ?>" class="toast-action"><?= h($flash['action']['label']) ?></a>
            <?php endif; ?>
            <button type="button" class="toast-close" aria-label="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
    <?php endforeach; ?>
</div>

<script>window.APP_BASE = <?= json_encode(base_path()) ?>;</script>
<script src="/assets/app.js?v=<?= @filemtime(dirname(__DIR__) . '/assets/app.js') ?: time() ?>"></script>
</body>
</html>
