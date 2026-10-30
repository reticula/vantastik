<?php
/**
 * Barre de recherche et de filtres (recherche texte, catégories, zones) commune aux onglets à liste
 * de la Répartition des masses : « Par zone », « À compléter » et « Exclues ».
 * @var string $onglet
 * @var string $tri
 * @var string $direction
 * @var string $recherche
 * @var array<int,int> $filtreCategories
 * @var array<int,string> $filtreZones
 * @var array $categories
 * @var array<string,string> $zoneLabels
 * @var string|null $totalFiltre texte « Total : … » affiché à droite (onglet Par zone, plusieurs zones)
 */
$resetHref = '?' . http_build_query(array_filter(['onglet' => $onglet] + ($onglet === 'repartition' ? ['tri' => $tri, 'direction' => $direction] : [])));
?>
<form method="get" action="?onglet=<?= h($onglet) ?>" class="filters">
    <input type="hidden" name="onglet" value="<?= h($onglet) ?>">
    <?php if ($onglet === 'repartition'): ?>
        <input type="hidden" name="tri" value="<?= h($tri) ?>">
        <input type="hidden" name="direction" value="<?= h($direction) ?>">
    <?php endif; ?>
    <div class="search-field">
        <input type="search" name="recherche" placeholder="<?= $onglet === 'repartition' ? __h('Rechercher une pièce pesée, fournisseur, note…') : __h('Rechercher une pièce, fournisseur, note…') ?>" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="<?= __h('Rechercher') ?>"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('categorie_id', __('Toutes les catégories'), array_map('__', array_column($categories, 'nom', 'id')), $filtreCategories, true, false, null, array_column($categories, 'couleur', 'id')) ?>
    <?= multi_select_filter('zones', __('Toutes les zones'), array_map('__', $zoneLabels), $filtreZones) ?>
    <?php if ($filtreZones || $filtreCategories || $recherche !== ''): ?>
        <a href="<?= h($resetHref) ?>" class="btn btn-sm" data-reset-filters><?= __h('Réinitialiser') ?></a>
    <?php endif; ?>
    <?php if (!empty($totalFiltre)): ?>
        <span class="masses-filtre-total"><?= h($totalFiltre) ?></span>
    <?php endif; ?>
</form>
