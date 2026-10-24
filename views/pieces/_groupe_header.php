<?php
/** @var string $titre Nom du groupe (catégorie ou fournisseur). */
/** @var array $pieces Pièces du groupe (colonnes de piece_index(), dont total_prevu/total_reel/statut). */
/** @var string $cle Identifiant stable du groupe (vue + libellé), pour mémoriser son état replié côté navigateur. */
/** @var string|null $couleur Couleur de la catégorie (vue par catégorie uniquement) : pastille devant le titre. */
$couleur = $couleur ?? null;
$nb = count($pieces);
$nbLivrees = count(array_filter($pieces, fn($p) => $p['statut'] === 'Livré'));
$pct = $nb > 0 ? (int)round($nbLivrees / $nb * 100) : 0;
$totalPrevu = array_sum(array_column($pieces, 'total_prevu'));
$totalReel = array_sum(array_map(fn($p) => (float)($p['total_reel'] ?? 0), $pieces));
?>
<div class="piece-groupe-header">
    <button type="button" class="piece-groupe-toggle" aria-expanded="true" aria-label="Replier ou déplier « <?= h($titre) ?> »" data-groupe-cle="<?= h($cle) ?>">
        <?= icon('chevron-down') ?>
    </button>
    <h3 class="mt-0"><?= $couleur !== null ? categorie_pastille($couleur) . ' ' : '' ?><?= h($titre) ?></h3>
    <span class="piece-groupe-count"><?= $nb ?> pièce<?= $nb > 1 ? 's' : '' ?></span>
    <span class="piece-groupe-montants" title="Coût réel / coût prévu du groupe">
        <strong><?= euros($totalReel) ?></strong> <span class="text-muted">/ <?= euros($totalPrevu) ?> prévus</span>
    </span>
    <span class="piece-groupe-avancement" title="<?= $nbLivrees ?> pièce<?= $nbLivrees > 1 ? 's' : '' ?> livrée<?= $nbLivrees > 1 ? 's' : '' ?> sur <?= $nb ?>">
        <span class="progress-track"><span class="progress-fill" style="width:<?= $pct ?>%"></span></span>
        <span class="text-muted"><?= $nbLivrees ?>/<?= $nb ?> livrées</span>
    </span>
</div>
