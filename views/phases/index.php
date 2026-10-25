<div class="toolbar">
    <h1><?= icon('layers') ?> <?= __h('Phases de construction') ?></h1>
</div>

<div class="tabs">
    <a href="/phases?vue=gantt" class="<?= $vue === 'gantt' ? 'active' : '' ?>"><?= icon('chart-gantt') ?> <?= __h('Vue timeline') ?></a>
    <a href="/phases?vue=liste" class="<?= $vue === 'liste' ? 'active' : '' ?>"><?= icon('list') ?> <?= __h('Vue liste') ?></a>
</div>

<?php
// Avancement global (colonne de droite, même carte de synthèse que Homologation — voir
// .phases-layout dans style.css) : même mesure que la colonne Avancement de chaque ligne, cumulée
// sur toutes les phases (tâches terminées / tâches liées).
$totalTaches = (int)array_sum(array_column($phases, 'nb_taches'));
$totalTerminees = (int)array_sum(array_column($phases, 'nb_terminees'));
$pctGlobal = $totalTaches > 0 ? (int)round($totalTerminees / $totalTaches * 100) : 0;
$nbPhasesTerminees = count(array_filter($phases, fn($p) => Vocab::is($p['statut'], 'done')));
$pctPhases = count($phases) > 0 ? (int)round($nbPhasesTerminees / count($phases) * 100) : 0;
?>
<div class="phases-layout">
<div class="phases-list-col">
<?php /* Carte d'ajout compacte, dans la colonne de gauche : la carte d'avancement démarre ainsi au
         même niveau qu'elle (voir .ajout-carte dans style.css). */ ?>
<details class="card ajout-carte">
    <summary><span class="ajout-carte-plus" aria-hidden="true"><?= icon('plus') ?></span> <?= __h('Ajouter une phase') ?></summary>
    <div class="ajout-carte-form">
        <?php View::partial('phases/_form', ['phase' => null, 'statuts' => $statuts, 'action' => '/phases']); ?>
    </div>
</details>
<?php if ($vue === 'gantt'): ?>

    <?php if (empty($phases)): ?>
        <div class="card empty-state"><?= __("Aucune phase pour l'instant.") ?></div>
    <?php else: ?>
        <div class="card">
            <?= Charts::ganttPhases($phases, $statuts) ?>
        </div>
    <?php endif; ?>

<?php elseif (empty($phases)): ?>
    <div class="card empty-state"><?= __("Aucune phase pour l'instant.") ?></div>
<?php else: ?>
<?php /* Parcours vertical : une étape par phase le long d'une route (voir .phases-parcours dans
         style.css). Remplace l'ancien tableau ; la couleur d'une étape vient de la couleur
         personnalisable du statut (Paramètres), "Terminé" et "Bloqué" restant verte/rouge par défaut. */ ?>
<ol class="phases-parcours" data-reorder-url="/phases/reordonner">
    <?php foreach ($phases as $i => $phase):
        $total = (int)$phase['nb_taches'];
        $done = (int)$phase['nb_terminees'];
        $pct = $total > 0 ? (int)round($done / $total * 100) : 0;
        $couleur = $statuts[$phase['statut']] ?? '#64748b';
        // Dès qu'une tâche liée a une date, les dates de la phase sont calculées à partir
        // d'elles (voir phase_recalculer_dates() dans PhaseController.php) et gelées en texte
        // simple ici, comme pour une phase "Terminé".
        $datesCalculees = (bool)$phase['dates_calculees'];
        $datesFigees = Vocab::is($phase['statut'], 'done') || $datesCalculees;
        $titreDatesCalculees = $datesCalculees ? ' title="' . __h('Calculée automatiquement à partir des tâches liées') . '"' : '';
        $classeEtape = match (Vocab::key($phase['statut'])) {
            'done' => ' is-terminee',
            'blocked' => ' is-bloquee',
            'in_progress' => ' is-en-cours',
            default => '',
        };
        $pastille = match (Vocab::key($phase['statut'])) {
            'done' => '✓',
            'blocked' => '!',
            default => (string)($i + 1),
        };
    ?>
        <li class="phases-etape<?= $classeEtape ?>" data-id="<?= $phase['id'] ?>" style="--etape-couleur:<?= h($couleur) ?>">
            <span class="phases-etape-pastille" aria-hidden="true"<?= ctype_digit($pastille) ? ' data-numero="' . h($pastille) . '"' : '' ?>><?= $pastille ?></span>
            <div class="phases-etape-carte">
                <div class="phases-etape-tete">
                    <span class="drag-handle" title="<?= __h('Glisser pour réordonner') ?>"><?= icon('grip-vertical') ?></span>
                    <button type="button" class="row-nom-btn phases-etape-nom" data-open-popover="edit-phase-<?= $phase['id'] ?>" title="<?= h(__f('Modifier « %s » et voir ses tâches liées', $phase['nom'])) ?>">
                        <strong><?= h($phase['nom']) ?></strong>
                    </button>
                    <?= badge_select('statut_tache', $phase['statut'], '/phases/' . $phase['id'] . '/statut') ?>
                    <div class="kebab">
                        <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
                        <div class="kebab-menu">
                            <button type="button" class="kebab-item" data-open-popover="edit-phase-<?= $phase['id'] ?>"><?= icon('pencil') ?> <?= __h('Modifier') ?></button>
                            <form method="post" action="/phases/<?= $phase['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer la phase « %s » ? Les tâches liées seront détachées.', $phase['nom'])) ?>">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                                <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="progress-cell">
                    <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
                    <span class="text-muted"><?= pct($pct) ?></span>
                </div>
                <div class="phases-etape-pied">
                    <div class="phases-etape-dates">
                        <?php if ($datesFigees): ?>
                            <span class="phases-etape-date"<?= $titreDatesCalculees ?>><?= french_date($phase['date_debut']) ?></span>
                            <span class="text-muted">→</span>
                            <span class="phases-etape-date"<?= $titreDatesCalculees ?>><?= french_date($phase['date_fin']) ?></span>
                        <?php else: ?>
                            <?= date_inline_input('date_debut', $phase['date_debut'], '/phases/' . $phase['id'] . '/dates', [
                                'date_fin' => $phase['date_fin'],
                            ]) ?>
                            <span class="text-muted">→</span>
                            <?= date_inline_input('date_fin', $phase['date_fin'], '/phases/' . $phase['id'] . '/dates', [
                                'date_debut' => $phase['date_debut'],
                            ], field_error_matches($fieldError, 'phase', $phase['id'], 'date_fin')) ?>
                        <?php endif; ?>
                    </div>
                    <?php if (trim((string)$phase['notes']) !== ''): ?>
                        <p class="phases-etape-notes" title="<?= h($phase['notes']) ?>"><?= icon('notepad-text') ?> <span><?= h($phase['notes']) ?></span></p>
                    <?php endif; ?>
                    <?php $tachesEtape = $tachesParPhase[$phase['id']] ?? []; ?>
                    <?php if ($tachesEtape): ?>
                        <button type="button" class="text-muted phases-etape-taches phases-etape-toggle" data-phase-taches-toggle="<?= $phase['id'] ?>" aria-expanded="false" aria-controls="phase-taches-<?= $phase['id'] ?>" title="<?= __h('Afficher / masquer les tâches de la phase') ?>">
                            <?= h(__f('%d / %d tâches', $done, $total)) ?> <?= icon('chevron-down') ?>
                        </button>
                    <?php else: ?>
                        <span class="text-muted phases-etape-taches"><?= h(__f('%d / %d tâches', $done, $total)) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($tachesEtape): ?>
                    <div class="phases-etape-liste" id="phase-taches-<?= $phase['id'] ?>" hidden>
                        <ul class="phases-etape-taches-liste">
                            <?php foreach ($tachesEtape as $t): ?>
                                <li class="<?= Vocab::is($t['statut'], 'done') ? 'is-terminee' : '' ?>">
                                    <span class="phases-tache-num"><?= h($t['numero']) ?></span>
                                    <span class="phases-tache-titre" title="<?= h($t['titre']) ?>"><?= h($t['titre']) ?></span>
                                    <?= badge_select('statut_tache', $t['statut'], '/taches/' . $t['id'] . '/statut') ?>
                                    <span class="phases-tache-echeance text-muted" title="<?= __h('Échéance') ?>"><?= $t['echeance'] ? french_date($t['echeance']) : '—' ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
</ol>
<?php endif; ?>
</div>

<?php if (!empty($phases)): ?>
<div class="card phases-side">
    <h3 class="mt-0"><?= __h('Avancement global') ?></h3>
    <div class="phases-avancement">
        <?= Charts::progressGauge($pctGlobal, __f('Avancement global des phases : %s', pct($pctGlobal))) ?>
        <div class="phases-chips">
            <div class="phases-chip">
                <div class="phases-chip-head"><?= icon('list-checks') ?> <strong><?= $totalTerminees ?> / <?= $totalTaches ?></strong> <?= __h('tâches terminées') ?></div>
                <div class="progress-track"><div class="progress-fill" style="width:<?= $pctGlobal ?>%"></div></div>
            </div>
            <div class="phases-chip">
                <div class="phases-chip-head"><?= icon('layers') ?> <strong><?= $nbPhasesTerminees ?> / <?= count($phases) ?></strong> <?= __h('phases terminées') ?></div>
                <div class="progress-track"><div class="progress-fill" style="width:<?= $pctPhases ?>%"></div></div>
            </div>
        </div>
    </div>

    <?php
    // Trophées : petits badges débloqués selon l'avancement (calculés à chaque affichage, rien
    // n'est stocké — un trophée se reperd si l'avancement redescend).
    $nbPhasesBloquees = count(array_filter($phases, fn($p) => Vocab::is($p['statut'], 'blocked')));
    $nbPhasesDatees = count(array_filter($phases, fn($p) => !empty($p['date_debut']) && !empty($p['date_fin'])));
    $nbPhases = count($phases);
    // [icône, titre, couleur, comment l'obtenir, ce qui l'a débloqué, débloqué ?, progression (actuel, cible) ou null,
    //  indice affiché quand il n'y a pas de compteur]
    $trophees = [
        ['zap', __('Premier tour de clé'), '#d97706', __('Terminez votre première tâche.'), __('Vous avez terminé votre première tâche : le chantier est lancé !'), $totalTerminees >= 1, [$totalTerminees, 1], null],
        ['check-circle', __('Phase bouclée'), '#16a34a', __('Terminez une phase entière.'), __('Une phase est terminée : une étape de moins avant la route !'), $nbPhasesTerminees >= 1, [$nbPhasesTerminees, 1], null],
        ['timer', __('Quart de tour'), '#0ea5e9', __('Atteignez 25 % d\'avancement global.'), __('Le premier quart du chemin est parcouru.'), $pctGlobal >= 25, [$pctGlobal, 25], null],
        ['gauge', __('Mi-parcours'), '#2563eb', __('Atteignez 50 % d\'avancement global.'), __('La moitié du chemin est faite, plus qu\'à continuer !'), $pctGlobal >= 50, [$pctGlobal, 50], null],
        ['trending-up', __('Ligne droite'), '#7c3aed', __('Atteignez 75 % d\'avancement global.'), __('Trois quarts du chemin : la ligne d\'arrivée est en vue.'), $pctGlobal >= 75, [$pctGlobal, 75], null],
        ['sparkles', __('Série de 5'), '#eab308', __('Terminez 5 tâches.'), __('Au moins 5 tâches terminées : vous êtes en rythme !'), $totalTerminees >= 5, [$totalTerminees, 5], null],
        ['calendar', __('Bien planifié'), '#db2777', __('Donnez des dates de début et de fin à toutes vos phases.'), __('Toutes vos phases ont leurs dates : le planning est calé.'), $nbPhases > 0 && $nbPhasesDatees === $nbPhases, [$nbPhasesDatees, $nbPhases], null],
        ['shield-check', __('Route dégagée'), '#0d9488', __('Aucune de vos phases ne doit être bloquée.'), __('Aucune phase n\'est bloquée : la route est dégagée.'), $nbPhasesBloquees === 0, null, _nf('%d phase bloquée en ce moment', '%d phases bloquées en ce moment', $nbPhasesBloquees)],
        ['van', __('Prêt à rouler'), '#d4805f', __('Terminez toutes les tâches (100 %).'), __('Tout est terminé : le van est prêt à prendre la route !'), $totalTaches > 0 && $pctGlobal >= 100, [$totalTerminees, $totalTaches], null],
    ];
    $nbDebloques = count(array_filter($trophees, fn($t) => $t[5]));
    ?>
    <div class="phases-trophees<?= $nbDebloques === count($trophees) ? ' is-complet' : '' ?>">
        <h4><?= __h('Trophées') ?> <span class="text-muted"><?= $nbDebloques ?> / <?= count($trophees) ?></span></h4>
        <ul class="phases-trophees-liste">
            <?php foreach ($trophees as $k => [$iconeNom, $titre, $couleurTrophee, $comment, $obtenu, $debloque, $progression, $indice]):
                $bulleId = 'trophee-bulle-' . $k;
                $ratio = $progression && $progression[1] > 0 ? (int)min(100, round($progression[0] / $progression[1] * 100)) : 0;
            ?>
                <li class="phases-trophee<?= $debloque ? ' is-debloque' : '' ?>" style="--trophee-couleur:<?= h($couleurTrophee) ?>" tabindex="0" aria-describedby="<?= $bulleId ?>">
                    <span class="phases-trophee-icone">
                        <?= icon($iconeNom) ?>
                        <?php if (!$debloque): ?><span class="phases-trophee-cadenas"><?= icon('lock') ?></span><?php endif; ?>
                    </span>
                    <span class="phases-trophee-nom"><?= h($titre) ?></span>
                    <span class="phases-trophee-bulle" role="tooltip" id="<?= $bulleId ?>">
                        <strong><?= h($titre) ?></strong>
                        <span class="phases-trophee-etat"><?= $debloque ? __h('Obtenu') : __h('À débloquer') ?></span>
                        <span><?= h($debloque ? $obtenu : $comment) ?></span>
                        <?php if (!$debloque && $progression): ?>
                            <span class="phases-trophee-prog"><span class="phases-trophee-prog-barre"><span style="width:<?= $ratio ?>%"></span></span><?= (int)$progression[0] ?> / <?= (int)$progression[1] ?></span>
                        <?php elseif (!$debloque && $indice): ?>
                            <span class="phases-trophee-prog"><?= h($indice) ?></span>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>
</div>

<?php foreach ($phases as $phase): ?>
<dialog id="edit-phase-<?= $phase['id'] ?>" class="popover">
    <div class="popover-header">
        <h3><?= __h('Modifier la phase') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('phases/_form', [
            'phase' => $phase, 'statuts' => $statuts,
            'action' => '/phases/' . $phase['id'], 'cancelPopover' => true,
            'datesCalculees' => (bool)$phase['dates_calculees'],
        ]); ?>

        <h4><?= __h('Tâches liées') ?></h4>
        <?php $tachesPhase = $tachesParPhase[$phase['id']] ?? []; ?>
        <?php if (empty($tachesPhase)): ?>
            <p class="text-muted"><?= __("Aucune tâche liée à cette phase pour l'instant.") ?></p>
        <?php else: ?>
            <div class="table-scroll">
            <table>
                <thead>
                <tr><th><?= __h('N°') ?></th><th><?= __h('Tâche') ?></th><th><?= __h('Statut') ?></th><th><?= __h('Échéance') ?></th><th><?= __h('Avancement') ?></th></tr>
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
                                <span class="text-muted" style="font-size:.78rem"><?= pct((int)$t['pct_termine']) ?></span>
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
            <a href="/taches?vue=liste&phase_id%5B%5D=<?= $phase['id'] ?>" class="btn"><?= __h('Voir dans Tâches') ?></a>
        </div>
    </div>
</dialog>
<?php endforeach; ?>
