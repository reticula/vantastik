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
$aPayer = array_values(array_filter($pieces, fn($p) => empty($p['paye'])));
usort($aPayer, fn($a, $b) => $montant($b) <=> $montant($a));
$resteAPayer = array_sum(array_map($montant, $aPayer));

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
<div class="pieces-top">

    <section class="card pieces-budget">
        <div class="card-head"><h3><?= __h('Budget des pièces') ?></h3></div>
        <div class="pieces-budget-chiffre"><?= euros($reel) ?></div>
        <p class="pieces-budget-sous"><?= h(__f('dépensés sur %s prévus', euros($prevu))) ?></p>
        <div class="pieces-budget-barre" role="img" aria-label="<?= h(pct($pctBudget)) ?>">
            <div class="progress-track"><div class="progress-fill" style="width:<?= $pctBudget ?>%"></div></div>
            <span class="pieces-budget-pct"><?= $pctBudget ?><small><?= h($pctSuffix) ?></small></span>
        </div>
        <dl class="pieces-budget-faits">
            <div><dt><?= __h('Écart') ?></dt><dd><?= $avecReel ? ($ecart > 0 ? '+' : '') . euros($ecart) : '—' ?></dd></div>
            <div><dt><?= __h('Payées') ?></dt><dd><?= $nbPayees ?> / <?= $nb ?></dd></div>
            <div><dt><?= __h('Livrées') ?></dt><dd><?= $nbLivrees ?> / <?= $nb ?></dd></div>
            <div><dt><?= __h('Poids') ?></dt><dd><?= piece_poids_fmt($poids) ?></dd></div>
        </dl>
    </section>

    <section class="card pieces-apayer">
        <div class="card-head"><h3><?= __h('Reste à payer') ?></h3></div>
        <?php if ($aPayer): ?>
            <div class="pieces-apayer-tete">
                <span class="pieces-apayer-chiffre"><?= euros($resteAPayer) ?></span>
                <span class="text-muted"><?= h(_nf('%d pièce non payée', '%d pièces non payées', count($aPayer))) ?></span>
            </div>
            <ul class="pieces-apayer-liste">
                <?php foreach (array_slice($aPayer, 0, 5) as $p): ?>
                    <li>
                        <button type="button" class="row-nom-btn pieces-apayer-ligne" data-open-popover="edit-piece-<?= (int)$p['id'] ?>" title="<?= h(__f('Modifier « %s »', $p['nom'])) ?>">
                            <?= categorie_pastille($p['categorie_couleur'] ?? null) ?>
                            <span class="pieces-apayer-nom"><?= h($p['nom']) ?></span>
                            <span class="pieces-apayer-prix<?= $p['total_reel'] === null ? ' is-prevu' : '' ?>"><?= $p['total_reel'] === null ? '~' : '' ?><?= euros($montant($p)) ?></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if (count($aPayer) > 5): ?>
                <a href="/pieces?vue=liste&amp;tri=paye&amp;direction=asc" class="card-link"><?= h(_nf('+ %d autre pièce', '+ %d autres pièces', count($aPayer) - 5)) ?> <?= icon('chevron-right') ?></a>
            <?php endif; ?>
        <?php else: ?>
            <p class="pieces-apayer-ok"><?= icon('check-circle') ?> <?= __h('Tout est payé.') ?></p>
        <?php endif; ?>
    </section>

    <section class="card pieces-statuts">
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
        <div class="pieces-statuts-paiement">
            <div class="pieces-statuts-paiement-tete"><span><?= __h('Payées') ?></span><strong><?= $nbPayees ?> / <?= $nb ?></strong></div>
            <div class="progress-track" role="img" aria-label="<?= h(pct($pctPayees)) ?>"><div class="progress-fill" style="width:<?= $pctPayees ?>%"></div></div>
        </div>
    </section>

    <section class="card pieces-postes">
        <div class="card-head"><h3><?= __h('Budget par poste') ?></h3></div>
        <?php if ($coutsRows):
            $postes = array_slice($coutsRows, 0, 8);
            $ratios = array_map(fn($r) => (float)$r['prevu'] > 0 ? (float)$r['reel'] / (float)$r['prevu'] * 100 : ((float)$r['reel'] > 0 ? 200 : 0), $postes);
            $echellePostes = max(100, min(200, (int)ceil(max($ratios))));
            $posBudgetP = round(100 / $echellePostes * 100, 2);
        ?>
            <ul class="pieces-postes-liste" style="--budget:<?= $posBudgetP ?>%">
                <?php foreach ($postes as $i => $r):
                    $prevuP = (float)$r['prevu'];
                    $reelP = (float)$r['reel'];
                    $ratioP = $ratios[$i];
                    $depasseP = $r['reel_count'] > 0 && $reelP > $prevuP;
                    $couleurP = couleur_hex_valide($r['couleur'] ?? null) ?? CATEGORIE_COULEUR_NEUTRE;
                    $remplP = round(min($ratioP, 100) / $echellePostes * 100, 2);
                    $surP = $depasseP ? round((min($ratioP, $echellePostes) - 100) / $echellePostes * 100, 2) : 0;
                    $pctP = (int)round($ratioP);
                ?>
                    <li>
                        <div class="pieces-postes-ligne">
                            <span class="pieces-postes-nom"><?= h(__($r['label'])) ?></span>
                            <span class="pieces-postes-chiffres<?= $depasseP ? ' is-depasse' : '' ?>"><strong><?= $r['reel_count'] > 0 ? euros($reelP) : '—' ?></strong> <small>/ <?= euros($prevuP) ?></small></span>
                        </div>
                        <div class="pieces-postes-jauge" role="img" aria-label="<?= h(pct($pctP)) ?>">
                            <span class="pieces-postes-ok" style="width:<?= $remplP ?>%;background:<?= h($couleurP) ?>"></span>
                            <?php if ($depasseP): ?><span class="pieces-postes-sur" style="left:<?= $posBudgetP ?>%;width:<?= $surP ?>%"></span><?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="pieces-postes-pied">
                <a href="/pieces?vue=couts" class="card-link"><?= __h('Voir le détail par poste') ?> <?= icon('chevron-right') ?></a>
                <span class="pieces-postes-legende"><?= __h('Trait : budget du poste') ?></span>
            </div>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune pièce enregistrée pour l\'instant.') ?></p>
        <?php endif; ?>
    </section>

    <section class="card pieces-depassements">
        <div class="card-head"><h3><?= __h('Postes en dépassement') ?></h3></div>
        <?php if ($depassements): ?>
            <div class="couts-depassements-nb"><?= count($depassements) ?></div>
            <ul class="couts-depassements-liste">
                <?php foreach (array_slice($depassements, 0, 4) as $d): ?>
                    <li><span class="couts-depassements-nom"><?= categorie_pastille($d['couleur'] ?? null) ?> <?= h(__($d['label'])) ?></span><strong>+<?= euros((float)$d['reel'] - (float)$d['prevu']) ?></strong></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="couts-depassements-ok"><?= icon('check-circle') ?> <?= __h('Aucun poste en dépassement.') ?></p>
        <?php endif; ?>
    </section>

    <section class="card pieces-fournisseurs">
        <div class="card-head"><h3><?= __h('Fournisseurs') ?></h3></div>
        <ul class="pieces-fournisseurs-liste">
            <?php foreach ($topFournisseurs as $f): ?>
                <li>
                    <div class="pieces-fournisseurs-ligne">
                        <span class="pieces-fournisseurs-nom"><?= h($f['libelle']) ?> <small class="pieces-fournisseurs-nb">· <?= h(_nf('%d pièce', '%d pièces', $f['nb'])) ?></small></span>
                        <strong class="pieces-fournisseurs-montant"><?= euros($f['montant']) ?></strong>
                    </div>
                    <div class="pieces-fournisseurs-piste"><span style="width:<?= round($f['montant'] / $maxFournisseur * 100) ?>%"></span></div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

</div>
