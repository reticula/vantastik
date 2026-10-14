<h1 class="dashboard-title"><?= icon('layout-dashboard') ?> Tableau de bord</h1>
<div class="identity-grid">
<?php if (!empty($vehicule)): ?>
<?php
    $dernierReleve = $kilometragesGraphique ? end($kilometragesGraphique) : null;
    $anneeCirculation = !empty($vehicule['date_premiere_immatriculation']) ? substr($vehicule['date_premiere_immatriculation'], 0, 4) : null;
    $motorisationLabel = trim(($vehicule['motorisation'] ?? '') . (!empty($vehicule['carburant']) ? ' · ' . $vehicule['carburant'] : ''), ' ·');
?>
<div class="card vehicule-card">
    <div class="vehicule-card-visual">
        <div class="vehicule-card-photo">
            <?php if (!empty($vehicule['photo'])): ?>
                <img src="<?= h($vehicule['photo']) ?>" alt="Photo de <?= h($vehicule['nom_van'] ?: 'votre van') ?>">
            <?php else: ?>
                <?= icon('van') ?>
            <?php endif; ?>
        </div>
        <?php if (!empty($vehicule['plaque_immatriculation'])): ?>
            <div class="vehicule-card-plaque"><?= plaque_html($vehicule['plaque_immatriculation'], 'plaque-sm') ?></div>
        <?php endif; ?>
    </div>
    <div class="vehicule-card-body">
        <div class="vehicule-name"><?= h($vehicule['nom_van'] ?: 'Mon van') ?></div>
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
                <li><?= icon('gauge') ?> <?= number_format((int)$dernierReleve['kilometrage'], 0, ',', ' ') ?> km</li>
            <?php endif; ?>
        </ul>
    </div>
    <div class="vehicule-card-side">
        <a href="/vehicule/<?= (int)$vehicule['id'] ?>/edit" class="btn btn-sm"><?= icon('pencil') ?> Modifier</a>
    </div>
</div>
<div class="card photos-card">
    <div class="focus-card-head">
        <span class="focus-icon"><?= icon('image') ?></span>
        <h3>Dernières photos</h3>
        <a href="/galerie" class="photos-more-link"><?= $dernieresPhotos ? 'Voir la galerie (' . (int)$totalPhotos . ')' : 'Ajouter des photos' ?></a>
    </div>
    <?php if ($dernieresPhotos): ?>
        <div class="photos-strip">
            <?php foreach ($dernieresPhotos as $photo): ?>
                <a href="/galerie" class="photos-mosaic-item" title="<?= h($photo['legende'] ?: ($photo['task_titre'] ?? 'Voir la galerie')) ?>">
                    <img src="<?= h($photo['chemin_miniature']) ?>" alt="<?= h($photo['legende'] ?? '') ?>" loading="lazy">
                    <span class="photos-mosaic-date"><?= french_date($photo['date_prise']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-muted">Aucune photo pour l'instant : immortalisez les étapes du chantier.</p>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="card">
    <span class="text-muted">Aucune information véhicule renseignée.</span>
    <a href="/vehicule/nouveau" class="btn btn-sm" style="margin-left:.5rem">Renseigner le véhicule</a>
</div>
<?php endif; ?>
</div>

<?php
    $pctDepense = $budgetPrevu > 0 ? min(100, max(0, $depenseReelle / $budgetPrevu * 100)) : ($depenseReelle > 0 ? 100 : 0);
?>
<div class="kpi-grid">
    <div class="kpi kpi-fun">
        <span class="kpi-icon"><?= icon('euro') ?></span>
        <div class="kpi-label">Budget prévu</div>
        <div class="kpi-value"><?= euros($budgetPrevu) ?></div>
    </div>
    <div class="kpi kpi-fun <?= $depenseReelle > $budgetPrevu ? 'kpi-danger' : '' ?>">
        <span class="kpi-icon"><?= icon('shopping-cart') ?></span>
        <div class="kpi-label">Dépense réelle</div>
        <div class="kpi-value"><?= euros($depenseReelle) ?></div>
        <div class="kpi-bar"><span style="width:<?= round($pctDepense) ?>%"></span></div>
    </div>
    <div class="kpi kpi-fun <?= $budgetRestant < 0 ? 'kpi-danger' : 'kpi-good' ?>">
        <span class="kpi-icon"><?= icon('piggy-bank') ?></span>
        <div class="kpi-label">Budget restant</div>
        <div class="kpi-value"><?= euros($budgetRestant) ?></div>
    </div>
    <div class="kpi kpi-fun">
        <span class="kpi-icon"><?= icon('trending-up') ?></span>
        <div class="kpi-label">Avancement chantier</div>
        <div class="kpi-value"><?= pct($avancementChantier) ?></div>
        <div class="kpi-bar"><span style="width:<?= max(0, min(100, round((float)$avancementChantier))) ?>%"></span></div>
    </div>
    <div class="kpi kpi-fun <?= $tachesOuvertes > 0 ? 'kpi-warn' : '' ?>">
        <span class="kpi-icon"><?= icon('list-checks') ?></span>
        <div class="kpi-label">Tâches ouvertes</div>
        <div class="kpi-value"><?= $tachesOuvertes ?></div>
    </div>
    <div class="kpi kpi-fun <?= $livraisonsEnAttente > 0 ? 'kpi-warn' : '' ?>">
        <span class="kpi-icon"><?= icon('package') ?></span>
        <div class="kpi-label">Livraisons en attente</div>
        <div class="kpi-value"><?= $livraisonsEnAttente ?></div>
    </div>
    <div class="kpi kpi-fun <?= $postesEnDepassement > 0 ? 'kpi-danger' : 'kpi-good' ?>">
        <span class="kpi-icon"><?= icon($postesEnDepassement > 0 ? 'alert-triangle' : 'check-circle') ?></span>
        <div class="kpi-label">Postes en dépassement</div>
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
            <h3><?= count($phasesEnCours) > 1 ? 'Phases en cours' : 'Phase en cours' ?></h3>
        </div>
        <?php if ($phasesEnCours): ?>
            <?php foreach ($phasesEnCours as $i => $phase): ?>
                <?php
                    $progress = $phaseTachesProgressParPhase[$phase['id']] ?? null;
                    $pctPhase = $progress && $progress['total'] > 0 ? (int)round($progress['termine'] / $progress['total'] * 100) : null;
                    $joursFin = $joursDepuis($phase['date_fin']);
                ?>
                <button type="button" class="phase-current-block<?= $i > 0 ? ' phase-current-block-sep' : '' ?>" data-open-popover="taches-phase-dash-<?= (int)$phase['id'] ?>" title="Voir les tâches de cette phase">
                    <div class="phase-current-top">
                        <div class="phase-current-name"><?= h($phase['nom']) ?></div>
                        <?php if ($pctPhase !== null): ?>
                            <div class="phase-current-pct"><?= $pctPhase ?><small>%</small></div>
                        <?php endif; ?>
                    </div>
                    <div class="phase-chips">
                        <span class="phase-chip"><?= icon('calendar') ?> <?= french_date($phase['date_debut']) ?> → <?= french_date($phase['date_fin']) ?></span>
                        <?php if ($joursFin !== null): ?>
                            <span class="phase-chip <?= $joursFin < 0 ? 'phase-chip-late' : ($joursFin <= 3 ? 'phase-chip-soon' : '') ?>">
                                <?= icon('timer') ?>
                                <?= $joursFin < 0 ? 'Dépassée de ' . abs($joursFin) . ' j' : ($joursFin === 0 ? 'Se termine aujourd\'hui' : 'Plus que ' . $joursFin . ' j') ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($progress): ?>
                        <div class="phase-bar"><span style="width:<?= (int)$pctPhase ?>%"></span></div>
                        <div class="text-muted phase-bar-legend"><?= $progress['termine'] ?>/<?= $progress['total'] ?> tâches terminées</div>
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
        <?php elseif ($phaseSuivante): ?>
            <p class="text-muted">Aucune phase en cours actuellement.</p>
            <div class="text-muted">Prochaine phase :</div>
            <div class="phase-current-name"><?= h($phaseSuivante['nom']) ?></div>
            <?php if ($phaseSuivante['date_debut']): ?>
                <div class="text-muted">À partir du <?= french_date($phaseSuivante['date_debut']) ?></div>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted">Aucune phase définie pour l'instant.</p>
            <a href="/phases" class="btn btn-sm">Créer une phase</a>
        <?php endif; ?>
    </div>
    <div class="card statuts-card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('list-checks') ?></span>
            <h3>Répartition des statuts (tâches)</h3>
        </div>
        <?php
            $totalTaches = array_sum(array_column($statutSegments, 'value'));
            $tachesTerminees = 0;
            foreach ($statutSegments as $seg) {
                if ($seg['label'] === 'Terminé') {
                    $tachesTerminees = (int)$seg['value'];
                }
            }
        ?>
        <?php if ($totalTaches > 0): ?>
            <div class="statut-hero">
                <span class="statut-hero-count"><?= $tachesTerminees ?><small> / <?= $totalTaches ?></small></span>
                <span class="statut-hero-label">tâches terminées</span>
            </div>
            <ul class="statut-bars">
                <?php foreach ($statutSegments as $seg): ?>
                    <?php $partStatut = $seg['value'] / $totalTaches * 100; ?>
                    <li>
                        <span class="statut-bars-label"><span class="color-dot" style="background:<?= h($seg['color']) ?>"></span><?= h($seg['label']) ?></span>
                        <span class="statut-bars-count"><strong><?= (int)$seg['value'] ?></strong> <small><?= round($partStatut) ?> %</small></span>
                        <span class="statut-bars-track"><span style="width:<?= round($partStatut, 1) ?>%;background:<?= h($seg['color']) ?>"></span></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted">Aucune tâche pour l'instant.</p>
        <?php endif; ?>
    </div>
    <div class="card focus-card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('bell') ?></span>
            <h3>Prochaines échéances</h3>
        </div>
        <?php if ($prochainesEcheances): ?>
            <ul class="upcoming-list">
                <?php foreach ($prochainesEcheances as $e): ?>
                    <?php
                        $jours = $joursDepuis($e['date']);
                        $enRetard = $jours < 0;
                        $tone = $enRetard ? 'late' : ($jours <= 2 ? 'soon' : 'ok');
                        $relatif = $enRetard
                            ? 'En retard de ' . abs($jours) . ' j'
                            : ($jours === 0 ? 'Aujourd\'hui' : ($jours === 1 ? 'Demain' : 'Dans ' . $jours . ' j'));
                    ?>
                    <li class="upcoming-item upcoming-item-<?= $tone ?>">
                        <button type="button" class="row-nom-btn" data-open-popover="<?= $e['type'] === 'tache' ? 'edit-echeance-tache-' . $e['id'] : 'edit-echeance-livraison-' . $e['id'] ?>">
                            <span class="upcoming-icon upcoming-icon-<?= $e['type'] === 'tache' ? 'tache' : 'livraison' ?>"><?= icon($e['type'] === 'tache' ? 'list-checks' : 'package') ?></span>
                            <span class="upcoming-label"><?= h($e['label']) ?></span>
                        </button>
                        <span class="upcoming-when">
                            <span class="upcoming-pill"><?= h($relatif) ?></span>
                            <span class="upcoming-date"><?= french_date($e['date']) ?></span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted">Aucune échéance à venir.</p>
        <?php endif; ?>
    </div>
</div>

<?php foreach ($achats['top'] as $a): ?>
    <dialog id="edit-piece-<?= (int)$a['id'] ?>" class="popover">
        <div class="popover-header">
            <h3>Modifier la pièce</h3>
            <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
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
            <h3>Tâches — <?= h($phase['nom']) ?></h3>
            <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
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
                <a href="/taches?vue=planning&phase_id%5B%5D=<?= (int)$phase['id'] ?>" class="btn">Voir dans Tâches</a>
                <button type="button" class="btn" data-close-popover>Fermer</button>
            </div>
        </div>
    </dialog>
<?php endforeach; ?>

<?php foreach ($prochainesEcheances as $e): ?>
    <?php if ($e['type'] === 'tache'): ?>
        <dialog id="edit-echeance-tache-<?= $e['id'] ?>" class="popover">
            <div class="popover-header">
                <h3>Modifier la tâche</h3>
                <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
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
                <h3>Modifier la livraison</h3>
                <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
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
            <h3>Pièces à payer</h3>
        </div>
        <?php if ($achats['total'] > 0): ?>
            <?php $pctPayees = (int)round($achats['payees'] / $achats['total'] * 100); ?>
            <div class="statut-hero">
                <span class="statut-hero-count"><?= $achats['payees'] ?><small> / <?= $achats['total'] ?></small></span>
                <span class="statut-hero-label">pièce<?= $achats['payees'] > 1 ? 's' : '' ?> payée<?= $achats['payees'] > 1 ? 's' : '' ?></span>
            </div>
            <div class="phase-bar homolog-bar"><span style="width:<?= $pctPayees ?>%"></span></div>
            <?php if ($achats['top']): ?>
                <p class="text-muted achats-reste">Reste à payer (prévu) : <strong><?= euros($achats['reste_prevu']) ?></strong> — les plus gros achats :</p>
                <ul class="homolog-cats">
                    <?php foreach ($achats['top'] as $a): ?>
                        <li>
                            <button type="button" class="homolog-cat-link" data-open-popover="edit-piece-<?= (int)$a['id'] ?>" title="Modifier « <?= h($a['nom']) ?> »">
                                <span class="homolog-cat-label"><?= h($a['nom']) ?></span>
                                <span class="homolog-cat-count"><?= euros((float)$a['total_prevu']) ?></span>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-muted">Toutes les pièces sont payées.</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted">Aucune pièce suivie pour l'instant.</p>
        <?php endif; ?>
        <a href="/pieces" class="btn btn-sm photos-more">Ouvrir Pièces &amp; coûts</a>
    </div>
    </div>
    <div class="card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('euro') ?></span>
            <h3>Coûts par poste (prévu / réel)</h3>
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
                            <span class="cout-name"><?= h($c['label']) ?></span>
                            <span class="cout-badge"><?= $depasseC ? '+' . round($ratioC - 100) . ' %' : ($reelC <= 0 ? 'À venir' : round($ratioC) . ' %') ?></span>
                        </div>
                        <div class="cout-track"><span style="width:<?= round(min(100, $ratioC)) ?>%"></span></div>
                        <div class="cout-amounts"><strong><?= euros($reelC) ?></strong> dépensés sur <?= euros($prevuC) ?> prévus</div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($coutsCaches > 0): ?>
                <a href="/couts-par-poste" class="btn btn-sm cout-more">Voir les <?= $coutsCaches ?> autres postes</a>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted">Aucune pièce enregistrée pour l'instant.</p>
        <?php endif; ?>
    </div>
    <div class="charts-stack">
    <?php if ($homologation): ?>
    <div class="card homolog-card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('clipboard-check') ?></span>
            <h3>Avancement de l'homologation</h3>
        </div>
        <div class="statut-hero">
            <span class="statut-hero-count"><?= (int)$homologation['pct'] ?><small> %</small></span>
            <span class="statut-hero-label"><?= (int)$homologation['faits'] ?> point<?= $homologation['faits'] > 1 ? 's' : '' ?> validé<?= $homologation['faits'] > 1 ? 's' : '' ?> sur <?= (int)$homologation['concernes'] ?></span>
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
        <a href="/homologation" class="btn btn-sm photos-more">Ouvrir la check-list</a>
    </div>
    <?php endif; ?>
    <div class="card masses-card">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('weight') ?></span>
            <h3>Répartition des masses</h3>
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
                <h4 class="charge-title">Charge utile (PTAC)</h4>
                <div class="phase-current-pct <?= $tonCharge ? 'phase-current-pct-' . $tonCharge : '' ?>"><?= (int)$pctUtilise ?><small>%</small></div>
            </div>
            <div class="phase-bar <?= $tonCharge ? 'phase-bar-' . $tonCharge : '' ?>"><span style="width:<?= min(100, (int)$pctUtilise) ?>%"></span></div>
            <div class="capacity-legend">
                <span><strong><?= number_format($poidsAjoute, 1, ',', ' ') ?> kg</strong> ajoutés</span>
                <span class="<?= $depasse ? 'text-danger' : 'text-muted' ?>">
                    <?= $depasse
                        ? 'Dépassement de ' . number_format(abs($margeRestante), 1, ',', ' ') . ' kg'
                        : number_format($margeRestante, 1, ',', ' ') . ' kg restants' ?>
                </span>
                <span class="text-muted"><?= $chargeUtileDisponible ?> kg disponibles</span>
            </div>
        <?php endif; ?>
        <p class="field-hint">Le poids du conducteur est déjà compté dans le poids à vide. Pensez à ajouter
            <?= number_format(POIDS_PASSAGER_KG, 0) ?> kg en moyenne par passager transporté en plus.</p>
        <a href="/repartition-masses" class="btn btn-sm" style="margin-top:.5rem">Voir le détail par zone</a>
    </div>
    </div>
    <div class="card" style="grid-column:1 / -1">
        <div class="focus-card-head">
            <span class="focus-icon"><?= icon('gauge') ?></span>
            <h3>Évolution du kilométrage</h3>
        </div>
        <?= Charts::mileageLine($kilometragesGraphique, $projectionKilometrage, $vehicule['date_achat'] ?? null) ?>
        <?php if ($projectionKilometrage): ?>
            <p class="field-hint">
                Projection à un an (<?= number_format($projectionKilometrage['km_par_an'], 0, ',', ' ') ?> km/an
                en moyenne depuis <?= !empty($vehicule['date_achat']) ? "l'achat" : 'le premier relevé' ?>) :
                environ <strong><?= number_format($projectionKilometrage['cible']['km'], 0, ',', ' ') ?> km</strong>
                au <?= french_date($projectionKilometrage['cible']['date']) ?>.
            </p>
        <?php elseif (count($kilometragesGraphique) >= 2): ?>
            <p class="field-hint">Pas assez de relevés après la date d'achat pour calculer une projection fiable.</p>
        <?php endif; ?>
        <a href="/vehicule/<?= !empty($vehicule) ? (int)$vehicule['id'] . '/edit' : 'nouveau' ?>" class="btn btn-sm" style="margin-top:.5rem">Gérer les relevés</a>
    </div>
</div>
