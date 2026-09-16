<div class="toolbar">
    <h1><?= icon('euro') ?> Coûts par poste</h1>
</div>
<p class="text-muted">Vue calculée à partir des pièces & coûts, par catégorie. Pour ajuster un montant, modifiez la <a href="/pieces">pièce correspondante</a>.</p>

<?php if (!empty($rows)): ?>
<div class="couts-layout">
    <div class="card couts-chart-col">
        <h3 class="mt-0">Prévu / réel par poste</h3>
        <?= Charts::barsComparison($rows) ?>
    </div>
    <div class="card couts-table-col">
    <div class="table-scroll">
    <table>
        <thead>
        <tr><th>Poste / catégorie</th><th class="num">Budget prévu</th><th class="num">Dépense réelle</th><th class="num">Écart</th><th class="num">Part du total</th></tr>
        </thead>
        <tbody>
        <?php
        $totalEcart = $totalReel - $totalPrevu;
        foreach ($rows as $r):
            $ecart = (float)$r['reel'] - (float)$r['prevu'];
            $part = $totalPrevu > 0 ? (float)$r['prevu'] / $totalPrevu * 100 : 0;
        ?>
            <tr>
                <td><?= h($r['label']) ?></td>
                <td class="num"><?= euros($r['prevu']) ?></td>
                <td class="num"><?= $r['reel_count'] > 0 ? euros($r['reel']) : '<span class="text-muted">—</span>' ?></td>
                <td class="num" style="color:<?= $r['reel_count'] == 0 ? 'var(--warning)' : ($ecart > 0 ? 'var(--danger)' : ($ecart < 0 ? 'var(--success)' : 'inherit')) ?>">
                    <?= $ecart > 0 ? '+' : '' ?><?= euros($ecart) ?>
                </td>
                <td class="num"><?= pct($part, 1) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr>
            <th>Total</th>
            <th class="num"><?= euros($totalPrevu) ?></th>
            <th class="num"><?= $totalReelCount > 0 ? euros($totalReel) : '—' ?></th>
            <th class="num" style="color:<?= $totalReelCount == 0 ? 'var(--warning)' : ($totalEcart > 0 ? 'var(--danger)' : ($totalEcart < 0 ? 'var(--success)' : 'inherit')) ?>">
                <?= $totalEcart > 0 ? '+' : '' ?><?= euros($totalEcart) ?>
            </th>
            <th class="num">100 %</th>
        </tr>
        </tfoot>
    </table>
    </div>
    </div>
</div>
<?php else: ?>
<div class="card">
    <h3 class="mt-0">Prévu / réel par poste</h3>
    <?= Charts::barsComparison($rows) ?>
</div>
<?php endif; ?>
