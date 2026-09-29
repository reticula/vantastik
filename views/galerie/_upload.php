<?php
/** @var array $phases */
/** @var array $tasks */
?>
<form method="post" action="/galerie" enctype="multipart/form-data" id="galerie-upload-form">
    <?= Csrf::field() ?>
    <div class="field">
        <label for="photos">Photos</label>
        <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required>
        <span class="field-hint">JPEG, PNG ou WebP, 8 Mo max par photo. Un jeu de champs (phase, tâche, date, légende) apparaît pour chaque photo choisie.</span>
    </div>

    <div class="galerie-apply-toutes" id="galerie-apply-toutes">
        <div class="field">
            <label for="galerie-apply-phase">Appliquer une phase à toutes les photos</label>
            <select id="galerie-apply-phase">
                <option value="">—</option>
                <?php foreach ($phases as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= h($p['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field" data-autocomplete-field>
            <label for="galerie-apply-task">Appliquer une tâche à toutes les photos</label>
            <select id="galerie-apply-task" data-placeholder="Rechercher une tâche…">
                <option value="">—</option>
                <?php foreach ($tasks as $t): ?>
                    <option value="<?= $t['id'] ?>"><?= h(($t['phase_nom'] ? $t['phase_nom'] . ' · ' : '') . $t['titre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="button" class="btn btn-sm" id="galerie-apply-btn">Appliquer à toutes les photos</button>
    </div>

    <div id="galerie-upload-items" class="stack" style="margin-top:1rem"></div>

    <div class="form-actions" style="margin-top:1rem">
        <button type="submit" class="btn btn-primary">Ajouter</button>
    </div>
</form>

<template id="galerie-upload-item-template">
    <div class="card galerie-upload-item">
        <div class="galerie-upload-item-header">
            <img class="galerie-upload-item-thumb" src="" alt="">
            <strong class="galerie-upload-item-name"></strong>
            <button type="button" class="btn btn-sm kebab-item-danger galerie-upload-item-remove" title="Retirer cette photo du lot"><?= icon('trash-2') ?> Retirer</button>
        </div>
        <div class="form-grid cols-4">
            <div class="field">
                <label>Phase (optionnel)</label>
                <select name="phase_id[]">
                    <option value="">—</option>
                    <?php foreach ($phases as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= h($p['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" data-autocomplete-field>
                <label>Tâche (optionnel)</label>
                <select name="task_id[]" data-placeholder="Rechercher une tâche…">
                    <option value="">—</option>
                    <?php foreach ($tasks as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= h(($t['phase_nom'] ? $t['phase_nom'] . ' · ' : '') . $t['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="field-hint">Si aucune phase n'est choisie, la galerie reprend celle de la tâche.</span>
            </div>
            <div class="field">
                <label>Date de prise de vue</label>
                <input type="date" name="date_prise[]">
                <span class="field-hint">Laissez vide pour reprendre la date EXIF de la photo, sinon aujourd'hui.</span>
            </div>
            <div class="field">
                <label>Légende (optionnel)</label>
                <input type="text" name="legende[]" placeholder="ex. Pose de l'isolation">
            </div>
        </div>
    </div>
</template>
