<?php
/**
 * Synthèse des livraisons : mini tableau de bord (toutes les livraisons du véhicule, hors filtres).
 * @var array $livraisons livraisons (lignes de livraison_index() : statut, article, fournisseur, dates, jours_retard, delai_jours…)
 * @var array $statuts statut => couleur
 */
$aujourdhui = new DateTimeImmutable('today');
$nb = count($livraisons);
$enCours = fn(array $l): bool => Vocab::isAny($l['statut'], LIVRAISON_STATUTS_EN_COURS);
$livree = fn(array $l): bool => Vocab::is($l['statut'], 'delivered');

$actives = array_values(array_filter($livraisons, $enCours));
$livrees = array_values(array_filter($livraisons, $livree));
$retards = array_values(array_filter($actives, fn($l) => (int)$l['jours_retard'] > 0 || Vocab::is($l['statut'], 'late')));
usort($retards, fn($a, $b) => (int)$b['jours_retard'] <=> (int)$a['jours_retard']);

// Prochaines arrivées : livraisons en cours non encore en retard, par date prévue croissante.
$avenir = array_values(array_filter($actives, fn($l) => $l['date_livraison_prevue'] && !in_array($l, $retards, true)));
usort($avenir, fn($a, $b) => [$a['date_livraison_prevue'], $a['id']] <=> [$b['date_livraison_prevue'], $b['id']]);
$prochaine = $avenir[0] ?? null;

$joursAvant = function (?string $iso) use ($aujourdhui): ?int {
    return $iso ? (int)$aujourdhui->diff(new DateTimeImmutable($iso))->format('%r%a') : null;
};
$echeance = function (?int $j): string {
    if ($j === null) {
        return '';
    }
    return $j <= 0 ? __("Aujourd'hui") : ($j === 1 ? __('Demain') : _nf('Dans %d j', 'Dans %d j', $j));
};

// Délais : moyenne commande → livraison et part livrée à la date prévue (ou avant).
$delais = array_values(array_filter(array_map(fn($l) => $l['delai_jours'] !== null ? (int)$l['delai_jours'] : null, $livrees), fn($d) => $d !== null));
$delaiMoyen = $delais ? (int)round(array_sum($delais) / count($delais)) : null;
$nbALHeure = count(array_filter($livrees, fn($l) => (int)$l['jours_retard'] === 0));
$pctALHeure = $livrees ? (int)round($nbALHeure / count($livrees) * 100) : null;
$delaiMax = $livraisons ? max(array_map(fn($l) => $l['delai_jours'] !== null ? (int)$l['delai_jours'] : 0, $livraisons)) : 0;
$pctSuffix = I18n::lang() === 'en' ? '%' : ' %';

// Répartition par statut (anneau).
$comptes = [];
foreach ($livraisons as $l) {
    $comptes[$l['statut']] = ($comptes[$l['statut']] ?? 0) + 1;
}
$rond = 2 * M_PI * 39;
$cumul = 0.0;
$arcs = '';
$segments = [];
foreach ($statuts as $valeur => $couleur) {
    if (!empty($comptes[$valeur])) {
        $segments[] = ['label' => $valeur, 'value' => $comptes[$valeur], 'color' => $couleur];
    }
}
foreach ($segments as $seg) {
    $longueur = $seg['value'] / max(1, $nb) * $rond;
    $trou = count($segments) > 1 ? 2.2 : 0;
    $arcs .= sprintf('<circle cx="50" cy="50" r="39" fill="none" stroke="%s" stroke-width="20" stroke-dasharray="%.2f %.2f" stroke-dashoffset="%.2f" />', h($seg['color']), max(0.4, $longueur - $trou), $rond, -$cumul);
    $cumul += $longueur;
}

// Fournisseurs : nombre de livraisons, délai moyen et retards.
$parFournisseur = [];
foreach ($livraisons as $l) {
    if (trim((string)$l['fournisseur']) === '') {
        continue;
    }
    [$cleF, $libelleF] = fournisseur_groupe($l['fournisseur']);
    $parFournisseur[$cleF] ??= ['libelle' => $libelleF, 'nb' => 0, 'delais' => [], 'retards' => 0];
    $parFournisseur[$cleF]['nb']++;
    if ($l['delai_jours'] !== null) {
        $parFournisseur[$cleF]['delais'][] = (int)$l['delai_jours'];
    }
    if ((int)$l['jours_retard'] > 0) {
        $parFournisseur[$cleF]['retards']++;
    }
}
uasort($parFournisseur, fn($a, $b) => [$b['nb'], $b['retards']] <=> [$a['nb'], $a['retards']]);
$topFournisseurs = array_slice($parFournisseur, 0, 6, true);

$ouvrir = fn(array $l): string => 'data-open-popover="edit-livraison-' . (int)$l['id'] . '" title="' . h(__f('Modifier « %s »', $l['article'])) . '"';
?>
<div class="page-top enter-stagger">
    <?php View::partial('_syn_jauge', [
        'titre' => __('Livraisons'), 'pct' => $nb > 0 ? (int)round(count($livrees) / $nb * 100) : 0, 'label' => __f('%d/%d livrées', count($livrees), $nb), 'classe' => 'span-3',
        'chiffre' => count($livrees) . ' / ' . $nb, 'sous' => __('livraisons reçues'),
        'reperes' => [
            ['icone' => 'truck', 'valeur' => (string)count($actives), 'texte' => _nf('livraison en route', 'livraisons en route', count($actives)), 'pct' => $nb > 0 ? (int)round(count($actives) / $nb * 100) : 0],
            ['icone' => 'timer', 'valeur' => (string)count($retards), 'texte' => _nf('livraison en retard', 'livraisons en retard', count($retards)), 'pct' => $nb > 0 ? (int)round(count($retards) / $nb * 100) : 0],
        ],
    ]); ?>

    <?php
    // Les 14 prochains jours : nombre d'arrivées par jour (histogramme) et délai avant chacune des suivantes.
    $jours14 = array_fill(0, 14, 0);
    foreach ($avenir as $l) {
        $d = $joursAvant($l['date_livraison_prevue']);
        if ($d !== null && $d >= 0 && $d < 14) {
            $jours14[$d]++;
        }
    }
    $semaineAVenir = array_sum(array_slice($jours14, 0, 7));
    $maxJour14 = max(1, ...$jours14);
    ?>
    <section class="card liv-avenir tile-tint span-5">
        <div class="card-head"><h3><?= __h('Prochaines arrivées') ?></h3></div>
        <?php if ($avenir): ?>
            <div class="liv-avenir-bilan">
                <div class="liv-avenir-texte">
                    <span class="stat stat-xl"><?= $semaineAVenir ?></span>
                    <span class="liv-avenir-sous"><?= h(_nf('arrivée prévue dans les 7 jours', 'arrivées prévues dans les 7 jours', $semaineAVenir)) ?></span>
                </div>
                <div class="liv-avenir-frise" aria-hidden="true">
                    <div class="liv-avenir-barres">
                        <?php foreach ($jours14 as $i => $n): ?>
                            <span class="liv-avenir-barre<?= $i === 0 ? ' is-today' : '' ?><?= $n ? ' has-arrivees' : '' ?>"><i style="height:<?= $n ? max(22, round($n / $maxJour14 * 100)) : 6 ?>%"></i></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="row-split liv-avenir-reperes"><span><?= __h('Aujourd\'hui') ?></span><span><?= h(format_date(date('Y-m-d', strtotime('+13 day')))) ?></span></div>
                </div>
            </div>
            <ul class="stack stack-sm liv-agenda">
                <?php foreach (array_slice($avenir, 0, 5) as $k => $l):
                    $d = new DateTimeImmutable($l['date_livraison_prevue']);
                    $reste = max(0, (int)$joursAvant($l['date_livraison_prevue']));
                    $proche = $reste <= 1;
                ?>
                    <li style="--i:<?= $k ?>">
                        <button type="button" class="row-nom-btn liv-agenda-ligne<?= $proche ? ' is-proche' : '' ?>" <?= $ouvrir($l) ?>>
                            <span class="liv-agenda-delai"><b class="stat"><?= $reste ?></b><small><?= h(_nf('jour', 'jours', $reste)) ?></small></span>
                            <span class="liv-agenda-texte">
                                <strong class="truncate"><?= h($l['article']) ?></strong>
                                <small class="truncate"><span class="color-dot" style="background:<?= h($statuts[$l['statut']] ?? 'var(--text-muted)') ?>"></span><?= h(__($l['statut'])) ?><?= trim((string)$l['fournisseur']) !== '' ? ' · ' . h(fournisseur_groupe($l['fournisseur'])[1]) : '' ?></small>
                            </span>
                            <span class="liv-agenda-quand"><b><?= h($echeance($joursAvant($l['date_livraison_prevue']))) ?></b><small><?= h(weekday_name((int)$d->format('N'), true) . ' ' . $d->format('j') . ' ' . month_name((int)$d->format('n'), true)) ?></small></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if (count($avenir) > 5): ?>
                <a href="/livraisons?vue=liste" class="card-link"><?= h(_nf('+ %d autre arrivée', '+ %d autres arrivées', count($avenir) - 5)) ?> <?= icon('chevron-right') ?></a>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune arrivée prévue.') ?></p>
        <?php endif; ?>
    </section>

    <div class="page-top-col span-4">
            <?php $maxRetard = max(1, ...array_map(fn($l) => (int)$l['jours_retard'], $retards ?: [['jours_retard' => 1]])); ?>
            <section class="card liv-retards<?= $retards ? ' a-retard' : '' ?>">
                <div class="card-head"><h3><?= __h('En retard') ?></h3></div>
                <?php if ($retards): ?>
                    <div class="liv-retards-tete">
                        <span class="stat stat-lg liv-retards-chiffre"><?= count($retards) ?></span>
                        <span class="liv-retards-sous"><?= h(_nf('livraison à relancer', 'livraisons à relancer', count($retards))) ?></span>
                    </div>
                    <ul class="stack stack-sm liv-retards-liste">
                        <?php foreach (array_slice($retards, 0, 4) as $k => $l): $jr = (int)$l['jours_retard']; ?>
                            <li style="--i:<?= $k ?>">
                                <button type="button" class="row-nom-btn liv-retard-ligne<?= $k === 0 ? ' is-pire' : '' ?>" <?= $ouvrir($l) ?>>
                                    <span class="liv-retard-jours"><b class="stat"><?= $jr ?></b><small><?= h(_nf('jour', 'jours', $jr)) ?></small></span>
                                    <span class="liv-retard-texte">
                                        <strong class="truncate"><?= h($l['article']) ?></strong>
                                        <small class="truncate"><?= trim((string)$l['fournisseur']) !== '' ? h(fournisseur_groupe($l['fournisseur'])[1]) . ' · ' : '' ?><?= $l['date_livraison_prevue'] ? h(__f('prévue le %s', format_date($l['date_livraison_prevue']))) : '' ?></small>
                                        <span class="bar bar-xs liv-retard-gravite" aria-hidden="true"><span class="bar-fill" style="width:<?= max(8, round($jr / $maxRetard * 100)) ?>%"></span></span>
                                    </span>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="ok-note is-success"><?= icon('check-circle') ?> <?= __h('Aucune livraison en retard.') ?></p>
                <?php endif; ?>
            </section>
            <section class="card">
                <div class="card-head"><h3><?= __h('Statuts') ?></h3></div>
                <div class="ps-corps">
                <div class="ps-anneau" role="img" aria-label="<?= h(__f('%d/%d livrées', count($livrees), $nb)) ?>">
                    <svg viewBox="0 0 100 100" aria-hidden="true"><g transform="rotate(-90 50 50)"><circle cx="50" cy="50" r="39" fill="none" stroke="color-mix(in srgb, currentColor 10%, transparent)" stroke-width="20" /><?= $arcs ?></g></svg>
                    <div class="ps-anneau-centre"><strong><?= count($livrees) ?><small> / <?= $nb ?></small></strong><span><?= __h('livrées') ?></span></div>
                </div>
                <ul class="ps-legende">
                    <?php foreach ($segments as $seg): ?>
                        <li>
                            <a href="/livraisons?<?= h(http_build_query(['vue' => 'liste', 'statut' => [$seg['label']]])) ?>" title="<?= h(__f('Voir les livraisons « %s »', __($seg['label']))) ?>">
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
