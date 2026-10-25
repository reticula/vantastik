<div class="toolbar">
    <h1><?= icon('euro') ?> <?= __h('Coûts par poste') ?></h1>
</div>
<p class="text-muted"><?= __('Vue calculée à partir des pièces & coûts, par catégorie. Pour ajuster un montant, modifiez la <a href="/pieces">pièce correspondante</a>.') ?></p>

<?php if (!empty($rows)):
    $totalEcart = $totalReel - $totalPrevu;
    $pctConso = $totalPrevu > 0 ? $totalReel / $totalPrevu * 100 : 0;
    $tonEcart = $totalReelCount == 0 ? 'kpi-warn' : ($totalEcart > 0 ? 'kpi-danger' : 'kpi-good');
    $tonConso = $totalReel > $totalPrevu ? 'kpi-danger' : '';
    // Camembert : un segment par poste d'au moins 2 % du budget, le reste regroupé dans « Autres ».
    // Couleurs = celles des catégories (Paramètres), les mêmes que dans Pièces & coûts.
    $neutre = '#94a3b8';
    $segments = [];
    $couleurs = [];
    $autres = 0.0;
    foreach ($rows as $i => $r) {
        $partR = $totalPrevu > 0 ? (float)$r['prevu'] / $totalPrevu * 100 : 0;
        if ($partR >= 2) {
            $couleurs[$i] = couleur_hex_valide($r['couleur'] ?? null) ?? $neutre;
            $segments[] = ['label' => __($r['label']), 'value' => (float)$r['prevu'], 'color' => $couleurs[$i], 'tooltip' => __f('%s : %s (%s)', __($r['label']), euros($r['prevu']), pct($partR, 1))];
        } else {
            $autres += (float)$r['prevu'];
        }
    }
    if ($autres > 0) {
        $segments[] = ['label' => __('Autres'), 'value' => $autres, 'color' => $neutre, 'tooltip' => __f('%s : %s (%s)', __('Autres'), euros($autres), pct($totalPrevu > 0 ? $autres / $totalPrevu * 100 : 0, 1))];
    }
?>
<div class="couts-layout couts-layout-rev">
<div class="card couts-table-col">
    <div class="table-scroll">
    <table class="couts-table">
        <thead>
        <tr><th><?= __h('Poste') ?></th><th class="num"><?= __h('Prévu') ?></th><th class="num"><?= __h('Réel') ?></th><th class="num"><?= __h('Écart') ?></th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $i => $r):
            $couleurC = couleur_hex_valide($r['couleur'] ?? null) ?? $neutre;
            $prevuC = (float)$r['prevu'];
            $reelC = (float)$r['reel'];
            $ecart = $reelC - $prevuC;
            $depasseC = $reelC > $prevuC;
            $ratioC = $prevuC > 0 ? $reelC / $prevuC * 100 : ($reelC > 0 ? 100 : 0);
            $tonC = $depasseC ? 'over' : ($reelC <= 0 ? 'idle' : 'ok');
            $part = $totalPrevu > 0 ? $prevuC / $totalPrevu * 100 : 0;
        ?>
            <tr class="cout-row cout-row-<?= $tonC ?>">
                <td class="couts-poste">
                    <div class="cout-row-top">
                        <span class="cout-name"><?= categorie_pastille($couleurC) ?><?= h(__($r['label'])) ?> <small class="text-muted"><?= __f('%s du budget', pct($part, 1)) ?></small></span>
                        <span class="cout-badge"><?= $depasseC ? '+' . pct(round($ratioC - 100)) : ($reelC <= 0 ? __h('À venir') : pct(round($ratioC))) ?></span>
                    </div>
                    <div class="cout-track"><span style="width:<?= round(min(100, $ratioC)) ?>%"></span></div>
                </td>
                <td class="num"><?= euros($prevuC) ?></td>
                <td class="num"><?= $r['reel_count'] > 0 ? euros($reelC) : '<span class="text-muted">—</span>' ?></td>
                <td class="num" style="color:<?= $r['reel_count'] == 0 ? 'var(--text-muted)' : ($ecart > 0 ? 'var(--danger)' : ($ecart < 0 ? 'var(--success)' : 'inherit')) ?>">
                    <?= $r['reel_count'] == 0 ? '—' : ($ecart > 0 ? '+' : '') . euros($ecart) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr>
            <th><?= __h('Total') ?></th>
            <th class="num"><?= euros($totalPrevu) ?></th>
            <th class="num"><?= $totalReelCount > 0 ? euros($totalReel) : '—' ?></th>
            <th class="num"><?= $totalReelCount > 0 ? ($totalEcart > 0 ? '+' : '') . euros($totalEcart) : '—' ?></th>
        </tr>
        </tfoot>
    </table>
    </div>
</div>
<aside class="couts-aside">
    <div class="kpi-grid kpi-grid-stack">
    <div class="kpi kpi-fun">
        <span class="kpi-icon"><?= icon('euro') ?></span>
        <div class="kpi-label"><?= __h('Budget prévu') ?></div>
        <div class="kpi-value"><?= euros($totalPrevu) ?></div>
    </div>
    <div class="kpi kpi-fun <?= $tonConso ?>">
        <span class="kpi-icon"><?= icon('euro') ?></span>
        <div class="kpi-label"><?= __h('Dépense réelle') ?></div>
        <div class="kpi-value"><?= $totalReelCount > 0 ? euros($totalReel) : '—' ?></div>
        <div class="kpi-bar"><span style="width:<?= round(min(100, $pctConso)) ?>%"></span></div>
    </div>
    <div class="kpi kpi-fun <?= $tonEcart ?>">
        <span class="kpi-icon"><?= icon('euro') ?></span>
        <div class="kpi-label"><?= __h('Écart') ?></div>
        <div class="kpi-value"><?= $totalReelCount > 0 ? ($totalEcart > 0 ? '+' : '') . euros($totalEcart) : '—' ?></div>
    </div>
    </div>
    <div class="card">
        <h3 class="mt-0"><?= __h('Répartition du budget prévu') ?></h3>
        <?= Charts::donut($segments, 200, euros($totalPrevu), __('prévu')) ?>
        <ul class="couts-legend">
        <?php foreach ($segments as $seg): ?>
            <li><span class="color-dot" style="background:<?= h($seg['color']) ?>"></span><span class="couts-legend-label"><?= h($seg['label']) ?></span><span class="couts-legend-pct"><?= pct($totalPrevu > 0 ? $seg['value'] / $totalPrevu * 100 : 0, 1) ?></span></li>
        <?php endforeach; ?>
        </ul>
    </div>
</aside>
</div>
<?php else: ?>
<div class="card">
    <p class="text-muted"><?= __("Aucune pièce enregistrée pour l'instant.") ?></p>
</div>
<?php endif; ?>
