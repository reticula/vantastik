<?php
    $aujourdhui = new DateTime(date('Y-m-d'));
    $joursDepuis = function (?string $date) use ($aujourdhui): ?int {
        if (!$date) {
            return null;
        }
        $diff = $aujourdhui->diff(new DateTime($date));
        return $diff->invert ? -$diff->days : $diff->days;
    };
    $pctSuffix = I18n::lang() === 'en' ? '%' : ' %';
    $pctDepense = $budgetPrevu > 0 ? min(100, max(0, $depenseReelle / $budgetPrevu * 100)) : ($depenseReelle > 0 ? 100 : 0);
    $pctAvancement = max(0, min(100, (float)$avancementChantier));
    $anneau = 2 * M_PI * 24;
    $totalTaches = array_sum(array_column($statutSegments, 'value'));
    $tachesTerminees = 0;
    foreach ($statutSegments as $seg) {
        if (Vocab::is($seg['label'], 'done')) {
            $tachesTerminees = (int)$seg['value'];
        }
    }
    $dernierReleve = !empty($kilometragesGraphique) ? end($kilometragesGraphique) : null;
    $anneeCirculation = !empty($vehicule['date_premiere_immatriculation']) ? substr($vehicule['date_premiere_immatriculation'], 0, 4) : null;
    $motorisationLabel = trim(($vehicule['motorisation'] ?? '') . (!empty($vehicule['carburant']) ? ' · ' . __($vehicule['carburant']) : ''), ' ·');
    // Bande « lisible par machine » décorative de la carte d'identité (données du van, jamais traduite).
    $mrz = function (string $texte): string {
        $texte = strtr(mb_strtoupper($texte), ['À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Î' => 'I', 'Ï' => 'I', 'Ô' => 'O', 'Ö' => 'O', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ç' => 'C']);
        return trim((string)preg_replace('/[^A-Z0-9]+/', '<', $texte), '<');
    };
?>
<h1 class="dashboard-title"><?= icon('layout-dashboard') ?> <?= __h('Tableau de bord') ?></h1>

<div class="dash-grid syn-top">

<?php if (!empty($vehicule)): ?>
    <?php
        $mrzNom = $mrz(($vehicule['nom_van'] ?: __('Mon van')));
        $mrzLigne1 = mb_substr(str_pad('VAN<' . $mrzNom . '<<' . $mrz(($vehicule['marque'] ?? '') . ' ' . ($vehicule['modele'] ?? '')), 26, '<'), 0, 26);
        $mrzLigne2 = mb_substr(str_pad($mrz((string)($vehicule['plaque_immatriculation'] ?? '')) . '<' . ($anneeCirculation ?? '') . '<' . ($dernierReleve ? (int)$dernierReleve['kilometrage'] : ''), 26, '<'), 0, 26);
    ?>
    <article class="card id-card dash-id">
        <div class="id-card-body">
            <div class="id-card-photo">
                <?php if (!empty($vehicule['photo'])): ?>
                    <img src="<?= h($vehicule['photo']) ?>" alt="<?= h(__f('Photo de %s', $vehicule['nom_van'] ?: __('votre van'))) ?>">
                <?php else: ?>
                    <?= icon('van') ?>
                <?php endif; ?>
                <?php if (!empty($vehicule['plaque_immatriculation'])): ?>
                    <div class="id-card-plaque"><?= plaque_html($vehicule['plaque_immatriculation'], 'plaque-sm') ?></div>
                <?php endif; ?>
            </div>
            <div class="id-card-main">
                <div class="id-card-head">
                    <div>
                        <?php $logoMarque = marque_logos()[trim((string)($vehicule['marque'] ?? ''))] ?? null; ?>
                        <?php if ($logoMarque): ?><span class="id-card-marque" style="--logo:url('<?= h($logoMarque) ?>')" role="img" aria-label="<?= h($vehicule['marque']) ?>"></span><?php endif; ?>
                        <div class="vehicule-name"><?= h($vehicule['nom_van'] ?: __('Mon van')) ?></div>
                        <div class="id-card-model"><?= h(trim(($vehicule['marque'] ?? '') . ' ' . ($vehicule['modele'] ?? ''))) ?></div>
                    </div>
                    <span class="id-card-actions">
                        <a href="/vehicule/<?= (int)$vehicule['id'] ?>/edit" class="btn btn-sm id-card-edit" title="<?= __h('Modifier') ?>"><?= icon('pencil') ?><span class="sr-only"><?= __h('Modifier') ?></span></a>
                        <a href="/vehicule/<?= (int)$vehicule['id'] ?>/edit#fiche" class="btn btn-sm id-card-edit" title="<?= __h('Voir la fiche constructeur') ?>"><?= icon('pencil-ruler') ?><span class="sr-only"><?= __h('Voir la fiche constructeur') ?></span></a>
                    </span>
                </div>
                <div class="id-card-ligne">
                <dl class="id-card-fields">
                    <?php if (!empty($vehicule['gabarit'])): ?>
                        <div><dt><?= __h('Gabarit') ?></dt><dd><?= h($vehicule['gabarit']) ?></dd></div>
                    <?php endif; ?>
                    <?php if ($motorisationLabel !== ''): ?>
                        <div><dt><?= __h('Motorisation') ?></dt><dd><?= h($motorisationLabel) ?></dd></div>
                    <?php endif; ?>
                    <?php if ($anneeCirculation): ?>
                        <div><dt><?= __h('Année') ?></dt><dd><?= h($anneeCirculation) ?></dd></div>
                    <?php endif; ?>
                    <?php if ($dernierReleve): ?>
                        <div><dt><?= __h('Kilométrage') ?></dt><dd><?= unit_fmt('distance', (int)$dernierReleve['kilometrage'], 0) ?></dd></div>
                    <?php endif; ?>
                </dl>
                <?php if (!empty($vehicule['plaque_immatriculation'])): ?>
                    <div class="id-card-plaque-bloc"><?= plaque_html($vehicule['plaque_immatriculation'], 'plaque-sm') ?></div>
                <?php endif; ?>
                </div>
                <div class="id-card-mrz" aria-hidden="true"><span><?= h($mrzLigne1) ?></span><span><?= h($mrzLigne2) ?></span></div>
            </div>
        </div>
    </article>
<?php else: ?>
    <div class="card dash-id">
        <span class="text-muted"><?= __h('Aucune information véhicule renseignée.') ?></span>
        <a href="/vehicule/nouveau" class="btn btn-sm" style="margin-left:.5rem"><?= __h('Renseigner le véhicule') ?></a>
    </div>
<?php endif; ?>

<?php
    // Tuiles du premier coup d'œil : avancement du chantier, budget, prochaines échéances, phases en cours, charge utile, homologation.
    $pctDepenseArr = (int)round($pctDepense);
    $budgetTon = $budgetRestant < 0 ? 'is-danger' : 'is-good';
    $pctUtiliseDash = ($chargeUtileDisponible !== null && $chargeUtileDisponible > 0) ? (int)round($poidsAjoute / $chargeUtileDisponible * 100) : 0;
    $depasseCharge = $margeRestante !== null && $margeRestante < 0;
    $tonChargeDash = $depasseCharge || $pctUtiliseDash >= 90 ? 'is-danger' : ($pctUtiliseDash >= 75 ? 'is-warn' : '');
    $echeancesAffichees = array_slice($prochainesEcheances, 0, 8);
?>

    <?php View::partial('_syn_jauge', [
        'titre' => __('Avancement du chantier'), 'pct' => (int)round($pctAvancement), 'label' => __f('Avancement chantier : %s', pct((int)round($pctAvancement))), 'classe' => 'syn-3',
        'chiffre' => $tachesTerminees . ' / ' . $totalTaches, 'sous' => __('tâches terminées'),
        'reperes' => [
            ['icone' => 'list-checks', 'valeur' => (string)$tachesOuvertes, 'texte' => _nf('tâche ouverte', 'tâches ouvertes', (int)$tachesOuvertes)],
            ['icone' => 'package', 'valeur' => (string)$livraisonsEnAttente, 'texte' => _nf('livraison en attente', 'livraisons en attente', (int)$livraisonsEnAttente)],
        ],
    ]); ?>

    <section class="card dash-budget syn-teinte syn-4">
        <div class="card-head"><h3><?= __h('Budget') ?></h3><a href="/pieces?vue=synthese" class="card-link card-link-head"><?= __h('Détail') ?> <?= icon('chevron-right') ?></a></div>
        <div class="syn-chiffre <?= $budgetTon ?>"><?= euros($budgetRestant) ?></div>
        <p class="syn-sous"><?= h($budgetRestant < 0 ? __f('de dépassement sur %s prévus', euros($budgetPrevu)) : __f('restants sur %s prévus', euros($budgetPrevu))) ?></p>
        <div class="dash-budget-barre" role="img" aria-label="<?= h(__f('Budget dépensé : %s', pct($pctDepenseArr))) ?>">
            <div class="progress-track"><div class="progress-fill<?= $depenseReelle > $budgetPrevu ? ' is-over' : '' ?>" style="width:<?= (int)min(100, $pctDepenseArr) ?>%"></div></div>
            <span class="dash-budget-pct"><?= $pctDepenseArr ?><small><?= h($pctSuffix) ?></small></span>
        </div>
        <?php if ($postesEnDepassement > 0): ?>
            <a href="/pieces?vue=couts" class="dash-alerte"><?= icon('alert-triangle') ?> <strong><?= (int)$postesEnDepassement ?></strong> <?= h(_nf('poste en dépassement', 'postes en dépassement', (int)$postesEnDepassement)) ?> <?= icon('chevron-right') ?></a>
        <?php else: ?>
            <p class="dash-alerte is-ok"><?= icon('check-circle') ?> <?= __h('Aucun poste en dépassement.') ?></p>
        <?php endif; ?>
    </section>

<?php if ($homologation): ?>
    <section class="card dash-homo syn-ink">
        <div class="card-head"><h3><?= __h('Homologation') ?></h3><a href="/homologation" class="card-link card-link-head"><?= __h('Ouvrir') ?> <?= icon('chevron-right') ?></a></div>
        <div class="dash-homo-tete">
            <div class="syn-chiffre"><?= (int)$homologation['pct'] ?><small><?= h($pctSuffix) ?></small></div>
            <p class="syn-sous"><?= h(_nf('%d point validé sur %d', '%d points validés sur %d', (int)$homologation['faits'], (int)$homologation['concernes'])) ?></p>
        </div>
        <div class="progress-track" role="img" aria-label="<?= h(pct((int)$homologation['pct'])) ?>"><div class="progress-fill" style="width:<?= (int)$homologation['pct'] ?>%"></div></div>
        <ul class="dash-homo-cats">
            <?php foreach (array_slice($homologation['categories'], 0, 4) as $cat): ?>
                <?php $complet = $cat['concernes'] > 0 && $cat['faits'] >= $cat['concernes']; ?>
                <li class="<?= $complet ? 'is-complet' : '' ?>">
                    <a href="/homologation#vasp-cat-<?= h($cat['cle']) ?>">
                        <span class="dash-homo-cat-nom"><?= $complet ? icon('check-circle') : '' ?><?= h($cat['libelle']) ?></span>
                        <span class="dash-homo-cat-nb"><?= (int)$cat['faits'] ?> / <?= (int)$cat['concernes'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php else: ?>
    <section class="card dash-phases syn-4">
        <div class="card-head"><h3><?= count($phasesEnCours) > 1 ? __h('Phases en cours') : __h('Phase en cours') ?></h3><a href="/phases" class="card-link card-link-head"><?= __h('Phases') ?> <?= icon('chevron-right') ?></a></div>
        <?php if ($phasesEnCours): ?>
            <div class="dash-phases-liste">
            <?php foreach (array_slice($phasesEnCours, 0, 2) as $phase): ?>
                <?php
                    $progress = $phaseTachesProgressParPhase[$phase['id']] ?? null;
                    $pctPhase = $progress && $progress['total'] > 0 ? (int)$progress['pct'] : 0;
                    $joursFin = $joursDepuis($phase['date_fin']);
                    $rondPhase = 2 * M_PI * 18;
                ?>
                <button type="button" class="dash-phase" data-open-popover="taches-phase-dash-<?= (int)$phase['id'] ?>" title="<?= __h('Voir les tâches de cette phase') ?>">
                    <span class="dash-phase-anneau" role="img" aria-label="<?= h(pct($pctPhase)) ?>">
                        <svg viewBox="0 0 44 44" aria-hidden="true"><circle class="dash-phase-piste" cx="22" cy="22" r="18"/><circle class="dash-phase-arc" cx="22" cy="22" r="18" transform="rotate(-90 22 22)" stroke-dasharray="<?= round($rondPhase * $pctPhase / 100, 2) ?> <?= round($rondPhase, 2) ?>"/></svg>
                        <b><?= $pctPhase ?><small><?= h($pctSuffix) ?></small></b>
                    </span>
                    <span class="dash-phase-corps">
                        <span class="dash-phase-nom"><?= h($phase['nom']) ?></span>
                        <span class="dash-phase-chips">
                            <?php if ($progress): ?><span class="phase-chip"><?= icon('list-checks') ?> <?= h(__f('%d/%d tâches terminées', $progress['termine'], $progress['total'])) ?></span><?php endif; ?>
                            <?php if ($joursFin !== null): ?>
                                <span class="phase-chip <?= $joursFin < 0 ? 'phase-chip-late' : ($joursFin <= 3 ? 'phase-chip-soon' : '') ?>"><?= icon('timer') ?>
                                    <?= h($joursFin < 0 ? _nf('Dépassée de %d j', 'Dépassée de %d j', abs($joursFin)) : ($joursFin === 0 ? __('Se termine aujourd\'hui') : _nf('Plus que %d j', 'Plus que %d j', $joursFin))) ?></span>
                            <?php endif; ?>
                        </span>
                    </span>
                </button>
            <?php endforeach; ?>
            </div>
        <?php elseif ($phaseSuivante): ?>
            <p class="text-muted"><?= __h('Aucune phase en cours actuellement.') ?></p>
            <div class="text-muted"><?= __h('Prochaine phase :') ?></div>
            <div class="dash-phase-nom"><?= h($phaseSuivante['nom']) ?></div>
            <?php if ($phaseSuivante['date_debut']): ?>
                <div class="text-muted"><?= h(__f('À partir du %s', format_date($phaseSuivante['date_debut']))) ?></div>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune phase définie pour l\'instant.') ?></p>
            <a href="/phases" class="btn btn-sm"><?= __h('Créer une phase') ?></a>
        <?php endif; ?>
    </section>
<?php endif; ?>

    <section class="card dash-echeances taches-atraiter syn-teinte syn-5">
        <div class="card-head"><h3><?= __h('Prochaines échéances') ?></h3></div>
        <?php if ($echeancesAffichees): ?>
            <ul class="upcoming-list">
                <?php foreach ($echeancesAffichees as $e): ?>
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
            <?php if (count($prochainesEcheances) > count($echeancesAffichees)): ?>
                <a href="/taches?vue=liste" class="card-link"><?= h(_nf('+ %d autre échéance', '+ %d autres échéances', count($prochainesEcheances) - count($echeancesAffichees))) ?> <?= icon('chevron-right') ?></a>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune échéance à venir.') ?></p>
        <?php endif; ?>
    </section>


        <section class="card dash-charge is-seule <?= $tonChargeDash ?>">
            <div class="card-head"><h3><?= __h('Charge utile') ?></h3><a href="/repartition-masses?onglet=synthese" class="card-link card-link-head"><?= __h('Détail') ?> <?= icon('chevron-right') ?></a></div>
            <div class="dash-charge-barre">
                <div class="dash-charge-pct <?= $tonChargeDash ?>"><?= $pctUtiliseDash ?><small><?= h($pctSuffix) ?></small></div>
                <p class="syn-sous"><?= __h('de la charge utile utilisée') ?></p>
                <div class="progress-track" role="img" aria-label="<?= h(__f('Charge utile utilisée : %s', pct($pctUtiliseDash))) ?>"><div class="progress-fill" style="width:<?= min(100, $pctUtiliseDash) ?>%"></div></div>
            </div>
            <dl class="dash-charge-chiffres">
                <div><dt><?= __h('Ajoutés') ?></dt><dd><?= unit_fmt('mass', $poidsAjoute, 1) ?></dd></div>
                <div><dt><?= __h('Disponibles') ?></dt><dd><?= Units::imperial() ? unit_fmt('mass', $chargeUtileDisponible, 0) : h($chargeUtileDisponible . ' kg') ?></dd></div>
                <div class="<?= $depasseCharge ? 'is-danger' : 'is-good' ?>"><dt><?= $depasseCharge ? __h('Dépassement') : __h('Restants') ?></dt><dd><?= unit_fmt('mass', abs($margeRestante), 1) ?></dd></div>
            </dl>
            <div class="dash-charge-equilibre">
                <?php View::partial('masses/_equilibre_mini', ['equilibre' => masses_equilibre($repartitionZones), 'ligne' => false]); ?>
            </div>
        </section>

    <div class="dash-kpis">
        <?php
            $kpis = [
                ['/taches?vue=synthese', (int)$tachesEnRetard, _nf('tâche en retard', 'tâches en retard', (int)$tachesEnRetard), $tachesEnRetard > 0 ? 'is-danger' : 'is-good'],
                ['/livraisons?vue=synthese', (int)$livraisonsEnRetard, _nf('livraison en retard', 'livraisons en retard', (int)$livraisonsEnRetard), $livraisonsEnRetard > 0 ? 'is-danger' : 'is-good'],
            ];
            $kpis[] = ['/pieces?vue=synthese', (int)$piecesACommander, _nf('pièce à commander', 'pièces à commander', (int)$piecesACommander), 'is-violet'];
        ?>
        <?php foreach ($kpis as [$lien, $valeur, $libelle, $ton]): ?>
            <a href="<?= h($lien) ?>" class="card dash-kpi <?= $ton ?>"><span class="dash-kpi-val"><?= h((string)$valeur) ?></span><span class="dash-kpi-lib"><?= h($libelle) ?></span></a>
        <?php endforeach; ?>
    </div>

</div>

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

