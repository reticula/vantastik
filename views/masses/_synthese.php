<?php
/**
 * Synthèse de la Répartition des masses : quatre repères (charge utile, équilibre, pièces les plus lourdes, pièces à compléter)
 * puis le schéma du van (lecture seule : le filtre par zone se fait dans l'onglet « Par zone »).
 * @var array $repartitionZones poids par zone
 * @var array $resume nbActives / nbPesees / nbACompleter / nbExclues / plusLourdes (voir masses_index())
 * @var float $poidsAjoute
 * @var int|null $chargeUtileDisponible
 * @var float|null $margeRestante
 * @var bool $simulerPassagers
 * @var callable $poidsAffiche
 */
    // Repères du haut : charge utile consommée, équilibre avant/arrière et gauche/droite, pièces les plus lourdes, travail restant.
    $equilibre = masses_equilibre($repartitionZones);
    $plusLourdes = $resume['plusLourdes'];
    $maxLourde = max(1.0, ...array_column($plusLourdes ?: [['poids' => 1.0]], 'poids'));
    $pctRenseignees = $resume['nbActives'] > 0 ? (int)round(($resume['nbActives'] - $resume['nbACompleter']) / $resume['nbActives'] * 100) : 100;
    $pctUtilise = $chargeUtileDisponible !== null ? ($chargeUtileDisponible > 0 ? (int)round($poidsAjoute / $chargeUtileDisponible * 100) : 100) : 0;
    $depasse = $margeRestante !== null && $margeRestante < 0;
?>
<div class="page-top enter-stagger">
    <?php View::partial('_syn_jauge', [
        'titre' => __('Charge utile'), 'pct' => min(100, $pctUtilise), 'label' => __f('Charge utile utilisée : %s', pct($pctUtilise)), 'classe' => 'span-3',
        'chiffre' => unit_fmt('mass', $poidsAjoute, 1), 'sous' => $chargeUtileDisponible !== null ? __f('ajoutés sur %s disponibles', Units::imperial() || I18n::lang() !== 'fr' ? unit_fmt('mass', $chargeUtileDisponible, 0) : $chargeUtileDisponible . ' kg') : __('Renseignez le PTAC et le poids à vide sur la fiche véhicule.'),
        'reperes' => array_values(array_filter([
            $margeRestante !== null ? ['icone' => $depasse ? 'triangle-alert' : 'scale', 'valeur' => unit_fmt('mass', abs($margeRestante), 1), 'texte' => $depasse ? __('de dépassement') : __('de marge restante')] : null,
            ['icone' => 'package-check', 'valeur' => (int)$resume['nbPesees'] . ' / ' . (int)$resume['nbActives'], 'texte' => __('pièces pesées'), 'pct' => $resume['nbActives'] > 0 ? (int)round($resume['nbPesees'] / $resume['nbActives'] * 100) : 0],
        ])),
    ]); ?>

    <?php
                $lourdes = array_slice($plusLourdes, 0, 4);
                $partLourdes = $poidsAjoute > 0 ? (int)min(100, round(array_sum(array_column($lourdes, 'poids')) / $poidsAjoute * 100)) : 0;
                ?>
    <section class="card tile-tint span-5">
                    <div class="card-head"><h3><?= __h('Pièces les plus lourdes') ?></h3></div>
                    <?php if ($lourdes): ?>
                        <div class="stat stat-lg mt-3"><?= pct($partLourdes) ?></div>
                        <p class="mas-lourdes-sous"><?= h(_nf('du poids ajouté dans cette pièce', 'du poids ajouté dans ces %d pièces', count($lourdes))) ?></p>
                        <ul class="mas-lourdes-liste">
                            <?php foreach ($lourdes as $k => $l): ?>
                                <li>
                                    <div class="mas-lourdes-ligne row-split">
                                        <span class="mas-lourdes-nom truncate"><?= h($l['nom']) ?></span>
                                        <strong><?= $poidsAffiche($l['poids']) ?></strong>
                                    </div>
                                    <div class="bar bar-lg mas-lourdes-barre<?= $k === 0 ? ' is-top' : '' ?>" role="img" aria-label="<?= h(pct((int)round($l['poids'] / $maxLourde * 100))) ?>"><span class="bar-fill" style="width:<?= round($l['poids'] / $maxLourde * 100, 1) ?>%"></span></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted"><?= __("Aucune pièce avec un poids renseigné pour l'instant.") ?></p>
                    <?php endif; ?>
                </section>

    <div class="page-top-col span-4">
            <section class="card mas-equilibre">
                <div class="card-head"><h3><?= __h('Équilibre') ?></h3></div>
                <?php View::partial('masses/_equilibre_mini', ['equilibre' => $equilibre]); ?>
            </section>
        <section class="card mas-reste">
                        <div class="card-head"><h3><?= __h('À compléter') ?></h3></div>
                        <?php if ($resume['nbACompleter'] > 0): ?>
                            <div class="stat stat-xl mt-3"><?= (int)$resume['nbACompleter'] ?></div>
                            <p class="mas-reste-sous"><?= h(_nf('pièce sans poids ou sans zone', 'pièces sans poids ou sans zone', $resume['nbACompleter'])) ?></p>
                            <div class="mas-reste-avancement">
                                <div class="mas-reste-tete row-split"><span><?= __h('Renseignées') ?></span><strong><?= $resume['nbActives'] - $resume['nbACompleter'] ?> / <?= (int)$resume['nbActives'] ?></strong></div>
                                <div class="bar bar-md" role="img" aria-label="<?= h(pct($pctRenseignees)) ?>"><div class="bar-fill" style="width:<?= $pctRenseignees ?>%"></div></div>
                            </div>
                            <a href="?onglet=a-completer" class="btn btn-primary mas-reste-cta"><?= __h('Compléter les pièces') ?> <?= icon('chevron-right') ?></a>
                        <?php else: ?>
                            <p class="mas-reste-ok"><?= icon('check-circle') ?> <?= __h('Toutes les pièces sont renseignées.') ?></p>
                        <?php endif; ?>
                        <?php if ($resume['nbExclues'] > 0): ?>
                            <a href="?onglet=exclues" class="mas-reste-exclues"><?= h(_nf('%d pièce exclue du suivi', '%d pièces exclues du suivi', $resume['nbExclues'])) ?> <?= icon('chevron-right') ?></a>
                        <?php endif; ?>
                    </section>
    </div>
</div>
