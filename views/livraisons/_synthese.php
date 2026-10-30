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
<div class="liv-top">

    <section class="card liv-route">
        <div class="card-head"><h3><?= __h('En route') ?></h3></div>
        <div class="liv-route-chiffre"><?= count($actives) ?></div>
        <p class="liv-route-sous"><?= h(_nf('livraison en cours', 'livraisons en cours', count($actives))) ?></p>
        <?php if ($prochaine): ?>
            <div class="liv-route-prochaine">
                <span><?= __h('Prochaine arrivée') ?></span>
                <button type="button" class="row-nom-btn" <?= $ouvrir($prochaine) ?>><strong><?= h($prochaine['article']) ?></strong></button>
                <span class="liv-route-quand"><?= h(format_date($prochaine['date_livraison_prevue'])) ?> · <?= h($echeance($joursAvant($prochaine['date_livraison_prevue']))) ?></span>
            </div>
        <?php endif; ?>
    </section>

    <section class="card liv-retards<?= $retards ? ' a-retard' : '' ?>">
        <div class="card-head"><h3><?= __h('En retard') ?></h3></div>
        <?php if ($retards): ?>
            <div class="liv-retards-tete">
                <span class="liv-retards-chiffre"><?= count($retards) ?></span>
                <span class="text-muted"><?= h(_nf('livraison à relancer', 'livraisons à relancer', count($retards))) ?></span>
            </div>
            <ul class="liv-liste">
                <?php foreach (array_slice($retards, 0, 4) as $l): ?>
                    <li>
                        <button type="button" class="row-nom-btn liv-liste-ligne" <?= $ouvrir($l) ?>>
                            <span class="liv-liste-nom"><?= h($l['article']) ?><?php if (trim((string)$l['fournisseur']) !== ''): ?> <small><?= h(fournisseur_groupe($l['fournisseur'])[1]) ?></small><?php endif; ?></span>
                            <span class="liste-ecart is-hausse"><?= h(sprintf(_x('%d j', 'livraison'), (int)$l['jours_retard'])) ?></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="liv-ok"><?= icon('check-circle') ?> <?= __h('Aucune livraison en retard.') ?></p>
        <?php endif; ?>
    </section>

    <section class="card liv-statuts">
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

    <section class="card liv-avenir">
        <div class="card-head"><h3><?= __h('Prochaines arrivées') ?></h3></div>
        <?php if ($avenir): ?>
            <ul class="liv-agenda">
                <?php foreach (array_slice($avenir, 0, 6) as $l): $d = new DateTimeImmutable($l['date_livraison_prevue']); ?>
                    <li>
                        <button type="button" class="row-nom-btn liv-agenda-ligne" <?= $ouvrir($l) ?>>
                            <span class="liv-agenda-date"><b><?= $d->format('j') ?></b><small><?= h(month_name((int)$d->format('n'), true)) ?></small></span>
                            <span class="liv-agenda-texte"><strong><?= h($l['article']) ?></strong><small><?= h(trim((string)$l['fournisseur']) !== '' ? fournisseur_groupe($l['fournisseur'])[1] : '') ?></small></span>
                            <span class="liv-agenda-quand"><?= h($echeance($joursAvant($l['date_livraison_prevue']))) ?></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucune arrivée prévue.') ?></p>
        <?php endif; ?>
    </section>

    <section class="card liv-delais">
        <div class="card-head"><h3><?= __h('Délais') ?></h3></div>
        <div class="liv-delais-chiffre"><?= $delaiMoyen !== null ? h(sprintf(_x('%d j', 'livraison'), $delaiMoyen)) : '—' ?></div>
        <p class="liv-delais-sous"><?= __h('de la commande à la livraison, en moyenne') ?></p>
        <dl class="liv-delais-faits">
            <div><dt><?= __h('Livrées') ?></dt><dd><?= count($livrees) ?> / <?= $nb ?></dd></div>
            <div><dt><?= __h('Plus long délai') ?></dt><dd><?= $delaiMax > 0 ? h(sprintf(_x('%d j', 'livraison'), $delaiMax)) : '—' ?></dd></div>
        </dl>
        <?php if ($pctALHeure !== null): ?>
            <div class="liv-delais-heure">
                <div class="liv-delais-heure-tete"><span><?= __h('Livrées à la date prévue') ?></span><strong><?= $pctALHeure ?><?= h($pctSuffix) ?></strong></div>
                <div class="liv-delais-barre" role="img" aria-label="<?= h(pct($pctALHeure)) ?>"><span style="width:<?= $pctALHeure ?>%"></span></div>
            </div>
        <?php endif; ?>
    </section>

    <section class="card liv-fournisseurs">
        <div class="card-head"><h3><?= __h('Fournisseurs') ?></h3></div>
        <?php if ($topFournisseurs): ?>
            <ul class="liv-fourn">
                <?php foreach ($topFournisseurs as $f): ?>
                    <li>
                        <span class="liv-fourn-nom"><?= h($f['libelle']) ?></span>
                        <span class="liv-fourn-nb"><?= h(_nf('%d livraison', '%d livraisons', $f['nb'])) ?></span>
                        <span class="liv-fourn-delai" title="<?= __h('Délai') ?>"><?= $f['delais'] ? h(sprintf(_x('%d j', 'livraison'), (int)round(array_sum($f['delais']) / count($f['delais'])))) : '—' ?></span>
                        <?php if ($f['retards']): ?><span class="liste-ecart is-hausse" title="<?= h(_nf('%d retard', '%d retards', $f['retards'])) ?>"><?= (int)$f['retards'] ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted"><?= __h('Aucun fournisseur renseigné.') ?></p>
        <?php endif; ?>
    </section>

</div>
