<div class="toolbar">
    <h1><?= icon('layers') ?> Phases de construction</h1>
</div>

<div class="tabs">
    <a href="/phases?vue=liste" class="<?= $vue === 'liste' ? 'active' : '' ?>">Vue liste</a>
    <a href="/phases?vue=gantt" class="<?= $vue === 'gantt' ? 'active' : '' ?>">Vue Gantt</a>
</div>

<details class="card">
    <summary><strong>+ Ajouter une phase</strong></summary>
    <div style="margin-top:1rem">
        <?php View::partial('phases/_form', ['phase' => null, 'statuts' => $statuts, 'action' => '/phases']); ?>
    </div>
</details>

<?php
// Avancement global (colonne de droite, même carte de synthèse que Homologation — voir
// .phases-layout dans style.css) : même mesure que la colonne Avancement de chaque ligne, cumulée
// sur toutes les phases (tâches terminées / tâches liées).
$totalTaches = (int)array_sum(array_column($phases, 'nb_taches'));
$totalTerminees = (int)array_sum(array_column($phases, 'nb_terminees'));
$pctGlobal = $totalTaches > 0 ? (int)round($totalTerminees / $totalTaches * 100) : 0;
$nbPhasesTerminees = count(array_filter($phases, fn($p) => $p['statut'] === 'Terminé'));
$pctPhases = count($phases) > 0 ? (int)round($nbPhasesTerminees / count($phases) * 100) : 0;
?>
<div class="phases-layout">
<div class="phases-list-col">
<?php if ($vue === 'gantt'): ?>

    <?php if (empty($phases)): ?>
        <div class="card empty-state">Aucune phase pour l'instant.</div>
    <?php else: ?>
        <div class="card">
            <?= Charts::ganttPhases($phases, $statuts) ?>
        </div>
    <?php endif; ?>

<?php elseif (empty($phases)): ?>
    <div class="card empty-state">Aucune phase pour l'instant.</div>
<?php else: ?>
<div class="card">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <th class="drag-col"></th>
            <th>Phase</th>
            <th class="statut-col">Statut</th>
            <th class="num">Tâches</th>
            <th>Avancement</th>
            <th class="date-col">Début</th>
            <th class="date-col">Fin</th>
            <th>Notes</th>
            <th class="actions-col"></th>
        </tr>
        </thead>
        <tbody data-reorder-url="/phases/reordonner">
        <?php foreach ($phases as $phase):
            $total = (int)$phase['nb_taches'];
            $done = (int)$phase['nb_terminees'];
            $pct = $total > 0 ? round($done / $total * 100) : 0;
            // Même logique que les livraisons (row-livree/row-en-retard, voir livraisons/index.php
            // et style.css) : couleur de ligne selon le statut, pour un repérage visuel rapide.
            $rowClass = match ($phase['statut']) {
                'Terminé' => 'row-terminee',
                'Bloqué' => 'row-bloquee',
                default => '',
            };
            // Dès qu'une tâche liée a une date, les dates de la phase sont calculées à partir
            // d'elles (voir phase_recalculer_dates() dans PhaseController.php) et gelées en texte
            // simple ici, comme pour une phase "Terminé".
            $datesCalculees = (bool)$phase['dates_calculees'];
            $datesFigees = $phase['statut'] === 'Terminé' || $datesCalculees;
        ?>
            <tr data-id="<?= $phase['id'] ?>" class="<?= h($rowClass) ?>">
                <td class="drag-handle" title="Glisser pour réordonner"><?= icon('grip-vertical') ?></td>
                <td>
                    <button type="button" class="row-nom-btn" data-open-popover="edit-phase-<?= $phase['id'] ?>" title="Modifier « <?= h($phase['nom']) ?> » et voir ses tâches liées">
                        <strong><?= h($phase['nom']) ?></strong>
                    </button>
                </td>
                <td><?= badge_select('statut_tache', $phase['statut'], '/phases/' . $phase['id'] . '/statut') ?></td>
                <td class="num"><?= $done ?> / <?= $total ?></td>
                <td>
                    <div class="progress-cell">
                        <span class="text-muted" style="font-size:.78rem"><?= $pct ?> %</span>
                        <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
                    </div>
                </td>
                <?php if ($datesFigees): ?>
                    <td class="date-static"<?= $datesCalculees ? ' title="Calculée automatiquement à partir des tâches liées"' : '' ?>><?= french_date($phase['date_debut']) ?></td>
                    <td class="date-static"<?= $datesCalculees ? ' title="Calculée automatiquement à partir des tâches liées"' : '' ?>><?= french_date($phase['date_fin']) ?></td>
                <?php else: ?>
                    <td><?= date_inline_input('date_debut', $phase['date_debut'], '/phases/' . $phase['id'] . '/dates', [
                        'date_fin' => $phase['date_fin'],
                    ]) ?></td>
                    <td><?= date_inline_input('date_fin', $phase['date_fin'], '/phases/' . $phase['id'] . '/dates', [
                        'date_debut' => $phase['date_debut'],
                    ], field_error_matches($fieldError, 'phase', $phase['id'], 'date_fin')) ?></td>
                <?php endif; ?>
                <td class="notes-cell" title="<?= h($phase['notes']) ?>"><?= h($phase['notes']) ?></td>
                <td class="row-actions">
                    <div class="kebab">
                        <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="Actions"><?= icon('more-vertical') ?></button>
                        <div class="kebab-menu">
                            <button type="button" class="kebab-item" data-open-popover="edit-phase-<?= $phase['id'] ?>"><?= icon('pencil') ?> Modifier</button>
                            <form method="post" action="/phases/<?= $phase['id'] ?>/delete" data-confirm="Supprimer la phase « <?= h($phase['nom']) ?> » ? Les tâches liées seront détachées.">
                                <?= Csrf::field() ?>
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
<?php endif; ?>
</div>

<?php if (!empty($phases)): ?>
<div class="card phases-side">
    <h3 class="mt-0">Avancement global</h3>
    <div class="phases-avancement">
        <?= Charts::progressGauge($pctGlobal, 'Avancement global des phases : ' . $pctGlobal . ' %') ?>
        <div class="phases-chips">
            <div class="phases-chip">
                <div class="phases-chip-head"><?= icon('list-checks') ?> <strong><?= $totalTerminees ?> / <?= $totalTaches ?></strong> tâches terminées</div>
                <div class="progress-track"><div class="progress-fill" style="width:<?= $pctGlobal ?>%"></div></div>
            </div>
            <div class="phases-chip">
                <div class="phases-chip-head"><?= icon('layers') ?> <strong><?= $nbPhasesTerminees ?> / <?= count($phases) ?></strong> phases terminées</div>
                <div class="progress-track"><div class="progress-fill" style="width:<?= $pctPhases ?>%"></div></div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
</div>

<?php foreach ($phases as $phase): ?>
<dialog id="edit-phase-<?= $phase['id'] ?>" class="popover">
    <div class="popover-header">
        <h3>Modifier la phase</h3>
        <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('phases/_form', [
            'phase' => $phase, 'statuts' => $statuts,
            'action' => '/phases/' . $phase['id'], 'cancelPopover' => true,
            'datesCalculees' => (bool)$phase['dates_calculees'],
        ]); ?>

        <h4>Tâches liées</h4>
        <?php $tachesPhase = $tachesParPhase[$phase['id']] ?? []; ?>
        <?php if (empty($tachesPhase)): ?>
            <p class="text-muted">Aucune tâche liée à cette phase pour l'instant.</p>
        <?php else: ?>
            <div class="table-scroll">
            <table>
                <thead>
                <tr><th>N°</th><th>Tâche</th><th>Statut</th><th>Échéance</th><th>Avancement</th></tr>
                </thead>
                <tbody>
                <?php foreach ($tachesPhase as $t): ?>
                    <tr>
                        <td><?= h($t['numero']) ?></td>
                        <td><?= h($t['titre']) ?></td>
                        <td><?= badge_select('statut_tache', $t['statut'], '/taches/' . $t['id'] . '/statut') ?></td>
                        <td><?= french_date($t['echeance']) ?></td>
                        <td>
                            <div class="progress-cell">
                                <span class="text-muted" style="font-size:.78rem"><?= (int)$t['pct_termine'] ?> %</span>
                                <div class="progress-track"><div class="progress-fill" style="width:<?= (int)$t['pct_termine'] ?>%"></div></div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
        <div class="form-actions">
            <a href="/taches?vue=liste&phase_id%5B%5D=<?= $phase['id'] ?>" class="btn">Voir dans Tâches</a>
        </div>
    </div>
</dialog>
<?php endforeach; ?>
