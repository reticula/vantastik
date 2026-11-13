<?php
/**
 * Onglet « Coûts par poste » de Pièces & coûts : budget prévu / dépensé / écart par catégorie, calculé à partir des pièces.
 * @var array $rows lignes par poste (label, couleur, prevu, prevu_achete, reel, reel_count, nb)
 * @var string $etat filtre d'état : '' (tous), 'depasse', 'en_cours' ou 'a_venir'
 * @var string $tri tri : 'budget', 'depense', 'ecart' ou 'nom'
 */
$neutre = '#94a3b8';
$pctSuffix = I18n::lang() === 'en' ? '%' : ' %';
$totalPrevu = (float)array_sum(array_column($rows, 'prevu'));
$totalReel = (float)array_sum(array_column($rows, 'reel'));
$totalReelCount = (int)array_sum(array_column($rows, 'reel_count'));
// Écart sur achats : dépense réelle moins le prévu des seules pièces déjà achetées (comparer à un budget non encore dépensé fausserait l'écart).
$totalEcart = (float)array_sum(array_map(fn($r) => $r['reel_count'] > 0 ? (float)$r['reel'] - (float)$r['prevu_achete'] : 0.0, $rows));
$pctConso = $totalPrevu > 0 ? (int)round(min(100, $totalReel / $totalPrevu * 100)) : 0;
$resteBudget = $totalPrevu - $totalReel;

// État de chaque poste : budget dépassé, en cours de dépense, ou pas encore commencé.
$etatDe = fn(array $r): string => $r['reel_count'] == 0 ? 'a_venir' : ((float)$r['reel'] > (float)$r['prevu'] ? 'depasse' : 'en_cours');
$comptes = ['depasse' => 0, 'en_cours' => 0, 'a_venir' => 0];
foreach ($rows as $r) {
    $comptes[$etatDe($r)]++;
}
$depassements = array_values(array_filter($rows, fn($r) => $etatDe($r) === 'depasse'));
usort($depassements, fn($a, $b) => ((float)$b['reel'] - (float)$b['prevu']) <=> ((float)$a['reel'] - (float)$a['prevu']));

// Liste affichée : filtre d'état puis tri.
$ecartDe = fn(array $r): ?float => $r['reel_count'] > 0 ? (float)$r['reel'] - (float)$r['prevu_achete'] : null;
$visibles = $etat === '' ? $rows : array_values(array_filter($rows, fn($r) => $etatDe($r) === $etat));
usort($visibles, function (array $a, array $b) use ($tri, $ecartDe): int {
    return match ($tri) {
        'depense' => (float)$b['reel'] <=> (float)$a['reel'],
        'ecart' => ($ecartDe($b) ?? -INF) <=> ($ecartDe($a) ?? -INF),
        'nom' => strcmp(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', __($a['label'])) ?: $a['label'], iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', __($b['label'])) ?: $b['label']),
        default => (float)$b['prevu'] <=> (float)$a['prevu'],
    };
});

// Échelle commune des jauges : 100 % du budget, ou davantage si un poste le dépasse (plafonnée à 200 %) — le trait « budget » tombe donc au
// même endroit sur toutes les lignes, et la part dépassée est proportionnelle au dépassement (+2 % se voit comme +2 %, +170 % comme +170 %).
$ratios = array_map(fn($r) => (float)$r['prevu'] > 0 ? (float)$r['reel'] / (float)$r['prevu'] * 100 : ((float)$r['reel'] > 0 ? 200 : 0), $rows);
$echelle = max(100.0, min(200.0, $ratios ? max($ratios) : 100.0));
$posBudget = round(100 / $echelle * 100, 2);

// Camembert : un segment par poste d'au moins 2 % du budget prévu, le reste regroupé dans « Autres » (couleurs = celles des catégories).
$segments = [];
$autres = 0.0;
foreach ($rows as $r) {
    $part = $totalPrevu > 0 ? (float)$r['prevu'] / $totalPrevu * 100 : 0;
    if ($part >= 2) {
        $segments[] = ['label' => __($r['label']), 'value' => (float)$r['prevu'], 'color' => couleur_hex_valide($r['couleur'] ?? null) ?? $neutre, 'tooltip' => __f('%s : %s (%s)', __($r['label']), euros($r['prevu']), pct($part, 1))];
    } else {
        $autres += (float)$r['prevu'];
    }
}
if ($autres > 0) {
    $segments[] = ['label' => __('Autres'), 'value' => $autres, 'color' => $neutre, 'tooltip' => __f('%s : %s (%s)', __('Autres'), euros($autres), pct($totalPrevu > 0 ? $autres / $totalPrevu * 100 : 0, 1))];
}

$baseUrl = fn(array $plus): string => '?' . http_build_query(array_filter(['vue' => 'couts', 'etat' => $plus['etat'] ?? $etat, 'tri' => ($plus['tri'] ?? $tri) !== 'budget' ? ($plus['tri'] ?? $tri) : null]));
$etats = [
    'depasse' => [__('En dépassement'), 'var(--danger)'],
    'en_cours' => [__('En cours'), 'var(--primary)'],
    'a_venir' => [__('À venir'), '#94a3b8'],
];
?>
<?php if (empty($rows)): ?>
    <div class="card empty-state"><?= __h("Aucune pièce enregistrée pour l'instant.") ?></div>
<?php else: ?>
<div class="page-top">
    <section class="card card-cell couts-tuile">
        <div class="card-head"><h3><?= __h('Budget prévu') ?></h3></div>
        <div class="stat stat-lg mt-3"><?= euros($totalPrevu) ?></div>
        <p class="couts-tuile-sous"><?= h(_nf('%d poste', '%d postes', count($rows))) ?></p>
    </section>
    <section class="card card-cell couts-tuile couts-tuile-reel">
        <div class="card-head"><h3><?= __h('Dépense réelle') ?></h3></div>
        <div class="stat stat-lg mt-3"><?= $totalReelCount > 0 ? euros($totalReel) : '—' ?></div>
        <div class="couts-tuile-barre" role="img" aria-label="<?= h(pct($pctConso)) ?>">
            <div class="bar bar-md"><span class="bar-fill" style="width:<?= $pctConso ?>%"></span></div>
            <span class="stat"><?= $pctConso ?><small><?= h($pctSuffix) ?></small></span>
        </div>
    </section>
    <section class="card card-cell couts-tuile couts-tuile-ecart" title="<?= __h('Dépense réelle comparée au prévu des seules pièces déjà achetées') ?>">
        <div class="card-head"><h3><?= __h('Écart') ?></h3></div>
        <div class="stat stat-lg mt-3"><?= $totalReelCount > 0 ? ($totalEcart > 0 ? '+' : '') . euros($totalEcart) : '—' ?></div>
        <p class="couts-tuile-sous"><?= h(__f('Budget restant : %s', euros($resteBudget))) ?></p>
    </section>
    <section class="card card-cell tile-ink couts-tuile">
        <div class="card-head"><h3><?= __h('Postes en dépassement') ?></h3></div>
        <?php if ($depassements): ?>
            <div class="stat stat-lg mt-2"><?= count($depassements) ?></div>
            <ul class="stack stack-sm couts-depassements-liste">
                <?php foreach (array_slice($depassements, 0, 3) as $d): ?>
                    <li class="row-split"><span class="truncate"><?= categorie_pastille($d['couleur'] ?? null) ?> <?= h(__($d['label'])) ?></span><strong>+<?= euros((float)$d['reel'] - (float)$d['prevu']) ?></strong></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="ok-note"><?= icon('check-circle') ?> <?= __h('Aucun poste en dépassement.') ?></p>
        <?php endif; ?>
    </section>
</div>

<form method="get" action="/pieces" class="filters">
    <input type="hidden" name="vue" value="couts">
    <?php if ($etat !== ''): ?><input type="hidden" name="etat" value="<?= h($etat) ?>"><?php endif; ?>
    <div class="liste-statuts" role="group" aria-label="<?= __h('État') ?>">
        <a class="liste-chip<?= $etat === '' ? ' is-actif' : '' ?>" href="<?= h($baseUrl(['etat' => ''])) ?>"><?= __h('Tous') ?> <b class="chip chip-count"><?= count($rows) ?></b></a>
        <?php foreach ($etats as $cle => [$libelle, $couleurEtat]): ?>
            <a class="liste-chip<?= $etat === $cle ? ' is-actif' : '' ?><?= $comptes[$cle] === 0 && $etat !== $cle ? ' is-vide' : '' ?>" style="--chip-couleur:<?= $couleurEtat ?>" href="<?= h($baseUrl(['etat' => $etat === $cle ? '' : $cle])) ?>" aria-pressed="<?= $etat === $cle ? 'true' : 'false' ?>"><span class="liste-chip-point"></span><?= h($libelle) ?> <b class="chip chip-count"><?= $comptes[$cle] ?></b></a>
        <?php endforeach; ?>
    </div>
    <?= single_select_filter('tri', __('Trier'), ['budget' => __('Budget'), 'depense' => __('Dépense'), 'ecart' => __('Écart'), 'nom' => __('Nom')], $tri) ?>
</form>

<div class="layout cp-bas">
<div class="card card-cell">
    <div class="table-scroll">
    <table class="cp-table" data-cartes="titre,cprevu,creel,avanc,ecart" style="--budget:<?= $posBudget ?>%">
        <thead>
        <tr>
            <th><?= __h('Poste') ?></th>
            <th class="num cout-prevu-col"><?= __h('Budget') ?></th>
            <th class="num cout-reel-col"><?= __h('Dépensé') ?></th>
            <th title="<?= __h('Le trait marque 100 % du budget du poste ; la part en rouge au-delà est proportionnelle au dépassement.') ?>"><?= __h('Consommation') ?> <small class="cp-legende-trait">| <?= __h('budget') ?></small></th>
            <th class="num ecart-col" title="<?= __h('Dépense réelle comparée au prévu des seules pièces déjà achetées') ?>"><?= __h('Écart') ?></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($visibles as $r):
            $couleur = couleur_hex_valide($r['couleur'] ?? null) ?? $neutre;
            $prevu = (float)$r['prevu'];
            $reel = (float)$r['reel'];
            $etatR = $etatDe($r);
            $ratio = $prevu > 0 ? $reel / $prevu * 100 : ($reel > 0 ? $echelle : 0);
            $ecart = $ecartDe($r);
            $part = $totalPrevu > 0 ? $prevu / $totalPrevu * 100 : 0;
            $largeurOk = min($ratio, 100) / $echelle * 100;
            $largeurSur = $ratio > 100 ? (min($ratio, $echelle) - 100) / $echelle * 100 : 0;
        ?>
            <?php $lienPoste = '/pieces?' . http_build_query(['vue' => 'categorie', 'categorie_id' => [(int)$r['id']]]); ?>
            <tr class="cp-ligne is-<?= $etatR ?>" data-lien-ligne>
                <td class="cp-poste">
                    <a href="<?= h($lienPoste) ?>" class="cp-poste-nom" title="<?= h(__f('Voir les pièces de « %s »', __($r['label']))) ?>"><?= categorie_pastille($couleur) ?> <strong><?= h(__($r['label'])) ?></strong></a>
                    <small><?= h(__f('%s du budget', pct($part, 1))) ?> · <?= h(__f('%d/%d achetées', (int)$r['reel_count'], (int)$r['nb'])) ?></small>
                </td>
                <td class="num cout-prevu-col"><?= euros($prevu) ?></td>
                <td class="num cout-reel-col"><?= $r['reel_count'] > 0 ? '<strong>' . euros($reel) . '</strong>' : '<span class="text-muted">—</span>' ?></td>
                <td class="cp-conso">
                    <?php if ($etatR === 'a_venir'): ?>
                        <span class="chip"><?= __h('À venir') ?></span>
                    <?php else: ?>
                        <span class="bar bar-md cp-jauge" role="img" aria-label="<?= h(pct((int)round($ratio))) ?>"><span class="bar-fill" style="width:<?= round($largeurOk, 2) ?>%"></span><?php if ($largeurSur > 0): ?><span class="cp-jauge-sur" style="left:<?= $posBudget ?>%;width:<?= round($largeurSur, 2) ?>%"></span><?php endif; ?></span>
                        <span class="cp-conso-pct<?= $etatR === 'depasse' ? ' is-depasse' : '' ?>"><?= $etatR === 'depasse' ? '+' . (int)round($ratio - 100) : (int)round($ratio) ?><?= h($pctSuffix) ?></span>
                    <?php endif; ?>
                </td>
                <td class="num ecart-col">
                    <?php if ($ecart === null || abs($ecart) < 0.005): ?>
                        <span class="text-muted">—</span>
                    <?php else: ?>
                        <span class="chip chip-count <?= $ecart > 0 ? 'chip-danger' : 'chip-success' ?>"><?= $ecart > 0 ? '+' : '' ?><?= euros($ecart) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$visibles): ?>
            <tr><td colspan="5" class="text-muted"><?= __h('Aucun poste dans cet état.') ?></td></tr>
        <?php endif; ?>
        </tbody>
        <tfoot>
        <tr>
            <th><?= __h('Total') ?> · <?= h(_nf('%d poste', '%d postes', count($visibles))) ?></th>
            <th class="num cout-prevu-col"><?= euros((float)array_sum(array_column($visibles, 'prevu'))) ?></th>
            <th class="num cout-reel-col"><?= euros((float)array_sum(array_column($visibles, 'reel'))) ?></th>
            <th></th>
            <th class="num ecart-col"><?php $ecartVisibles = (float)array_sum(array_map(fn($r) => $r['reel_count'] > 0 ? (float)$r['reel'] - (float)$r['prevu_achete'] : 0.0, $visibles)); echo $ecartVisibles > 0 ? '+' : '', euros($ecartVisibles); ?></th>
        </tr>
        </tfoot>
    </table>
    </div>
</div>

<aside class="card card-cell cp-repartition">
    <div class="card-head"><h3><?= __h('Répartition du budget prévu') ?></h3></div>
    <?= Charts::donut($segments, 320, euros($totalPrevu), __('prévu'), 64) ?>
    <ul class="couts-legend">
    <?php foreach ($segments as $seg): ?>
        <li><span class="color-dot" style="background:<?= h($seg['color']) ?>"></span><span class="truncate"><?= h($seg['label']) ?></span><span class="couts-legend-pct"><?= pct($totalPrevu > 0 ? $seg['value'] / $totalPrevu * 100 : 0, 1) ?></span></li>
    <?php endforeach; ?>
    </ul>
</aside>
</div>
<?php endif; ?>
