<?php
/**
 * Indicateur d'équilibre : cible (centre de gravité) et verdict. Partagé par la synthèse des masses et le tableau de bord.
 * @var array $equilibre résultat de masses_equilibre()
 * @var bool  $ligne     version d'une ligne (pastille de couleur et verdict, sans cible)
 */
$eq = $equilibre;
?>
<?php if (!empty($ligne)): ?>
    <div class="mas-eq-ligne is-<?= h($eq['niveau']) ?>"><i></i><span class="mas-eq-ligne-titre"><?= __h('Équilibre') ?></span> <strong><?= h($eq['etat']) ?></strong></div>
<?php else: ?>
    <div class="mas-eq-mini">
        <svg class="mas-eq-cible" viewBox="0 0 100 100" role="img" aria-label="<?= h(implode(' · ', array_column($eq['axes'], 'verdict'))) ?>">
            <rect class="mas-eq-fond" x="0" y="0" width="100" height="100" rx="22"/>
            <circle class="mas-eq-zone is-large" cx="50" cy="50" r="38"/>
            <circle class="mas-eq-zone is-ok" cx="50" cy="50" r="15"/>
            <path class="mas-eq-croix" d="M50 12V88M12 50H88"/>
            <g class="mas-eq-repere is-<?= h($eq['niveau']) ?>" transform="translate(<?= round($eq['cx'], 1) ?> <?= round($eq['cy'], 1) ?>)" style="--fx:<?= round(50 - $eq['cx'], 1) ?>px;--fy:<?= round(50 - $eq['cy'], 1) ?>px">
                <circle class="mas-eq-pion" r="8"/>
            </g>
        </svg>
        <div class="mas-eq-lecture">
            <span class="stat mas-eq-etat is-<?= h($eq['niveau']) ?>"><?= h($eq['etat']) ?></span>
            <?php if ($eq['detail']): ?><span class="mas-eq-detail"><?= h($eq['detail']) ?></span><?php endif; ?>
        </div>
    </div>
<?php endif; ?>
