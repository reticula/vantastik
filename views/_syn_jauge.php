<?php
/**
 * Tuile pleine des synthèses (Phases, Pièces, Livraisons, Masses, Tâches) : jauge d'avancement, un chiffre en clair, puis des repères.
 * @var string $titre   titre de la tuile
 * @var int    $pct     avancement de la jauge (0-100)
 * @var string $label   libellé accessible de la jauge
 * @var string $chiffre le chiffre clé, sous la jauge (déjà échappé ou texte brut sans balise)
 * @var string $sous    phrase sous le chiffre
 * @var array  $reperes liste de ['icone' => ?, 'valeur' => string, 'texte' => string, 'pct' => ?int (barre si non nul)]
 * @var string $classe  classes de la tuile en plus
 * @var bool   $compact jauge réduite, chiffres à sa droite (tableau de bord)
 */
$reperes = $reperes ?? [];
?>
<section class="card syn-jauge syn-plein<?= !empty($compact) ? ' is-compact' : '' ?> <?= h($classe ?? '') ?>">
    <div class="card-head"><h3><?= h($titre) ?></h3></div>
    <div class="phases-avancement">
        <div class="syn-jauge-ligne">
            <?= Charts::progressGauge($pct, $label) ?>
            <?php if (!empty($chiffre)): ?>
                <div class="syn-jauge-texte">
                    <div class="syn-jauge-chiffre"><?= h($chiffre) ?></div>
                    <?php if (!empty($sous)): ?><p class="syn-jauge-sous"><?= h($sous) ?></p><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($reperes): ?>
            <div class="phases-chips">
                <?php foreach ($reperes as $r): ?>
                    <div class="phases-chip">
                        <div class="phases-chip-head"><?= !empty($r['icone']) ? icon($r['icone']) : '' ?> <strong><?= h($r['valeur']) ?></strong> <?= h($r['texte']) ?></div>
                        <?php if (isset($r['pct'])): ?>
                            <div class="progress-track" role="img" aria-label="<?= h(pct((int)$r['pct'])) ?>"><div class="progress-fill" style="width:<?= max(0, min(100, (int)$r['pct'])) ?>%"></div></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
