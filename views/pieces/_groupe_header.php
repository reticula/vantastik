<?php
/** @var string $titre Nom du groupe (catégorie ou fournisseur). */
/** @var array $pieces Pièces du groupe (colonnes de piece_index(), dont total_prevu/total_reel/statut). */
/** @var string $cle Identifiant stable du groupe (vue + libellé), pour mémoriser son état replié côté navigateur. */
/** @var string|null $couleur Couleur de la catégorie (vue par catégorie uniquement) : pastille devant le titre. */
$couleur = $couleur ?? null;
$nb = count($pieces);
$nbLivrees = count(array_filter($pieces, fn($p) => Vocab::is($p['statut'], 'delivered')));
$pct = $nb > 0 ? (int)round($nbLivrees / $nb * 100) : 0;
$totalPrevu = array_sum(array_column($pieces, 'total_prevu'));
$totalReel = array_sum(array_map(fn($p) => (float)($p['total_reel'] ?? 0), $pieces));
?>
<div class="piece-groupe-header">
    <button type="button" class="piece-groupe-toggle" aria-expanded="true" aria-label="<?= h(__f('Replier ou déplier « %s »', $titre)) ?>" data-groupe-cle="<?= h($cle) ?>">
        <?= icon('chevron-down') ?>
    </button>
    <div class="piece-groupe-id">
        <?= $couleur !== null ? categorie_pastille($couleur) : '' ?>
        <h3 class="mt-0"><?= h($titre) ?></h3>
        <span class="piece-groupe-count"><?= h(_nf('%d pièce', '%d pièces', $nb)) ?></span>
    </div>
    <dl class="piece-groupe-stats">
        <div class="pgs pgs-livrees" title="<?= h(_nf('%d pièce livrée sur %d', '%d pièces livrées sur %d', $nbLivrees, $nb)) ?>">
            <dt><?= __h('Livrées') ?></dt>
            <dd><span class="progress-track" role="img" aria-label="<?= h(pct($pct)) ?>"><span class="progress-fill" style="width:<?= $pct ?>%"></span></span><b><?= $nbLivrees ?>/<?= $nb ?></b></dd>
        </div>
        <div class="pgs" title="<?= __h('Coût prévu du groupe') ?>">
            <dt><?= __h('Prévu') ?></dt>
            <dd><b><?= euros($totalPrevu) ?></b></dd>
        </div>
        <div class="pgs" title="<?= __h('Coût réel du groupe') ?>">
            <dt><?= __h('Réel') ?></dt>
            <dd><b><?= euros($totalReel) ?></b></dd>
        </div>
    </dl>
</div>
