<?php
/** @var array<string, array> $groupes */
/** @var array $phases */
/** @var array $tasks */
?>
<?php
$nbPhotos = 0;
foreach ($groupes as $parTache) {
    foreach ($parTache as $photos) {
        $nbPhotos += count($photos);
    }
}
$nbPhases = count($groupes);

// Photo du jour : tirée parmi les favoris (sinon parmi toutes les photos), stable pour la journée.
$toutes = [];
foreach ($groupes as $phaseNom => $parTache) {
    foreach ($parTache as $photos) {
        foreach ($photos as $photo) {
            $photo['phase_nom'] = $phaseNom;
            $toutes[] = $photo;
        }
    }
}
$nbFavoris = count(array_filter($toutes, fn($p) => !empty($p['favori'])));
?>
<div class="toolbar">
    <h1><?= icon('image') ?> <?= __h('Galerie photos') ?></h1>
</div>

<?php if ($nbPhotos > 0):
    $datesToutes = array_column($toutes, 'date_prise');
    sort($datesToutes);
    $periodeToutes = format_date($datesToutes[0]) . (end($datesToutes) !== $datesToutes[0] ? ' → ' . format_date(end($datesToutes)) : '');
?>
<?php /* Résumé du chantier en images : total (violet), favoris (filtre), actions ludiques (photo au hasard, diaporama). Les boutons gardent leurs identifiants (voir assets/app.js). */ ?>
<div class="page-top galerie-resume">
    <div class="card card-cell galerie-tuile galerie-tuile-total">
        <?php /* Le nombre en gros : la traduction contient <strong>, qui prend la classe .stat. */ ?>
        <span class="galerie-tuile-nb"><?= str_replace('<strong>', '<strong class="stat stat-xl">', _nf('<strong>%d</strong> photo', '<strong>%d</strong> photos', $nbPhotos)) ?></span>
        <span class="galerie-tuile-sous"><?= _nf('<strong>%d</strong> phase', '<strong>%d</strong> phases', $nbPhases) ?> · <?= h($periodeToutes) ?></span>
    </div>
    <button type="button" class="card card-cell galerie-tuile galerie-tuile-fav" id="galerie-fav-filter" aria-pressed="false" title="<?= __h('Afficher uniquement les favoris') ?>">
        <span class="galerie-tuile-coeur"><?= icon('heart') ?></span>
        <span class="galerie-tuile-nb"><span class="galerie-fav-count stat stat-xl"><?= $nbFavoris ?></span> <?= __h('Favoris') ?></span>
        <span class="galerie-tuile-sous"><?= __h('Afficher uniquement les favoris') ?></span>
    </button>
    <div class="card card-cell galerie-tuile galerie-tuile-fun">
        <span class="galerie-tuile-nb"><?= __h('Revivre le chantier') ?></span>
        <div class="galerie-tuile-actions">
            <button type="button" class="btn btn-sm" id="galerie-slideshow" title="<?= __h('Lancer le diaporama') ?>"><?= icon('play') ?> <?= __h('Diaporama') ?></button>
            <button type="button" class="btn btn-sm" id="galerie-random" title="<?= __h('Ouvrir une photo au hasard') ?>"><?= icon('shuffle') ?> <?= __h('Au hasard') ?></button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php View::partial('_ajout_flottant', ['id' => 'ajouter-photos', 'label' => __('Ajouter des photos'), 'bulle' => __("Ajoutez vos photos d'un clic, ici")]); ?>
<dialog id="ajouter-photos" class="popover">
    <div class="popover-header">
        <h3><?= __h('Ajouter des photos') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('galerie/_upload', ['phases' => $phases, 'tasks' => $tasks]); ?>
    </div>
</dialog>

<?php if (empty($groupes)): ?>
    <div class="card empty-state galerie-empty">
        <svg class="galerie-empty-art" viewBox="0 0 120 90" width="140" aria-hidden="true">
            <rect x="8" y="22" width="104" height="60" rx="10" fill="none" stroke="currentColor" stroke-width="3"/>
            <path d="M40 22l6-10h28l6 10" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
            <circle cx="60" cy="52" r="16" fill="none" stroke="currentColor" stroke-width="3"/>
            <circle cx="60" cy="52" r="6" fill="currentColor" opacity=".35"/>
            <circle cx="96" cy="34" r="3" fill="currentColor"/>
        </svg>
        <p><strong><?= __h('Votre album est encore vide') ?></strong></p>
        <p><?= __h('Immortalisez le premier coup de cutter, la première vis… Ajoutez votre première photo ci-dessus.') ?></p>
    </div>
<?php else: ?>
    <div class="galerie-filters">
        <div class="galerie-chips" role="group" aria-label="<?= __h('Filtrer par phase') ?>">
            <button type="button" class="chip chip-pick is-active" data-phase-filter=""><?= __h('Toutes') ?> <span class="chip chip-count"><?= $nbPhotos ?></span></button>
            <?php foreach ($groupes as $phaseNom => $parTache): ?>
                <?php $nb = array_sum(array_map('count', $parTache)); ?>
                <button type="button" class="chip chip-pick" data-phase-filter="<?= h(__($phaseNom)) ?>"><?= h(__($phaseNom)) ?> <span class="chip chip-count"><?= $nb ?></span></button>
            <?php endforeach; ?>
        </div>
        <div class="galerie-filter-tools">
            <select id="galerie-sort" aria-label="<?= __h('Tri des photos') ?>">
                <option value="asc"><?= __h('Plus anciennes d\'abord') ?></option>
                <option value="desc"><?= __h('Plus récentes d\'abord') ?></option>
            </select>
            <div class="galerie-view-toggle" role="group" aria-label="<?= __h('Mode d\'affichage') ?>">
                <button type="button" class="btn btn-sm is-active" data-view="phase"><?= icon('layers') ?> <?= __h('Par phase') ?></button>
                <button type="button" class="btn btn-sm" data-view="date"><?= icon('calendar') ?> <?= __h('Par date') ?></button>
            </div>
        </div>
    </div>
    <div class="float-bar galerie-bulk-bar" id="galerie-bulk-bar">
        <span class="galerie-bulk-count" id="galerie-bulk-count"><?= _nf('%d photo sélectionnée', '%d photos sélectionnées', 0) ?></span>
        <span class="float-bar-sep"></span>
        <button type="button" class="float-btn" id="galerie-compare-open" hidden><?= icon('columns-2') ?> <?= __h('Comparer avant / après') ?></button>
        <button type="button" class="float-btn" id="galerie-bulk-edit-open"><?= icon('pencil') ?> <?= __h('Modifier la sélection') ?></button>
        <button type="submit" form="galerie-bulk-form" class="float-btn is-danger"><?= icon('trash-2') ?> <?= __h('Supprimer la sélection') ?></button>
        <span class="float-bar-sep"></span>
        <button type="button" class="float-btn" id="galerie-bulk-clear"><?= __h('Annuler la sélection') ?></button>
    </div>

    <div id="galerie-cards">
    <?php foreach ($groupes as $phaseNom => $parTache): ?>
        <?php
        $nbPhase = array_sum(array_map('count', $parTache));
        $datesPhase = [];
        $minis = [];
        foreach ($parTache as $photos) {
            foreach ($photos as $p) {
                $datesPhase[] = $p['date_prise'];
                $minis[] = $p['chemin_miniature'];
            }
        }
        sort($datesPhase);
        $periode = format_date($datesPhase[0]) . (end($datesPhase) !== $datesPhase[0] ? ' → ' . format_date(end($datesPhase)) : '');
        $phaseLbl = __($phaseNom);
        ?>
        <div class="card galerie-card" data-phase="<?= h($phaseLbl) ?>">
            <div class="galerie-card-head">
                <h3 class="mt-0"><?= h($phaseLbl) ?></h3>
                <span class="galerie-card-meta"><?= _nf('<strong>%d</strong> photo', '<strong>%d</strong> photos', $nbPhase) ?> · <?= h($periode) ?></span>
                <button type="button" class="galerie-card-toggle" aria-expanded="true" title="<?= __h('Replier / déplier la phase') ?>"><?= icon('chevron-left') ?></button>
            </div>
            <div class="galerie-card-strip" aria-hidden="true">
                <?php foreach (array_slice($minis, 0, 10) as $mini): ?><img class="cover" src="<?= h($mini) ?>" alt="" loading="lazy"><?php endforeach; ?>
                <?php if ($nbPhase > 10): ?><span>+<?= $nbPhase - 10 ?></span><?php endif; ?>
            </div>
            <?php foreach ($parTache as $tacheNom => $photos): ?>
                <?php if (count($parTache) > 1): ?>
                    <h4 class="galerie-tache-heading"><?= icon('list-checks') ?> <?= h(__($tacheNom)) ?></h4>
                <?php endif; ?>
                <div class="galerie-grid">
                    <?php foreach ($photos as $photo): ?>
                        <div class="galerie-item<?= !empty($photo['favori']) ? ' is-fav' : '' ?>" data-phase="<?= h($phaseLbl) ?>">
                            <div class="galerie-thumb">
                                <a href="<?= h($photo['chemin']) ?>" target="_blank" rel="noopener" data-lightbox
                                   data-id="<?= $photo['id'] ?>"
                                   data-iso="<?= h($photo['date_prise']) ?>"
                                   data-phase="<?= h($phaseLbl) ?>"
                                   data-tache="<?= h($photo['task_titre'] ?? '') ?>"
                                   data-legende="<?= h($photo['legende'] ?? '') ?>"
                                   data-date="<?= h(format_date($photo['date_prise'])) ?>">
                                    <img class="cover" src="<?= h($photo['chemin_miniature']) ?>" alt="<?= h($photo['legende'] ?? '') ?>" loading="lazy">
                                </a>
                                <div class="galerie-overlay">
                                    <span class="chip chip-overlay"><?= format_date($photo['date_prise']) ?></span>
                                    <span class="chip galerie-phase-tag"><?= h($phaseLbl) ?></span>
                                </div>
                            </div>
                            <label class="galerie-item-select">
                                <input type="checkbox" class="galerie-select-checkbox" name="photo_ids[]" value="<?= $photo['id'] ?>" form="galerie-bulk-form">
                            </label>
                            <button type="button" class="galerie-fav" data-fav-url="/galerie/<?= $photo['id'] ?>/favori" title="<?= __h('Ajouter aux favoris') ?>" aria-label="<?= __h('Favori') ?>"><?= icon('heart') ?></button>
                            <div class="galerie-item-meta">
                                <div class="kebab">
                                    <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
                                    <div class="kebab-menu">
                                        <button type="button" class="kebab-item" data-open-popover="edit-photo-<?= $photo['id'] ?>"><?= icon('pencil') ?> <?= __h('Modifier') ?></button>
                                        <form method="post" action="/galerie/<?= $photo['id'] ?>/delete" data-confirm="<?= __h('Supprimer cette photo ?') ?>">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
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
    </div>
    <div id="galerie-timeline" class="galerie-timeline" hidden></div>
    <?php foreach ($groupes as $parTache): ?>
        <?php foreach ($parTache as $photos): ?>
        <?php foreach ($photos as $photo): ?>
        <dialog id="edit-photo-<?= $photo['id'] ?>" class="popover">
            <div class="popover-header">
                <h3><?= __h('Modifier la photo') ?></h3>
                <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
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

    <form id="galerie-bulk-form" method="post" action="/galerie/supprimer-selection" data-confirm="<?= __h('Supprimer cette photo ?') ?>">
        <?= Csrf::field() ?>
    </form>

    <dialog id="galerie-bulk-edit" class="popover">
        <div class="popover-header">
            <h3><?= __h('Modifier la sélection') ?></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <?php /* Mêmes briques que les autres fenêtres (.form-sheet) ; les <select> deviennent la liste déroulante des formulaires (assets/app.js). */ ?>
            <form id="galerie-bulk-edit-form" method="post" action="/galerie/modifier-selection" class="form-sheet galerie-form" data-tache-form>
                <?= Csrf::field() ?>
                <div id="galerie-bulk-edit-ids"></div>
                <p class="field-hint form-lead"><?= __h('Seuls les champs modifiés ci-dessous seront appliqués à toutes les photos sélectionnées ; laissez « Ne pas modifier » pour conserver la valeur actuelle de chaque photo.') ?></p>
                <div class="form-panels">
                    <section class="form-panel">
                        <label class="form-label" for="galerie-bulk-phase"><?= __h('Phase') ?></label>
                        <select id="galerie-bulk-phase" name="phase_id">
                            <option value="" selected><?= __h('Ne pas modifier') ?></option>
                            <option value="0"><?= __h('— Aucune —') ?></option>
                            <?php foreach ($phases as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= h($p['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </section>
                    <section class="form-panel">
                        <div class="field" data-autocomplete-field>
                            <label class="form-label" for="galerie-bulk-task"><?= __h('Tâche') ?></label>
                            <select id="galerie-bulk-task" name="task_id" data-placeholder="<?= __h('Rechercher une tâche…') ?>">
                                <option value="" selected><?= __h('Ne pas modifier') ?></option>
                                <option value="0"><?= __h('— Aucune —') ?></option>
                                <?php foreach ($tasks as $t): ?>
                                    <option value="<?= $t['id'] ?>"><?= h(($t['phase_nom'] ? $t['phase_nom'] . ' · ' : '') . $t['titre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </section>
                </div>
                <div class="form-actions form-actions-end">
                    <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
                    <button type="submit" class="btn btn-primary"><?= __h('Appliquer') ?></button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog id="galerie-compare" class="popover popover-lightbox lightbox-dark">
        <div class="popover-header">
            <h3><?= __h('Avant / après') ?></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
        <div class="compare-body">
            <div class="compare-picks">
                <label><?= __h('Avant') ?> <select class="compare-pick compare-pick-before"></select></label>
                <label><?= __h('Après') ?> <select class="compare-pick compare-pick-after"></select></label>
            </div>
            <div class="compare-stage">
                <div class="compare-layer"><img class="compare-img compare-after" src="" alt="<?= __h('Après') ?>"></div>
                <div class="compare-layer compare-layer-before"><img class="compare-img compare-before" src="" alt="<?= __h('Avant') ?>"></div>
                <span class="chip chip-overlay compare-tag compare-tag-before"></span>
                <span class="chip chip-overlay compare-tag compare-tag-after"></span>
                <div class="compare-handle" role="slider" tabindex="0" aria-label="<?= __h('Séparation avant / après') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="50"><span><?= icon('chevron-left') ?><?= icon('chevron-right') ?></span></div>
            </div>
        </div>
    </dialog>

    <dialog id="galerie-lightbox" class="popover popover-lightbox lightbox-dark">
        <div class="popover-header">
            <h3><?= __h('Photo') ?> <span class="lightbox-counter"></span></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
        <div class="lightbox-body">
            <div class="lightbox-image-wrap">
                <button type="button" class="lightbox-nav lightbox-prev" title="<?= __h('Photo précédente') ?>"><?= icon('chevron-left') ?></button>
                <img class="lightbox-image" src="" alt="">
                <button type="button" class="lightbox-nav lightbox-next" title="<?= __h('Photo suivante') ?>"><?= icon('chevron-right') ?></button>
            </div>
            <div class="lightbox-info">
                <div class="lightbox-field">
                    <span class="field-hint"><?= __h('Phase') ?></span>
                    <div class="lightbox-value lightbox-phase"></div>
                </div>
                <div class="lightbox-field">
                    <span class="field-hint"><?= __h('Tâche') ?></span>
                    <div class="lightbox-value lightbox-tache"></div>
                </div>
                <div class="lightbox-field">
                    <span class="field-hint"><?= __h('Légende') ?></span>
                    <div class="lightbox-value lightbox-legende"></div>
                </div>
                <div class="lightbox-field">
                    <span class="field-hint"><?= __h('Date de prise') ?></span>
                    <div class="lightbox-value lightbox-date"></div>
                </div>
            </div>
            <div class="lightbox-strip" aria-label="<?= __h('Miniatures') ?>"></div>
        </div>
    </dialog>
<?php endif; ?>
