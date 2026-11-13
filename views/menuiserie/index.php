<?php
/** @var string $onglet  preparation | calepinage | suivi */
/** @var array $etat  panneaux, découpes, pièces et calepinages enregistrés du véhicule actif */

// Page Menuiserie : calepinage des découpes. Tout le contenu des trois onglets est construit côté
// navigateur par assets/calepinage.js à partir de l'état JSON ci-dessous ; le serveur n'intervient
// que pour enregistrer (voir MenuiserieController.php). Les liens des onglets restent de vrais
// liens (?onglet=…) : le script les intercepte pour changer d'onglet sans recharger la page.

$icones = [];
foreach (['save-as', 'help-circle', 'x-circle', 'tag', 'pencil-ruler', 'scissors', 'shuffle', 'chevron-down', 'lock', 'lock-open', 'rotate-cw', 'undo-2', 'redo-2', 'list-checks', 'plus', 'trash-2', 'save', 'refresh-cw', 'link', 'printer', 'upload', 'check', 'x', 'external-link', 'alert-triangle', 'copy', 'play', 'file-plus', 'folder-open', 'ellipsis', 'pencil', 'circle-check', 'timer'] as $nom) {
    $icones[$nom] = icon($nom);
}
$etat['icones'] = $icones;
$onglets = [
    'preparation' => [__('Panneaux et découpes'), 'layers'],
    'calepinage' => [__('Calepinage'), 'layout-grid'],
    'suivi' => [__('Suivi des découpes'), 'clipboard-check'],
];
?>
<div class="toolbar">
    <h1><?= icon('pencil-ruler') ?> <?= __h('Menuiserie') ?></h1>
</div>

<div class="tabs">
    <?php foreach ($onglets as $cle => [$libelle, $pictogramme]): ?>
        <a href="/menuiserie?onglet=<?= h($cle) ?>" data-onglet="<?= h($cle) ?>" class="<?= $onglet === $cle ? 'active' : '' ?>"><?= icon($pictogramme) ?> <?= h($libelle) ?></a>
    <?php endforeach; ?>
</div>

<div id="cal-app" data-onglet="<?= h($onglet) ?>">
    <section class="cal-pane" data-pane="preparation"<?= $onglet === 'preparation' ? '' : ' hidden' ?>>
        <section class="cal-etape" id="cal-etape-panneaux">
            <header class="cal-etape-tete">
                <span class="cal-etape-num" aria-hidden="true">1</span>
                <div><h2><?= __h('Vos panneaux') ?></h2><p><?= __h('Les panneaux dont vous disposez ou que vous comptez acheter : matière, épaisseur et dimensions.') ?></p></div>
            </header>
            <div class="cal-etape-corps" data-pane="panneaux"></div>
        </section>
        <section class="cal-etape" id="cal-etape-decoupes">
            <header class="cal-etape-tete">
                <span class="cal-etape-num" aria-hidden="true">2</span>
                <div><h2><?= __h('Les pièces à débiter') ?></h2><p><?= __h('Une ligne par pièce de vos meubles : ses dimensions, sa quantité et le panneau dans lequel elle sera découpée.') ?></p></div>
            </header>
            <div class="cal-etape-corps" data-pane="decoupes"></div>
        </section>
    </section>
    <section class="cal-pane" data-pane="calepinage"<?= $onglet === 'calepinage' ? '' : ' hidden' ?>></section>
    <section class="cal-pane" data-pane="suivi"<?= $onglet === 'suivi' ? '' : ' hidden' ?>></section>
</div>

<script type="application/json" id="cal-etat"><?= json_encode($etat, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="/assets/calepinage-core.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/calepinage-core.js') ?: time() ?>"></script>
<script src="/assets/calepinage-import.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/calepinage-import.js') ?: time() ?>"></script>
<script src="/assets/calepinage.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/calepinage.js') ?: time() ?>" defer></script>
