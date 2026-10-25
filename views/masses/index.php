<?php
/** @var array $vehicule */
/** @var string $onglet */
/** @var string $tri */
/** @var string $direction */
/** @var string $recherche */
/** @var array<int,int> $filtreCategories */
/** @var array<int,string> $filtreZones */
/** @var bool $simulerPassagers */
/** @var array<string, array{zone: array, pieces: array, total: float}> $zonesDetail */
/** @var array $piecesPoidsConnu */
/** @var array $piecesACompleter */
/** @var array $piecesExclues */
/** @var array<string,float> $repartitionZones */
/** @var float $poidsAjoute */
/** @var int|null $chargeUtileDisponible */
/** @var float|null $margeRestante */

$zoneLabels = zones_masse_labels();
// Nombre sans zéros inutiles (2 décimales max), séparateur selon la langue ; poids affichés dans le système d'unités choisi.
$fmtNum = fn(float $n) => rtrim(rtrim(format_number($n, 2), '0'), I18n::lang() === 'en' ? '.' : ',');
$poidsAffiche = fn(?float $v) => $v !== null && $v > 0 ? $fmtNum(unit_val('mass', $v)) . ' ' . unit_label('mass') : null;
$poidsZero = '0 ' . unit_label('mass');
?>
<div class="toolbar">
    <h1><?= icon('weight') ?> <?= __h('Répartition des masses') ?></h1>
</div>

<div class="tabs">
    <a href="?onglet=repartition" class="<?= $onglet === 'repartition' ? 'active' : '' ?>"><?= icon('layout-grid') ?> <?= __h('Répartition par zone') ?></a>
    <a href="?onglet=a-completer" class="<?= $onglet === 'a-completer' ? 'active' : '' ?>"><?= icon('alert-triangle') ?> <?= __h('À compléter') ?><?= $piecesACompleter ? ' (' . count($piecesACompleter) . ')' : '' ?></a>
    <a href="?onglet=exclues" class="<?= $onglet === 'exclues' ? 'active' : '' ?>"><?= icon('ban') ?> <?= __h('Exclues') ?><?= $piecesExclues ? ' (' . count($piecesExclues) . ')' : '' ?></a>
</div>

<?php if ($onglet === 'repartition'): ?>

<?php
    // Deux commandes équivalentes pour le même filtre de zone (voir zone_filter_href() dans
    // helpers.php) : le schéma (clic cumulatif) et le multi-select "Zones" du formulaire ci-dessous,
    // toutes deux soumises comme "zones[]" pour rester en phase, filtrer et s'afficher pareil.
    // $piecesAffichees réunit les pièces réellement affichées dans cette passe (pour les popovers
    // d'édition en bas de page) : celles des zones filtrées (dédupliquées — une pièce répartie sur
    // plusieurs zones filtrées ne doit pas ouvrir deux popovers de même id) si un filtre est actif,
    // toute la liste plate sinon.
    $sortParams = ['tri' => $tri, 'direction' => $direction];
    $autresFiltres = array_filter(['recherche' => $recherche !== '' ? $recherche : null]);
    if ($filtreCategories) {
        $autresFiltres['categorie_id'] = $filtreCategories;
    }
    $zoneLinkParams = $sortParams + $autresFiltres;
    $zoneLinks = [];
    foreach (ZONES_MASSE as $zone) {
        $zoneLinks[$zone['id']] = zone_filter_href($zone['id'], $filtreZones, $zoneLinkParams);
    }
    $piecesAffichees = $filtreZones
        ? array_values(array_column(array_merge(...array_map(fn($zid) => $zonesDetail[$zid]['pieces'] ?? [], $filtreZones)), null, 'id'))
        : $piecesPoidsConnu;
    $sortBase = array_filter(['onglet' => $onglet] + $autresFiltres);
    if ($filtreZones) {
        $sortBase['zones'] = $filtreZones;
    }
    $poidsTotalFiltre = $filtreZones
        ? array_sum(array_map(fn($zid) => $zonesDetail[$zid]['total'], $filtreZones))
        : 0.0;
    $resetHref = '?' . http_build_query(array_filter(['onglet' => 'repartition'] + $sortParams));
?>

<div class="masses-layout">
    <div class="card masses-schema-col">
        <h3 class="mt-0"><?= __h('Schéma du van') ?></h3>
        <p class="field-hint"><?= __h('Cliquez sur une ou plusieurs zones pour filtrer la liste ; cliquez à nouveau sur une zone pour la retirer.') ?></p>
        <?= Charts::vanSchemaWeights($repartitionZones, $filtreZones, $zoneLinks) ?>
        <?php if ($chargeUtileDisponible !== null): ?>
            <?php
                $pctUtilise = $chargeUtileDisponible > 0 ? round($poidsAjoute / $chargeUtileDisponible * 100) : 100;
                $depasse = $margeRestante !== null && $margeRestante < 0;
                $classeBarre = $depasse || $pctUtilise >= 90 ? 'capacity-fill-danger' : ($pctUtilise >= 75 ? 'capacity-fill-warning' : '');
            ?>
            <h4><?= __h('Charge utile (PTAC)') ?></h4>
            <div class="capacity-bar">
                <div class="capacity-fill <?= $classeBarre ?>" style="width:<?= min(100, $pctUtilise) ?>%"></div>
            </div>
            <div class="capacity-legend">
                <span><?= __f('<strong>%s</strong> ajoutés', unit_fmt('mass', $poidsAjoute, 1)) ?></span>
                <span class="<?= $depasse ? 'text-danger' : 'text-muted' ?>">
                    <?= $depasse
                        ? __f('Dépassement de %s', unit_fmt('mass', abs($margeRestante), 1))
                        : __f('%s restants', unit_fmt('mass', $margeRestante, 1)) ?>
                </span>
                <span class="text-muted"><?= __f('%s disponibles', Units::imperial() || I18n::lang() !== 'fr' ? unit_fmt('mass', $chargeUtileDisponible, 0) : $chargeUtileDisponible . ' kg') ?></span>
            </div>
        <?php else: ?>
            <p class="field-hint"><?= __h('Renseignez le PTAC et le poids à vide sur la fiche véhicule pour afficher la charge utile disponible.') ?></p>
        <?php endif; ?>
        <p class="field-hint"><?= __h('Le poids du conducteur est déjà compté dans le poids à vide.') ?></p>
        <form method="get" class="masses-passagers-toggle">
            <input type="hidden" name="onglet" value="repartition">
            <input type="hidden" name="tri" value="<?= h($tri) ?>">
            <input type="hidden" name="direction" value="<?= h($direction) ?>">
            <?php if ($recherche !== ''): ?><input type="hidden" name="recherche" value="<?= h($recherche) ?>"><?php endif; ?>
            <?php foreach ($filtreCategories as $cid): ?><input type="hidden" name="categorie_id[]" value="<?= (int)$cid ?>"><?php endforeach; ?>
            <?php foreach ($filtreZones as $zid): ?><input type="hidden" name="zones[]" value="<?= h($zid) ?>"><?php endforeach; ?>
            <label class="toggle-switch">
                <input type="checkbox" name="passagers" value="1" <?= $simulerPassagers ? 'checked' : '' ?> onchange="this.form.submit()">
                <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
            </label>
            <span class="field-hint"><?= __f("Simuler 2 passagers à l'avant (+%s)", unit_fmt('mass', POIDS_PASSAGER_KG * 2, 0)) ?></span>
        </form>
    </div>

    <div class="masses-list-col">
        <form method="get" action="?onglet=repartition" class="filters">
            <input type="hidden" name="onglet" value="repartition">
            <input type="hidden" name="tri" value="<?= h($tri) ?>">
            <input type="hidden" name="direction" value="<?= h($direction) ?>">
            <div class="search-field">
                <input type="search" name="recherche" placeholder="<?= __h('Rechercher une pièce pesée, fournisseur, note…') ?>" value="<?= h($recherche) ?>">
                <button type="submit" class="search-field-btn" title="<?= __h('Rechercher') ?>"><?= icon('search') ?></button>
            </div>
            <?= multi_select_filter('categorie_id', __('Toutes les catégories'), array_map('__', array_column($categories, 'nom', 'id')), $filtreCategories) ?>
            <?= multi_select_filter('zones', __('Toutes les zones'), array_map('__', $zoneLabels), $filtreZones) ?>
            <?php if ($filtreZones || $filtreCategories || $recherche !== ''): ?>
                <a href="<?= h($resetHref) ?>" class="btn btn-sm" data-reset-filters><?= __h('Réinitialiser') ?></a>
            <?php endif; ?>
            <?php if (count($filtreZones) > 1): ?>
                <span class="masses-filtre-total"><?= __f('Total : %s', $poidsAffiche($poidsTotalFiltre) ?? $poidsZero) ?></span>
            <?php endif; ?>
        </form>

        <?php if ($filtreZones): ?>
            <?php foreach ($filtreZones as $zoneId): $zd = $zonesDetail[$zoneId]; ?>
                <div class="card masses-zone-card">
                    <div class="masses-zone-header">
                        <h3 class="mt-0"><?= h(__($zd['zone']['label'])) ?></h3>
                        <span class="masses-zone-total"><?= $poidsAffiche($zd['total']) ?? $poidsZero ?></span>
                    </div>
                    <?php if (empty($zd['pieces'])): ?>
                        <p class="text-muted"><?= __h('Aucune pièce assignée à cette zone.') ?></p>
                    <?php else: ?>
                        <div class="table-scroll">
                        <table class="masses-table">
                            <thead>
                            <tr>
                                <th><?= __h('Pièce') ?></th>
                                <?= sort_th(__('Catégorie'), 'categorie', $tri, $direction, $sortBase, 'categorie-col') ?>
                                <th class="num qte-col"><?= __h('Qté') ?></th>
                                <?= sort_th(__('Poids unitaire'), 'poids_unitaire', $tri, $direction, $sortBase, 'num poids-input-col') ?>
                                <?= sort_th(__('Part'), 'poids_total', $tri, $direction, $sortBase, 'num poids-col', __('Part du poids de cette pièce attribuée à cette zone')) ?>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($zd['pieces'] as $p): ?>
                                <tr>
                                    <td>
                                        <button type="button" class="row-nom-btn" data-open-popover="edit-piece-<?= $p['id'] ?>" title="<?= h(__f('Modifier « %s »', $p['nom'])) ?>">
                                            <?= h($p['nom']) ?>
                                        </button>
                                    </td>
                                    <td><?= h(__($p['categorie_nom'])) ?></td>
                                    <td class="num qte-col"><?= $fmtNum((float)$p['quantite']) ?></td>
                                    <td class="num poids-input-col"><?= poids_inline_input((float)$p['poids_unitaire_kg'], '/pieces/' . $p['id'] . '/poids') ?></td>
                                    <td class="num poids-col"><?= $poidsAffiche($p['poids_zone']) ?? '—' ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="card">
                <h3 class="mt-0"><?= __h('Toutes les pièces pesées') ?></h3>
                <p class="field-hint"><?= __h('Triée du plus lourd au plus léger par défaut — cliquez une colonne pour changer le tri, ou une ou plusieurs zones du schéma pour filtrer et regrouper par emplacement.') ?></p>
                <?php if (empty($piecesPoidsConnu)): ?>
                    <p class="text-muted"><?= __("Aucune pièce avec un poids renseigné pour l'instant.") ?></p>
                <?php else: ?>
                    <div class="table-scroll">
                    <table class="masses-table masses-table-zones">
                        <thead>
                        <tr>
                            <th><?= __h('Pièce') ?></th>
                            <?= sort_th(__('Catégorie'), 'categorie', $tri, $direction, $sortBase) ?>
                            <th class="num qte-col"><?= __h('Qté') ?></th>
                            <?= sort_th(__('Poids unitaire'), 'poids_unitaire', $tri, $direction, $sortBase, 'num poids-input-col') ?>
                            <?= sort_th(__('Poids total'), 'poids_total', $tri, $direction, $sortBase, 'num poids-col poids-total-col') ?>
                            <th class="zone-col"><?= __h('Zone(s)') ?></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($piecesPoidsConnu as $p): ?>
                            <?php $zoneIds = array_filter(array_map('trim', explode(',', (string)($p['zones_masse'] ?? '')))); ?>
                            <tr>
                                <td>
                                    <button type="button" class="row-nom-btn" data-open-popover="edit-piece-<?= $p['id'] ?>" title="<?= h(__f('Modifier « %s »', $p['nom'])) ?>">
                                        <?= h($p['nom']) ?>
                                    </button>
                                </td>
                                <td><?= h(__($p['categorie_nom'])) ?></td>
                                <td class="num qte-col"><?= $fmtNum((float)$p['quantite']) ?></td>
                                <td class="num poids-input-col"><?= poids_inline_input((float)$p['poids_unitaire_kg'], '/pieces/' . $p['id'] . '/poids') ?></td>
                                <td class="num poids-col"><?= $poidsAffiche($p['poids_total_piece']) ?? '—' ?></td>
                                <td class="zone-col">
                                    <?php if ($zoneIds): ?>
                                        <?= van_schema_mini($zoneIds) ?>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php foreach ($piecesAffichees as $p): ?>
    <dialog id="edit-piece-<?= $p['id'] ?>" class="popover">
        <div class="popover-header">
            <h3><?= __h('Modifier la pièce') ?></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <?php View::partial('pieces/_form', [
                'piece' => $p, 'categories' => $categories, 'statuts' => $statuts,
                'action' => '/pieces/' . $p['id'], 'cancelPopover' => true,
            ]); ?>
        </div>
    </dialog>
<?php endforeach; ?>

<?php elseif ($onglet === 'a-completer'): ?>

<?php if (empty($piecesACompleter)): ?>
    <div class="card empty-state"><?= __h('Toutes les pièces suivies au poids ont un poids et une zone renseignés. 👍') ?></div>
<?php else: ?>
    <div class="card">
        <p class="field-hint"><?= __("Renseignez le poids et la zone de chaque pièce pour qu'elle apparaisse dans la répartition — ou excluez-la si son poids n'a pas de sens à suivre (consommable, outillage, documentation…).") ?></p>
        <div class="table-scroll">
        <table class="masses-table masses-table-zones masses-table-completer">
            <thead>
            <tr>
                <th><?= __h('Pièce') ?></th>
                <th><?= __h('Catégorie') ?></th>
                <th class="num qte-col"><?= __h('Qté') ?></th>
                <th class="num poids-input-col"><?= __h('Poids unitaire') ?></th>
                <th class="zone-col"><?= __h('Zone(s)') ?></th>
                <th><?= __h('Statut') ?></th>
                <th class="exclu-col"><?= __h('Exclure') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($piecesACompleter as $p): ?>
                <?php $zoneIds = array_filter(array_map('trim', explode(',', (string)($p['zones_masse'] ?? '')))); ?>
                <tr>
                    <td>
                        <button type="button" class="row-nom-btn" data-open-popover="edit-piece-<?= $p['id'] ?>" title="<?= h(__f('Modifier « %s »', $p['nom'])) ?>">
                            <?= h($p['nom']) ?>
                        </button>
                    </td>
                    <td><?= h(__($p['categorie_nom'])) ?></td>
                    <td class="num qte-col"><?= $fmtNum((float)$p['quantite']) ?></td>
                    <td class="num poids-input-col"><?= poids_inline_input($p['poids_unitaire_kg'] !== null ? (float)$p['poids_unitaire_kg'] : null, '/pieces/' . $p['id'] . '/poids') ?></td>
                    <td class="zone-col">
                        <?php if ($zoneIds): ?>
                            <?= van_schema_mini($zoneIds) ?>
                        <?php else: ?>
                            <button type="button" class="link-button" data-open-popover="edit-piece-<?= $p['id'] ?>"><?= __h('— zone manquante —') ?></button>
                        <?php endif; ?>
                    </td>
                    <td><?= h(__($p['statut'])) ?></td>
                    <td><?= poids_exclu_inline_toggle(false, '/pieces/' . $p['id'] . '/poids-exclu') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <?php foreach ($piecesACompleter as $p): ?>
        <dialog id="edit-piece-<?= $p['id'] ?>" class="popover">
            <div class="popover-header">
                <h3><?= __h('Modifier la pièce') ?></h3>
                <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
            </div>
            <div class="popover-body">
                <?php View::partial('pieces/_form', [
                    'piece' => $p, 'categories' => $categories, 'statuts' => $statuts,
                    'action' => '/pieces/' . $p['id'], 'cancelPopover' => true,
                ]); ?>
            </div>
        </dialog>
    <?php endforeach; ?>
<?php endif; ?>

<?php else: ?>

<?php if (empty($piecesExclues)): ?>
    <div class="card empty-state"><?= __h('Aucune pièce exclue du suivi de poids.') ?></div>
<?php else: ?>
    <div class="card">
        <p class="field-hint"><?= __h('Ces pièces ne comptent ni dans le poids ajouté, ni dans la charge utile, ni dans la répartition par zone. Décochez pour les réintégrer au suivi.') ?></p>
        <div class="table-scroll">
        <table class="masses-table masses-table-exclues">
            <thead>
            <tr>
                <th><?= __h('Pièce') ?></th>
                <th><?= __h('Catégorie') ?></th>
                <th class="num qte-col"><?= __h('Qté') ?></th>
                <th class="num poids-col"><?= __h('Poids') ?></th>
                <th class="exclu-col"><?= __h('Exclue') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($piecesExclues as $p): ?>
                <tr>
                    <td>
                        <button type="button" class="row-nom-btn" data-open-popover="edit-piece-<?= $p['id'] ?>" title="<?= h(__f('Modifier « %s »', $p['nom'])) ?>">
                            <?= h($p['nom']) ?>
                        </button>
                    </td>
                    <td><?= h(__($p['categorie_nom'])) ?></td>
                    <td class="num qte-col"><?= $fmtNum((float)$p['quantite']) ?></td>
                    <td class="num poids-col"><?= $poidsAffiche($p['poids_unitaire_kg'] !== null ? (float)$p['poids_unitaire_kg'] : null) ?? '—' ?></td>
                    <td><?= poids_exclu_inline_toggle(true, '/pieces/' . $p['id'] . '/poids-exclu') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <?php foreach ($piecesExclues as $p): ?>
        <dialog id="edit-piece-<?= $p['id'] ?>" class="popover">
            <div class="popover-header">
                <h3><?= __h('Modifier la pièce') ?></h3>
                <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
            </div>
            <div class="popover-body">
                <?php View::partial('pieces/_form', [
                    'piece' => $p, 'categories' => $categories, 'statuts' => $statuts,
                    'action' => '/pieces/' . $p['id'], 'cancelPopover' => true,
                ]); ?>
            </div>
        </dialog>
    <?php endforeach; ?>
<?php endif; ?>

<?php endif; ?>
