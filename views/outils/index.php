<?php
/** @var array $thematiques */
/** @var string $seuilNouveau  date à partir de laquelle un outil est « Nouveau » ('' : aucun) */
/** @var array $indicateurs  id d'outil => [[texte, ton], ...] (voir outils_index()) */

// Grille de vignettes par thématique : chaque vignette, entièrement cliquable, mène à la page
// dédiée du calculateur (/outils/{id}, voir views/outils/show.php et
// src/Controllers/OutilsController.php). Chaque thématique a sa couleur (.outils-theme-{ancre}
// dans style.css) et le picto s'anime au survol selon l'outil (data-anim). Le dernier résultat
// calculé sur cet appareil est ajouté par assets/outils.js dans [data-outil-apercu].
?>
<div class="toolbar">
    <h1><?= icon('wrench') ?> <?= __h('Outils') ?></h1>
</div>
<div class="filters outils-recherche">
    <div class="search-field">
        <input type="search" name="recherche" placeholder="<?= __h('Rechercher un outil…') ?>" autocomplete="off" data-outils-filtre=".outils-page-liste" aria-label="<?= __h('Rechercher un outil…') ?>">
        <span class="search-field-btn" aria-hidden="true"><?= icon('search') ?></span>
    </div>
</div>

<div class="outils-tabs" role="navigation" aria-label="<?= __h('Thématiques') ?>">
<div class="tabs">
    <?php $premier = true; foreach ($thematiques as $ancre => [$libelle, $icone]): ?>
        <a href="#<?= h($ancre) ?>" class="outils-theme-<?= h($ancre) ?><?= $premier ? ' active' : '' ?>" data-outils-tab><?= icon($icone) ?> <?= h($libelle) ?></a>
    <?php $premier = false; endforeach; ?>
</div>
</div>

<div class="outils-page-liste">
<?php foreach ($thematiques as $ancre => [$libelle, $icone, $outils, $descTheme]): ?>
<section class="outils-section outils-theme-<?= h($ancre) ?>" id="<?= h($ancre) ?>" data-outils-groupe>
    <header class="outils-section-tete">
        <span class="outils-section-icon"><?= icon($icone) ?></span>
        <div class="outils-section-texte">
            <h2 class="outils-section-title"><?= h($libelle) ?> <span class="outils-section-nb"><?= h(_nf('%d outil', '%d outils', count($outils))) ?></span></h2>
            <p class="outils-section-desc"><?= h($descTheme) ?></p>
        </div>
    </header>
    <div class="outils-grid">
        <?php foreach ($outils as $o): ?>
        <?php $nouveau = $seuilNouveau !== '' && ($o['ajout'] ?? '') >= $seuilNouveau; ?>
        <a href="/outils/<?= h($o['id']) ?>" class="card outil-tile" data-outils-element data-outil-tile="<?= h($o['id']) ?>" data-anim="<?= h($o['icon']) ?>">
            <span class="outil-tile-head">
                <span class="outil-tile-icon"><?= icon($o['icon']) ?></span>
                <span class="outil-tile-badges">
                    <?php if ($nouveau): ?><span class="outil-badge outil-badge-new"><?= __h('Nouveau') ?></span><?php endif; ?>
                    <span class="outil-badge outil-badge-used" data-outil-utilise hidden><?= icon('check') ?> <?= __h('Utilisé') ?></span>
                </span>
            </span>
            <h3 class="outil-tile-title"><?= h($o['nom']) ?></h3>
            <p class="outil-tile-sub"><?= h($o['sous_titre']) ?></p>
            <span class="outil-tile-infos">
                <span class="outil-tile-apercu" data-outil-apercu hidden></span>
                <?php foreach ($indicateurs[$o['id']] ?? [] as [$texte, $ton]): ?>
                    <span class="outil-tile-info<?= $ton ? ' is-' . h($ton) : '' ?>"><?= h($texte) ?></span>
                <?php endforeach; ?>
            </span>
            <span class="outil-tile-go"><?= __h('Ouvrir') ?> <span class="outil-tile-arrow" aria-hidden="true">→</span></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>
<p class="outils-selecteur-vide" data-outils-vide hidden><?= __h('Aucun outil ne correspond.') ?></p>
</div>

<script src="/assets/outils.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/outils.js') ?: time() ?>" defer></script>
