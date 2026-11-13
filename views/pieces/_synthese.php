<?php
/**
 * Synthèse de Pièces & coûts : mini tableau de bord (toutes les pièces du véhicule, hors filtres).
 * @var array $pieces  pièces (colonnes de piece_index() : total_prevu, total_reel, poids_total, categorie_*, statut, paye, fournisseur…)
 * @var array $totaux  prevu / reel / poids
 * @var array $statuts statut => couleur
 * @var array $coutsRows coûts par poste (label, couleur, prevu, reel, reel_count)
 */
$montant = fn(array $p): float => (float)($p['total_reel'] ?? $p['total_prevu'] ?? 0);
$prevu = (float)$totaux['prevu'];
$reel = (float)$totaux['reel'];
$poids = (float)$totaux['poids'];
$nb = count($pieces);
$pctBudget = $prevu > 0 ? (int)round(min(100, $reel / $prevu * 100)) : 0;
$pctSuffix = I18n::lang() === 'en' ? '%' : ' %';

// Écart : seulement sur les pièces dont le coût réel est connu (sinon comparer un réel absent au prévu n'aurait pas de sens).
$avecReel = array_filter($pieces, fn($p) => $p['total_reel'] !== null);
$ecart = array_sum(array_map(fn($p) => (float)$p['total_reel'] - (float)$p['total_prevu'], $avecReel));

$nbPayees = count(array_filter($pieces, fn($p) => !empty($p['paye'])));
$nbLivrees = count(array_filter($pieces, fn($p) => Vocab::is($p['statut'], 'delivered')));

// Répartition des statuts (anneau).
$comptesStatut = [];
foreach ($pieces as $p) {
    $comptesStatut[$p['statut']] = ($comptesStatut[$p['statut']] ?? 0) + 1;
}
$rond = 2 * M_PI * 39;
$cumul = 0.0;
$arcs = '';
$segmentsStatut = [];
foreach ($statuts as $valeur => $couleur) {
    if (!empty($comptesStatut[$valeur])) {
        $segmentsStatut[] = ['label' => $valeur, 'value' => $comptesStatut[$valeur], 'color' => $couleur];
    }
}
foreach ($segmentsStatut as $seg) {
    $longueur = $seg['value'] / max(1, $nb) * $rond;
    $trou = count($segmentsStatut) > 1 ? 2.2 : 0;
    $arcs .= sprintf('<circle cx="50" cy="50" r="39" fill="none" stroke="%s" stroke-width="20" stroke-dasharray="%.2f %.2f" stroke-dashoffset="%.2f" />', h($seg['color']), max(0.4, $longueur - $trou), $rond, -$cumul);
    $cumul += $longueur;
}

$pctPayees = $nb > 0 ? (int)round($nbPayees / $nb * 100) : 0;

// Fournisseurs : montant (réel si connu, sinon prévu) cumulé.
$parFournisseur = [];
foreach ($pieces as $p) {
    [$cle, $libelle] = fournisseur_groupe($p['fournisseur']);
    $parFournisseur[$cle] ??= ['libelle' => $libelle, 'montant' => 0.0, 'nb' => 0];
    $parFournisseur[$cle]['montant'] += $montant($p);
    $parFournisseur[$cle]['nb']++;
}
uasort($parFournisseur, fn($a, $b) => $b['montant'] <=> $a['montant']);
$topFournisseurs = array_slice($parFournisseur, 0, 6, true);
$maxFournisseur = max(1.0, ...array_column($topFournisseurs ?: [['montant' => 1.0]], 'montant'));
// Coûts par poste : consommation du budget de chaque catégorie, et postes dont la dépense réelle dépasse le prévu.
$coutsRows = $coutsRows ?? [];
$depassements = array_values(array_filter($coutsRows, fn($r) => $r['reel_count'] > 0 && (float)$r['reel'] > (float)$r['prevu']));
usort($depassements, fn($a, $b) => ((float)$b['reel'] - (float)$b['prevu']) <=> ((float)$a['reel'] - (float)$a['prevu']));
?>
<?php
// Engagement du budget : où en est chaque euro prévu (payé, commandé mais pas encore payé, encore à commander).
$engage = [
    'paye' => ['label' => __('Payé'), 'montant' => 0.0, 'nb' => 0],
    'a_payer' => ['label' => __('Commandé, à payer'), 'montant' => 0.0, 'nb' => 0],
    'a_commander' => ['label' => __('À commander'), 'montant' => 0.0, 'nb' => 0],
];
foreach ($pieces as $p) {
    $cle = !empty($p['paye']) ? 'paye' : (Vocab::is($p['statut'], 'to_plan') ? 'a_commander' : 'a_payer');
    $engage[$cle]['montant'] += $montant($p);
    $engage[$cle]['nb']++;
}
$aCommander = array_values(array_filter($pieces, fn($p) => empty($p['paye']) && Vocab::is($p['statut'], 'to_plan')));
usort($aCommander, fn($x, $y) => $montant($y) <=> $montant($x));
$resteACommander = array_sum(array_map($montant, $aCommander));
$totalEngage = array_sum(array_column($engage, 'montant'));
?>
<div class="page-top enter-stagger">
    <?php View::partial('_syn_jauge', [
        'titre' => __('Budget des pièces'), 'pct' => $pctBudget, 'label' => __f('Budget dépensé : %s', pct($pctBudget)), 'classe' => 'span-3',
        'chiffre' => euros($reel), 'sous' => __f('dépensés sur %s prévus', euros($prevu)),
        'reperes' => [
            ['icone' => 'credit-card', 'valeur' => $nbPayees . ' / ' . $nb, 'texte' => __('pièces payées'), 'pct' => $pctPayees],
            ['icone' => 'package-check', 'valeur' => $nbLivrees . ' / ' . $nb, 'texte' => __('pièces livrées'), 'pct' => $nb > 0 ? (int)round($nbLivrees / $nb * 100) : 0],
            ['icone' => 'scale', 'valeur' => $avecReel ? ($ecart > 0 ? '+' : '') . euros($ecart) : '—', 'texte' => __("d'écart")],
        ],
    ]); ?>

    <section class="card tile-tint span-5">
        <div class="card-head"><h3><?= __h('Engagement du budget') ?></h3></div>
        <div class="stat stat-xl mt-3"><?= euros($totalEngage) ?></div>
        <p class="pieces-engage-sous"><?= __h('de pièces au total, au prix réel quand il est connu, sinon au prix prévu') ?></p>
        <div class="pieces-engage-barre" role="img" aria-label="<?= h(implode(' · ', array_map(fn($e) => $e['label'] . ' ' . euros($e['montant']), $engage))) ?>">
            <?php foreach ($engage as $cle => $e): ?>
                <span class="pieces-engage-part is-<?= h($cle) ?>" style="flex-grow:<?= $totalEngage > 0 ? round($e['montant'] / $totalEngage * 100, 2) : 0 ?>"></span>
            <?php endforeach; ?>
        </div>
        <ul class="stack pieces-engage-liste">
            <?php foreach ($engage as $cle => $e): ?>
                <li>
                    <span class="pieces-engage-point is-<?= h($cle) ?>"></span>
                    <span class="pieces-engage-nom truncate"><?= h($e['label']) ?> <small><?= h(_nf('%d pièce', '%d pièces', $e['nb'])) ?></small></span>
                    <strong><?= euros($e['montant']) ?></strong>
                    <small class="pieces-engage-pct"><?= $totalEngage > 0 ? pct(round($e['montant'] / $totalEngage * 100)) : '—' ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="pieces-engage-reste">
            <div class="row-split pieces-engage-reste-tete">
                <span><?= __h('Reste à commander') ?> <small><?= h(_nf('%d pièce', '%d pièces', count($aCommander))) ?></small></span>
                <strong class="stat"><?= euros($resteACommander) ?></strong>
            </div>
            <?php if ($aCommander): ?>
                <ul class="pieces-apayer-liste">
                    <?php foreach (array_slice($aCommander, 0, 3) as $p): ?>
                        <li>
                            <button type="button" class="row-nom-btn pieces-apayer-ligne" data-open-popover="edit-piece-<?= (int)$p['id'] ?>" title="<?= h(__f('Modifier « %s »', $p['nom'])) ?>">
                                <?= categorie_pastille($p['categorie_couleur'] ?? null) ?>
                                <span class="truncate"><?= h($p['nom']) ?></span>
                                <span class="pieces-apayer-prix<?= $p['total_reel'] === null ? ' is-prevu' : '' ?>"><?= $p['total_reel'] === null ? '~' : '' ?><?= euros($montant($p)) ?></span>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($aCommander) > 3): ?>
                    <a href="/pieces?<?= h(http_build_query(['vue' => 'liste', 'statut' => [$aCommander[0]['statut']]])) ?>" class="card-link"><?= h(_nf('+ %d autre pièce', '+ %d autres pièces', count($aCommander) - 3)) ?> <?= icon('chevron-right') ?></a>
                <?php endif; ?>
            <?php else: ?>
                <p class="ok-note is-success"><?= icon('check-circle') ?> <?= __h('Tout est commandé.') ?></p>
            <?php endif; ?>
        </div>
    </section>

    <div class="page-top-col span-4">
            <section class="card tile-ink pieces-depassements">
                <div class="card-head"><h3><?= __h('Postes en dépassement') ?></h3></div>
                <?php if ($depassements): ?>
                    <div class="stat stat-lg mt-3"><?= count($depassements) ?></div>
                    <ul class="stack stack-sm couts-depassements-liste">
                        <?php foreach (array_slice($depassements, 0, 4) as $d): ?>
                            <li class="row-split"><span class="truncate"><?= categorie_pastille($d['couleur'] ?? null) ?> <?= h(__($d['label'])) ?></span><strong>+<?= euros((float)$d['reel'] - (float)$d['prevu']) ?></strong></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="ok-note"><?= icon('check-circle') ?> <?= __h('Aucun poste en dépassement.') ?></p>
                <?php endif; ?>
            </section>
            <section class="card">
                <div class="card-head"><h3><?= __h('Statuts des pièces') ?></h3></div>
                <div class="ps-corps">
                <div class="ps-anneau" role="img" aria-label="<?= h(__f('%d/%d pièces livrées', $nbLivrees, $nb)) ?>">
                    <svg viewBox="0 0 100 100" aria-hidden="true"><g transform="rotate(-90 50 50)"><circle cx="50" cy="50" r="39" fill="none" stroke="color-mix(in srgb, currentColor 10%, transparent)" stroke-width="20" /><?= $arcs ?></g></svg>
                    <div class="ps-anneau-centre"><strong><?= $nbLivrees ?><small> / <?= $nb ?></small></strong><span><?= __h('livrées') ?></span></div>
                </div>
                <ul class="ps-legende">
                    <?php foreach ($segmentsStatut as $seg): ?>
                        <li>
                            <a href="/pieces?<?= h(http_build_query(['vue' => 'liste', 'statut' => [$seg['label']]])) ?>" title="<?= h(__f('Voir les pièces « %s »', __($seg['label']))) ?>">
                                <span class="color-dot" style="background:<?= h($seg['color']) ?>"></span>
                                <span class="ps-legende-nom"><?= h(__($seg['label'])) ?></span>
                                <strong><?= (int)$seg['value'] ?></strong>
                                <small><?= pct(round($seg['value'] / max(1, $nb) * 100)) ?></small>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                </div>
            </section>
    </div>
</div>
