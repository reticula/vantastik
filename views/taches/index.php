<div class="toolbar">
    <h1><?= icon('list-checks') ?> <?= __h('Tâches') ?></h1>
</div>

<div class="tabs">
    <a href="/taches?vue=synthese" class="<?= $vue === 'synthese' ? 'active' : '' ?>"><?= icon('layout-dashboard') ?> <span class="tab-label"><?= __h('Synthèse') ?></span></a>
    <a href="/taches?vue=timeline" class="<?= $vue === 'timeline' ? 'active' : '' ?>"><?= icon('chart-gantt') ?> <span class="tab-label"><?= __h('Timeline') ?></span></a>
    <a href="/taches?vue=planning" class="<?= $vue === 'planning' ? 'active' : '' ?>"><?= icon('calendar') ?> <span class="tab-label"><?= __h('Planning') ?></span></a>
    <a href="/taches?vue=liste" class="<?= $vue === 'liste' ? 'active' : '' ?>"><?= icon('list') ?> <span class="tab-label"><?= __h('Liste') ?></span></a>
</div>

<?php
// Bilan des tâches (toutes, hors filtres) : à traiter, semaine à venir, répartition des statuts.
$aujourdhui = date('Y-m-d');
$joursJusqua = fn(string $d): int => (int)round((strtotime($d) - strtotime($aujourdhui)) / 86400);
$tachesAvecFenetre = [];
foreach (in_array($vue, ['liste', 'synthese'], true) ? $tasks : array_merge(...array_values($groups ?: [[]])) as $t) {
    $tachesAvecFenetre[(int)$t['id']] = true;
}
$ouvertes = array_values(array_filter($bilan, fn($t) => !Vocab::is($t['statut'], 'done')));
// À traiter : en retard, bloquées, à échéance dans la semaine, puis celles déjà en cours (rang puis échéance).
$rangATraiter = function (array $t) use ($joursJusqua): ?int {
    $j = $t['echeance'] !== null ? $joursJusqua($t['echeance']) : null;
    return match (true) {
        $j !== null && $j < 0 => 0,
        Vocab::is($t['statut'], 'blocked') => 1,
        $j !== null && $j <= 7 => 2,
        Vocab::is($t['statut'], 'in_progress') => 3,
        default => null,
    };
};
$aTraiter = [];
foreach ($ouvertes as $t) {
    $rang = $rangATraiter($t);
    if ($rang !== null) {
        $aTraiter[] = $t + ['rang' => $rang];
    }
}
usort($aTraiter, fn($a, $b) => [$a['rang'], $a['echeance'] ?? '9999-12-31'] <=> [$b['rang'], $b['echeance'] ?? '9999-12-31']);
$relatifJours = function (int $j): string {
    return $j < 0
        ? _nf('En retard de %d j', 'En retard de %d j', abs($j))
        : ($j === 0 ? __('Aujourd\'hui') : ($j === 1 ? __('Demain') : _nf('Dans %d j', 'Dans %d j', $j)));
};
// Ouvre la fenêtre de modification de la tâche quand elle existe sur cette vue, sinon la page d'édition.
$ouvrirTache = function (array $t, string $contenu) use ($tachesAvecFenetre): string {
    return isset($tachesAvecFenetre[(int)$t['id']])
        ? '<button type="button" class="row-nom-btn" data-open-popover="edit-task-' . (int)$t['id'] . '">' . $contenu . '</button>'
        : '<a class="row-nom-btn" href="/taches/' . (int)$t['id'] . '/edit">' . $contenu . '</a>';
};
$totalBilan = count($bilan);
$termineesBilan = $totalBilan - count($ouvertes);
$comptesStatut = [];
foreach ($bilan as $t) {
    $comptesStatut[$t['statut']] = ($comptesStatut[$t['statut']] ?? 0) + 1;
}
$rond = 2 * M_PI * 39;
$cumul = 0.0;
$arcs = '';
$segmentsStatut = [];
foreach ($statuts as $valeur => $couleur) {
    if (!empty($comptesStatut[$valeur])) {
        $segmentsStatut[] = ['label' => $valeur, 'value' => $comptesStatut[$valeur], 'color' => $couleur];
    }
}
foreach ($segmentsStatut as $seg) {
    $longueur = $seg['value'] / max(1, $totalBilan) * $rond;
    $trou = count($segmentsStatut) > 1 ? 2.2 : 0;
    $arcs .= sprintf('<circle cx="50" cy="50" r="39" fill="none" stroke="%s" stroke-width="20" stroke-dasharray="%.2f %.2f" stroke-dashoffset="%.2f" />', h($seg['color']), max(0.4, $longueur - $trou), $rond, -$cumul);
    $cumul += $longueur;
}
?>
<?php if ($vue === 'synthese' && $totalBilan > 0): ?>
<div class="syn-top">




    <?php
    // Avancement par phase (moyenne de l'avancement des tâches, terminée = 100 %) et priorités des tâches ouvertes.
    $parPhase = [];
    foreach ($bilan as $t) {
        $cle = (int)($t['phase_id'] ?? 0);
        $parPhase[$cle]['total'] = ($parPhase[$cle]['total'] ?? 0) + 1;
        $parPhase[$cle]['faites'] = ($parPhase[$cle]['faites'] ?? 0) + (Vocab::is($t['statut'], 'done') ? 1 : 0);
        $parPhase[$cle]['somme'] = ($parPhase[$cle]['somme'] ?? 0) + (Vocab::is($t['statut'], 'done') ? 100 : max(0, min(100, (int)$t['pct_termine'])));
    }
    $lignesPhase = [];
    foreach ($phases as $ph) {
        if (isset($parPhase[(int)$ph['id']])) {
            $lignesPhase[] = ['nom' => $ph['nom']] + $parPhase[(int)$ph['id']];
        }
    }
    if (isset($parPhase[0])) {
        $lignesPhase[] = ['nom' => __('Sans phase')] + $parPhase[0];
    }
    $comptesPriorite = [];
    foreach ($ouvertes as $t) {
        $comptesPriorite[$t['priorite']] = ($comptesPriorite[$t['priorite']] ?? 0) + 1;
    }
    $maxPriorite = max(1, ...array_values($comptesPriorite ?: [0]));
    ?>
    <?php View::partial('_syn_jauge', [
        'titre' => __('Avancement des tâches'), 'pct' => $totalBilan > 0 ? (int)round($termineesBilan / $totalBilan * 100) : 0, 'label' => __f('%d/%d tâches terminées', $termineesBilan, $totalBilan), 'classe' => 'syn-3',
        'chiffre' => $termineesBilan . ' / ' . $totalBilan, 'sous' => __('tâches terminées'),
        'reperes' => array_map(function ($l) {
            $p = (int)round($l['somme'] / max(1, $l['total']));
            return ['valeur' => (int)$l['faites'] . ' / ' . (int)$l['total'], 'texte' => $l['nom'], 'pct' => $p];
        }, array_slice(array_values(array_filter($lignesPhase, fn($l) => $l['faites'] < $l['total'])), 0, 4)),
    ]); ?>


    <div class="syn-col syn-5">
        <section class="card taches-atraiter syn-teinte">
                <div class="card-head"><h3><?= __h('À traiter') ?></h3></div>
                <?php if ($aTraiter): ?>
                    <ul class="upcoming-list">
                        <?php foreach (array_slice($aTraiter, 0, 6) as $t):
                            $j = $t['echeance'] !== null ? $joursJusqua($t['echeance']) : null;
                            $ton = $t['rang'] === 0 ? 'late' : ($t['rang'] === 1 ? 'late' : ($t['rang'] === 2 && $j <= 2 ? 'soon' : 'ok'));
                            $pastille = $t['rang'] === 1 ? __($t['statut']) : ($j !== null && $j <= 7 ? $relatifJours($j) : __($t['statut']));
                        ?>
                            <li class="upcoming-item upcoming-item-<?= $ton ?>">
                                <?= $ouvrirTache($t, '<span class="upcoming-icon">' . icon('list-checks') . '</span><span class="upcoming-label">' . h($t['titre']) . '</span>') ?>
                                <span class="upcoming-when">
                                    <span class="upcoming-pill"><?= h($pastille) ?></span>
                                    <span class="upcoming-date"><?= $t['echeance'] !== null ? format_date($t['echeance']) : '—' ?></span>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (count($aTraiter) > 6): ?>
                        <a href="/taches?vue=liste" class="card-link"><?= h(_nf('+ %d autre échéance', '+ %d autres échéances', count($aTraiter) - 6)) ?> <?= icon('chevron-right') ?></a>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted"><?= __h('Aucune échéance à venir.') ?></p>
                <?php endif; ?>
            </section>
        <section class="card taches-statuts">
            <div class="card-head"><h3><?= __h('Statuts des tâches') ?></h3></div>
            <div class="ps-corps">
                <div class="ps-anneau" role="img" aria-label="<?= h(__f('%d/%d tâches terminées', $termineesBilan, $totalBilan)) ?>">
                    <svg viewBox="0 0 100 100" aria-hidden="true"><g transform="rotate(-90 50 50)"><circle cx="50" cy="50" r="39" fill="none" stroke="color-mix(in srgb, currentColor 10%, transparent)" stroke-width="20" /><?= $arcs ?></g></svg>
                    <div class="ps-anneau-centre"><strong><?= $termineesBilan ?><small> / <?= $totalBilan ?></small></strong><span><?= __h('terminées') ?></span></div>
                </div>
                <ul class="ps-legende">
                    <?php foreach ($segmentsStatut as $seg): ?>
                        <li>
                            <a href="/taches?<?= h(http_build_query(['vue' => 'liste', 'statut' => [$seg['label']]])) ?>" title="<?= h(__f('Voir les tâches « %s »', __($seg['label']))) ?>">
                                <span class="color-dot" style="background:<?= h($seg['color']) ?>"></span>
                                <span class="ps-legende-nom"><?= h(__($seg['label'])) ?></span>
                                <strong><?= (int)$seg['value'] ?></strong>
                                <small><?= pct(round($seg['value'] / max(1, $totalBilan) * 100)) ?></small>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    </div>

    <?php
    // Les sept prochains jours : tâches ouvertes à échéance ce jour-là, avec de quoi voir d'un coup d'œil les jours chargés.
    $semaine = [];
    for ($i = 0; $i < 7; $i++) {
        $ts = strtotime("+$i day", strtotime($aujourdhui));
        $jour = date('Y-m-d', $ts);
        $semaine[] = ['ts' => $ts, 'taches' => array_values(array_filter($ouvertes, fn($t) => $t['echeance'] === $jour))];
    }
    $totalSemaine = array_sum(array_map(fn($j) => count($j['taches']), $semaine));
    $maxJour = max(1, ...array_map(fn($j) => count($j['taches']), $semaine));
    ?>
    <section class="card taches-semaine syn-4">
        <div class="card-head"><h3><?= __h('Cette semaine') ?></h3></div>
        <div class="semaine-bilan">
            <div class="semaine-bilan-texte">
                <span class="semaine-bilan-chiffre"><?= $totalSemaine ?></span>
                <span class="semaine-bilan-sous"><?= h(_nf('tâche à échéance dans les 7 jours', 'tâches à échéance dans les 7 jours', $totalSemaine)) ?></span>
            </div>
            <div class="semaine-barres" aria-hidden="true">
                <?php foreach ($semaine as $i => $j): ?>
                    <span class="semaine-barre<?= $i === 0 ? ' is-today' : '' ?>"><i style="height:<?= $j['taches'] ? max(14, round(count($j['taches']) / $maxJour * 100)) : 6 ?>%"></i></span>
                <?php endforeach; ?>
            </div>
        </div>
        <ul class="semaine-liste">
            <?php foreach ($semaine as $i => $j):
                $ts = $j['ts'];
                $duJour = $j['taches'];
            ?>
                <li class="semaine-jour<?= $i === 0 ? ' is-today' : '' ?><?= $duJour ? ' has-taches' : '' ?>">
                    <span class="semaine-date"><b><?= date('j', $ts) ?></b><small><?= $i === 0 ? __h('Aujourd\'hui') : h(weekday_name((int)date('N', $ts), true)) ?></small></span>
                    <span class="semaine-taches">
                        <?php if ($duJour): ?>
                            <?php foreach (array_slice($duJour, 0, 2) as $t): ?>
                                <span class="semaine-tache"><span class="color-dot" style="background:<?= h($priorites[$t['priorite']] ?? 'var(--text-muted)') ?>" title="<?= h(__($t['priorite'])) ?>"></span><?= $ouvrirTache($t, h($t['titre'])) ?></span>
                            <?php endforeach; ?>
                            <?php if (count($duJour) > 2): ?><span class="semaine-plus">+<?= count($duJour) - 2 ?></span><?php endif; ?>
                        <?php else: ?>
                            <span class="semaine-vide"><?= __h('Rien de prévu') ?></span>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php endif; ?>

<?php if ($vue === 'synthese'): ?>
    <?php foreach ($tasks as $t): ?>
    <dialog id="edit-task-<?= (int)$t['id'] ?>" class="popover">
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

<?php /* Bouton flottant en bas à gauche, sur toutes les vues : ouvre la fenêtre d'ajout. */ ?>
<?php View::partial('_ajout_flottant', ['id' => 'ajouter-tache', 'label' => __('Ajouter une tâche'), 'bulle' => __("Ajoutez une tâche d'un clic, ici")]); ?>
<dialog id="ajouter-tache" class="popover">
    <div class="popover-header">
        <h3><?= __h('Ajouter une tâche') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('taches/_form', [
            'task' => null, 'statuts' => $statuts, 'priorites' => $priorites,
            'phases' => $phases, 'categories' => $categories, 'action' => '/taches', 'cancelPopover' => true,
        ]); ?>
    </div>
</dialog>
<?php if ($vue !== 'synthese'): ?>
<form method="get" action="/taches" class="filters">
    <input type="hidden" name="vue" value="<?= h($vue) ?>">
    <?php if ($vue === 'timeline' && $zoom !== 'mois'): ?><input type="hidden" name="zoom" value="<?= h($zoom) ?>"><?php endif; ?>
    <div class="search-field">
        <input type="search" name="recherche" placeholder="<?= __h('Rechercher une tâche, une note…') ?>" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="<?= __h('Rechercher') ?>"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('statut', __('Tous les statuts'), array_combine(array_keys($statuts), array_map('__', array_keys($statuts))), $filtreStatuts, true, false, null, $statuts) ?>
    <?= multi_select_filter('priorite', __('Toutes les priorités'), array_combine(array_keys($priorites), array_map('__', array_keys($priorites))), $filtrePriorites, true, false, null, $priorites) ?>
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
<?php endif; ?>

<?php if ($vue === 'planning'): ?>

    <?php if (empty($groups)): ?>
        <div class="card empty-state"><?= __h('Aucune tâche ne correspond à ces filtres.') ?></div>
    <?php endif; ?>

    <?php $sortBase = array_filter(['vue' => 'planning', 'statut' => $filtreStatuts, 'priorite' => $filtrePriorites, 'phase_id' => $filtrePhases, 'echeance_min' => $filtreEcheanceMin, 'echeance_max' => $filtreEcheanceMax, 'recherche' => $recherche]); ?>
    <?php foreach ($groups as $phaseNom => $tasksInPhase): ?>
        <div class="card card-phase">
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
            <table class="table-planning" data-cartes="titre,prio,debut,fin,duree,statut,avanc,notes,actions">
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
                            <button type="button" class="row-nom-btn tache-titre" data-open-popover="edit-task-<?= $t['id'] ?>" title="<?= h(__f('Modifier « %s »', $t['titre'])) ?>">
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

<?php elseif ($vue === 'timeline'): ?>

    <?php if (empty($groups)): ?>
        <div class="card empty-state"><?= __h('Aucune tâche ne correspond à ces filtres.') ?></div>
    <?php else: ?>
        <div class="card">
            <?= Charts::gantt($groups, $statuts, $priorites, $zoom) ?>
        </div>
        <?php /* Barre flottante en bas à droite : zoom (W/M/Q/A), sélecteur de mois, retour à aujourd'hui (T) — assets/app.js, initGanttNavigation(). */ ?>
        <div class="gantt-flottant" data-gantt-nav role="toolbar" aria-label="<?= __h('Navigation de la frise') ?>" data-bulle="<?= __h("Zoom, mois et retour à aujourd'hui : la navigation de la frise est ici") ?>" data-bulle-cote="droite">
            <button type="button" class="gantt-flottant-btn" data-gantt-terminees title="<?= __h('Masquer les phases terminées') ?>" aria-pressed="false" data-label-masquer="<?= __h('Masquer les phases terminées') ?>" data-label-afficher="<?= __h('Afficher les phases terminées') ?>"><span class="gantt-terminees-icone is-masquer"><?= icon('eye-off') ?></span><span class="gantt-terminees-icone is-afficher"><?= icon('eye') ?></span><span class="sr-only" data-gantt-terminees-texte><?= __h('Masquer les phases terminées') ?></span></button>
            <span class="gantt-flottant-sep"></span>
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
            <button type="button" class="gantt-flottant-btn" data-gantt-today aria-keyshortcuts="T" title="<?= __("Revenir à aujourd'hui (T)") ?>"><kbd aria-hidden="true">T</kbd><span class="gantt-flottant-pictos"><?= icon('locate') ?></span> <span class="gantt-flottant-lib"><?= __("Aujourd'hui") ?></span></button>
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

<?php elseif ($vue === 'liste'): ?>

    <?php if (empty($tasks)): ?>
        <div class="card empty-state"><?= __h('Aucune tâche ne correspond à ces filtres.') ?></div>
    <?php else: ?>
    <?php
    $sortBase = array_filter(['vue' => 'liste', 'statut' => $filtreStatuts, 'priorite' => $filtrePriorites, 'phase_id' => $filtrePhases, 'echeance_min' => $filtreEcheanceMin, 'echeance_max' => $filtreEcheanceMax, 'recherche' => $recherche]);
    ?>
    <div class="card">
        <div class="table-scroll">
        <table data-cartes="titre,poste,prio,date,jours,statut,avanc,notes,actions">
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
            <?php
            // Tri par échéance (croissante, par défaut) : les tâches sont regroupées par urgence — en retard, cette semaine,
            // plus tard, sans date, terminées. Avec un autre tri, la liste reste à plat.
            $regrouper = $tri === 'echeance' && $direction === 'asc';
            $sections = ['' => $tasks];
            if ($regrouper) {
                $sections = ['retard' => [], 'semaine' => [], 'plus_tard' => [], 'sans_date' => [], 'terminees' => []];
                foreach ($tasks as $t) {
                    if (Vocab::is($t['statut'], 'done')) {
                        $cleSection = 'terminees';
                    } elseif ($t['echeance'] === null) {
                        $cleSection = 'sans_date';
                    } else {
                        $jr0 = $joursJusqua($t['echeance']);
                        $cleSection = $jr0 < 0 ? 'retard' : ($jr0 <= 7 ? 'semaine' : 'plus_tard');
                    }
                    $sections[$cleSection][] = $t;
                }
            }
            $libellesSection = ['retard' => __('En retard'), 'semaine' => __('Cette semaine'), 'plus_tard' => __('Plus tard'), 'sans_date' => __('Sans date'), 'terminees' => __('Terminées')];
            foreach ($sections as $cleSection => $tasksSection):
                if (!$tasksSection) {
                    continue;
                }
                if ($cleSection !== ''): ?>
                <tr class="group-row group-<?= h($cleSection) ?>"><td colspan="9"><div class="group-bandeau"><span class="group-etiquette"><?= h($libellesSection[$cleSection]) ?> <span class="group-count"><?= count($tasksSection) ?></span></span></div></td></tr>
                <?php endif;
            foreach ($tasksSection as $t):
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
                        <button type="button" class="row-nom-btn tache-titre" data-open-popover="edit-task-<?= $t['id'] ?>" title="<?= h(__f('Modifier « %s »', $t['titre'])) ?>">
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
            <?php endforeach; endforeach; ?>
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
