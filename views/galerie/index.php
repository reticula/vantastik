<?php
/** @var array<string, array> $groupes */
/** @var array $phases */
/** @var array $tasks */
?>
<div class="toolbar">
    <h1><?= icon('image') ?> Galerie photos</h1>
</div>

<details class="card">
    <summary><strong>+ Ajouter des photos</strong></summary>
    <div style="margin-top:1rem">
        <?php View::partial('galerie/_upload', ['phases' => $phases, 'tasks' => $tasks]); ?>
    </div>
</details>

<?php if (empty($groupes)): ?>
    <div class="card empty-state">Aucune photo pour le moment. Ajoutez la première ci-dessus.</div>
<?php else: ?>
    <div class="galerie-bulk-bar" id="galerie-bulk-bar">
        <span id="galerie-bulk-count">0 photo sélectionnée</span>
        <button type="button" class="btn btn-sm" id="galerie-bulk-edit-open"><?= icon('pencil') ?> Modifier la sélection</button>
        <button type="submit" form="galerie-bulk-form" class="btn btn-sm btn-danger"><?= icon('trash-2') ?> Supprimer la sélection</button>
        <button type="button" class="btn btn-sm" id="galerie-bulk-clear">Annuler la sélection</button>
    </div>

    <?php foreach ($groupes as $phaseNom => $parTache): ?>
        <div class="card">
            <h3 class="mt-0"><?= h($phaseNom) ?></h3>
            <?php foreach ($parTache as $tacheNom => $photos): ?>
                <?php if (count($parTache) > 1): ?>
                    <h4 class="galerie-tache-heading"><?= icon('list-checks') ?> <?= h($tacheNom) ?></h4>
                <?php endif; ?>
                <div class="galerie-grid">
                    <?php foreach ($photos as $photo): ?>
                        <div class="galerie-item">
                            <label class="galerie-item-select">
                                <input type="checkbox" class="galerie-select-checkbox" name="photo_ids[]" value="<?= $photo['id'] ?>" form="galerie-bulk-form">
                            </label>
                            <a href="<?= h($photo['chemin']) ?>" target="_blank" rel="noopener" data-lightbox
                               data-phase="<?= h($phaseNom) ?>"
                               data-tache="<?= h($photo['task_titre'] ?? '') ?>"
                               data-legende="<?= h($photo['legende'] ?? '') ?>"
                               data-date="<?= h(french_date($photo['date_prise'])) ?>">
                                <img src="<?= h($photo['chemin_miniature']) ?>" alt="<?= h($photo['legende'] ?? '') ?>" loading="lazy">
                            </a>
                            <div class="galerie-item-meta">
                                <span><?= french_date($photo['date_prise']) ?></span>
                                <div class="kebab">
                                    <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="Actions"><?= icon('more-vertical') ?></button>
                                    <div class="kebab-menu">
                                        <button type="button" class="kebab-item" data-open-popover="edit-photo-<?= $photo['id'] ?>"><?= icon('pencil') ?> Modifier</button>
                                        <form method="post" action="/galerie/<?= $photo['id'] ?>/delete" data-confirm="Supprimer cette photo ?">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> Supprimer</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <?php foreach ($groupes as $parTache): ?>
        <?php foreach ($parTache as $photos): ?>
        <?php foreach ($photos as $photo): ?>
        <dialog id="edit-photo-<?= $photo['id'] ?>" class="popover">
            <div class="popover-header">
                <h3>Modifier la photo</h3>
                <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
            </div>
            <div class="popover-body">
                <?php View::partial('galerie/_edit', [
                    'photo' => $photo, 'phases' => $phases, 'tasks' => $tasks,
                    'action' => '/galerie/' . $photo['id'], 'cancelPopover' => true,
                ]); ?>
            </div>
        </dialog>
        <?php endforeach; ?>
        <?php endforeach; ?>
    <?php endforeach; ?>

    <form id="galerie-bulk-form" method="post" action="/galerie/supprimer-selection" data-confirm="Supprimer cette photo ?">
        <?= Csrf::field() ?>
    </form>

    <dialog id="galerie-bulk-edit" class="popover">
        <div class="popover-header">
            <h3>Modifier la sélection</h3>
            <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <form id="galerie-bulk-edit-form" method="post" action="/galerie/modifier-selection" class="form-grid cols-2">
                <?= Csrf::field() ?>
                <div id="galerie-bulk-edit-ids"></div>
                <div class="field span-2">
                    <span class="field-hint">Seuls les champs modifiés ci-dessous seront appliqués à toutes les photos sélectionnées ; laissez « Ne pas modifier » pour conserver la valeur actuelle de chaque photo.</span>
                </div>
                <div class="field">
                    <label for="galerie-bulk-phase">Phase</label>
                    <select id="galerie-bulk-phase" name="phase_id">
                        <option value="" selected>Ne pas modifier</option>
                        <option value="0">— Aucune —</option>
                        <?php foreach ($phases as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= h($p['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" data-autocomplete-field>
                    <label for="galerie-bulk-task">Tâche</label>
                    <select id="galerie-bulk-task" name="task_id" data-placeholder="Rechercher une tâche…">
                        <option value="" selected>Ne pas modifier</option>
                        <option value="0">— Aucune —</option>
                        <?php foreach ($tasks as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= h(($t['phase_nom'] ? $t['phase_nom'] . ' · ' : '') . $t['titre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-actions span-2">
                    <button type="submit" class="btn btn-primary">Appliquer</button>
                    <button type="button" class="btn" data-close-popover>Annuler</button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog id="galerie-lightbox" class="popover popover-lightbox">
        <div class="popover-header">
            <h3>Photo</h3>
            <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
        </div>
        <div class="lightbox-body">
            <div class="lightbox-image-wrap">
                <button type="button" class="lightbox-nav lightbox-prev" title="Photo précédente"><?= icon('chevron-left') ?></button>
                <img class="lightbox-image" src="" alt="">
                <button type="button" class="lightbox-nav lightbox-next" title="Photo suivante"><?= icon('chevron-right') ?></button>
            </div>
            <div class="lightbox-info">
                <div class="lightbox-field">
                    <span class="field-hint">Phase</span>
                    <div class="lightbox-value lightbox-phase"></div>
                </div>
                <div class="lightbox-field">
                    <span class="field-hint">Tâche</span>
                    <div class="lightbox-value lightbox-tache"></div>
                </div>
                <div class="lightbox-field">
                    <span class="field-hint">Légende</span>
                    <div class="lightbox-value lightbox-legende"></div>
                </div>
                <div class="lightbox-field">
                    <span class="field-hint">Date de prise</span>
                    <div class="lightbox-value lightbox-date"></div>
                </div>
            </div>
        </div>
    </dialog>
<?php endif; ?>
