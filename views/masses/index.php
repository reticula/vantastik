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
$poidsAffiche = fn(?float $v) => $v !== null && $v > 0 ? rtrim(rtrim(number_format($v, 2, ',', ' '), '0'), ',') . ' kg' : null;
?>
<div class="toolbar">
    <h1><?= icon('weight') ?> Répartition des masses</h1>
</div>

<div class="tabs">
    <a href="?onglet=repartition" class="<?= $onglet === 'repartition' ? 'active' : '' ?>"><?= icon('layout-grid') ?> Répartition par zone</a>
    <a href="?onglet=a-completer" class="<?= $onglet === 'a-completer' ? 'active' : '' ?>"><?= icon('alert-triangle') ?> À compléter<?= $piecesACompleter ? ' (' . count($piecesACompleter) . ')' : '' ?></a>
    <a href="?onglet=exclues" class="<?= $onglet === 'exclues' ? 'active' : '' ?>"><?= icon('ban') ?> Exclues<?= $piecesExclues ? ' (' . count($piecesExclues) . ')' : '' ?></a>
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
        <h3 class="mt-0">Schéma du van</h3>
        <p class="field-hint">Cliquez sur une ou plusieurs zones pour filtrer la liste ; cliquez à nouveau sur une zone pour la retirer.</p>
        <?= Charts::vanSchemaWeights($repartitionZones, $filtreZones, $zoneLinks) ?>
        <?php if ($chargeUtileDisponible !== null): ?>
            <?php
                $pctUtilise = $chargeUtileDisponible > 0 ? round($poidsAjoute / $chargeUtileDisponible * 100) : 100;
                $depasse = $margeRestante !== null && $margeRestante < 0;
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
        <?php else: ?>
            <p class="field-hint">Renseignez le PTAC et le poids à vide sur la fiche véhicule pour afficher la charge utile disponible.</p>
        <?php endif; ?>
        <p class="field-hint">Le poids du conducteur est déjà compté dans le poids à vide.</p>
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
            <span class="field-hint">Simuler 2 passagers à l'avant (+<?= number_format(POIDS_PASSAGER_KG * 2, 0) ?> kg)</span>
        </form>
    </div>

    <div class="masses-list-col">
        <form method="get" action="?onglet=repartition" class="filters">
            <input type="hidden" name="onglet" value="repartition">
            <input type="hidden" name="tri" value="<?= h($tri) ?>">
            <input type="hidden" name="direction" value="<?= h($direction) ?>">
            <div class="search-field">
                <input type="search" name="recherche" placeholder="Rechercher une pièce pesée, fournisseur, note…" value="<?= h($recherche) ?>">
                <button type="submit" class="search-field-btn" title="Rechercher"><?= icon('search') ?></button>
            </div>
            <?= multi_select_filter('categorie_id', 'Toutes les catégories', array_column($categories, 'nom', 'id'), $filtreCategories) ?>
            <?= multi_select_filter('zones', 'Toutes les zones', $zoneLabels, $filtreZones) ?>
            <?php if ($filtreZones || $filtreCategories || $recherche !== ''): ?>
                <a href="<?= h($resetHref) ?>" class="btn btn-sm" data-reset-filters>Réinitialiser</a>
            <?php endif; ?>
            <?php if (count($filtreZones) > 1): ?>
                <span class="masses-filtre-total">Total : <?= $poidsAffiche($poidsTotalFiltre) ?? '0 kg' ?></span>
            <?php endif; ?>
        </form>

        <?php if ($filtreZones): ?>
            <?php foreach ($filtreZones as $zoneId): $zd = $zonesDetail[$zoneId]; ?>
                <div class="card masses-zone-card">
                    <div class="masses-zone-header">
                        <h3 class="mt-0"><?= h($zd['zone']['label']) ?></h3>
                        <span class="masses-zone-total"><?= $poidsAffiche($zd['total']) ?? '0 kg' ?></span>
                    </div>
                    <?php if (empty($zd['pieces'])): ?>
                        <p class="text-muted">Aucune pièce assignée à cette zone.</p>
                    <?php else: ?>
                        <div class="table-scroll">
                        <table class="masses-table">
                            <thead>
                            <tr>
                                <th>Pièce</th>
                                <?= sort_th('Catégorie', 'categorie', $tri, $direction, $sortBase, 'categorie-col') ?>
                                <th class="num qte-col">Qté</th>
                                <?= sort_th('Poids unitaire', 'poids_unitaire', $tri, $direction, $sortBase, 'num poids-input-col') ?>
                                <?= sort_th('Part', 'poids_total', $tri, $direction, $sortBase, 'num poids-col', 'Part du poids de cette pièce attribuée à cette zone') ?>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($zd['pieces'] as $p): ?>
                                <tr>
                                    <td>
                                        <button type="button" class="row-nom-btn" data-open-popover="edit-piece-<?= $p['id'] ?>" title="Modifier « <?= h($p['nom']) ?> »">
                                            <?= h($p['nom']) ?>
                                        </button>
                                    </td>
                                    <td><?= h($p['categorie_nom']) ?></td>
                                    <td class="num qte-col"><?= rtrim(rtrim(number_format((float)$p['quantite'], 2, ',', ' '), '0'), ',') ?></td>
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
                <h3 class="mt-0">Toutes les pièces pesées</h3>
                <p class="field-hint">Triée du plus lourd au plus léger par défaut — cliquez une colonne pour changer le tri, ou une ou plusieurs zones du schéma pour filtrer et regrouper par emplacement.</p>
                <?php if (empty($piecesPoidsConnu)): ?>
                    <p class="text-muted">Aucune pièce avec un poids renseigné pour l'instant.</p>
                <?php else: ?>
                    <div class="table-scroll">
                    <table class="masses-table masses-table-zones">
                        <thead>
                        <tr>
                            <th>Pièce</th>
                            <?= sort_th('Catégorie', 'categorie', $tri, $direction, $sortBase) ?>
                            <th class="num qte-col">Qté</th>
                            <?= sort_th('Poids unitaire', 'poids_unitaire', $tri, $direction, $sortBase, 'num poids-input-col') ?>
                            <?= sort_th('Poids total', 'poids_total', $tri, $direction, $sortBase, 'num poids-col poids-total-col') ?>
                            <th class="zone-col">Zone(s)</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($piecesPoidsConnu as $p): ?>
                            <?php $zoneIds = array_filter(array_map('trim', explode(',', (string)($p['zones_masse'] ?? '')))); ?>
                            <tr>
                                <td>
                                    <button type="button" class="row-nom-btn" data-open-popover="edit-piece-<?= $p['id'] ?>" title="Modifier « <?= h($p['nom']) ?> »">
                                        <?= h($p['nom']) ?>
                                    </button>
                                </td>
                                <td><?= h($p['categorie_nom']) ?></td>
                                <td class="num qte-col"><?= rtrim(rtrim(number_format((float)$p['quantite'], 2, ',', ' '), '0'), ',') ?></td>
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
            <h3>Modifier la pièce</h3>
            <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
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
    <div class="card empty-state">Toutes les pièces suivies au poids ont un poids et une zone renseignés. 👍</div>
<?php else: ?>
    <div class="card">
        <p class="field-hint">Renseignez le poids et la zone de chaque pièce pour qu'elle apparaisse dans la répartition — ou excluez-la si son poids n'a pas de sens à suivre (consommable, outillage, documentation…).</p>
        <div class="table-scroll">
        <table class="masses-table masses-table-zones masses-table-completer">
            <thead>
            <tr>
                <th>Pièce</th>
                <th>Catégorie</th>
                <th class="num qte-col">Qté</th>
                <th class="num poids-input-col">Poids unitaire</th>
                <th class="zone-col">Zone(s)</th>
                <th>Statut</th>
                <th class="exclu-col">Exclure</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($piecesACompleter as $p): ?>
                <?php $zoneIds = array_filter(array_map('trim', explode(',', (string)($p['zones_masse'] ?? '')))); ?>
                <tr>
                    <td>
                        <button type="button" class="row-nom-btn" data-open-popover="edit-piece-<?= $p['id'] ?>" title="Modifier « <?= h($p['nom']) ?> »">
                            <?= h($p['nom']) ?>
                        </button>
                    </td>
                    <td><?= h($p['categorie_nom']) ?></td>
                    <td class="num qte-col"><?= rtrim(rtrim(number_format((float)$p['quantite'], 2, ',', ' '), '0'), ',') ?></td>
                    <td class="num poids-input-col"><?= poids_inline_input($p['poids_unitaire_kg'] !== null ? (float)$p['poids_unitaire_kg'] : null, '/pieces/' . $p['id'] . '/poids') ?></td>
                    <td class="zone-col">
                        <?php if ($zoneIds): ?>
                            <?= van_schema_mini($zoneIds) ?>
                        <?php else: ?>
                            <button type="button" class="link-button" data-open-popover="edit-piece-<?= $p['id'] ?>">— zone manquante —</button>
                        <?php endif; ?>
                    </td>
                    <td><?= h($p['statut']) ?></td>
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
                <h3>Modifier la pièce</h3>
                <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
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
    <div class="card empty-state">Aucune pièce exclue du suivi de poids.</div>
<?php else: ?>
    <div class="card">
        <p class="field-hint">Ces pièces ne comptent ni dans le poids ajouté, ni dans la charge utile, ni dans la répartition par zone. Décochez pour les réintégrer au suivi.</p>
        <div class="table-scroll">
        <table class="masses-table masses-table-exclues">
            <thead>
            <tr>
                <th>Pièce</th>
                <th>Catégorie</th>
                <th class="num qte-col">Qté</th>
                <th class="num poids-col">Poids</th>
                <th class="exclu-col">Exclue</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($piecesExclues as $p): ?>
                <tr>
                    <td>
                        <button type="button" class="row-nom-btn" data-open-popover="edit-piece-<?= $p['id'] ?>" title="Modifier « <?= h($p['nom']) ?> »">
                            <?= h($p['nom']) ?>
                        </button>
                    </td>
                    <td><?= h($p['categorie_nom']) ?></td>
                    <td class="num qte-col"><?= rtrim(rtrim(number_format((float)$p['quantite'], 2, ',', ' '), '0'), ',') ?></td>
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
                <h3>Modifier la pièce</h3>
                <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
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
