<div class="toolbar">
    <h1><?= icon('list-checks') ?> <?= __h('Tâches') ?></h1>
</div>

<div class="tabs">
    <a href="/taches?vue=gantt" class="<?= $vue === 'gantt' ? 'active' : '' ?>"><?= icon('chart-gantt') ?> <?= __h('Vue timeline') ?></a>
    <a href="/taches?vue=planning" class="<?= $vue === 'planning' ? 'active' : '' ?>"><?= icon('calendar') ?> <?= __h('Vue planning') ?></a>
    <a href="/taches?vue=liste" class="<?= $vue === 'liste' ? 'active' : '' ?>"><?= icon('list') ?> <?= __h('Vue liste') ?></a>
</div>

<details class="card ajout-carte">
    <summary><span class="ajout-carte-plus" aria-hidden="true"><?= icon('plus') ?></span> <?= __h('Ajouter une tâche') ?></summary>
    <div class="ajout-carte-form">
        <?php View::partial('taches/_form', [
            'task' => null, 'statuts' => $statuts, 'priorites' => $priorites,
            'phases' => $phases, 'categories' => $categories, 'action' => '/taches',
        ]); ?>
    </div>
</details>

<form method="get" action="/taches" class="filters">
    <input type="hidden" name="vue" value="<?= h($vue) ?>">
    <?php if ($vue === 'gantt' && $zoom !== 'mois'): ?><input type="hidden" name="zoom" value="<?= h($zoom) ?>"><?php endif; ?>
    <div class="search-field">
        <input type="search" name="recherche" placeholder="<?= __h('Rechercher une tâche, une note…') ?>" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="<?= __h('Rechercher') ?>"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('statut', __('Tous les statuts'), array_combine(array_keys($statuts), array_map('__', array_keys($statuts))), $filtreStatuts) ?>
    <?= multi_select_filter('priorite', __('Toutes les priorités'), array_combine(array_keys($priorites), array_map('__', array_keys($priorites))), $filtrePriorites) ?>
    <?= multi_select_filter('phase_id', __('Toutes les phases'), array_column($phases, 'nom', 'id'), $filtrePhases) ?>
    <div class="daterange-filter" data-date-range data-date-range-filter data-placeholder="<?= __h('Échéance (période)') ?>">
        <div class="date-range-fields">
            <input type="date" name="echeance_min" data-range-start value="<?= h($filtreEcheanceMin ?? '') ?>">
            <input type="date" name="echeance_max" data-range-end value="<?= h($filtreEcheanceMax ?? '') ?>">
        </div>
    </div>
    <?php if ($filtreStatuts || $filtrePriorites || $filtrePhases || $filtreEcheanceMin || $filtreEcheanceMax || $recherche !== ''): ?>
        <a href="/taches?vue=<?= h($vue) ?>" class="btn btn-sm" data-reset-filters><?= __h('Réinitialiser') ?></a>
    <?php endif; ?>
</form>

<?php if ($vue === 'planning'): ?>

    <?php if (empty($groups)): ?>
        <div class="card empty-state"><?= __h('Aucune tâche ne correspond à ces filtres.') ?></div>
    <?php endif; ?>

    <?php $sortBase = array_filter(['vue' => 'planning', 'statut' => $filtreStatuts, 'priorite' => $filtrePriorites, 'phase_id' => $filtrePhases, 'echeance_min' => $filtreEcheanceMin, 'echeance_max' => $filtreEcheanceMax, 'recherche' => $recherche]); ?>
    <?php foreach ($groups as $phaseNom => $tasksInPhase): ?>
        <div class="card">
            <?php
            $phaseLabel = $phaseNom === 'Sans phase' ? __('Sans phase') : $phaseNom;
            // Même gélule que les phases de la vue timeline (voir Charts::gantt()) : couleur du statut de la phase,
            // pastille d'avancement (moyenne des tâches, "Terminé" = 100 %) et nombre de tâches.
            $phCouleur = $statuts[$tasksInPhase[0]['phase_statut'] ?? ''] ?? '#64748b';
            $phPct = (int)round(array_sum(array_map(
                fn($x) => Vocab::is($x['statut'], 'done') ? 100 : max(0, min(100, (int)$x['pct_termine'])),
                $tasksInPhase
            )) / max(1, count($tasksInPhase)));
            ?>
            <div class="phase-gelule" style="--bar-color:<?= h($phCouleur) ?>;--bar-ink:<?= h(couleur_texte_sur($phCouleur)) ?>">
                <span class="phase-gelule-titre"><?= h($phaseNom === 'Sans phase' ? $phaseLabel : __f('Phase %s', $phaseNom)) ?></span>
                <span class="phase-gelule-pct" style="--p:<?= $phPct ?>%"><span><?= $phPct ?> %</span></span>
                <span class="phase-gelule-compte"><?= h(_nf('%d tâche', '%d tâches', count($tasksInPhase))) ?></span>
            </div>
            <div class="table-scroll">
            <table class="table-planning">
                <thead>
                <tr>
                    <?= sort_th(__('Tâche'), 'titre', $tri, $direction, $sortBase) ?>
                    <?= sort_th(__('Priorité'), 'priorite', $tri, $direction, $sortBase, 'priorite-col') ?>
                    <?= sort_th(__('Début'), 'date_debut', $tri, $direction, $sortBase, 'date-col') ?>
                    <?= sort_th(__('Fin'), 'echeance', $tri, $direction, $sortBase, 'date-col') ?>
                    <th class="num duree-col"><?= __h('Durée') ?></th>
                    <?= sort_th(__('Statut'), 'statut', $tri, $direction, $sortBase, 'num statut-col') ?>
                    <?= sort_th(__('Avancement'), 'avancement', $tri, $direction, $sortBase, 'num') ?>
                    <th class="notes-cell"><?= __h('Notes') ?></th><th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($tasksInPhase as $t):
                    // Même logique que les livraisons (row-livree/row-en-retard, voir livraisons/index.php) :
                    // rouge "en retard" (échéance dépassée, pas encore terminée), grisée/barrée "Terminé".
                    $rowClass = match (true) {
                        Vocab::is($t['statut'], 'done') => 'row-done',
                        $t['echeance'] !== null && $t['echeance'] < date('Y-m-d') => 'row-en-retard',
                        default => '',
                    };
                ?>
                    <tr class="<?= h($rowClass) ?>">
                        <td>
                            <button type="button" class="row-nom-btn" data-open-popover="edit-task-<?= $t['id'] ?>" title="<?= h(__f('Modifier « %s »', $t['titre'])) ?>">
                                <?php if (!empty($t['alerte_active'])): ?><span class="task-alerte-icon<?= $rowClass === 'row-en-retard' ? ' is-late' : '' ?>" title="<?= $rowClass === 'row-en-retard' ? __h('Alerte activée — échéance dépassée') : __h('Alerte activée') ?>"><?= icon('bell') ?></span><?php endif; ?>
                                <?= h($t['titre']) ?>
                            </button>
                        </td>
                        <td class="priorite-col"><?= badge_select('priorite', $t['priorite'], '/taches/' . $t['id'] . '/priorite', 'priorite') ?></td>
                        <?php if (Vocab::is($t['statut'], 'done')): ?>
                            <td class="date-static"><?= french_date($t['date_debut']) ?></td>
                            <td class="date-static"><?= french_date($t['echeance']) ?></td>
                        <?php else: ?>
                            <td><?= date_inline_input('date_debut', $t['date_debut'], '/taches/' . $t['id'] . '/dates', [
                                'echeance' => $t['echeance'],
                            ]) ?></td>
                            <td><?= date_inline_input('echeance', $t['echeance'], '/taches/' . $t['id'] . '/dates', [
                                'date_debut' => $t['date_debut'],
                            ], field_error_matches($fieldError, 'task', $t['id'], 'echeance')) ?></td>
                        <?php endif; ?>
                        <td class="num duree-col"><?= $t['duree_jours'] !== null ? h(__f('%d j', (int)$t['duree_jours'])) : '—' ?></td>
                        <td class="num"><?= badge_select('statut_tache', $t['statut'], '/taches/' . $t['id'] . '/statut') ?></td>
                        <td class="num">
                            <div class="progress-track"><div class="progress-fill" style="width:<?= (int)$t['pct_termine'] ?>%"></div></div>
                        </td>
                        <td class="notes-cell" title="<?= h($t['notes']) ?>"><?= h($t['notes']) ?></td>
                        <td class="row-actions">
                            <div class="kebab">
                                <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
                                <div class="kebab-menu">
                                    <button type="button" class="kebab-item" data-open-popover="edit-task-<?= $t['id'] ?>"><?= icon('pencil') ?> <?= __h('Modifier') ?></button>
                                    <form method="post" action="/taches/<?= $t['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer la tâche « %s » ?', $t['titre'])) ?>">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                                        <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php $phaseId = (int)($tasksInPhase[0]['phase_id'] ?? 0); ?>
            <div class="taches-phase-add">
                <button type="button" class="btn btn-sm" data-open-popover="ajouter-tache-phase-<?= $phaseId ?>"><?= __h('+ Ajouter une tâche') ?></button>
            </div>
        </div>
        <?php foreach ($tasksInPhase as $t): ?>
        <dialog id="edit-task-<?= $t['id'] ?>" class="popover">
            <div class="popover-header">
                <h3><?= __h('Modifier la tâche') ?></h3>
                <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
            </div>
            <div class="popover-body">
                <?php View::partial('taches/_form', [
                    'task' => $t, 'statuts' => $statuts, 'priorites' => $priorites,
                    'phases' => $phases, 'categories' => $categories,
                    'action' => '/taches/' . $t['id'], 'cancelPopover' => true,
                ]); ?>
            </div>
        </dialog>
        <?php endforeach; ?>
        <dialog id="ajouter-tache-phase-<?= $phaseId ?>" class="popover">
            <div class="popover-header">
                <h3><?= h(__f('Ajouter une tâche — %s', $phaseLabel)) ?></h3>
                <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
            </div>
            <div class="popover-body">
                <?php View::partial('taches/_form', [
                    'task' => $phaseId ? ['phase_id' => $phaseId] : null, 'statuts' => $statuts, 'priorites' => $priorites,
                    'phases' => $phases, 'categories' => $categories,
                    'action' => '/taches', 'cancelPopover' => true,
                ]); ?>
            </div>
        </dialog>
    <?php endforeach; ?>

<?php elseif ($vue === 'gantt'): ?>

    <?php if (empty($groups)): ?>
        <div class="card empty-state"><?= __h('Aucune tâche ne correspond à ces filtres.') ?></div>
    <?php else: ?>
        <div class="card">
            <?= Charts::gantt($groups, $statuts, $priorites, $zoom) ?>
        </div>
        <?php /* Barre flottante en bas à droite : zoom (W/M/Q/A), sélecteur de mois, retour à aujourd'hui (T) — assets/app.js, initGanttNavigation(). */ ?>
        <div class="gantt-flottant" data-gantt-nav role="toolbar" aria-label="<?= __h('Navigation de la frise') ?>">
            <div class="gantt-flottant-item">
                <button type="button" class="gantt-flottant-btn" id="gantt-zoom-btn" data-gantt-menu="zoom" aria-haspopup="menu" aria-expanded="false" aria-controls="gantt-zoom-menu" aria-label="<?= h(__f('Niveau de zoom : %s', ['semaine' => __('Semaine'), 'mois' => __('Mois'), 'trimestre' => __('3 mois'), 'annee' => __('Année')][$zoom] ?? __('Mois'))) ?>" title="<?= __h('Niveau de zoom') ?>"><?= icon('zoom-in') ?></button>
                <div class="gantt-menu" id="gantt-zoom-menu" data-gantt-popup="zoom" role="menu" aria-labelledby="gantt-zoom-titre" hidden>
                    <div class="gantt-menu-titre" id="gantt-zoom-titre"><?= __h('Niveaux de zoom') ?></div>
                    <?php foreach ([['semaine', 'W', __('Semaine')], ['mois', 'M', __('Mois')], ['trimestre', 'Q', __('3 mois')], ['annee', 'A', __('Année')]] as [$cle, $touche, $libelle]): ?>
                        <button type="button" class="gantt-menu-item<?= $zoom === $cle ? ' is-active' : '' ?>" role="menuitemradio" aria-checked="<?= $zoom === $cle ? 'true' : 'false' ?>" aria-keyshortcuts="<?= $touche ?>" tabindex="-1" data-gantt-zoom="<?= $cle ?>"><kbd aria-hidden="true"><?= $touche ?></kbd> <?= h($libelle) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <span class="gantt-flottant-sep"></span>
            <div class="gantt-flottant-item">
                <button type="button" class="gantt-flottant-btn gantt-flottant-date" id="gantt-mois-btn" data-gantt-menu="mois" aria-haspopup="dialog" aria-expanded="false" aria-controls="gantt-mois-popup" title="<?= __h('Aller à un mois') ?>"><?= icon('calendar') ?> <span data-gantt-annee></span><span class="sr-only"> <?= __h('— aller à un mois') ?></span></button>
                <div class="gantt-menu gantt-menu-mois" id="gantt-mois-popup" data-gantt-popup="mois" role="dialog" aria-label="<?= __h('Choisir un mois') ?>" hidden>
                    <div class="gantt-mois-entete">
                        <button type="button" class="gantt-flottant-btn" data-gantt-annee-prec aria-label="<?= __h('Année précédente') ?>" title="<?= __h('Année précédente') ?>"><?= icon('chevron-left') ?></button>
                        <strong data-gantt-annee-titre aria-live="polite"></strong>
                        <button type="button" class="gantt-flottant-btn" data-gantt-annee-suiv aria-label="<?= __h('Année suivante') ?>" title="<?= __h('Année suivante') ?>"><?= icon('chevron-right') ?></button>
                    </div>
                    <div class="gantt-mois-grille" data-gantt-mois-grille></div>
                    <button type="button" class="gantt-mois-courant" data-gantt-mois-courant><?= icon('calendar') ?> <?= __h('Aller au mois courant') ?></button>
                </div>
            </div>
            <span class="gantt-flottant-sep"></span>
            <button type="button" class="gantt-flottant-btn" data-gantt-today aria-keyshortcuts="T" title="<?= __("Revenir à aujourd'hui (T)") ?>"><kbd aria-hidden="true">T</kbd> <?= __("Aujourd'hui") ?></button>
            <span class="gantt-flottant-sep"></span>
            <button type="button" class="gantt-flottant-btn" data-gantt-terminees title="<?= __h('Masquer les phases terminées') ?>" aria-pressed="false" data-label-masquer="<?= __h('Masquer les phases terminées') ?>" data-label-afficher="<?= __h('Afficher les phases terminées') ?>"><span class="gantt-terminees-icone is-masquer"><?= icon('eye-off') ?></span><span class="gantt-terminees-icone is-afficher"><?= icon('eye') ?></span><span class="sr-only" data-gantt-terminees-texte><?= __h('Masquer les phases terminées') ?></span></button>
            <span class="sr-only" role="status" aria-live="polite" data-gantt-statut></span>
        </div>
        <?php /* Clic sur un espace vide de la frise : ouvre cette popover, phase et période préremplies (assets/app.js). */ ?>
        <dialog id="ajouter-tache-gantt" class="popover">
            <div class="popover-header">
                <h3><?= __h('Ajouter une tâche') ?></h3>
                <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
            </div>
            <div class="popover-body">
                <?php View::partial('taches/_form', [
                    'task' => ['id' => 'gantt-new'], 'statuts' => $statuts, 'priorites' => $priorites,
                    'phases' => $phases, 'categories' => $categories,
                    'action' => '/taches', 'cancelPopover' => true,
                ]); ?>
            </div>
        </dialog>
        <?php foreach ($groups as $tasksInPhase): ?>
            <?php foreach ($tasksInPhase as $t): ?>
            <dialog id="edit-task-<?= $t['id'] ?>" class="popover">
                <div class="popover-header">
                    <h3><?= __h('Modifier la tâche') ?></h3>
                    <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
                </div>
                <div class="popover-body">
                    <?php View::partial('taches/_form', [
                        'task' => $t, 'statuts' => $statuts, 'priorites' => $priorites,
                        'phases' => $phases, 'categories' => $categories,
                        'action' => '/taches/' . $t['id'], 'cancelPopover' => true,
                    ]); ?>
                </div>
            </dialog>
            <?php endforeach; ?>
        <?php endforeach; ?>
    <?php endif; ?>

<?php else: ?>

    <?php if (empty($tasks)): ?>
        <div class="card empty-state"><?= __h('Aucune tâche ne correspond à ces filtres.') ?></div>
    <?php else: ?>
    <?php
    $sortBase = array_filter(['vue' => 'liste', 'statut' => $filtreStatuts, 'priorite' => $filtrePriorites, 'phase_id' => $filtrePhases, 'echeance_min' => $filtreEcheanceMin, 'echeance_max' => $filtreEcheanceMax, 'recherche' => $recherche]);
    ?>
    <div class="card">
        <div class="table-scroll">
        <table>
            <thead>
            <tr>
                <th><?= __h('Tâche') ?></th>
                <?= sort_th(__('Poste'), 'poste', $tri, $direction, $sortBase) ?>
                <?= sort_th(__('Priorité'), 'priorite', $tri, $direction, $sortBase, 'priorite-col') ?>
                <?= sort_th(__('Échéance'), 'echeance', $tri, $direction, $sortBase, 'date-col') ?>
                <th class="num"><?= __h('Jours restants') ?></th>
                <?= sort_th(__('Statut'), 'statut', $tri, $direction, $sortBase, 'num statut-col') ?>
                <?= sort_th(__('Avancement'), 'avancement', $tri, $direction, $sortBase, 'num') ?>
                <th class="notes-cell"><?= __h('Notes') ?></th><th class="actions-col"></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($tasks as $t):
                // Même logique que la vue planning ci-dessus / les livraisons (row-done/row-en-retard,
                // voir livraisons/index.php) : grisée/barrée "Terminé", sinon rouge "en retard" dès
                // que l'échéance est dépassée.
                $rowClass = match (true) {
                    Vocab::is($t['statut'], 'done') => 'row-done',
                    $t['echeance'] !== null && $t['echeance'] < date('Y-m-d') => 'row-en-retard',
                    default => '',
                };
            ?>
                <tr class="<?= h($rowClass) ?>">
                    <td>
                        <button type="button" class="row-nom-btn" data-open-popover="edit-task-<?= $t['id'] ?>" title="<?= h(__f('Modifier « %s »', $t['titre'])) ?>">
                            <?php if (!empty($t['alerte_active'])): ?><span class="task-alerte-icon<?= $rowClass === 'row-en-retard' ? ' is-late' : '' ?>" title="<?= $rowClass === 'row-en-retard' ? __h('Alerte activée — échéance dépassée') : __h('Alerte activée') ?>"><?= icon('bell') ?></span><?php endif; ?>
                            <?= h($t['titre']) ?>
                        </button>
                    </td>
                    <td><?= h(isset($t['categorie_nom']) ? __($t['categorie_nom']) : '—') ?></td>
                    <td class="priorite-col"><?= badge_select('priorite', $t['priorite'], '/taches/' . $t['id'] . '/priorite', 'priorite') ?></td>
                    <?php if (Vocab::is($t['statut'], 'done')): ?>
                        <td class="date-static"><?= french_date($t['echeance']) ?></td>
                    <?php else: ?>
                        <td><?= date_inline_input('echeance', $t['echeance'], '/taches/' . $t['id'] . '/dates', [
                            'date_debut' => $t['date_debut'],
                        ], field_error_matches($fieldError, 'task', $t['id'], 'echeance')) ?></td>
                    <?php endif; ?>
                    <td class="num">
                        <?php if ($t['echeance'] === null): ?>
                            —
                        <?php elseif (Vocab::is($t['statut'], 'done')): ?>
                            <span class="text-muted">-</span>
                        <?php else: ?>
                            <?php $jr = (int)$t['jours_restants']; ?>
                            <?= h(__f('%d j', $jr)) ?>

                        <?php endif; ?>
                    </td>
                    <td class="num"><?= badge_select('statut_tache', $t['statut'], '/taches/' . $t['id'] . '/statut') ?></td>
                    <td class="num">
                        <div class="progress-track"><div class="progress-fill" style="width:<?= (int)$t['pct_termine'] ?>%"></div></div>
                    </td>
                    <td class="notes-cell" title="<?= h($t['notes']) ?>"><?= h($t['notes']) ?></td>
                    <td class="row-actions">
                        <div class="kebab">
                            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
                            <div class="kebab-menu">
                                <button type="button" class="kebab-item" data-open-popover="edit-task-<?= $t['id'] ?>"><?= icon('pencil') ?> <?= __h('Modifier') ?></button>
                                <form method="post" action="/taches/<?= $t['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer la tâche « %s » ?', $t['titre'])) ?>">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                                    <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php foreach ($tasks as $t): ?>
    <dialog id="edit-task-<?= $t['id'] ?>" class="popover">
        <div class="popover-header">
            <h3><?= __h('Modifier la tâche') ?></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <?php View::partial('taches/_form', [
                'task' => $t, 'statuts' => $statuts, 'priorites' => $priorites,
                'phases' => $phases, 'categories' => $categories,
                'action' => '/taches/' . $t['id'], 'cancelPopover' => true,
            ]); ?>
        </div>
    </dialog>
    <?php endforeach; ?>
    <?php endif; ?>

<?php endif; ?>
