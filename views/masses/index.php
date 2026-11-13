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
    <a href="?onglet=synthese" class="<?= $onglet === 'synthese' ? 'active' : '' ?>"><?= icon('layout-dashboard') ?> <span class="tab-label"><?= __h('Synthèse') ?></span></a>
    <a href="?onglet=repartition" class="<?= $onglet === 'repartition' ? 'active' : '' ?>"><?= icon('layout-grid') ?> <span class="tab-label"><?= __h('Par zone') ?></span></a>
    <a href="?onglet=a-completer" class="<?= $onglet === 'a-completer' ? 'active' : '' ?>"><?= icon('alert-triangle') ?> <span class="tab-label"><?= __h('À compléter') ?></span><?= $resume['nbACompleter'] ? ' <span class="tab-n">' . (int)$resume['nbACompleter'] . '</span>' : '' ?></a>
    <a href="?onglet=exclues" class="<?= $onglet === 'exclues' ? 'active' : '' ?>"><?= icon('ban') ?> <span class="tab-label"><?= __h('Exclues') ?></span><?= $resume['nbExclues'] ? ' <span class="tab-n">' . (int)$resume['nbExclues'] . '</span>' : '' ?></a>
</div>

<?php if ($onglet === 'synthese'): ?>

<?php View::partial('masses/_synthese', [
    'repartitionZones' => $repartitionZones, 'resume' => $resume, 'poidsAjoute' => $poidsAjoute,
    'chargeUtileDisponible' => $chargeUtileDisponible, 'margeRestante' => $margeRestante,
    'simulerPassagers' => $simulerPassagers, 'poidsAffiche' => $poidsAffiche,
]); ?>

<?php elseif ($onglet === 'repartition'): ?>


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
    $totalZones = array_sum($repartitionZones);
?>

<?php View::partial('masses/_filtres', [
    'onglet' => 'repartition', 'tri' => $tri, 'direction' => $direction, 'recherche' => $recherche,
    'filtreCategories' => $filtreCategories, 'filtreZones' => $filtreZones, 'categories' => $categories,
    'zoneLabels' => $zoneLabels,
    'totalFiltre' => count($filtreZones) > 1 ? __f('Total : %s', $poidsAffiche($poidsTotalFiltre) ?? $poidsZero) : null,
]); ?>

<div class="layout masses-layout">
    <div class="masses-side">
        <section class="card masses-schema-col">
            <div class="card-head">
                <h3><?= __h('Schéma du van') ?></h3>
                <form method="get" class="masses-passagers-toggle">
                    <input type="hidden" name="onglet" value="repartition">
                    <input type="hidden" name="tri" value="<?= h($tri) ?>">
                    <input type="hidden" name="direction" value="<?= h($direction) ?>">
                    <?php if ($recherche !== ''): ?><input type="hidden" name="recherche" value="<?= h($recherche) ?>"><?php endif; ?>
                    <?php foreach ($filtreCategories as $cid): ?><input type="hidden" name="categorie_id[]" value="<?= (int)$cid ?>"><?php endforeach; ?>
                    <?php foreach ($filtreZones as $zid): ?><input type="hidden" name="zones[]" value="<?= h($zid) ?>"><?php endforeach; ?>
                    <label class="form-toggle masses-passagers-tuile">
                        <span class="form-toggle-icon"><?= icon('users') ?></span>
                        <span class="form-toggle-text"><?= __h('Simuler 2 passagers') ?> <small class="masses-passagers-poids">+<?= unit_fmt('mass', POIDS_PASSAGER_KG * 2, 0) ?></small></span>
                        <span class="toggle-switch">
                            <input type="checkbox" name="passagers" value="1" <?= $simulerPassagers ? 'checked' : '' ?> onchange="this.form.submit()">
                            <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                        </span>
                    </label>
                </form>
            </div>
            <p class="field-hint"><?= __h('Cliquez sur une ou plusieurs zones pour filtrer la liste ; cliquez à nouveau sur une zone pour la retirer.') ?></p>
            <?php /* Deux versions du même schéma : portrait dans la colonne étroite (≥ 1200 px), horizontal quand la tuile passe pleine largeur. */ ?>
            <div class="mas-schema-portrait"><?= str_replace('viewBox="0 0 460 ', 'viewBox="16 0 444 ', Charts::vanSchemaWeights($repartitionZones, $filtreZones, $zoneLinks)) ?></div>
            <div class="mas-schema-horizontal"><?= Charts::vanSchemaWeights($repartitionZones, $filtreZones, $zoneLinks, true) ?></div>
            <p class="field-hint mas-schema-aide"><?= __h('Plus une zone est foncée, plus elle est chargée.') ?> <?= __h('Le poids du conducteur est déjà compté dans le poids à vide.') ?></p>
            <?php if ($chargeUtileDisponible !== null): $pctU = $chargeUtileDisponible > 0 ? (int)round($poidsAjoute / $chargeUtileDisponible * 100) : 100; ?>
                <div class="mas-charge-mini">
                    <div class="mas-charge-mini-tete row-split"><span><?= __h('Charge utile') ?></span><strong><?= unit_fmt('mass', $poidsAjoute, 1) ?> <small>/ <?= Units::imperial() || I18n::lang() !== 'fr' ? unit_fmt('mass', $chargeUtileDisponible, 0) : $chargeUtileDisponible . ' kg' ?></small></strong></div>
                    <div class="bar bar-md" role="img" aria-label="<?= h(pct($pctU)) ?>"><div class="bar-fill" style="width:<?= min(100, $pctU) ?>%"></div></div>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="masses-list-col">
        <?php if ($filtreZones): ?>
            <?php foreach ($filtreZones as $zoneId): $zd = $zonesDetail[$zoneId]; ?>
                <?php $zonePct = $totalZones > 0 ? (int)round($zd['total'] / $totalZones * 100) : 0; ?>
                <div class="card piece-groupe-colore masses-zone-card">
                    <div class="piece-groupe-header">
                        <div class="piece-groupe-id">
                            <?= van_schema_mini([$zoneId]) ?>
                            <h3><?= h(__($zd['zone']['label'])) ?></h3>
                            <span class="piece-groupe-count"><?= h(_nf('%d pièce', '%d pièces', count($zd['pieces']))) ?></span>
                        </div>
                        <dl class="piece-groupe-stats mas-stats">
                            <div class="pgs pgs-livrees" title="<?= __h('Part du poids ajouté') ?>">
                                <dt><?= __h('Part du van') ?></dt>
                                <dd><span class="bar bar-sm" role="img" aria-label="<?= h(pct($zonePct)) ?>"><span class="bar-fill" style="width:<?= $zonePct ?>%"></span></span><b><?= h(pct($zonePct)) ?></b></dd>
                            </div>
                            <div class="pgs">
                                <dt><?= __h('Poids') ?></dt>
                                <dd><b class="chip chip-primary"><?= $poidsAffiche($zd['total']) ?? $poidsZero ?></b></dd>
                            </div>
                        </dl>
                    </div>
                    <div class="piece-groupe-body">
                    <?php if (empty($zd['pieces'])): ?>
                        <p class="text-muted"><?= __h('Aucune pièce assignée à cette zone.') ?></p>
                    <?php else: ?>
                        <div class="table-scroll">
                        <table class="masses-table" data-cartes="titre,cat,qte,pu,poids">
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
                                    <td><span class="liste-cat-pastille"><?= categorie_pastille($p['categorie_couleur'] ?? null) ?> <?= h(__($p['categorie_nom'])) ?></span></td>
                                    <td class="num qte-col"><?= $fmtNum((float)$p['quantite']) ?></td>
                                    <td class="num poids-input-col"><?= poids_inline_input((float)$p['poids_unitaire_kg'], '/pieces/' . $p['id'] . '/poids') ?></td>
                                    <td class="num poids-col"><?= $poidsAffiche($p['poids_zone']) ?? '—' ?><?php if ($zd['total'] > 0): ?><span class="bar bar-sm mas-part" title="<?= h(pct(round($p['poids_zone'] / $zd['total'] * 100))) ?>"><span class="bar-fill" style="width:<?= round($p['poids_zone'] / $zd['total'] * 100, 1) ?>%"></span></span><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <?php $pctPesees = $resume['nbActives'] > 0 ? (int)round($resume['nbPesees'] / $resume['nbActives'] * 100) : 0; ?>
            <div class="card piece-groupe-colore masses-zone-card">
                <div class="piece-groupe-header">
                    <div class="piece-groupe-id">
                        <h3><?= __h('Toutes les pièces pesées') ?></h3>
                        <span class="piece-groupe-count"><?= h(_nf('%d pièce', '%d pièces', count($piecesPoidsConnu))) ?></span>
                    </div>
                    <dl class="piece-groupe-stats mas-stats">
                        <div class="pgs pgs-livrees" title="<?= __h('Pièces dont le poids est renseigné') ?>">
                            <dt><?= __h('Pesées') ?></dt>
                            <dd><span class="bar bar-sm" role="img" aria-label="<?= h(pct($pctPesees)) ?>"><span class="bar-fill" style="width:<?= $pctPesees ?>%"></span></span><b><?= (int)$resume['nbPesees'] ?>/<?= (int)$resume['nbActives'] ?></b></dd>
                        </div>
                        <div class="pgs">
                            <dt><?= __h('Poids') ?></dt>
                            <dd><b class="chip chip-primary"><?= $poidsAffiche($totalZones) ?? $poidsZero ?></b></dd>
                        </div>
                    </dl>
                </div>
                <div class="piece-groupe-body">
                <?php $poidsMax = $piecesPoidsConnu ? max(array_column($piecesPoidsConnu, 'poids_total_piece')) : 0.0; ?>
                <p class="field-hint"><?= __h('Triée du plus lourd au plus léger par défaut — cliquez une colonne pour changer le tri, ou une ou plusieurs zones du schéma pour filtrer et regrouper par emplacement.') ?></p>
                <?php if (empty($piecesPoidsConnu)): ?>
                    <p class="text-muted"><?= __("Aucune pièce avec un poids renseigné pour l'instant.") ?></p>
                <?php else: ?>
                    <div class="table-scroll">
                    <table class="masses-table masses-table-zones" data-cartes="titre,cat,qte,pu,poids,zone">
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
                                <td><span class="liste-cat-pastille"><?= categorie_pastille($p['categorie_couleur'] ?? null) ?> <?= h(__($p['categorie_nom'])) ?></span></td>
                                <td class="num qte-col"><?= $fmtNum((float)$p['quantite']) ?></td>
                                <td class="num poids-input-col"><?= poids_inline_input((float)$p['poids_unitaire_kg'], '/pieces/' . $p['id'] . '/poids') ?></td>
                                <td class="num poids-col"><?= $poidsAffiche($p['poids_total_piece']) ?? '—' ?><?php if ($poidsMax > 0): ?><span class="bar bar-sm mas-part" title="<?= h($totalZones > 0 ? pct(round($p['poids_total_piece'] / $totalZones * 100)) : '') ?>"><span class="bar-fill" style="width:<?= round($p['poids_total_piece'] / $poidsMax * 100, 1) ?>%"></span></span><?php endif; ?></td>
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
            </div>
        <?php endif; ?>
    </div>
</div>

<?php foreach ($piecesAffichees as $p): ?>
    <dialog id="edit-piece-<?= $p['id'] ?>" class="popover">
        <div class="popover-header">
            <h3 data-titre-complet="<?= __h('Modifier la pièce') ?>"><?= __h('Modifier le poids') ?></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <?php View::partial('pieces/_form', [
                'piece' => $p, 'categories' => $categories, 'statuts' => $statuts,
                'action' => '/pieces/' . $p['id'], 'cancelPopover' => true, 'lectureSeule' => true,
            ]); ?>
        </div>
    </dialog>
<?php endforeach; ?>

<?php elseif ($onglet === 'a-completer'): ?>

<?php View::partial('masses/_filtres', [
    'onglet' => 'a-completer', 'tri' => $tri, 'direction' => $direction, 'recherche' => $recherche,
    'filtreCategories' => $filtreCategories, 'filtreZones' => $filtreZones, 'categories' => $categories,
    'zoneLabels' => $zoneLabels, 'totalFiltre' => null,
]); ?>

<?php if (empty($piecesACompleter)): ?>
    <div class="card empty-state"><?= $resume['nbACompleter'] > 0 ? __h('Aucune pièce ne correspond à ces filtres.') : __h('Toutes les pièces suivies au poids ont un poids et une zone renseignés. 👍') ?></div>
<?php else: ?>
    <div class="card">
        <p class="mas-note"><?= icon('alert-triangle') ?> <?= __("Renseignez le poids et la zone de chaque pièce pour qu'elle apparaisse dans la répartition — ou excluez-la si son poids n'a pas de sens à suivre (consommable, outillage, documentation…).") ?></p>
        <div class="table-scroll">
        <table class="masses-table masses-table-zones masses-table-completer" data-cartes="titre,cat,qte,pu,zone,statut,exclure">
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
                    <td><span class="liste-cat-pastille"><?= categorie_pastille($p['categorie_couleur'] ?? null) ?> <?= h(__($p['categorie_nom'])) ?></span></td>
                    <td class="num qte-col"><?= $fmtNum((float)$p['quantite']) ?></td>
                    <td class="num poids-input-col"><?= poids_inline_input($p['poids_unitaire_kg'] !== null ? (float)$p['poids_unitaire_kg'] : null, '/pieces/' . $p['id'] . '/poids') ?></td>
                    <td class="zone-col">
                        <?php if ($zoneIds): ?>
                            <?= van_schema_mini($zoneIds) ?>
                        <?php else: ?>
                            <button type="button" class="mas-zone-manquante" data-open-popover="edit-piece-<?= $p['id'] ?>"><?= icon('plus') ?> <?= __h('Ajouter une zone') ?></button>
                        <?php endif; ?>
                    </td>
                    <td><span class="liste-cat-pastille"><?= categorie_pastille($statuts[$p['statut']] ?? null) ?> <?= h(__($p['statut'])) ?></span></td>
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
                <h3 data-titre-complet="<?= __h('Modifier la pièce') ?>"><?= __h('Modifier le poids') ?></h3>
                <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
            </div>
            <div class="popover-body">
                <?php View::partial('pieces/_form', [
                    'piece' => $p, 'categories' => $categories, 'statuts' => $statuts,
                    'action' => '/pieces/' . $p['id'], 'cancelPopover' => true, 'lectureSeule' => true,
                ]); ?>
            </div>
        </dialog>
    <?php endforeach; ?>
<?php endif; ?>

<?php else: ?>

<?php View::partial('masses/_filtres', [
    'onglet' => 'exclues', 'tri' => $tri, 'direction' => $direction, 'recherche' => $recherche,
    'filtreCategories' => $filtreCategories, 'filtreZones' => $filtreZones, 'categories' => $categories,
    'zoneLabels' => $zoneLabels, 'totalFiltre' => null,
]); ?>

<?php if (empty($piecesExclues)): ?>
    <div class="card empty-state"><?= $resume['nbExclues'] > 0 ? __h('Aucune pièce ne correspond à ces filtres.') : __h('Aucune pièce exclue du suivi de poids.') ?></div>
<?php else: ?>
    <div class="card">
        <p class="mas-note"><?= icon('ban') ?> <?= __h('Ces pièces ne comptent ni dans le poids ajouté, ni dans la charge utile, ni dans la répartition par zone. Décochez pour les réintégrer au suivi.') ?></p>
        <div class="table-scroll">
        <table class="masses-table masses-table-exclues" data-cartes="titre,cat,qte,poids,exclure">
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
                    <td><span class="liste-cat-pastille"><?= categorie_pastille($p['categorie_couleur'] ?? null) ?> <?= h(__($p['categorie_nom'])) ?></span></td>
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
                <h3 data-titre-complet="<?= __h('Modifier la pièce') ?>"><?= __h('Modifier le poids') ?></h3>
                <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
            </div>
            <div class="popover-body">
                <?php View::partial('pieces/_form', [
                    'piece' => $p, 'categories' => $categories, 'statuts' => $statuts,
                    'action' => '/pieces/' . $p['id'], 'cancelPopover' => true, 'lectureSeule' => true,
                ]); ?>
            </div>
        </dialog>
    <?php endforeach; ?>
<?php endif; ?>

<?php endif; ?>
