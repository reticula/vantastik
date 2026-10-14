<div class="toolbar">
    <h1><?= icon('euro') ?> Coûts par poste</h1>
</div>
<p class="text-muted">Vue calculée à partir des pièces & coûts, par catégorie. Pour ajuster un montant, modifiez la <a href="/pieces">pièce correspondante</a>.</p>

<?php if (!empty($rows)):
    $totalEcart = $totalReel - $totalPrevu;
    $pctConso = $totalPrevu > 0 ? $totalReel / $totalPrevu * 100 : 0;
    $tonEcart = $totalReelCount == 0 ? 'kpi-warn' : ($totalEcart > 0 ? 'kpi-danger' : 'kpi-good');
    $tonConso = $totalReel > $totalPrevu ? 'kpi-danger' : '';
    // Camembert : un segment par poste d'au moins 2 % du budget (dans la limite de la palette), le reste regroupé dans « Autres ».
    $palette = ['#2563eb', '#16a34a', '#f59e0b', '#9333ea', '#0891b2', '#db2777', '#65a30d', '#ea580c', '#4f46e5', '#0d9488', '#b45309', '#ca8a04', '#0284c7', '#c026d3', '#059669', '#7c3aed', '#be123c', '#475569', '#84cc16', '#e879f9'];
    $segments = [];
    $couleurs = [];
    $autres = 0.0;
    foreach ($rows as $i => $r) {
        $partR = $totalPrevu > 0 ? (float)$r['prevu'] / $totalPrevu * 100 : 0;
        if ($i < count($palette) && $partR >= 2) {
            $couleurs[$i] = $palette[$i];
            $segments[] = ['label' => $r['label'], 'value' => (float)$r['prevu'], 'color' => $palette[$i], 'tooltip' => $r['label'] . ' : ' . euros($r['prevu']) . ' (' . pct($partR, 1) . ')'];
        } else {
            $autres += (float)$r['prevu'];
        }
    }
    if ($autres > 0) {
        $segments[] = ['label' => 'Autres', 'value' => $autres, 'color' => '#94a3b8', 'tooltip' => 'Autres : ' . euros($autres) . ' (' . pct($totalPrevu > 0 ? $autres / $totalPrevu * 100 : 0, 1) . ')'];
    }
?>
<div class="couts-layout couts-layout-rev">
<div class="card couts-table-col">
    <div class="table-scroll">
    <table class="couts-table">
        <thead>
        <tr><th>Poste</th><th class="num">Prévu</th><th class="num">Réel</th><th class="num">Écart</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $i => $r):
            $couleurC = $couleurs[$i] ?? '#94a3b8';
            $prevuC = (float)$r['prevu'];
            $reelC = (float)$r['reel'];
            $ecart = $reelC - $prevuC;
            $depasseC = $reelC > $prevuC;
            $ratioC = $prevuC > 0 ? $reelC / $prevuC * 100 : ($reelC > 0 ? 100 : 0);
            $tonC = $depasseC ? 'over' : ($reelC <= 0 ? 'idle' : 'ok');
            $part = $totalPrevu > 0 ? $prevuC / $totalPrevu * 100 : 0;
        ?>
            <tr class="cout-row cout-row-<?= $tonC ?>" style="--poste-color:<?= h($couleurC) ?>">
                <td class="couts-poste">
                    <div class="cout-row-top">
                        <span class="cout-name"><span class="color-dot" style="background:<?= h($couleurC) ?>"></span><?= h($r['label']) ?> <small class="text-muted"><?= pct($part, 1) ?> du budget</small></span>
                        <span class="cout-badge"><?= $depasseC ? '+' . round($ratioC - 100) . ' %' : ($reelC <= 0 ? 'À venir' : round($ratioC) . ' %') ?></span>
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
            <th>Total</th>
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
        <div class="kpi-label">Budget prévu</div>
        <div class="kpi-value"><?= euros($totalPrevu) ?></div>
    </div>
    <div class="kpi kpi-fun <?= $tonConso ?>">
        <span class="kpi-icon"><?= icon('euro') ?></span>
        <div class="kpi-label">Dépense réelle</div>
        <div class="kpi-value"><?= $totalReelCount > 0 ? euros($totalReel) : '—' ?></div>
        <div class="kpi-bar"><span style="width:<?= round(min(100, $pctConso)) ?>%"></span></div>
    </div>
    <div class="kpi kpi-fun <?= $tonEcart ?>">
        <span class="kpi-icon"><?= icon('euro') ?></span>
        <div class="kpi-label">Écart</div>
        <div class="kpi-value"><?= $totalReelCount > 0 ? ($totalEcart > 0 ? '+' : '') . euros($totalEcart) : '—' ?></div>
    </div>
    </div>
    <div class="card">
        <h3 class="mt-0">Répartition du budget prévu</h3>
        <?= Charts::donut($segments, 200, euros($totalPrevu), 'prévu') ?>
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
    <p class="text-muted">Aucune pièce enregistrée pour l'instant.</p>
</div>
<?php endif; ?>
