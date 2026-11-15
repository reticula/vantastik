<?php
/** @var array $phases */
/** @var array $tasks */
?>
<?php /* Ajout de photos, mêmes briques que les autres fenêtres (.form-sheet) : une zone de dépôt (glisser-déposer ou clic), un panneau « appliquer à toutes » quand plusieurs photos sont choisies, puis une fiche par photo clonée depuis le <template> (voir assets/app.js). */ ?>
<form method="post" action="/galerie" enctype="multipart/form-data" id="galerie-upload-form" class="form-sheet galerie-form">
    <?= Csrf::field() ?>

    <label class="galerie-depot" id="galerie-depot" for="photos">
        <span class="galerie-depot-icone"><?= icon('image') ?></span>
        <strong><?= __h('Glissez vos photos ici, ou cliquez pour les choisir') ?></strong>
        <span class="field-hint"><?= __h('JPEG, PNG ou WebP, 8 Mo max par photo. Un jeu de champs (phase, tâche, date, légende) apparaît pour chaque photo choisie.') ?></span>
        <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required class="galerie-depot-input">
    </label>

    <section class="form-panel galerie-apply-toutes" id="galerie-apply-toutes">
        <div class="galerie-apply-champs">
            <div class="field">
                <label class="form-label" for="galerie-apply-phase"><?= __h('Appliquer une phase à toutes les photos') ?></label>
                <select id="galerie-apply-phase">
                    <option value="">—</option>
                    <?php foreach ($phases as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= h($p['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" data-autocomplete-field>
                <label class="form-label" for="galerie-apply-task"><?= __h('Appliquer une tâche à toutes les photos') ?></label>
                <select id="galerie-apply-task" data-placeholder="<?= __h('Rechercher une tâche…') ?>">
                    <option value="">—</option>
                    <?php foreach ($tasks as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= h(($t['phase_nom'] ? $t['phase_nom'] . ' · ' : '') . $t['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="button" class="btn btn-sm" id="galerie-apply-btn"><?= __h('Appliquer à toutes les photos') ?></button>
    </section>

    <div id="galerie-upload-items" class="galerie-upload-items"></div>

    <div class="form-actions form-actions-end">
        <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <button type="submit" class="btn btn-primary"><?= __h('Ajouter') ?></button>
    </div>
</form>

<template id="galerie-upload-item-template">
    <section class="form-panel galerie-upload-item">
        <div class="galerie-upload-item-header">
            <img class="cover galerie-upload-item-thumb" src="" alt="">
            <strong class="truncate galerie-upload-item-name"></strong>
            <button type="button" class="btn btn-sm kebab-item-danger galerie-upload-item-remove" title="<?= __h('Retirer cette photo du lot') ?>"><?= icon('trash-2') ?> <?= __h('Retirer') ?></button>
        </div>
        <div class="galerie-upload-item-champs">
            <div class="field galerie-upload-legende">
                <label class="form-label"><?= __h('Légende (optionnel)') ?></label>
                <input type="text" name="legende[]" placeholder="<?= __h('ex. Pose de l\'isolation') ?>">
            </div>
            <div class="field">
                <label class="form-label"><?= __h('Phase (optionnel)') ?></label>
                <select name="phase_id[]">
                    <option value="">—</option>
                    <?php foreach ($phases as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= h($p['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" data-autocomplete-field>
                <label class="form-label"><?= __h('Tâche (optionnel)') ?></label>
                <select name="task_id[]" data-placeholder="<?= __h('Rechercher une tâche…') ?>">
                    <option value="">—</option>
                    <?php foreach ($tasks as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= h(($t['phase_nom'] ? $t['phase_nom'] . ' · ' : '') . $t['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="field-hint"><?= __h('Si aucune phase n\'est choisie, la galerie reprend celle de la tâche.') ?></span>
            </div>
            <div class="field">
                <label class="form-label"><?= __h('Date de prise de vue') ?></label>
                <input type="date" name="date_prise[]">
                <span class="field-hint"><?= __h('Laissez vide pour reprendre la date EXIF de la photo, sinon aujourd\'hui.') ?></span>
            </div>
        </div>
    </section>
</template>
