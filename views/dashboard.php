<h1 class="dashboard-title"><?= icon('layout-dashboard') ?> <?= __h('Tableau de bord') ?></h1>
<div class="identity-grid">
<?php if (!empty($vehicule)): ?>
<?php
    $dernierReleve = $kilometragesGraphique ? end($kilometragesGraphique) : null;
    $anneeCirculation = !empty($vehicule['date_premiere_immatriculation']) ? substr($vehicule['date_premiere_immatriculation'], 0, 4) : null;
    $pctSuffix = I18n::lang() === 'en' ? '%' : ' %';
    $motorisationLabel = trim(($vehicule['motorisation'] ?? '') . (!empty($vehicule['carburant']) ? ' · ' . __($vehicule['carburant']) : ''), ' ·');
?>
<div class="card vehicule-card">
    <div class="vehicule-card-visual">
        <div class="vehicule-card-photo">
            <?php if (!empty($vehicule['photo'])): ?>
                <img src="<?= h($vehicule['photo']) ?>" alt="<?= h(__f('Photo de %s', $vehicule['nom_van'] ?: __('votre van'))) ?>">
            <?php else: ?>
                <?= icon('van') ?>
            <?php endif; ?>
        </div>
        <?php if (!empty($vehicule['plaque_immatriculation'])): ?>
            <div class="vehicule-card-plaque"><?= plaque_html($vehicule['plaque_immatriculation'], 'plaque-sm') ?></div>
        <?php endif; ?>
    </div>
    <div class="vehicule-card-body">
        <div class="vehicule-name"><?= h($vehicule['nom_van'] ?: __('Mon van')) ?></div>
        <div class="text-muted"><?= h(trim(($vehicule['marque'] ?? '') . ' ' . ($vehicule['modele'] ?? ''))) ?></div>
        <ul class="vehicule-chips">
            <?php if (!empty($vehicule['gabarit'])): ?>
                <li><?= h($vehicule['gabarit']) ?></li>
            <?php endif; ?>
            <?php if ($motorisationLabel !== ''): ?>
                <li><?= icon('zap') ?> <?= h($motorisationLabel) ?></li>
            <?php endif; ?>
            <?php if ($anneeCirculation): ?>
                <li><?= icon('calendar') ?> <?= h($anneeCirculation) ?></li>
            <?php endif; ?>
            <?php if ($dernierReleve): ?>
                <li><?= icon('gauge') ?> <?= unit_fmt('distance', (int)$dernierReleve['kilometrage'], 0) ?></li>
            <?php endif; ?>
        </ul>
    </div>
    <div class="vehicule-card-side">
        <a href="/vehicule/<?= (int)$vehicule['id'] ?>/edit" class="btn btn-sm"><?= icon('pencil') ?> <?= __h('Modifier') ?></a>
    </div>
</div>
<div class="card photos-card">
    <div class="focus-card-head">
        <span class="focus-icon"><?= icon('image') ?></span>
        <h3><?= __h('Dernières photos') ?></h3>
        <a href="/galerie" class="photos-more-link"><?= $dernieresPhotos ? h(__f('Voir la galerie (%d)', (int)$totalPhotos)) : __h('Ajouter des photos') ?></a>
    </div>
    <?php if ($dernieresPhotos): ?>
        <div class="photos-strip">
            <?php foreach ($dernieresPhotos as $photo): ?>
                <a href="/galerie" class="photos-mosaic-item" title="<?= h($photo['legende'] ?: ($photo['task_titre'] ?? __('Voir la galerie'))) ?>">
                    <img src="<?= h($photo['chemin_miniature']) ?>" alt="<?= h($photo['legende'] ?? '') ?>" loading="lazy">
                    <span class="photos-mosaic-date"><?= format_date($photo['date_prise']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-muted"><?= __h('Aucune photo pour l\'instant : immortalisez les étapes du chantier.') ?></p>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="card">
    <span class="text-muted"><?= __h('Aucune information véhicule renseignée.') ?></span>
    <a href="/vehicule/nouveau" class="btn btn-sm" style="margin-left:.5rem"><?= __h('Renseigner le véhicule') ?></a>
</div>
<?php endif; ?>
</div>

<?php
    $pctDepense = $budgetPrevu > 0 ? min(100, max(0, $depenseReelle / $budgetPrevu * 100)) : ($depenseReelle > 0 ? 100 : 0);
?>
<div class="kpi-grid">
    <div class="kpi kpi-fun">
        <span class="kpi-icon"><?= icon('euro') ?></span>
        <div class="kpi-label"><?= __h('Budget prévu') ?></div>
        <div class="kpi-value"><?= euros($budgetPrevu) ?></div>
    </div>
    <div class="kpi kpi-fun <?= $depenseReelle > $budgetPrevu ? 'kpi-danger' : '' ?>">
        <span class="kpi-icon"><?= icon('shopping-cart') ?></span>
        <div class="kpi-label"><?= __h('Dépense réelle') ?></div>
        <div class="kpi-value"><?= euros($depenseReelle) ?></div>
        <div class="kpi-bar"><span style="width:<?= round($pctDepense) ?>%"></span></div>
    </div>
    <div class="kpi kpi-fun <?= $budgetRestant < 0 ? 'kpi-danger' : 'kpi-good' ?>">
        <span class="kpi-icon"><?= icon('piggy-bank') ?></span>
        <div class="kpi-label"><?= __h('Budget restant') ?></div>
        <div class="kpi-value"><?= euros($budgetRestant) ?></div>
    </div>
    <div class="kpi kpi-fun">
        <span class="kpi-icon"><?= icon('trending-up') ?></span>
        <div class="kpi-label"><?= __h('Avancement chantier') ?></div>
        <div class="kpi-value"><?= pct($avancementChantier) ?></div>
        <div class="kpi-bar"><span style="width:<?= max(0, min(100, round((float)$avancementChantier))) ?>%"></span></div>
    </div>
    <div class="kpi kpi-fun <?= $tachesOuvertes > 0 ? 'kpi-warn' : '' ?>">
        <span class="kpi-icon"><?= icon('list-checks') ?></span>
        <div class="kpi-label"><?= __h('Tâches ouvertes') ?></div>
        <div class="kpi-value"><?= $tachesOuvertes ?></div>
    </div>
    <div class="kpi kpi-fun <?= $livraisonsEnAttente > 0 ? 'kpi-warn' : '' ?>">
        <span class="kpi-icon"><?= icon('package') ?></span>
        <div class="kpi-label"><?= __h('Livraisons en attente') ?></div>
        <div class="kpi-value"><?= $livraisonsEnAttente ?></div>
    </div>
    <div class="kpi kpi-fun <?= $postesEnDepassement > 0 ? 'kpi-danger' : 'kpi-good' ?>">
        <span class="kpi-icon"><?= icon($postesEnDepassement > 0 ? 'alert-triangle' : 'check-circle') ?></span>
        <div class="kpi-label"><?= __h('Postes en dépassement') ?></div>
        <div class="kpi-value"><?= $postesEnDepassement ?></div>
    </div>
</div>

<div class="dashboard-focus-grid">
    <?php
        $aujourdhui = new DateTime(date('Y-m-d'));
        $joursDepuis = function (?string $date) use ($aujourdhui): ?int {
            if (!$date) {
                return null;
            }
            $diff = $aujourdhui->diff(new DateTime($date));
            return $diff->invert ? -$diff->days : $diff->days;
        };
    ?>
    <div class="card focus-card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('layers') ?></span>
            <h3><?= count($phasesEnCours) > 1 ? __h('Phases en cours') : __h('Phase en cours') ?></h3>
        </div>
        <?php if ($phasesEnCours): ?>
            <?php foreach ($phasesEnCours as $i => $phase): ?>
                <?php
                    $progress = $phaseTachesProgressParPhase[$phase['id']] ?? null;
                    $pctPhase = $progress && $progress['total'] > 0 ? (int)round($progress['termine'] / $progress['total'] * 100) : null;
                    $joursFin = $joursDepuis($phase['date_fin']);
                ?>
                <button type="button" class="phase-current-block<?= $i > 0 ? ' phase-current-block-sep' : '' ?>" data-open-popover="taches-phase-dash-<?= (int)$phase['id'] ?>" title="<?= __h('Voir les tâches de cette phase') ?>">
                    <div class="phase-current-top">
                        <div class="phase-current-name"><?= h($phase['nom']) ?></div>
                        <?php if ($pctPhase !== null): ?>
                            <div class="phase-current-pct"><?= $pctPhase ?><small>%</small></div>
                        <?php endif; ?>
                    </div>
                    <div class="phase-chips">
                        <span class="phase-chip"><?= icon('calendar') ?> <?= format_date($phase['date_debut']) ?> → <?= format_date($phase['date_fin']) ?></span>
                        <?php if ($joursFin !== null): ?>
                            <span class="phase-chip <?= $joursFin < 0 ? 'phase-chip-late' : ($joursFin <= 3 ? 'phase-chip-soon' : '') ?>">
                                <?= icon('timer') ?>
                                <?= h($joursFin < 0 ? _nf('Dépassée de %d j', 'Dépassée de %d j', abs($joursFin)) : ($joursFin === 0 ? __('Se termine aujourd\'hui') : _nf('Plus que %d j', 'Plus que %d j', $joursFin))) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($progress): ?>
                        <div class="phase-bar"><span style="width:<?= (int)$pctPhase ?>%"></span></div>
                        <div class="text-muted phase-bar-legend"><?= h(__f('%d/%d tâches terminées', $progress['termine'], $progress['total'])) ?></div>
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
        <?php elseif ($phaseSuivante): ?>
            <p class="text-muted"><?= __h('Aucune phase en cours actuellement.') ?></p>
            <div class="text-muted"><?= __h('Prochaine phase :') ?></div>
            <div class="phase-current-name"><?= h($phaseSuivante['nom']) ?></div>
            <?php if ($phaseSuivante['date_debut']): ?>
                <div class="text-muted"><?= h(__f('À partir du %s', format_date($phaseSuivante['date_debut']))) ?></div>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune phase définie pour l\'instant.') ?></p>
            <a href="/phases" class="btn btn-sm"><?= __h('Créer une phase') ?></a>
        <?php endif; ?>
    </div>
    <div class="card statuts-card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('list-checks') ?></span>
            <h3><?= __h('Répartition des statuts (tâches)') ?></h3>
        </div>
        <?php
            $totalTaches = array_sum(array_column($statutSegments, 'value'));
            $tachesTerminees = 0;
            foreach ($statutSegments as $seg) {
                if (Vocab::is($seg['label'], 'done')) {
                    $tachesTerminees = (int)$seg['value'];
                }
            }
        ?>
        <?php if ($totalTaches > 0): ?>
            <div class="statut-hero">
                <span class="statut-hero-count"><?= $tachesTerminees ?><small> / <?= $totalTaches ?></small></span>
                <span class="statut-hero-label"><?= __h('tâches terminées') ?></span>
            </div>
            <ul class="statut-bars">
                <?php foreach ($statutSegments as $seg): ?>
                    <?php $partStatut = $seg['value'] / $totalTaches * 100; ?>
                    <li>
                        <span class="statut-bars-label"><?= h(__($seg['label'])) ?></span>
                        <span class="statut-bars-count"><strong><?= (int)$seg['value'] ?></strong> <small><?= pct(round($partStatut)) ?></small></span>
                        <span class="statut-bars-track"><span style="width:<?= round($partStatut, 1) ?>%;background:<?= h($seg['color']) ?>"></span></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune tâche pour l\'instant.') ?></p>
        <?php endif; ?>
    </div>
    <div class="card focus-card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('bell') ?></span>
            <h3><?= __h('Prochaines échéances') ?></h3>
        </div>
        <?php if ($prochainesEcheances): ?>
            <ul class="upcoming-list">
                <?php foreach ($prochainesEcheances as $e): ?>
                    <?php
                        $jours = $joursDepuis($e['date']);
                        $enRetard = $jours < 0;
                        $tone = $enRetard ? 'late' : ($jours <= 2 ? 'soon' : 'ok');
                        $relatif = $enRetard
                            ? _nf('En retard de %d j', 'En retard de %d j', abs($jours))
                            : ($jours === 0 ? __('Aujourd\'hui') : ($jours === 1 ? __('Demain') : _nf('Dans %d j', 'Dans %d j', $jours)));
                    ?>
                    <li class="upcoming-item upcoming-item-<?= $tone ?>">
                        <button type="button" class="row-nom-btn" data-open-popover="<?= $e['type'] === 'tache' ? 'edit-echeance-tache-' . $e['id'] : 'edit-echeance-livraison-' . $e['id'] ?>">
                            <span class="upcoming-icon upcoming-icon-<?= $e['type'] === 'tache' ? 'tache' : 'livraison' ?>"><?= icon($e['type'] === 'tache' ? 'list-checks' : 'package') ?></span>
                            <span class="upcoming-label"><?= h($e['label']) ?></span>
                        </button>
                        <span class="upcoming-when">
                            <span class="upcoming-pill"><?= h($relatif) ?></span>
                            <span class="upcoming-date"><?= format_date($e['date']) ?></span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune échéance à venir.') ?></p>
        <?php endif; ?>
    </div>
</div>

<?php foreach ($achats['top'] as $a): ?>
    <dialog id="edit-piece-<?= (int)$a['id'] ?>" class="popover">
        <div class="popover-header">
            <h3><?= __h('Modifier la pièce') ?></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <?php View::partial('pieces/_form', [
                'piece' => $a, 'categories' => $categories, 'statuts' => $statutsPiece,
                'action' => '/pieces/' . (int)$a['id'], 'cancelPopover' => true,
            ]); ?>
        </div>
    </dialog>
<?php endforeach; ?>

<?php foreach ($phasesEnCours as $phase): ?>
    <?php $tachesPhase = $tachesParPhaseEnCours[(int)$phase['id']] ?? []; ?>
    <dialog id="taches-phase-dash-<?= (int)$phase['id'] ?>" class="popover">
        <div class="popover-header">
            <h3><?= h(__f('Tâches — %s', $phase['nom'])) ?></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <?php if (empty($tachesPhase)): ?>
                <p class="text-muted"><?= __h('Aucune tâche liée à cette phase pour l\'instant.') ?></p>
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
                            <td><?= format_date($t['echeance']) ?></td>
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
                <a href="/taches?vue=planning&phase_id%5B%5D=<?= (int)$phase['id'] ?>" class="btn"><?= __h('Voir dans Tâches') ?></a>
                <button type="button" class="btn" data-close-popover><?= __h('Fermer') ?></button>
            </div>
        </div>
    </dialog>
<?php endforeach; ?>

<?php foreach ($prochainesEcheances as $e): ?>
    <?php if ($e['type'] === 'tache'): ?>
        <dialog id="edit-echeance-tache-<?= $e['id'] ?>" class="popover">
            <div class="popover-header">
                <h3><?= __h('Modifier la tâche') ?></h3>
                <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
            </div>
            <div class="popover-body">
                <?php View::partial('taches/_form', [
                    'task' => $echeanceTaches[$e['id']] ?? null, 'statuts' => $statutsTache, 'priorites' => $prioritesTache,
                    'phases' => $phases, 'categories' => $categories,
                    'action' => '/taches/' . $e['id'], 'cancelPopover' => true,
                ]); ?>
            </div>
        </dialog>
    <?php else: ?>
        <dialog id="edit-echeance-livraison-<?= $e['id'] ?>" class="popover">
            <div class="popover-header">
                <h3><?= __h('Modifier la livraison') ?></h3>
                <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
            </div>
            <div class="popover-body">
                <?php View::partial('livraisons/_form', [
                    'livraison' => $echeanceLivraisons[$e['id']] ?? null, 'pieces' => $pieces,
                    'pieceLiees' => $pieceLieesParLivraison[$e['id']] ?? [], 'statuts' => $statutsLivraison,
                    'action' => '/livraisons/' . $e['id'], 'cancelPopover' => true,
                ]); ?>
            </div>
        </dialog>
    <?php endif; ?>
<?php endforeach; ?>

<div class="charts-grid">
    <div class="charts-stack">
    <div class="card achats-card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('shopping-cart') ?></span>
            <h3><?= __h('Pièces à payer') ?></h3>
        </div>
        <?php if ($achats['total'] > 0): ?>
            <?php $pctPayees = (int)round($achats['payees'] / $achats['total'] * 100); ?>
            <div class="statut-hero">
                <span class="statut-hero-count"><?= $achats['payees'] ?><small> / <?= $achats['total'] ?></small></span>
                <span class="statut-hero-label"><?= __h(_n('pièce payée', 'pièces payées', (int)$achats['payees'])) ?></span>
            </div>
            <div class="phase-bar homolog-bar"><span style="width:<?= $pctPayees ?>%"></span></div>
            <?php if ($achats['top']): ?>
                <p class="text-muted achats-reste"><?= __f('Reste à payer (prévu) : <strong>%s</strong> — les plus gros achats :', euros($achats['reste_prevu'])) ?></p>
                <ul class="homolog-cats">
                    <?php foreach ($achats['top'] as $a): ?>
                        <li>
                            <button type="button" class="homolog-cat-link" data-open-popover="edit-piece-<?= (int)$a['id'] ?>" title="<?= h(__f('Modifier « %s »', $a['nom'])) ?>">
                                <span class="homolog-cat-label"><?= h($a['nom']) ?></span>
                                <span class="homolog-cat-count"><?= euros((float)$a['total_prevu']) ?></span>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-muted"><?= __h('Toutes les pièces sont payées.') ?></p>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune pièce suivie pour l\'instant.') ?></p>
        <?php endif; ?>
        <a href="/pieces" class="btn btn-sm photos-more"><?= __h('Ouvrir Pièces & coûts') ?></a>
    </div>
    </div>
    <div class="card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('euro') ?></span>
            <h3><?= __h('Coûts par poste (prévu / réel)') ?></h3>
        </div>
        <?php if ($coutsParPoste): ?>
            <?php
                $coutsAffiches = array_slice($coutsParPoste, 0, 8);
                $coutsCaches = count($coutsParPoste) - count($coutsAffiches);
            ?>
            <ul class="cout-list">
                <?php foreach ($coutsAffiches as $c): ?>
                    <?php
                        $prevuC = (float)$c['prevu'];
                        $reelC = (float)$c['reel'];
                        $depasseC = $reelC > $prevuC;
                        $ratioC = $prevuC > 0 ? $reelC / $prevuC * 100 : ($reelC > 0 ? 100 : 0);
                        $tonC = $depasseC ? 'over' : ($reelC <= 0 ? 'idle' : 'ok');
                    ?>
                    <li class="cout-row cout-row-<?= $tonC ?>">
                        <div class="cout-row-top">
                            <span class="cout-name"><?= h(__($c['label'])) ?></span>
                            <span class="cout-badge"><?= $depasseC ? '+' . pct(round($ratioC - 100)) : ($reelC <= 0 ? __h('À venir') : pct(round($ratioC))) ?></span>
                        </div>
                        <div class="cout-track"><span style="width:<?= round(min(100, $ratioC)) ?>%"></span></div>
                        <div class="cout-amounts"><?= __f('<strong>%s</strong> dépensés sur %s prévus', euros($reelC), euros($prevuC)) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($coutsCaches > 0): ?>
                <a href="/couts-par-poste" class="btn btn-sm cout-more"><?= h(_nf('Voir les %d autres postes', 'Voir les %d autres postes', $coutsCaches)) ?></a>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune pièce enregistrée pour l\'instant.') ?></p>
        <?php endif; ?>
    </div>
    <div class="charts-stack">
    <?php if ($homologation): ?>
    <div class="card homolog-card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('clipboard-check') ?></span>
            <h3><?= __h('Avancement de l\'homologation') ?></h3>
        </div>
        <div class="statut-hero">
            <span class="statut-hero-count"><?= (int)$homologation['pct'] ?><small><?= h($pctSuffix) ?></small></span>
            <span class="statut-hero-label"><?= h(_nf('%d point validé sur %d', '%d points validés sur %d', (int)$homologation['faits'], (int)$homologation['concernes'])) ?></span>
        </div>
        <div class="phase-bar homolog-bar"><span style="width:<?= (int)$homologation['pct'] ?>%"></span></div>
        <ul class="homolog-cats">
            <?php foreach ($homologation['categories'] as $cat): ?>
                <?php $complet = $cat['concernes'] > 0 && $cat['faits'] >= $cat['concernes']; ?>
                <li class="<?= $complet ? 'is-complet' : '' ?>">
                    <a href="/homologation#vasp-cat-<?= h($cat['cle']) ?>">
                        <span class="homolog-cat-label"><?= $complet ? icon('check-circle') : '' ?><?= h($cat['libelle']) ?></span>
                        <span class="homolog-cat-count"><?= (int)$cat['faits'] ?> / <?= (int)$cat['concernes'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <a href="/homologation" class="btn btn-sm photos-more"><?= __h('Ouvrir la check-list') ?></a>
    </div>
    <?php endif; ?>
    <div class="card masses-card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('weight') ?></span>
            <h3><?= __h('Répartition des masses') ?></h3>
        </div>
        <?php if (!$homologation): ?>
            <?= Charts::vanSchemaWeights($repartitionZones, [], [], true) ?>
        <?php endif; ?>
        <?php if ($chargeUtileDisponible !== null): ?>
            <?php
                $pctUtilise = $chargeUtileDisponible > 0 ? round($poidsAjoute / $chargeUtileDisponible * 100) : 100;
                $depasse = $margeRestante !== null && $margeRestante < 0;
                // Alerte progressive : orange aux 3/4 de la charge utile, rouge quand il ne reste
                // plus que 10 % (90 % utilisés) ou en cas de dépassement.
                $tonCharge = $depasse || $pctUtilise >= 90 ? 'danger' : ($pctUtilise >= 75 ? 'warning' : '');
            ?>
            <div class="phase-current-top charge-top">
                <h4 class="charge-title"><?= __h('Charge utile (PTAC)') ?></h4>
                <div class="phase-current-pct <?= $tonCharge ? 'phase-current-pct-' . $tonCharge : '' ?>"><?= (int)$pctUtilise ?><small>%</small></div>
            </div>
            <div class="phase-bar <?= $tonCharge ? 'phase-bar-' . $tonCharge : '' ?>"><span style="width:<?= min(100, (int)$pctUtilise) ?>%"></span></div>
            <div class="capacity-legend">
                <span><?= __f('<strong>%s</strong> ajoutés', unit_fmt('mass', $poidsAjoute, 1)) ?></span>
                <span class="<?= $depasse ? 'text-danger' : 'text-muted' ?>">
                    <?= h($depasse
                        ? __f('Dépassement de %s', unit_fmt('mass', abs($margeRestante), 1))
                        : __f('%s restants', unit_fmt('mass', $margeRestante, 1))) ?>
                </span>
                <span class="text-muted"><?= h(__f('%s disponibles', Units::imperial() ? unit_fmt('mass', $chargeUtileDisponible, 0) : $chargeUtileDisponible . ' kg')) ?></span>
            </div>
        <?php endif; ?>
        <p class="field-hint"><?= h(__f('Le poids du conducteur est déjà compté dans le poids à vide. Pensez à ajouter %s en moyenne par passager transporté en plus.', unit_fmt('mass', POIDS_PASSAGER_KG, 0))) ?></p>
        <a href="/repartition-masses" class="btn btn-sm photos-more"><?= __h('Voir le détail par zone') ?></a>
    </div>
    </div>
    <div class="card" style="grid-column:1 / -1">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('gauge') ?></span>
            <h3><?= __h('Évolution du kilométrage') ?></h3>
        </div>
        <?= Charts::mileageLine($kilometragesGraphique, $projectionKilometrage, $vehicule['date_achat'] ?? null) ?>
        <?php if ($projectionKilometrage): ?>
            <?php
                $kmParAn = __f('%s/an', unit_fmt('distance', $projectionKilometrage['km_par_an'], 0));
                $kmCible = unit_fmt('distance', $projectionKilometrage['cible']['km'], 0);
                $dateCible = format_date($projectionKilometrage['cible']['date']);
            ?>
            <p class="field-hint">
                <?= !empty($vehicule['date_achat'])
                    ? __f('Projection à un an (%1$s en moyenne depuis l\'achat) : environ <strong>%2$s</strong> au %3$s.', h($kmParAn), h($kmCible), h($dateCible))
                    : __f('Projection à un an (%1$s en moyenne depuis le premier relevé) : environ <strong>%2$s</strong> au %3$s.', h($kmParAn), h($kmCible), h($dateCible)) ?>
            </p>
        <?php elseif (count($kilometragesGraphique) >= 2): ?>
            <p class="field-hint"><?= __h('Pas assez de relevés après la date d\'achat pour calculer une projection fiable.') ?></p>
        <?php endif; ?>
        <a href="/vehicule/<?= !empty($vehicule) ? (int)$vehicule['id'] . '/edit' : 'nouveau' ?>" class="btn btn-sm photos-more"><?= __h('Gérer les relevés') ?></a>
    </div>
</div>
