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
$rappelsListes = [];
if (Auth::check()) {
    $vehicules = all_vehicules();
    $vehiculeActifId = current_vehicule_id();
    $updateAvailable = update_available() ?? update_github_badge();
    if ($vehiculeActifId) {
        $alertesActives = taches_alertes_actives($vehiculeActifId);
        $rappelsListes = bloc_notes_rappels_actifs($vehiculeActifId);
    }
}

$vehiculeEditPath = $vehiculeActifId ? "/vehicule/{$vehiculeActifId}/edit" : '/vehicule/nouveau';

$navItems = [
    '/' => [__('Tableau de bord'), 'layout-dashboard'],
    $vehiculeEditPath => [__('Véhicule'), 'van'],
    '/bloc-notes' => [__('Bloc-notes'), 'notepad-text'],
    '/phases' => [__('Phases'), 'layers'],
    '/taches' => [__('Tâches'), 'list-checks'],
    '/pieces' => [__('Pièces & coûts'), 'shopping-cart'],
    '/livraisons' => [__('Livraisons'), 'package'],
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

// Regroupement du menu par moment du chantier ; les groupes sont séparés par un filet.
$navGroups = [];
foreach ([
    ['/', $vehiculeEditPath, '/bloc-notes'],
    ['/phases', '/taches'],
    ['/pieces', '/livraisons'],
    ['/repartition-masses', '/homologation', '/menuiserie', '/outils'],
    ['/galerie', '/signets'],
] as $groupPaths) {
    $groupItems = [];
    foreach ($groupPaths as $groupPath) {
        if (isset($navItems[$groupPath])) {
            $groupItems[$groupPath] = $navItems[$groupPath];
        }
    }
    if ($groupItems) {
        $navGroups[] = $groupItems;
    }
}
$vehiculeActif = null;
foreach ($vehicules as $v) {
    if ((int)$v['id'] === $vehiculeActifId) {
        $vehiculeActif = $v;
    }
}
$adminEmail = (string)getenv('ADMIN_EMAIL');
$tabbarPaths = ['/', '/taches', '/pieces', '/livraisons'];
?><!doctype html>
<html lang="<?= h(I18n::htmlLang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= h(Csrf::token()) ?>">
<title><?= h($pageTitle ?? APP_NAME) ?></title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<link rel="manifest" href="/manifest.webmanifest?v=<?= pwa_theme_version() ?>">
<link rel="apple-touch-icon" href="/pwa-icon-apple-touch-icon.png?v=<?= pwa_theme_version() ?>">
<meta name="theme-color" content="<?= h(theme_colors()['primary']) ?>">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?= h(APP_NAME) ?>">
<link rel="stylesheet" href="/assets/style.css?v=<?= @filemtime(dirname(__DIR__) . '/assets/style.css') ?: time() ?>">
<script src="/i18n-data.js?v=<?= I18n::version() ?>"></script>
<script src="/assets/i18n.js?v=<?= @filemtime(dirname(__DIR__) . '/assets/i18n.js') ?: time() ?>"></script>
<?php $theme = theme_colors(); ?>
<style>
:root {
    --primary: <?= h($theme['primary']) ?>;
    --primary-dark: <?= h($theme['primary_dark']) ?>;
    --violet-deep: <?= h($theme['deep']) ?>;
    --primary-text: <?= h($theme['primary_text']) ?>;
    --primary-accent: <?= h($theme['primary_accent']) ?>;
    --bg: <?= h($theme['bg']) ?>;
    --table-stripe: <?= h($theme['table_stripe']) ?>;
    --border: <?= h($theme['border']) ?>;
}
:root[data-theme="dark"] {
    --primary: <?= h($theme['dark_primary']) ?>;
    --primary-dark: <?= h($theme['dark_primary_dark']) ?>;
    --violet-deep: <?= h($theme['dark_deep']) ?>;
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
    var FILTER_PAGES = ['/phases', '/taches', '/pieces', '/livraisons', '/signets', '/repartition-masses'];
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
<a class="skip-link" href="#contenu"><?= __h('Aller au contenu') ?></a>
<div class="app-shell <?= Auth::check() ? '' : 'app-shell-guest' ?>">
    <?php
        // Sur grand écran, le titre de la page (premier <h1> du contenu) passe dans l'en-tête, sur la
        // même ligne que le sélecteur de véhicule ; le <h1> d'origine reste dans la page (masqué par
        // le CSS à cette largeur) pour les écrans étroits, où l'en-tête n'a pas la place.
        $topbarTitle = '';
        // Même principe pour les onglets de vue (liens simples) : ils se posent dans l'en-tête, après le titre,
        // sur grand écran ; l'original reste dans la page (masqué par le CSS à cette largeur).
        $topbarTabs = '';
        if (Auth::check() && $currentPath !== '/login'
            && preg_match('~<div class="tabs">(.*?)</div>~s', (string)$content, $tabsMatch, PREG_OFFSET_CAPTURE)) {
            $topbarTabs = $tabsMatch[1][0];
            $content = substr_replace((string)$content, '<div class="tabs" data-topbar>', $tabsMatch[0][1], strlen('<div class="tabs">'));
        }
        if (Auth::check() && $currentPath !== '/login'
            && preg_match('~<h1(?![^>]*\b(?:login-brand|vf-side-title))[^>]*>(.*?)</h1>~s', (string)$content, $titleMatch, PREG_OFFSET_CAPTURE)) {
            $topbarTitle = $titleMatch[1][0];
            $content = substr_replace((string)$content, '<h1 data-topbar', $titleMatch[0][1], 3);
        }
    ?>
    <?php if ($currentPath !== '/login'): ?>
    <header class="topbar">
        <a class="brand" href="/"><?= app_logo('horizontal') ?></a>
        <?php if ($topbarTitle !== ''): ?><h1 class="topbar-title"><?= $topbarTitle ?></h1><?php endif; ?>
        <?php if ($topbarTabs !== ''): ?><div class="tabs topbar-tabs"><?= $topbarTabs ?></div><?php endif; ?>

        <?php if (Auth::check()): ?>
        <div class="topbar-actions">
            <template id="vs-van-icon"><?= icon('van') ?></template>
            <div class="vehicule-switcher">
                <?php if (!empty($vehicules)): ?>
                <span class="vehicule-thumb" aria-hidden="true">
                    <?php if (!empty($vehiculeActif['photo'])): ?>
                        <img src="<?= h($vehiculeActif['photo']) ?>" alt="">
                    <?php else: ?>
                        <?= icon('van') ?>
                    <?php endif; ?>
                </span>
                <select class="vehicule-switcher-select" aria-label="<?= __h('Véhicule actif') ?>">
                    <?php foreach ($vehicules as $v): ?>
                        <option value="<?= $v['id'] ?>" data-photo="<?= h($v['photo'] ?? '') ?>" <?= (int)$v['id'] === $vehiculeActifId ? 'selected' : '' ?>><?= h(vehicule_label($v)) ?></option>
                    <?php endforeach; ?>
                    <option value="nouveau"><?= __h('+ Ajouter un véhicule') ?></option>
                </select>
                <?php endif; ?>
            </div>
            <div class="topbar-tools">
                <?php if ($updateAvailable): ?>
                    <a href="/parametres#maj" class="update-badge" title="<?= h(__f('Mise à jour v%s disponible', $updateAvailable['version'])) ?>">
                        <?= icon('arrow-up-circle') ?> <?= __h('MAJ disponible') ?>
                    </a>
                <?php endif; ?>
                <a href="/aide" class="icon-btn <?= $currentPath === '/aide' ? 'active' : '' ?>" title="<?= __h('Aide') ?>">
                    <?= icon('help-circle') ?><span class="sr-only"><?= __h('Aide') ?></span>
                </a>
                <?php /* Sous-menu : les mêmes entrées que les onglets de la page Paramètres (menu « kebab », voir assets/app.js). */ ?>
                <div class="kebab topbar-menu">
                    <button type="button" class="kebab-btn icon-btn <?= $currentPath === '/parametres' ? 'active' : '' ?>" aria-haspopup="true" aria-expanded="false" title="<?= __h('Paramètres') ?>">
                        <?= icon('settings') ?><span class="sr-only"><?= __h('Paramètres') ?></span>
                    </button>
                    <div class="kebab-menu">
                        <?php foreach (parametres_onglets() as $ongletId => [$ongletLabel, $ongletIcone]): ?>
                            <a href="/parametres#<?= h($ongletId) ?>" class="kebab-item"><?= icon($ongletIcone) ?> <?= h($ongletLabel) ?><?= $ongletId === 'maj' && $updateAvailable ? ' <span class="tab-badge"></span>' : '' ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <form method="post" action="/logout" class="logout-form" data-confirm="<?= __h('Se déconnecter ?') ?>">
                    <?= Csrf::field() ?>
                    <button type="submit" class="icon-btn" title="<?= __h('Déconnexion') ?>"><?= icon('log-out') ?><span class="sr-only"><?= __h('Déconnexion') ?></span></button>
                </form>
            </div>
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
        <a class="sidenav-brand" href="/"><?= app_logo('horizontal') ?></a>
        <button type="button" class="sidenav-close sidenav-mobile-only" id="sidenav-close" aria-label="<?= __h('Fermer le menu') ?>">
            <?= icon('x') ?>
        </button>
        <?php if (!empty($vehicules)): ?>
        <div class="sidenav-mobile-only sidenav-vehicule">
            <select class="vehicule-switcher-select" aria-label="<?= __h('Véhicule actif') ?>">
                <?php foreach ($vehicules as $v): ?>
                    <option value="<?= $v['id'] ?>" data-photo="<?= h($v['photo'] ?? '') ?>" <?= (int)$v['id'] === $vehiculeActifId ? 'selected' : '' ?>><?= h(vehicule_label($v)) ?></option>
                <?php endforeach; ?>
                <option value="nouveau"><?= __h('+ Ajouter un véhicule') ?></option>
            </select>
        </div>
        <?php endif; ?>
        <div class="sidenav-links">
            <?php foreach ($navGroups as $groupItems): ?>
                <div class="nav-group">
                    <?php foreach ($groupItems as $path => [$label, $icon]): ?>
                        <a href="<?= h($path) ?>" class="<?= $currentPath === $path ? 'active' : '' ?>" title="<?= h($label) ?>">
                            <span class="nav-icon"><?= icon($icon) ?></span><span class="nav-label"><?= h($label) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="sidenav-mobile-only sidenav-account">
            <?php /* Aide et Paramètres : visibles ici seulement quand l'appli est installée (PWA), où l'en-tête du haut est retiré. */ ?>
            <a href="/aide" class="sidenav-account-link is-pwa-only <?= $currentPath === '/aide' ? 'active' : '' ?>">
                <span class="nav-icon"><?= icon('help-circle') ?></span> <?= __h('Aide') ?>
            </a>
            <a href="/parametres" class="sidenav-account-link is-pwa-only <?= $currentPath === '/parametres' ? 'active' : '' ?>">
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

    <nav class="tabbar" aria-label="<?= __h('Menu') ?>">
        <?php foreach ($tabbarPaths as $tabPath): if (!isset($navItems[$tabPath])) continue; [$tabLabel, $tabIcon] = $navItems[$tabPath]; ?>
            <a href="<?= h($tabPath) ?>" class="tabbar-item <?= $currentPath === $tabPath ? 'active' : '' ?>" title="<?= h($tabLabel) ?>">
                <?= icon($tabIcon) ?><span class="sr-only"><?= h($tabLabel) ?></span>
            </a>
        <?php endforeach; ?>
        <button type="button" class="tabbar-item" data-open-drawer aria-controls="main-nav" title="<?= __h('Menu') ?>">
            <?= icon('menu') ?><span class="sr-only"><?= __h('Menu') ?></span>
        </button>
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

    <main class="content" id="contenu" tabindex="-1">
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
        <?php if (!empty($rappelsListes)): ?>
        <div class="alerte-echeance-banner">
            <?php foreach ($rappelsListes as $r): ?>
                <div class="alerte-echeance-item">
                    <span class="alerte-echeance-icon"><?= icon('bell') ?></span>
                    <div class="alerte-echeance-text">
                        <a href="/bloc-notes"><strong><?= h($r['titre'] !== '' ? $r['titre'] : __('Liste sans titre')) ?></strong></a>
                        <span><?= h(__f('Rappel : %s', format_datetime($r['rappel_at']))) ?></span>
                    </div>
                    <div class="alerte-echeance-actions">
                        <form method="post" action="/bloc-notes/listes/<?= (int)$r['id'] ?>/rappel-ok">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                            <button type="submit" class="btn btn-sm"><?= __h('Terminé') ?></button>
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
<script src="/assets/bulles.js?v=<?= @filemtime(dirname(__DIR__) . '/assets/bulles.js') ?: time() ?>" defer></script>
<script src="/assets/app.js?v=<?= @filemtime(dirname(__DIR__) . '/assets/app.js') ?: time() ?>"></script>
<script src="/assets/pwa.js?v=<?= @filemtime(dirname(__DIR__) . '/assets/pwa.js') ?: time() ?>"></script>
</body>
</html>
