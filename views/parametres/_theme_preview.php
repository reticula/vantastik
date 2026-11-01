<?php
/** Aperçu en miniature du site pour une palette ($previewMode : 'light' ou 'dark'). Variables posées par assets/app.js. */
?>
<div class="theme-preview-card" data-preview-mode="<?= h($previewMode) ?>" aria-hidden="true">
    <div class="theme-preview-topbar">
        <span class="brand"><?= app_logo('horizontal') ?></span>
        <span class="theme-preview-title"><?= icon('settings') ?> <?= __h('Paramètres') ?></span>
        <span class="theme-preview-tabs">
            <span class="active"><?= __h('Onglet actif') ?></span>
            <span><?= __h('Onglet') ?></span>
        </span>
    </div>
    <div class="theme-preview-body">
        <div class="theme-preview-sidenav">
            <span class="active"><?= icon('layout-dashboard') ?></span>
            <span><?= icon('list') ?></span>
            <span><?= icon('shopping-cart') ?></span>
        </div>
        <div class="theme-preview-main">
            <div class="card mb-0">
                <div class="theme-preview-row">
                    <button type="button" class="btn btn-primary" tabindex="-1"><?= __h('Bouton principal') ?></button>
                    <button type="button" class="btn" tabindex="-1"><?= __h('Bouton secondaire') ?></button>
                    <button type="button" class="btn btn-danger" tabindex="-1"><?= __h('Bouton danger') ?></button>
                    <span class="badge" style="--badge-color:#2563eb"><?= __h('Exemple de badge') ?></span>
                </div>
                <div class="table-scroll">
                <table>
                    <thead><tr><th><?= __h('Colonne') ?></th><th><?= __h('Valeur') ?></th></tr></thead>
                    <tbody>
                        <tr><td><?= __h('Ligne 1') ?></td><td><?= __h('Impaire') ?></td></tr>
                        <tr><td><?= __h('Ligne 2') ?></td><td><?= __h('Paire') ?></td></tr>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</div>
