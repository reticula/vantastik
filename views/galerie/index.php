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
$pool = $nbFavoris ? array_values(array_filter($toutes, fn($p) => !empty($p['favori']))) : $toutes;
$photoDuJour = $pool ? $pool[crc32(date('Y-m-d')) % count($pool)] : null;
$moisFr = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$dateDuJour = date('j') . (date('j') === '1' ? 'er' : '') . ' ' . $moisFr[(int)date('n')];
?>
<div class="toolbar">
    <h1><?= icon('image') ?> Galerie photos</h1>
    <?php if ($nbPhotos > 0): ?>
        <div class="galerie-fun-actions">
            <span class="galerie-stat"><strong><?= $nbPhotos ?></strong> photo<?= $nbPhotos > 1 ? 's' : '' ?> · <strong><?= $nbPhases ?></strong> phase<?= $nbPhases > 1 ? 's' : '' ?></span>
            <button type="button" class="btn btn-sm" id="galerie-fav-filter" aria-pressed="false" title="Afficher uniquement les favoris"><?= icon('heart') ?> Favoris <span class="galerie-fav-count"><?= $nbFavoris ?></span></button>
            <button type="button" class="btn btn-sm" id="galerie-random" title="Ouvrir une photo au hasard"><?= icon('shuffle') ?> Au hasard</button>
            <button type="button" class="btn btn-sm" id="galerie-slideshow" title="Lancer le diaporama"><?= icon('play') ?> Diaporama</button>
        </div>
    <?php endif; ?>
</div>

<details class="card">
    <summary><strong>+ Ajouter des photos</strong></summary>
    <div style="margin-top:1rem">
        <?php View::partial('galerie/_upload', ['phases' => $phases, 'tasks' => $tasks]); ?>
    </div>
</details>

<?php if (empty($groupes)): ?>
    <div class="card empty-state galerie-empty">
        <svg class="galerie-empty-art" viewBox="0 0 120 90" width="140" aria-hidden="true">
            <rect x="8" y="22" width="104" height="60" rx="10" fill="none" stroke="currentColor" stroke-width="3"/>
            <path d="M40 22l6-10h28l6 10" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
            <circle cx="60" cy="52" r="16" fill="none" stroke="currentColor" stroke-width="3"/>
            <circle cx="60" cy="52" r="6" fill="currentColor" opacity=".35"/>
            <circle cx="96" cy="34" r="3" fill="currentColor"/>
        </svg>
        <p><strong>Votre album est encore vide</strong></p>
        <p>Immortalisez le premier coup de cutter, la première vis… Ajoutez votre première photo ci-dessus.</p>
    </div>
<?php else: ?>
    <?php if ($photoDuJour): ?>
        <div class="galerie-hero-wrap">
            <button type="button" class="galerie-hero" data-open-photo="<?= (int)$photoDuJour['id'] ?>" style="--hero-img:url('<?= h($photoDuJour['chemin']) ?>')">
                <span class="galerie-hero-bg" aria-hidden="true"></span>
                <img class="galerie-hero-img" src="<?= h($photoDuJour['chemin_miniature']) ?>" alt="">
                <span class="galerie-hero-text">
                    <span class="galerie-hero-kicker"><?= icon('sparkles') ?> <?= $nbFavoris ? 'Favori' : 'Photo' ?> du <?= h($dateDuJour) ?></span>
                    <span class="galerie-hero-title"><?= h($photoDuJour['legende'] ?: ($photoDuJour['task_titre'] ?: $photoDuJour['phase_nom'])) ?></span>
                    <span class="galerie-hero-sub"><?= h($photoDuJour['phase_nom']) ?> · <?= h(french_date($photoDuJour['date_prise'])) ?></span>
                </span>
            </button>
            <button type="button" class="btn btn-sm galerie-hero-phase" data-phase-link="<?= h($photoDuJour['phase_nom']) ?>">Voir toute la phase <?= icon('chevron-right') ?></button>
        </div>
    <?php endif; ?>

    <div class="galerie-filters">
        <div class="galerie-chips" role="group" aria-label="Filtrer par phase">
            <button type="button" class="galerie-chip is-active" data-phase-filter="">Toutes <span><?= $nbPhotos ?></span></button>
            <?php foreach ($groupes as $phaseNom => $parTache): ?>
                <?php $nb = array_sum(array_map('count', $parTache)); ?>
                <button type="button" class="galerie-chip" data-phase-filter="<?= h($phaseNom) ?>"><?= h($phaseNom) ?> <span><?= $nb ?></span></button>
            <?php endforeach; ?>
        </div>
        <div class="galerie-filter-tools">
            <select id="galerie-sort" aria-label="Tri des photos">
                <option value="asc">Plus anciennes d'abord</option>
                <option value="desc">Plus récentes d'abord</option>
            </select>
            <div class="galerie-view-toggle" role="group" aria-label="Mode d'affichage">
                <button type="button" class="btn btn-sm is-active" data-view="phase"><?= icon('layers') ?> Par phase</button>
                <button type="button" class="btn btn-sm" data-view="date"><?= icon('calendar') ?> Par date</button>
            </div>
        </div>
    </div>
    <div class="galerie-bulk-bar" id="galerie-bulk-bar">
        <span id="galerie-bulk-count">0 photo sélectionnée</span>
        <button type="button" class="btn btn-sm" id="galerie-compare-open" hidden><?= icon('columns-2') ?> Comparer avant / après</button>
        <button type="button" class="btn btn-sm" id="galerie-bulk-edit-open"><?= icon('pencil') ?> Modifier la sélection</button>
        <button type="submit" form="galerie-bulk-form" class="btn btn-sm btn-danger"><?= icon('trash-2') ?> Supprimer la sélection</button>
        <button type="button" class="btn btn-sm" id="galerie-bulk-clear">Annuler la sélection</button>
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
        $periode = french_date($datesPhase[0]) . (end($datesPhase) !== $datesPhase[0] ? ' → ' . french_date(end($datesPhase)) : '');
        ?>
        <div class="card galerie-card" data-phase="<?= h($phaseNom) ?>">
            <div class="galerie-card-head">
                <h3 class="mt-0"><?= h($phaseNom) ?></h3>
                <span class="galerie-card-meta"><strong><?= $nbPhase ?></strong> photo<?= $nbPhase > 1 ? 's' : '' ?> · <?= h($periode) ?></span>
                <button type="button" class="galerie-card-toggle" aria-expanded="true" title="Replier / déplier la phase"><?= icon('chevron-left') ?></button>
            </div>
            <div class="galerie-card-strip" aria-hidden="true">
                <?php foreach (array_slice($minis, 0, 10) as $mini): ?><img src="<?= h($mini) ?>" alt="" loading="lazy"><?php endforeach; ?>
                <?php if ($nbPhase > 10): ?><span>+<?= $nbPhase - 10 ?></span><?php endif; ?>
            </div>
            <?php foreach ($parTache as $tacheNom => $photos): ?>
                <?php if (count($parTache) > 1): ?>
                    <h4 class="galerie-tache-heading"><?= icon('list-checks') ?> <?= h($tacheNom) ?></h4>
                <?php endif; ?>
                <div class="galerie-grid<?= count($photos) >= 5 ? ' is-mosaic' : '' ?>">
                    <?php foreach ($photos as $photo): ?>
                        <div class="galerie-item<?= !empty($photo['favori']) ? ' is-fav' : '' ?>" data-phase="<?= h($phaseNom) ?>">
                            <div class="galerie-thumb">
                                <a href="<?= h($photo['chemin']) ?>" target="_blank" rel="noopener" data-lightbox
                                   data-id="<?= $photo['id'] ?>"
                                   data-iso="<?= h($photo['date_prise']) ?>"
                                   data-phase="<?= h($phaseNom) ?>"
                                   data-tache="<?= h($photo['task_titre'] ?? '') ?>"
                                   data-legende="<?= h($photo['legende'] ?? '') ?>"
                                   data-date="<?= h(french_date($photo['date_prise'])) ?>">
                                    <img src="<?= h($photo['chemin_miniature']) ?>" alt="<?= h($photo['legende'] ?? '') ?>" loading="lazy">
                                </a>
                                <div class="galerie-overlay">
                                    <?php if (!empty($photo['legende']) || !empty($photo['task_titre'])): ?>
                                        <span class="galerie-cap"><?= h($photo['legende'] ?: $photo['task_titre']) ?></span>
                                    <?php endif; ?>
                                    <span class="galerie-date"><?= french_date($photo['date_prise']) ?></span>
                                    <span class="galerie-phase-tag"><?= h($phaseNom) ?></span>
                                </div>
                            </div>
                            <label class="galerie-item-select">
                                <input type="checkbox" class="galerie-select-checkbox" name="photo_ids[]" value="<?= $photo['id'] ?>" form="galerie-bulk-form">
                            </label>
                            <button type="button" class="galerie-fav" data-fav-url="/galerie/<?= $photo['id'] ?>/favori" title="Ajouter aux favoris" aria-label="Favori"><?= icon('heart') ?></button>
                            <div class="galerie-item-meta">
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
    </div>
    <div id="galerie-timeline" class="galerie-timeline" hidden></div>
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

    <dialog id="galerie-compare" class="popover popover-lightbox">
        <div class="popover-header">
            <h3>Avant / après</h3>
            <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
        </div>
        <div class="compare-body">
            <div class="compare-stage">
                <img class="compare-img compare-after" src="" alt="Après">
                <img class="compare-img compare-before" src="" alt="Avant">
                <span class="compare-tag compare-tag-before"></span>
                <span class="compare-tag compare-tag-after"></span>
                <div class="compare-handle" aria-hidden="true"><span><?= icon('chevron-left') ?><?= icon('chevron-right') ?></span></div>
            </div>
            <input type="range" class="compare-range" min="0" max="100" value="50" aria-label="Curseur avant / après">
        </div>
    </dialog>

    <dialog id="galerie-lightbox" class="popover popover-lightbox lightbox-dark">
        <div class="popover-header">
            <h3>Photo <span class="lightbox-counter"></span></h3>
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
            <div class="lightbox-strip" aria-label="Miniatures"></div>
        </div>
    </dialog>
<?php endif; ?>
