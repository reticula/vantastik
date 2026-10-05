<?php
/** @var array $thematiques */

// Grille de vignettes par thématique : chaque vignette mène à la page dédiée du calculateur
// (/outils/{id}, voir views/outils/show.php et src/Controllers/OutilsController.php), plutôt que
// d'ouvrir une popover.
?>
<div class="toolbar">
    <h1><?= icon('wrench') ?> Outils</h1>
</div>
<p class="text-muted outils-intro">Calculateurs d'aide à l'aménagement. Les résultats se mettent à jour à la saisie et vos valeurs sont mémorisées sur cet appareil. Les résultats sont indicatifs : vérifiez-les avec les notices des fabricants et la réglementation en vigueur.</p>

<nav class="tabs outils-tabs" aria-label="Thématiques">
    <?php $premier = true; foreach ($thematiques as $ancre => [$libelle, $icone]): ?>
        <a href="#<?= h($ancre) ?>" class="<?= $premier ? 'active' : '' ?>" data-outils-tab><?= icon($icone) ?> <?= h($libelle) ?></a>
    <?php $premier = false; endforeach; ?>
</nav>

<?php foreach ($thematiques as $ancre => [$libelle, $icone, $outils]): ?>
<section class="outils-section" id="<?= h($ancre) ?>">
    <h2 class="outils-section-title"><?= icon($icone) ?> <?= h($libelle) ?></h2>
    <div class="outils-grid">
        <?php foreach ($outils as $o): ?>
        <div class="card outil-tile">
            <span class="outil-tile-icon"><?= icon($o['icon']) ?></span>
            <h3 class="outil-tile-title"><?= h($o['nom']) ?></h3>
            <p class="outil-tile-sub"><?= h($o['sous_titre']) ?></p>
            <a href="/outils/<?= h($o['id']) ?>" class="btn btn-sm btn-primary outil-tile-btn">Ouvrir</a>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>

<script src="/assets/outils.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/outils.js') ?: time() ?>" defer></script>
