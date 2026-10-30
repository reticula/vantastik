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
    $sommeZones = fn(array $ids) => array_sum(array_map(fn($id) => $repartitionZones[$id] ?? 0.0, $ids));
    $totalZones = array_sum($repartitionZones);
    // Équilibre : pour chaque axe, position du centre de gravité (50 % = parfaitement centré) et verdict en clair.
    $totalEq = array_sum($repartitionZones);
    $axeEq = function (string $titre, array $a, ?array $milieu, array $b, array $cotes) use ($sommeZones, $totalEq): array {
        $va = $sommeZones($a[1]);
        $vm = $milieu ? $sommeZones($milieu[1]) : 0.0;
        $vb = $sommeZones($b[1]);
        $pos = $totalEq > 0 ? ($vb + $vm / 2) / $totalEq * 100 : 50.0;
        $ecart = abs($pos - 50);
        $cote = $pos > 50 ? $cotes[1] : $cotes[0];
        if ($totalEq <= 0) {
            [$verdict, $niveau] = [__('Aucun poids renseigné'), 'neutre'];
        } elseif ($ecart < 3) {
            [$verdict, $niveau] = [__('Bien équilibré'), 'ok'];
        } elseif ($ecart < 8) {
            [$verdict, $niveau] = [__f('Légèrement plus chargé %s', $cote), 'attention'];
        } else {
            [$verdict, $niveau] = [__f('Nettement plus chargé %s', $cote), 'alerte'];
        }
        return [
            'titre' => $titre, 'pos' => $pos, 'verdict' => $verdict, 'niveau' => $niveau,
            'bouts' => array_values(array_filter([[$a[0], $va], $milieu ? [$milieu[0], $vm] : null, [$b[0], $vb]])),
        ];
    };
    $axes = [
        $axeEq(__('Avant / arrière'), [_x('Avant', 'zone du van'), ['G1', 'C1', 'D1', 'G2', 'C2', 'D2']], null, [__('Arrière'), ['G3', 'C3', 'D3', 'G4', 'C4', 'D4']], [__("à l'avant"), __("à l'arrière")]),
        $axeEq(__('Gauche / droite'), [__('Gauche'), ['G1', 'G2', 'G3', 'G4']], [__('Centre'), ['C1', 'C2', 'C3', 'C4']], [__('Droite'), ['D1', 'D2', 'D3', 'D4']], [__('à gauche'), __('à droite')]),
    ];
    $plusLourdes = $resume['plusLourdes'];
    $maxLourde = max(1.0, ...array_column($plusLourdes ?: [['poids' => 1.0]], 'poids'));
    $pctRenseignees = $resume['nbActives'] > 0 ? (int)round(($resume['nbActives'] - $resume['nbACompleter']) / $resume['nbActives'] * 100) : 100;
    $pctUtilise = $chargeUtileDisponible !== null ? ($chargeUtileDisponible > 0 ? (int)round($poidsAjoute / $chargeUtileDisponible * 100) : 100) : 0;
    $depasse = $margeRestante !== null && $margeRestante < 0;
?>
<div class="mas-top">
    <section class="card mas-charge">
        <div class="card-head"><h3><?= __h('Charge utile') ?></h3></div>
        <div class="mas-charge-chiffre"><?= unit_fmt('mass', $poidsAjoute, 1) ?></div>
        <?php if ($chargeUtileDisponible !== null): ?>
            <p class="mas-charge-sous"><?= h(__f('ajoutés sur %s disponibles', Units::imperial() || I18n::lang() !== 'fr' ? unit_fmt('mass', $chargeUtileDisponible, 0) : $chargeUtileDisponible . ' kg')) ?></p>
            <div class="mas-charge-barre" role="img" aria-label="<?= h(pct($pctUtilise)) ?>">
                <div class="progress-track"><div class="progress-fill" style="width:<?= min(100, $pctUtilise) ?>%"></div></div>
                <span class="mas-charge-pct"><?= $pctUtilise ?><small><?= h(I18n::lang() === 'en' ? '%' : ' %') ?></small></span>
            </div>
            <dl class="mas-faits">
                <div class="<?= $depasse ? 'is-alerte' : '' ?>">
                    <dt><?= $depasse ? __h('Dépassement') : __h('Restant') ?></dt>
                    <dd><?= unit_fmt('mass', abs($margeRestante), 1) ?></dd>
                </div>
                <div><dt><?= __h('Pièces pesées') ?></dt><dd><?= (int)$resume['nbPesees'] ?> / <?= (int)$resume['nbActives'] ?></dd></div>
            </dl>
        <?php else: ?>
            <p class="mas-charge-sous"><?= h(__('Renseignez le PTAC et le poids à vide sur la fiche véhicule pour afficher la charge utile disponible.')) ?></p>
            <a href="/vehicule" class="mas-charge-lien"><?= __h('Ouvrir la fiche véhicule') ?> <?= icon('chevron-right') ?></a>
        <?php endif; ?>
    </section>

    <section class="card mas-lourdes">
        <div class="card-head"><h3><?= __h('Pièces les plus lourdes') ?></h3></div>
        <?php if ($plusLourdes): ?>
            <ul class="mas-lourdes-liste">
                <?php foreach ($plusLourdes as $l): ?>
                    <li>
                        <div class="mas-lourdes-ligne">
                            <span class="mas-lourdes-nom"><?= h($l['nom']) ?></span>
                            <strong><?= $poidsAffiche($l['poids']) ?></strong>
                        </div>
                        <div class="mas-jauge" role="img" aria-label="<?= h(pct((int)round($l['poids'] / $maxLourde * 100))) ?>"><span style="width:<?= round($l['poids'] / $maxLourde * 100, 1) ?>%;background:<?= h(couleur_hex_valide($l['categorie_couleur'] ?? null) ?? CATEGORIE_COULEUR_NEUTRE) ?>"></span></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted"><?= __("Aucune pièce avec un poids renseigné pour l'instant.") ?></p>
        <?php endif; ?>
    </section>

    <section class="card mas-reste">
        <div class="card-head"><h3><?= __h('À compléter') ?></h3></div>
        <?php if ($resume['nbACompleter'] > 0): ?>
            <div class="mas-reste-chiffre"><?= (int)$resume['nbACompleter'] ?></div>
            <p class="mas-reste-sous"><?= h(_nf('pièce sans poids ou sans zone', 'pièces sans poids ou sans zone', $resume['nbACompleter'])) ?></p>
            <div class="mas-reste-avancement">
                <div class="mas-reste-tete"><span><?= __h('Renseignées') ?></span><strong><?= $resume['nbActives'] - $resume['nbACompleter'] ?> / <?= (int)$resume['nbActives'] ?></strong></div>
                <div class="progress-track" role="img" aria-label="<?= h(pct($pctRenseignees)) ?>"><div class="progress-fill" style="width:<?= $pctRenseignees ?>%"></div></div>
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

<div class="mas-bas">
    <section class="card mas-schema-synthese">
        <div class="card-head">
            <h3><?= __h('Schéma du van') ?></h3>
            <form method="get" class="masses-passagers-toggle">
                <input type="hidden" name="onglet" value="synthese">
                <label class="tf-alerte masses-passagers-tuile">
                    <span class="tf-alerte-icone"><?= icon('users') ?></span>
                    <span class="tf-alerte-texte"><?= __f("Simuler 2 passagers à l'avant (+%s)", unit_fmt('mass', POIDS_PASSAGER_KG * 2, 0)) ?></span>
                    <span class="toggle-switch">
                        <input type="checkbox" name="passagers" value="1" <?= $simulerPassagers ? 'checked' : '' ?> onchange="this.form.submit()">
                        <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                    </span>
                </label>
            </form>
        </div>
        <?= Charts::vanSchemaWeights($repartitionZones, [], [], true) ?>
        <p class="field-hint mas-schema-aide"><?= __h('Plus une zone est foncée, plus elle est chargée.') ?> <?= __h('Le poids du conducteur est déjà compté dans le poids à vide.') ?></p>
    </section>

    <section class="card mas-equilibre">
        <div class="card-head"><h3><?= __h('Équilibre') ?></h3></div>
        <p class="mas-eq-aide"><?= __h('Où se concentre le poids dans le van.') ?></p>
        <?php foreach ($axes as $axe):
            $debut = min(50.0, $axe['pos']);
            $largeur = abs($axe['pos'] - 50);
        ?>
            <div class="mas-axe">
                <div class="mas-axe-titre"><?= h($axe['titre']) ?></div>
                <div class="mas-eq-piste" role="img" aria-label="<?= h($axe['verdict']) ?>">
                    <span class="mas-eq-ecart" style="left:<?= round($debut, 1) ?>%;width:<?= round($largeur, 1) ?>%"></span>
                    <span class="mas-eq-centre"></span>
                    <span class="mas-eq-repere is-<?= h($axe['niveau']) ?>" style="left:<?= round($axe['pos'], 1) ?>%"></span>
                </div>
                <div class="mas-eq-bouts">
                    <?php foreach ($axe['bouts'] as $k => [$etiquette, $v]): ?>
                        <div class="mas-eq-bout<?= $k === count($axe['bouts']) - 1 ? ' is-fin' : ($k > 0 ? ' is-milieu' : '') ?>">
                            <span><?= h($etiquette) ?></span>
                            <strong><?= $v > 0 ? unit_fmt('mass', $v, 1) : '—' ?></strong>
                            <small><?= $totalEq > 0 ? pct(round($v / $totalEq * 100)) : '—' ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="mas-eq-verdict is-<?= h($axe['niveau']) ?>"><?= h($axe['verdict']) ?></p>
            </div>
        <?php endforeach; ?>
    </section>
</div>
