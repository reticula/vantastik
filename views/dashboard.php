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

<div class="dash-grid">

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
                        <div class="vehicule-name"><?= h($vehicule['nom_van'] ?: __('Mon van')) ?></div>
                        <div class="id-card-model"><?= h(trim(($vehicule['marque'] ?? '') . ' ' . ($vehicule['modele'] ?? ''))) ?></div>
                    </div>
                    <a href="/vehicule/<?= (int)$vehicule['id'] ?>/edit" class="btn btn-sm id-card-edit" title="<?= __h('Modifier') ?>"><?= icon('pencil') ?><span class="sr-only"><?= __h('Modifier') ?></span></a>
                </div>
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

    <section class="card dash-figures" aria-label="<?= __h('Tableau de bord') ?>">
        <?php
            // Camembert : part du budget prévu déjà dépensée (rouge au-delà de 100 %, la part dépasse alors tout le disque).
            $partDepensee = $budgetPrevu > 0 ? $depenseReelle / $budgetPrevu * 100 : ($depenseReelle > 0 ? 100 : 0);
            $angle = 2 * M_PI * min(100, max(0, $partDepensee)) / 100;
            $pieX = 30 + 28 * sin($angle);
            $pieY = 30 - 28 * cos($angle);
        ?>
        <dl class="figures figures-money">
            <div class="figure">
                <dt><?= __h('Budget prévu') ?></dt>
                <dd><?= euros($budgetPrevu) ?></dd>
            </div>
            <div class="figure <?= $depenseReelle > $budgetPrevu ? 'is-danger' : '' ?>">
                <dt><?= __h('Dépense réelle') ?></dt>
                <dd><?= $depenseReelle > $budgetPrevu ? icon('alert-triangle') : '' ?><?= euros($depenseReelle) ?></dd>
            </div>
            <div class="figure figure-lead figure-with-pie <?= $budgetRestant < 0 ? 'is-danger' : 'is-good' ?>">
                <div>
                    <dt><?= __h('Budget restant') ?></dt>
                    <dd><?= $budgetRestant < 0 ? icon('alert-triangle') : '' ?><?= euros($budgetRestant) ?></dd>
                </div>
                <div class="pie-wrap" title="<?= h(__f('Budget dépensé : %s', pct((int)round($partDepensee)))) ?>">
                    <svg class="pie <?= $partDepensee > 100 ? 'is-danger' : '' ?>" viewBox="0 0 60 60" role="img" aria-label="<?= h(__f('Budget dépensé : %s', pct((int)round($partDepensee)))) ?>">
                        <circle cx="30" cy="30" r="28" class="pie-rest" />
                        <?php if ($partDepensee >= 100): ?>
                            <circle cx="30" cy="30" r="28" class="pie-part" />
                        <?php elseif ($partDepensee > 0): ?>
                            <path class="pie-part" d="M30 30 L30 2 A28 28 0 <?= $partDepensee > 50 ? 1 : 0 ?> 1 <?= round($pieX, 2) ?> <?= round($pieY, 2) ?> Z" />
                        <?php endif; ?>
                    </svg>
                    <span class="pie-pct"><?= pct((int)round($partDepensee)) ?></span>
                </div>
            </div>
        </dl>
        <dl class="figures figures-site">
            <div class="figure figure-ring">
                <svg class="ring" viewBox="0 0 60 60" aria-hidden="true">
                    <circle cx="30" cy="30" r="24" fill="none" stroke="var(--chart-muted)" stroke-width="6" />
                    <circle cx="30" cy="30" r="24" fill="none" stroke="var(--chart-1)" stroke-width="9" stroke-linecap="round" stroke-dasharray="<?= round($anneau * $pctAvancement / 100, 2) ?> <?= round($anneau, 2) ?>" transform="rotate(-90 30 30)" />
                </svg>
                <div>
                    <dt><?= __h('Avancement chantier') ?></dt>
                    <dd><?= pct($avancementChantier) ?></dd>
                </div>
            </div>
            <div class="figure <?= $tachesOuvertes > 0 ? 'is-warn' : '' ?>">
                <dt><?= __h('Tâches ouvertes') ?></dt>
                <dd><?= $tachesOuvertes ?></dd>
            </div>
            <div class="figure <?= $livraisonsEnAttente > 0 ? 'is-warn' : '' ?>">
                <dt><?= __h('Livraisons en attente') ?></dt>
                <dd><?= $livraisonsEnAttente ?></dd>
            </div>
            <div class="figure <?= $postesEnDepassement > 0 ? 'is-danger' : 'is-good' ?>">
                <dt><?= __h('Postes en dépassement') ?></dt>
                <dd><?= $postesEnDepassement > 0 ? icon('alert-triangle') : icon('check-circle') ?><?= $postesEnDepassement ?></dd>
            </div>
        </dl>
    </section>

    <section class="card dash-echeances">
        <div class="card-head">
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
    </section>

    <section class="card dash-avancement">
        <div class="card-head">
            <h3><?= count($phasesEnCours) > 1 ? __h('Phases en cours') : __h('Phase en cours') ?></h3>
        </div>
        <?php if ($phasesEnCours): ?>
            <?php foreach ($phasesEnCours as $i => $phase): ?>
                <?php
                    $progress = $phaseTachesProgressParPhase[$phase['id']] ?? null;
                    $pctPhase = $progress && $progress['total'] > 0 ? $progress['pct'] : null;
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
                        <div class="meter"><span style="width:<?= (int)$pctPhase ?>%"></span></div>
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

        <div class="card-sep"></div>
        <div class="card-head card-head-sub">
            <h3><?= __h('Répartition des statuts (tâches)') ?></h3>
        </div>
        <?php if ($totalTaches > 0): ?>
            <?php
                $rond = 2 * M_PI * 38;
                $cumul = 0.0;
                $arcs = '';
                foreach ($statutSegments as $seg) {
                    $longueur = $seg['value'] / $totalTaches * $rond;
                    $jour = count($statutSegments) > 1 ? 2.2 : 0;
                    $arcs .= sprintf(
                        '<circle cx="50" cy="50" r="38" fill="none" stroke="%s" stroke-width="10" stroke-dasharray="%.2f %.2f" stroke-dashoffset="%.2f" />',
                        h($seg['color']),
                        max(0.4, $longueur - $jour),
                        $rond,
                        -$cumul
                    );
                    $cumul += $longueur;
                }
            ?>
            <div class="statut-donut-wrap">
                <div class="statut-donut" role="img" aria-label="<?= h(__f('%d/%d tâches terminées', $tachesTerminees, $totalTaches)) ?>">
                    <svg viewBox="0 0 100 100" aria-hidden="true"><g transform="rotate(-90 50 50)"><?= $arcs ?></g></svg>
                    <div class="statut-donut-center">
                        <span class="statut-hero-count"><?= $tachesTerminees ?><small> / <?= $totalTaches ?></small></span>
                    </div>
                </div>
                <ul class="statut-bars">
                    <?php foreach ($statutSegments as $seg): ?>
                        <?php $partStatut = $seg['value'] / $totalTaches * 100; ?>
                        <li>
                            <span class="statut-bars-label"><span class="color-dot" style="background:<?= h($seg['color']) ?>"></span><?= h(__($seg['label'])) ?></span>
                            <span class="statut-bars-count"><strong><?= (int)$seg['value'] ?></strong> <small><?= pct(round($partStatut)) ?></small></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune tâche pour l\'instant.') ?></p>
        <?php endif; ?>
    </section>

    <section class="card dash-achats">
        <div class="card-head">
            <h3><?= __h('Pièces à payer') ?></h3>
        </div>
        <?php if ($achats['total'] > 0): ?>
            <?php $pctPayees = (int)round($achats['payees'] / $achats['total'] * 100); ?>
            <div class="big-figure"><?= $achats['payees'] ?><small> / <?= $achats['total'] ?></small> <span><?= __h(_n('pièce payée', 'pièces payées', (int)$achats['payees'])) ?></span></div>
            <div class="meter"><span style="width:<?= $pctPayees ?>%"></span></div>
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
        <a href="/pieces" class="card-link"><?= __h('Ouvrir Pièces & coûts') ?> <?= icon('chevron-right') ?></a>
    </section>

    <section class="card dash-couts">
        <div class="card-head">
            <h3><?= __h('Coûts par poste (prévu / réel)') ?></h3>
        </div>
        <?php if ($coutsParPoste): ?>
            <?php
                $coutsAffiches = array_slice($coutsParPoste, 0, 8);
                $coutsCaches = count($coutsParPoste) - count($coutsAffiches);
            ?>
            <ul class="cost-list">
                <?php foreach ($coutsAffiches as $c): ?>
                    <?php
                        $prevuC = (float)$c['prevu'];
                        $reelC = (float)$c['reel'];
                        $depasseC = $reelC > $prevuC;
                        $ratioC = $prevuC > 0 ? $reelC / $prevuC * 100 : ($reelC > 0 ? 100 : 0);
                        $tonC = $depasseC ? 'over' : ($reelC <= 0 ? 'idle' : 'ok');
                    ?>
                    <li class="cost-row cost-row-<?= $tonC ?>">
                        <div class="cost-row-top">
                            <span class="cost-name"><?= h(__($c['label'])) ?></span>
                            <span class="cost-pct"><?= $depasseC ? '+' . pct(round($ratioC - 100)) : ($reelC <= 0 ? __h('À venir') : pct(round($ratioC))) ?></span>
                        </div>
                        <div class="meter"><span style="width:<?= round(min(100, $ratioC), 1) ?>%"></span></div>
                        <div class="cost-amounts"><?= __f('<strong>%s</strong> dépensés sur %s prévus', euros($reelC), euros($prevuC)) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($coutsCaches > 0): ?>
                <a href="/pieces?vue=couts" class="card-link"><?= h(_nf('Voir les %d autres postes', 'Voir les %d autres postes', $coutsCaches)) ?> <?= icon('chevron-right') ?></a>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune pièce enregistrée pour l\'instant.') ?></p>
        <?php endif; ?>
    </section>

    <section class="card dash-masses">
        <div class="card-head">
            <h3><?= __h('Répartition des masses') ?></h3>
        </div>
        <div class="masses-body <?= !$homologation ? 'has-schema' : '' ?>">
        <div class="masses-capacity">
        <?php if ($chargeUtileDisponible !== null): ?>
            <?php
                $pctUtilise = $chargeUtileDisponible > 0 ? round($poidsAjoute / $chargeUtileDisponible * 100) : 100;
                $depasse = $margeRestante !== null && $margeRestante < 0;
                // Alerte progressive : orange aux 3/4 de la charge utile, rouge quand il ne reste
                // plus que 10 % (90 % utilisés) ou en cas de dépassement.
                $tonCharge = $depasse || $pctUtilise >= 90 ? 'danger' : ($pctUtilise >= 75 ? 'warning' : '');
                $arc = M_PI * 54;
            ?>
            <h4 class="charge-title"><?= __h('Charge utile (PTAC)') ?></h4>
            <div class="gauge <?= $tonCharge ? 'gauge-' . $tonCharge : '' ?>" role="img" aria-label="<?= h(pct((int)$pctUtilise)) ?>">
                <svg viewBox="0 0 140 80" aria-hidden="true">
                    <path d="M16 70 A54 54 0 0 1 124 70" fill="none" stroke="var(--chart-muted)" stroke-width="12" stroke-linecap="round" />
                    <path d="M16 70 A54 54 0 0 1 124 70" fill="none" stroke="var(--gauge-color, var(--chart-1))" stroke-width="12" stroke-linecap="round" stroke-dasharray="<?= round($arc * min(100, max(0, $pctUtilise)) / 100, 2) ?> <?= round($arc, 2) ?>" />
                </svg>
                <div class="gauge-value"><?= (int)$pctUtilise ?><small>%</small></div>
            </div>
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
        </div>
        <?php if (!$homologation): ?>
            <div class="masses-schema"><?= Charts::vanSchemaWeights($repartitionZones, [], [], true) ?></div>
        <?php endif; ?>
        </div>
        <p class="field-hint"><?= h(__f('Le poids du conducteur est déjà compté dans le poids à vide. Pensez à ajouter %s en moyenne par passager transporté en plus.', unit_fmt('mass', POIDS_PASSAGER_KG, 0))) ?></p>
        <a href="/repartition-masses?onglet=repartition" class="card-link"><?= __h('Voir le détail par zone') ?> <?= icon('chevron-right') ?></a>
    </section>

<?php if ($homologation): ?>
    <section class="card dash-homolog">
        <div class="card-head">
            <h3><?= __h('Avancement de l\'homologation') ?></h3>
        </div>
        <div class="big-figure"><?= (int)$homologation['pct'] ?><small><?= h($pctSuffix) ?></small> <span><?= h(_nf('%d point validé sur %d', '%d points validés sur %d', (int)$homologation['faits'], (int)$homologation['concernes'])) ?></span></div>
        <div class="meter"><span style="width:<?= (int)$homologation['pct'] ?>%"></span></div>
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
        <a href="/homologation" class="card-link"><?= __h('Ouvrir la check-list') ?> <?= icon('chevron-right') ?></a>
    </section>
<?php endif; ?>

<?php if (!empty($vehicule)): ?>
    <section class="card dash-photos">
        <div class="card-head">
            <h3><?= __h('Dernières photos') ?></h3>
            <a href="/galerie" class="card-link card-link-head"><?= $dernieresPhotos ? h(__f('Voir la galerie (%d)', (int)$totalPhotos)) : __h('Ajouter des photos') ?> <?= icon('chevron-right') ?></a>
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
    </section>
<?php endif; ?>

    <section class="card dash-km">
        <div class="card-head">
            <h3><?= __h('Évolution du kilométrage') ?></h3>
            <a href="/vehicule/<?= !empty($vehicule) ? (int)$vehicule['id'] . '/edit' : 'nouveau' ?>" class="card-link card-link-head"><?= __h('Gérer les relevés') ?> <?= icon('chevron-right') ?></a>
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
    </section>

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

