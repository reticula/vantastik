<div class="toolbar">
    <h1><?= icon('list-checks') ?> Tâches</h1>
</div>

<div class="tabs">
    <a href="/taches?vue=planning" class="<?= $vue === 'planning' ? 'active' : '' ?>"><?= icon('calendar') ?> Vue planning</a>
    <a href="/taches?vue=gantt" class="<?= $vue === 'gantt' ? 'active' : '' ?>"><?= icon('chart-gantt') ?> Vue timeline</a>
    <a href="/taches?vue=liste" class="<?= $vue === 'liste' ? 'active' : '' ?>"><?= icon('list') ?> Vue liste</a>
</div>

<details class="card">
    <summary><strong>+ Ajouter une tâche</strong></summary>
    <div style="margin-top:1rem">
        <?php View::partial('taches/_form', [
            'task' => null, 'statuts' => $statuts, 'priorites' => $priorites,
            'phases' => $phases, 'categories' => $categories, 'action' => '/taches',
        ]); ?>
    </div>
</details>

<form method="get" action="/taches" class="filters">
    <input type="hidden" name="vue" value="<?= h($vue) ?>">
    <div class="search-field">
        <input type="search" name="recherche" placeholder="Rechercher une tâche, un numéro, une note…" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="Rechercher"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('statut', 'Tous les statuts', array_combine(array_keys($statuts), array_keys($statuts)), $filtreStatuts) ?>
    <?= multi_select_filter('priorite', 'Toutes les priorités', array_combine(array_keys($priorites), array_keys($priorites)), $filtrePriorites) ?>
    <?= multi_select_filter('phase_id', 'Toutes les phases', array_column($phases, 'nom', 'id'), $filtrePhases) ?>
    <div class="daterange-filter" data-date-range data-date-range-filter data-placeholder="Échéance (période)">
        <div class="date-range-fields">
            <input type="date" name="echeance_min" data-range-start value="<?= h($filtreEcheanceMin ?? '') ?>">
            <input type="date" name="echeance_max" data-range-end value="<?= h($filtreEcheanceMax ?? '') ?>">
        </div>
    </div>
    <?php if ($filtreStatuts || $filtrePriorites || $filtrePhases || $filtreEcheanceMin || $filtreEcheanceMax || $recherche !== ''): ?>
        <a href="/taches?vue=<?= h($vue) ?>" class="btn btn-sm" data-reset-filters>Réinitialiser</a>
    <?php endif; ?>
</form>

<?php if ($vue === 'planning'): ?>

    <?php if (empty($groups)): ?>
        <div class="card empty-state">Aucune tâche ne correspond à ces filtres.</div>
    <?php endif; ?>

    <?php $sortBase = array_filter(['vue' => 'planning', 'statut' => $filtreStatuts, 'priorite' => $filtrePriorites, 'phase_id' => $filtrePhases, 'echeance_min' => $filtreEcheanceMin, 'echeance_max' => $filtreEcheanceMax, 'recherche' => $recherche]); ?>
    <?php foreach ($groups as $phaseNom => $tasksInPhase): ?>
        <div class="card">
            <h3 class="mt-0"><?= h($phaseNom) ?></h3>
            <div class="table-scroll">
            <table class="table-planning">
                <thead>
                <tr>
                    <?= sort_th('N°', 'numero', $tri, $direction, $sortBase, 'numero-col') ?>
                    <?= sort_th('Tâche', 'titre', $tri, $direction, $sortBase) ?>
                    <?= sort_th('Priorité', 'priorite', $tri, $direction, $sortBase, 'priorite-col') ?>
                    <?= sort_th('Début', 'date_debut', $tri, $direction, $sortBase, 'date-col') ?>
                    <?= sort_th('Fin', 'echeance', $tri, $direction, $sortBase, 'date-col') ?>
                    <th class="num duree-col">Durée</th>
                    <?= sort_th('Statut', 'statut', $tri, $direction, $sortBase, 'num statut-col') ?>
                    <?= sort_th('Avancement', 'avancement', $tri, $direction, $sortBase, 'num') ?>
                    <th class="notes-cell">Notes</th><th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($tasksInPhase as $t):
                    // Même logique que les livraisons (row-livree/row-en-retard, voir livraisons/index.php) :
                    // rouge "en retard" (échéance dépassée, pas encore terminée), grisée/barrée "Terminé".
                    $rowClass = match (true) {
                        $t['statut'] === 'Terminé' => 'row-done',
                        $t['echeance'] !== null && $t['echeance'] < date('Y-m-d') => 'row-en-retard',
                        default => '',
                    };
                ?>
                    <tr class="<?= h($rowClass) ?>">
                        <td class="numero-col"><?= h($t['numero']) ?></td>
                        <td>
                            <button type="button" class="row-nom-btn" data-open-popover="edit-task-<?= $t['id'] ?>" title="Modifier « <?= h($t['titre']) ?> »">
                                <?php if (!empty($t['alerte_active'])): ?><span class="task-alerte-icon<?= $rowClass === 'row-en-retard' ? ' is-late' : '' ?>" title="<?= $rowClass === 'row-en-retard' ? 'Alerte activée — échéance dépassée' : 'Alerte activée' ?>"><?= icon('bell') ?></span><?php endif; ?>
                                <?= h($t['titre']) ?>
                            </button>
                        </td>
                        <td class="priorite-col"><?= badge('priorite', $t['priorite']) ?></td>
                        <?php if ($t['statut'] === 'Terminé'): ?>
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
                        <td class="num duree-col"><?= $t['duree_jours'] !== null ? (int)$t['duree_jours'] . ' j' : '—' ?></td>
                        <td class="num"><?= badge_select('statut_tache', $t['statut'], '/taches/' . $t['id'] . '/statut') ?></td>
                        <td class="num">
                            <div class="progress-track"><div class="progress-fill" style="width:<?= (int)$t['pct_termine'] ?>%"></div></div>
                        </td>
                        <td class="notes-cell" title="<?= h($t['notes']) ?>"><?= h($t['notes']) ?></td>
                        <td class="row-actions">
                            <div class="kebab">
                                <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="Actions"><?= icon('more-vertical') ?></button>
                                <div class="kebab-menu">
                                    <button type="button" class="kebab-item" data-open-popover="edit-task-<?= $t['id'] ?>"><?= icon('pencil') ?> Modifier</button>
                                    <form method="post" action="/taches/<?= $t['id'] ?>/delete" data-confirm="Supprimer la tâche « <?= h($t['titre']) ?> » ?">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                                        <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> Supprimer</button>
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
                <button type="button" class="btn btn-sm" data-open-popover="ajouter-tache-phase-<?= $phaseId ?>">+ Ajouter une tâche</button>
            </div>
        </div>
        <?php foreach ($tasksInPhase as $t): ?>
        <dialog id="edit-task-<?= $t['id'] ?>" class="popover">
            <div class="popover-header">
                <h3>Modifier la tâche</h3>
                <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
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
                <h3>Ajouter une tâche — <?= h($phaseNom) ?></h3>
                <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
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
        <div class="card empty-state">Aucune tâche ne correspond à ces filtres.</div>
    <?php else: ?>
        <div class="card">
            <?= Charts::gantt($groups, $statuts) ?>
        </div>
        <?php foreach ($groups as $tasksInPhase): ?>
            <?php foreach ($tasksInPhase as $t): ?>
            <dialog id="edit-task-<?= $t['id'] ?>" class="popover">
                <div class="popover-header">
                    <h3>Modifier la tâche</h3>
                    <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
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
        <div class="card empty-state">Aucune tâche ne correspond à ces filtres.</div>
    <?php else: ?>
    <?php
    $sortBase = array_filter(['vue' => 'liste', 'statut' => $filtreStatuts, 'priorite' => $filtrePriorites, 'phase_id' => $filtrePhases, 'echeance_min' => $filtreEcheanceMin, 'echeance_max' => $filtreEcheanceMax, 'recherche' => $recherche]);
    ?>
    <div class="card">
        <div class="table-scroll">
        <table>
            <thead>
            <tr>
                <?= sort_th('N°', 'numero', $tri, $direction, $sortBase, 'numero-col') ?>
                <th>Tâche</th>
                <?= sort_th('Poste', 'poste', $tri, $direction, $sortBase) ?>
                <?= sort_th('Priorité', 'priorite', $tri, $direction, $sortBase, 'priorite-col') ?>
                <?= sort_th('Échéance', 'echeance', $tri, $direction, $sortBase, 'date-col') ?>
                <th class="num">Jours restants</th>
                <?= sort_th('Statut', 'statut', $tri, $direction, $sortBase, 'num statut-col') ?>
                <?= sort_th('Avancement', 'avancement', $tri, $direction, $sortBase, 'num') ?>
                <th class="notes-cell">Notes</th><th class="actions-col"></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($tasks as $t):
                // Même logique que la vue planning ci-dessus / les livraisons (row-done/row-en-retard,
                // voir livraisons/index.php) : grisée/barrée "Terminé", sinon rouge "en retard" dès
                // que l'échéance est dépassée.
                $rowClass = match (true) {
                    $t['statut'] === 'Terminé' => 'row-done',
                    $t['echeance'] !== null && $t['echeance'] < date('Y-m-d') => 'row-en-retard',
                    default => '',
                };
            ?>
                <tr class="<?= h($rowClass) ?>">
                    <td class="numero-col"><?= h($t['numero']) ?></td>
                    <td>
                        <button type="button" class="row-nom-btn" data-open-popover="edit-task-<?= $t['id'] ?>" title="Modifier « <?= h($t['titre']) ?> »">
                            <?php if (!empty($t['alerte_active'])): ?><span class="task-alerte-icon<?= $rowClass === 'row-en-retard' ? ' is-late' : '' ?>" title="<?= $rowClass === 'row-en-retard' ? 'Alerte activée — échéance dépassée' : 'Alerte activée' ?>"><?= icon('bell') ?></span><?php endif; ?>
                            <?= h($t['titre']) ?>
                        </button>
                    </td>
                    <td><?= h($t['categorie_nom'] ?? '—') ?></td>
                    <td class="priorite-col"><?= badge('priorite', $t['priorite']) ?></td>
                    <?php if ($t['statut'] === 'Terminé'): ?>
                        <td class="date-static"><?= french_date($t['echeance']) ?></td>
                    <?php else: ?>
                        <td><?= date_inline_input('echeance', $t['echeance'], '/taches/' . $t['id'] . '/dates', [
                            'date_debut' => $t['date_debut'],
                        ], field_error_matches($fieldError, 'task', $t['id'], 'echeance')) ?></td>
                    <?php endif; ?>
                    <td class="num">
                        <?php if ($t['echeance'] === null): ?>
                            —
                        <?php elseif ($t['statut'] === 'Terminé'): ?>
                            <span class="text-muted">-</span>
                        <?php else: ?>
                            <?php $jr = (int)$t['jours_restants']; ?>
                            <?= $jr ?> j
                        <?php endif; ?>
                    </td>
                    <td class="num"><?= badge_select('statut_tache', $t['statut'], '/taches/' . $t['id'] . '/statut') ?></td>
                    <td class="num">
                        <div class="progress-track"><div class="progress-fill" style="width:<?= (int)$t['pct_termine'] ?>%"></div></div>
                    </td>
                    <td class="notes-cell" title="<?= h($t['notes']) ?>"><?= h($t['notes']) ?></td>
                    <td class="row-actions">
                        <div class="kebab">
                            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="Actions"><?= icon('more-vertical') ?></button>
                            <div class="kebab-menu">
                                <button type="button" class="kebab-item" data-open-popover="edit-task-<?= $t['id'] ?>"><?= icon('pencil') ?> Modifier</button>
                                <form method="post" action="/taches/<?= $t['id'] ?>/delete" data-confirm="Supprimer la tâche « <?= h($t['titre']) ?> » ?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                                    <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> Supprimer</button>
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
            <h3>Modifier la tâche</h3>
            <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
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
