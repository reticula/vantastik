<?php
/** @var string $content */
/** @var string|null $pageTitle */
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= h(Csrf::token()) ?>">
<title><?= h($pageTitle ?? 'Van Conversion Planner') ?></title>
<link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Rethink+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/style.css?v=<?= @filemtime(dirname(__DIR__) . '/assets/style.css') ?: time() ?>">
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
        var theme = localStorage.getItem('theme');
        if (theme !== 'dark' && theme !== 'light') {
            theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', theme);
    } catch (e) {}
})();
</script>
</head>
<body class="onboarding-body">
<?= $content ?>

<div class="toast-container" id="toast-container">
    <?php foreach (Flash::pull() as $flash): ?>
        <div class="toast toast-<?= h($flash['type']) ?>">
            <span class="toast-message"><?= h($flash['message']) ?></span>
            <button type="button" class="toast-close" aria-label="Fermer"><?= icon('x-circle') ?></button>
        </div>
    <?php endforeach; ?>
</div>

<script>window.APP_BASE = <?= json_encode(base_path()) ?>;</script>
<script src="/assets/app.js?v=<?= @filemtime(dirname(__DIR__) . '/assets/app.js') ?: time() ?>"></script>
</body>
</html>
