<h1><?= icon('layout-dashboard') ?> Tableau de bord</h1>
<div class="identity-grid">
<?php if (!empty($vehicule)): ?>
<div class="card" style="display:flex;flex-wrap:wrap;gap:.5rem 1.5rem;align-items:center">
    <?php if (!empty($vehicule['photo'])): ?>
        <div class="dashboard-photo">
            <img src="<?= h($vehicule['photo']) ?>" alt="Photo de <?= h($vehicule['nom_van'] ?: 'votre van') ?>">
        </div>
    <?php endif; ?>
    <div>
        <div class="vehicule-name"><?= h($vehicule['nom_van'] ?: 'Mon van') ?></div>
        <div class="text-muted">
            <?= h(trim(($vehicule['marque'] ?? '') . ' ' . ($vehicule['modele'] ?? ''))) ?>
            <?= !empty($vehicule['gabarit']) ? ' · ' . h($vehicule['gabarit']) : '' ?>
            <?= !empty($vehicule['motorisation']) ? ' · ' . h($vehicule['motorisation']) : '' ?>
            <?= !empty($vehicule['plaque_immatriculation']) ? ' · ' . h($vehicule['plaque_immatriculation']) : '' ?>
        </div>
    </div>
    <a href="/vehicule/<?= (int)$vehicule['id'] ?>/edit" class="btn btn-sm" style="margin-left:auto">Modifier</a>
</div>
<?php else: ?>
<div class="card">
    <span class="text-muted">Aucune information véhicule renseignée.</span>
    <a href="/vehicule/nouveau" class="btn btn-sm" style="margin-left:.5rem">Renseigner le véhicule</a>
</div>
<?php endif; ?>
</div>

<div class="kpi-grid">
    <div class="kpi">
        <div class="kpi-label">Budget prévu</div>
        <div class="kpi-value"><?= euros($budgetPrevu) ?></div>
    </div>
    <div class="kpi <?= $depenseReelle > $budgetPrevu ? 'kpi-danger' : '' ?>">
        <div class="kpi-label">Dépense réelle</div>
        <div class="kpi-value"><?= euros($depenseReelle) ?></div>
    </div>
    <div class="kpi <?= $budgetRestant < 0 ? 'kpi-danger' : 'kpi-good' ?>">
        <div class="kpi-label">Budget restant</div>
        <div class="kpi-value"><?= euros($budgetRestant) ?></div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Avancement chantier</div>
        <div class="kpi-value"><?= pct($avancementChantier) ?></div>
    </div>
    <div class="kpi <?= $tachesOuvertes > 0 ? 'kpi-warn' : '' ?>">
        <div class="kpi-label">Tâches ouvertes</div>
        <div class="kpi-value"><?= $tachesOuvertes ?></div>
    </div>
    <div class="kpi <?= $livraisonsEnAttente > 0 ? 'kpi-warn' : '' ?>">
        <div class="kpi-label">Livraisons en attente</div>
        <div class="kpi-value"><?= $livraisonsEnAttente ?></div>
    </div>
    <div class="kpi <?= $postesEnDepassement > 0 ? 'kpi-danger' : 'kpi-good' ?>">
        <div class="kpi-label">Postes en dépassement</div>
        <div class="kpi-value"><?= $postesEnDepassement ?></div>
    </div>
    <div class="kpi <?= $roiBase >= 0 ? 'kpi-good' : 'kpi-danger' ?>">
        <div class="kpi-label">ROI de base estimé</div>
        <div class="kpi-value"><?= pct($roiBase) ?></div>
    </div>
</div>

<div class="dashboard-focus-grid">
    <div class="card">
        <h3 class="mt-0"><?= count($phasesEnCours) > 1 ? 'Phases en cours' : 'Phase en cours' ?></h3>
        <?php if ($phasesEnCours): ?>
            <?php foreach ($phasesEnCours as $i => $phase): ?>
                <a href="/taches?vue=planning&phase_id=<?= (int)$phase['id'] ?>" class="phase-current-block<?= $i > 0 ? ' phase-current-block-sep' : '' ?>" title="Voir toutes les tâches de cette phase">
                    <div class="phase-current-name"><?= h($phase['nom']) ?></div>
                    <div class="text-muted"><?= french_date($phase['date_debut']) ?> → <?= french_date($phase['date_fin']) ?></div>
                    <?php $progress = $phaseTachesProgressParPhase[$phase['id']] ?? null; ?>
                    <?php if ($progress): ?>
                        <div class="capacity-bar" style="margin-top:.6rem">
                            <div class="capacity-fill" style="width:<?= round($progress['termine'] / $progress['total'] * 100) ?>%"></div>
                        </div>
                        <div class="text-muted" style="margin-top:.3rem"><?= $progress['termine'] ?>/<?= $progress['total'] ?> tâches terminées</div>
                    <?php endif; ?>
                </a>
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
    <div class="card">
        <h3 class="mt-0">Prochaines échéances</h3>
        <?php if ($prochainesEcheances): ?>
            <ul class="upcoming-list">
                <?php foreach ($prochainesEcheances as $e): ?>
                    <?php $enRetard = $e['date'] < date('Y-m-d'); ?>
                    <li class="upcoming-item<?= $enRetard ? ' upcoming-item-late' : '' ?>">
                        <button type="button" class="row-nom-btn" data-open-popover="<?= $e['type'] === 'tache' ? 'edit-echeance-tache-' . $e['id'] : 'edit-echeance-livraison-' . $e['id'] ?>">
                            <?= icon($e['type'] === 'tache' ? 'list-checks' : 'package') ?>
                            <span class="upcoming-label"><?= h($e['label']) ?></span>
                        </button>
                        <span class="<?= $enRetard ? 'text-danger' : 'text-muted' ?>">
                            <?= $enRetard ? 'En retard — ' : '' ?><?= french_date($e['date']) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted">Aucune échéance à venir.</p>
        <?php endif; ?>
    </div>
</div>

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
    <div class="card">
        <h3 class="mt-0">Répartition des statuts (tâches)</h3>
        <?= Charts::donut($statutSegments) ?>
        <div class="stack" style="margin-top:.5rem">
            <?php foreach ($statutSegments as $seg): ?>
                <div><span class="color-dot" style="background:<?= h($seg['color']) ?>"></span><?= h($seg['label']) ?> — <?= (int)$seg['value'] ?></div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card">
        <h3 class="mt-0">Coûts par poste (prévu / réel)</h3>
        <?= Charts::barsComparison($coutsParPoste) ?>
    </div>
    <div class="card">
        <h3 class="mt-0">Répartition des masses</h3>
        <?= Charts::vanSchemaWeights($repartitionZones) ?>
        <?php if ($chargeUtileDisponible !== null): ?>
            <?php
                $pctUtilise = $chargeUtileDisponible > 0 ? round($poidsAjoute / $chargeUtileDisponible * 100) : 100;
                $depasse = $margeRestante !== null && $margeRestante < 0;
                // Alerte progressive : orange aux 3/4 de la charge utile, rouge quand il ne reste
                // plus que 10 % (90 % utilisés) ou en cas de dépassement.
                $classeBarre = $depasse || $pctUtilise >= 90 ? 'capacity-fill-danger' : ($pctUtilise >= 75 ? 'capacity-fill-warning' : '');
            ?>
            <h4>Charge utile (PTAC)</h4>
            <div class="capacity-bar">
                <div class="capacity-fill <?= $classeBarre ?>" style="width:<?= min(100, $pctUtilise) ?>%"></div>
            </div>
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
        <p class="field-hint">Le poids du conducteur est déjà compté dans le poids à vide. Pense à ajouter
            <?= number_format(POIDS_PASSAGER_KG, 0) ?> kg en moyenne par passager transporté en plus.</p>
        <a href="/repartition-masses" class="btn btn-sm" style="margin-top:.5rem">Voir le détail par zone</a>
    </div>
    <div class="card" style="grid-column:1 / -1">
        <h3 class="mt-0">Évolution du kilométrage</h3>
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

<h2>Navigation</h2>
<div class="kpi-grid kpi-grid-nav">
    <a class="kpi" style="text-decoration:none;color:inherit" href="<?= !empty($vehicule) ? '/vehicule/' . (int)$vehicule['id'] . '/edit' : '/vehicule/nouveau' ?>"><?= icon('van') ?> <strong>Véhicule</strong><br><span class="text-muted kpi-sub">Identité, poids et charge utile</span></a>
    <a class="kpi" style="text-decoration:none;color:inherit" href="/phases"><?= icon('layers') ?> <strong>Phases</strong><br><span class="text-muted kpi-sub">Avancement par grande phase</span></a>
    <a class="kpi" style="text-decoration:none;color:inherit" href="/taches"><?= icon('list-checks') ?> <strong>Tâches</strong><br><span class="text-muted kpi-sub">Planning et liste quotidienne</span></a>
    <a class="kpi" style="text-decoration:none;color:inherit" href="/pieces"><?= icon('shopping-cart') ?> <strong>Pièces & coûts</strong><br><span class="text-muted kpi-sub">Budget, dépense et achats</span></a>
    <a class="kpi" style="text-decoration:none;color:inherit" href="/livraisons"><?= icon('package') ?> <strong>Livraisons</strong><br><span class="text-muted kpi-sub">Commandes et retards</span></a>
    <a class="kpi" style="text-decoration:none;color:inherit" href="/repartition-masses"><?= icon('weight') ?> <strong>Répartition des masses</strong><br><span class="text-muted kpi-sub">Détail du poids par zone</span></a>
    <a class="kpi" style="text-decoration:none;color:inherit" href="/galerie"><?= icon('image') ?> <strong>Galerie photos</strong><br><span class="text-muted kpi-sub">Suivi visuel du chantier</span></a>
    <a class="kpi" style="text-decoration:none;color:inherit" href="/signets"><?= icon('bookmark') ?> <strong>Signets</strong><br><span class="text-muted kpi-sub">Idées et produits repérés en ligne</span></a>
    <a class="kpi" style="text-decoration:none;color:inherit" href="/couts-par-poste"><?= icon('euro') ?> <strong>Coûts par poste</strong><br><span class="text-muted kpi-sub">Répartition du budget</span></a>
    <a class="kpi" style="text-decoration:none;color:inherit" href="/roi"><?= icon('trending-up') ?> <strong>Prévision ROI</strong><br><span class="text-muted kpi-sub">Scénarios de revente</span></a>
</div>
