<?php
/** @var array $vehicule */
/** @var bool $peutSupprimer */
/** @var bool $estDernierVehicule */
/** @var array $carburants */
/** @var array $marques */
/** @var array $vehiculeCatalog */
/** @var array $vehiculeDimensions */
/** @var string $action */
?>
<script>
window.VEHICULE_CATALOG = <?= json_encode($vehiculeCatalog) ?>;
window.GABARITS_ALL = <?= json_encode(GABARITS) ?>;
window.VEHICULE_DIMENSIONS = <?= json_encode($vehiculeDimensions) ?>;
</script>

<div class="toolbar">
    <h1><?= icon('van') ?> <?= empty($vehicule) ? __('Ajouter un véhicule') : __f('Le profil de %s', h($vehicule['nom_van'] ?: $vehicule['marque'] ?: __('ce véhicule'))) ?></h1>
</div>

<?php $enEdition = !empty($vehicule); ?>
<?php if ($enEdition): ?>
<div class="tabs">
    <a href="#profil" data-tab="profil" title="<?= __h('Profil') ?>"><?= icon('id-card') ?> <span class="tab-label"><?= __h('Profil') ?></span></a>
    <a href="#fiche" data-tab="fiche" title="<?= __h('Fiche constructeur') ?>"><?= icon('pencil-ruler') ?> <span class="tab-label"><?= __h('Fiche constructeur') ?></span></a>
    <a href="#kilometrage" data-tab="kilometrage" title="<?= __h('Suivi kilométrique') ?>"><?= icon('gauge') ?> <span class="tab-label"><?= __h('Suivi kilométrique') ?></span></a>
</div>
<?php endif; ?>

<div class="vf-page-wrap"<?= $enEdition ? ' data-tab-panel="profil"' : '' ?>>
<div class="vf-page-main">
<form method="post" action="<?= h($action) ?>" class="vehicule-form" id="vehicule-form" enctype="multipart/form-data">
    <?= Csrf::field() ?>

    <?php /* Profil : photo et caractéristiques en haut, puis identification, achat et poids / charge utile en trois tuiles. */ ?>
    <div class="page-top pf-haut">
        <section class="card pf-photo">
            <div class="pf-photo-cadre" id="pf-photo-cadre">
                <?php if (!empty($vehicule['photo'])): ?>
                    <button type="button" class="pf-photo-zoom" data-open-popover="photo-vehicule-zoom" title="<?= __h('Agrandir la photo') ?>"><img src="<?= h($vehicule['photo']) ?>" alt="<?= __h('Photo du véhicule') ?>"></button>
                <?php else: ?>
                    <span class="pf-photo-vide"><?= icon('image') ?> <span><?= __h('Ajoutez une photo de votre van') ?></span></span>
                <?php endif; ?>
                <div class="pf-photo-actions"><label class="pf-photo-bouton" for="photo"><?= icon('upload') ?> <span><?= !empty($vehicule['photo']) ? __h('Changer la photo') : __h('Ajouter une photo') ?></span></label>
                <?php if ($enEdition && !empty($galeriePhotos)): ?><button type="button" class="pf-photo-bouton" data-open-popover="photo-vehicule-galerie"><?= icon('image') ?> <span><?= __h('Choisir dans la galerie') ?></span></button><?php endif; ?></div>
            </div>
            <input type="file" id="photo" name="photo" accept="image/png,image/jpeg,image/webp" class="pf-photo-input">
            <?php if ($enEdition && !empty($galeriePhotos)): ?>
                <input type="hidden" name="photo_galerie" id="photo_galerie" value="">
            <?php endif; ?>
            <div class="pf-photo-pied">
                <span class="field-hint"><?= __('JPEG, PNG ou WebP, 5 Mo maximum.') ?></span>
                <?php if (!empty($vehicule['photo'])): ?>
                    <button type="submit" form="delete-photo-form" class="text-link-danger"><?= icon('trash-2') ?> <?= __('Suppr. la photo actuelle') ?></button>
                <?php endif; ?>
            </div>
        </section>

        <section class="card pf-identite">
            <h3 class="pf-titre sec-titre"><span class="sec-titre-icone"><?= icon('van') ?></span> <?= __('Caractéristiques') ?></h3>
            <div class="pf-grille">
                <div class="field pf-c3">
                    <label for="nom_van"><?= __('Nom du van') ?> <span class="field-hint"><?= __('(le petit nom que vous lui donnez)') ?></span></label>
                    <input type="text" id="nom_van" name="nom_van" placeholder="<?= __h('ex. Bertha, Nomade, Le Combi…') ?>" value="<?= h($vehicule['nom_van'] ?? '') ?>">
                </div>
                <div class="pf-c3 pf-homologation">
                    <label class="form-toggle" for="homologation_active">
                        <span class="form-toggle-icon"><?= icon('shield-check') ?></span>
                        <span class="form-toggle-text"><?= __('Homologation VASP') ?></span>
                        <span class="toggle-switch">
                            <input type="checkbox" id="homologation_active" name="homologation_active" value="1" <?= !empty($vehicule['homologation_active']) ? 'checked' : '' ?>>
                            <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                        </span>
                    </label>
                    <span class="field-hint"><?= __('Active la check-list de réception (VASP « autocaravane ») pour ce véhicule : page Homologation, menu et tableau de bord.') ?></span>
                </div>
                <div class="field pf-c3" data-autocomplete-field>
                    <label for="marque"><?= __('Marque') ?></label>
                    <select id="marque" name="marque" data-placeholder="<?= __h('Rechercher une marque…') ?>" data-logos="<?= h(json_encode(marque_logos(), JSON_UNESCAPED_SLASHES)) ?>">
                        <option value="">—</option>
                        <?php foreach ($marques as $m): ?>
                            <option value="<?= h($m) ?>" <?= ($vehicule['marque'] ?? '') === $m ? 'selected' : '' ?>><?= h($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field pf-c3" data-autocomplete-field>
                    <label for="modele"><?= __('Modèle') ?></label>
                    <input type="text" id="modele" name="modele" placeholder="<?= __h('ex. Transporter T6') ?>" value="<?= h($vehicule['modele'] ?? '') ?>">
                </div>
                <div class="field pf-c2" data-autocomplete-field>
                    <label for="gabarit"><?= __('Gabarit') ?> <span class="field-hint"><?= __('longueur/hauteur') ?></span></label>
                    <input type="text" id="gabarit" name="gabarit" placeholder="<?= __h('ex. L2H1') ?>" value="<?= h($vehicule['gabarit'] ?? '') ?>">
                </div>
                <div class="field pf-c2">
                    <label for="carburant"><?= __('Carburant') ?></label>
                    <select id="carburant" name="carburant">
                        <option value="">—</option>
                        <?php $carburantActuel = (string)($vehicule['carburant'] ?? ''); // reconnu par clé : « Essence » comme « Gasoline » ?>
                        <?php foreach ($carburants as $c): ?>
                            <option value="<?= h($c) ?>" <?= $c === $carburantActuel || (Vocab::key($c) !== null && Vocab::is($carburantActuel, Vocab::key($c))) ? 'selected' : '' ?>><?= h(__($c)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field pf-c2" data-autocomplete-field>
                    <label for="motorisation"><?= __('Motorisation') ?></label>
                    <input type="text" id="motorisation" name="motorisation" placeholder="<?= __h('ex. 2.0 TDI 150 ch') ?>" value="<?= h($vehicule['motorisation'] ?? '') ?>">
                </div>
            </div>
        </section>

        <section class="card pf-notes">
            <h3 class="pf-titre sec-titre"><span class="sec-titre-icone"><?= icon('pencil') ?></span> <?= __('Notes') ?></h3>
            <textarea id="notes" name="notes" aria-label="<?= __h('Notes') ?>"><?= h($vehicule['notes'] ?? '') ?></textarea>
        </section>
    </div>

    <?php
        // La fiche technique (remplie par app.js) a sa propre colonne, entre le formulaire et le suivi
        // du kilométrage, quand il y en a un ; sinon (création d'un véhicule) elle reste dans le formulaire.
        ob_start();
    ?>
    <div class="card vf-fiche-card" id="fiche-technique-card" hidden>
        <div class="fc-entete">
            <span class="marque-logo fc-logo" id="fiche-technique-logo" aria-hidden="true" hidden></span>
            <div>
                <h3 class="mt-0"><?= __('Fiche technique constructeur') ?></h3>
                <p class="fc-identite" id="fiche-technique-id"></p>
                <p class="field-hint fc-indicatif"><?= __('Valeurs officielles connues pour ce modèle et ce gabarit — à titre indicatif.') ?></p>
            </div>
        </div>
        <div class="fc-grille" id="fiche-technique-grid"></div>
    </div>
    <?php $ficheTechniqueHtml = ob_get_clean(); ?>
    <?php if (empty($vehicule)): ?>
        <?php /* Création : pas de fiche dans le formulaire (elle vit dans l'onglet « Fiche constructeur » une fois le véhicule enregistré) ; un message prévient
                 quand le modèle est connu (rempli par assets/app.js d'après marque / modèle / gabarit). */ ?>
        <div class="vf-info" id="fiche-technique-info" role="status" aria-live="polite" hidden>
            <span class="vf-info-icone"><?= icon('pencil-ruler') ?></span>
            <div class="vf-info-corps">
                <strong><?= __h('Nous connaissons ce modèle') ?></strong>
                <p><?= __h("Sa fiche technique constructeur (zone de chargement, portes, volume utile…) sera disponible dans l'onglet « Fiche constructeur » dès que le véhicule sera enregistré.") ?></p>
                <ul class="vf-info-chiffres" id="fiche-technique-info-chiffres"></ul>
            </div>
        </div>
    <?php endif; ?>

    <div class="page-top pf-bas">
        <section class="card pf-ident">
            <h3 class="pf-titre sec-titre"><span class="sec-titre-icone"><?= icon('shield-check') ?></span> <?= __('Identification') ?></h3>
            <div class="field">
                <label for="numero_chassis"><?= __('Numéro de châssis (VIN)') ?></label>
                <input type="text" id="numero_chassis" name="numero_chassis" maxlength="17" class="input-mono vehicule-vin"
                       pattern="[A-HJ-NPR-Za-hj-npr-z0-9]{17}" title="<?= __h('17 caractères, lettres et chiffres, sans I, O ni Q') ?>"
                       placeholder="<?= __h('17 caractères') ?>" value="<?= h($vehicule['numero_chassis'] ?? '') ?>">
                <span class="field-hint" id="vin-hint"></span>
            </div>
            <div class="field">
                <label for="plaque_immatriculation"><?= __('Plaque') ?></label>
                <div class="plaque-wrap">
                    <span class="plaque-band plaque-band-left" aria-hidden="true"><?= plaque_band_svg() ?></span>
                    <input type="text" id="plaque_immatriculation" name="plaque_immatriculation" class="plaque-input" placeholder="AA-123-BB"
                           pattern="[A-Za-z]{2}[\s\-]?[0-9]{3}[\s\-]?[A-Za-z]{2}" title="<?= __h('Format SIV, ex. AB-123-CD') ?>"
                           value="<?= h($vehicule['plaque_immatriculation'] ?? '') ?>">
                    <span class="plaque-band plaque-band-right" aria-hidden="true"></span>
                </div>
            </div>
            <div class="field">
                <label for="date_premiere_immatriculation"><?= __('1re mise en circulation') ?></label>
                <input type="date" id="date_premiere_immatriculation" name="date_premiere_immatriculation"
                       max="<?= h(date('Y-m-d')) ?>" value="<?= h($vehicule['date_premiere_immatriculation'] ?? '') ?>">
            </div>
        </section>

        <section class="card pf-achat">
            <h3 class="pf-titre sec-titre"><span class="sec-titre-icone"><?= icon('euro') ?></span> <?= __('Achat') ?></h3>
            <div class="field">
                <label for="date_achat"><?= __('Date d\'achat') ?></label>
                <input type="date" id="date_achat" name="date_achat"
                       max="<?= h(date('Y-m-d')) ?>" value="<?= h($vehicule['date_achat'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="prix_achat"><?= __('Prix d\'achat (€)') ?></label>
                <input type="number" step="0.01" id="prix_achat" name="prix_achat" value="<?= h((string)($vehicule['prix_achat'] ?? '')) ?>">
            </div>
            <div class="field">
                <label for="kilometrage_achat"><?= __('Kilométrage à l\'achat') ?><?= Units::imperial() ? ' (' . unit_label('distance') . ')' : '' ?></label>
                <input type="number" id="kilometrage_achat" name="kilometrage_achat"<?= Units::imperial() ? ' step="any"' : '' ?> value="<?= h(unit_input('distance', $vehicule['kilometrage_achat'] ?? null, 1)) ?>">
            </div>
        </section>

        <section class="card pf-poids">
            <h3 class="pf-titre sec-titre"><span class="sec-titre-icone"><?= icon('weight') ?></span> <?= __('Poids & charge utile') ?></h3>
            <div class="pf-poids-corps">
                <div class="pf-jauge" aria-live="polite">
                    <svg class="progress-gauge pf-gauge" id="charge-utile-gauge" viewBox="0 0 140 80" role="img" aria-label="<?= __h('Charge utile disponible') ?>">
                        <path class="progress-gauge-track" d="M16 70 A54 54 0 0 1 124 70" pathLength="100"/>
                        <path class="progress-gauge-arc" d="M16 70 A54 54 0 0 1 124 70" pathLength="100"/>
                        <text class="progress-gauge-value" x="70" y="68"><tspan id="charge-utile-pct">—</tspan><tspan class="progress-gauge-pct" dx="1.5">%</tspan></text>
                    </svg>
                    <div class="pf-jauge-legende"><strong class="stat stat-lg" id="charge-utile-chiffre">—</strong><span><?= __h('Charge utile disponible') ?></span></div>
                </div>
                <input type="text" id="charge-utile-output" value="—" disabled hidden>
                <div class="pf-poids-champs">
                    <div class="field">
                        <label for="ptac_kg"><?= __f('PTAC (%s)', unit_label('mass')) ?> <span class="field-hint"><?= __('poids total autorisé en charge, carte grise case F.2') ?></span></label>
                        <input type="number" id="ptac_kg" name="ptac_kg"<?= Units::imperial() ? ' step="any"' : '' ?> data-charge-input value="<?= h(isset($vehicule['ptac_kg']) ? (string)round(unit_val('mass', $vehicule['ptac_kg'])) : '') ?>">
                    </div>
                    <div class="field">
                        <label for="poids_vide_kg"><?= __f('Poids à vide (%s)', unit_label('mass')) ?> <span class="field-hint"><?= __('tare, carte grise case G') ?></span></label>
                        <input type="number" id="poids_vide_kg" name="poids_vide_kg"<?= Units::imperial() ? ' step="any"' : '' ?> data-charge-input value="<?= h(isset($vehicule['poids_vide_kg']) ? (string)round(unit_val('mass', $vehicule['poids_vide_kg'])) : '') ?>">
                    </div>
                </div>
            </div>
        </section>
    </div>

    <?php /* Actions : pilule flottante en bas à droite, comme la barre de navigation de la frise des tâches (.float-bar[data-gantt-nav]). */ ?>
    <div class="form-actions float-bar" role="toolbar" aria-label="<?= __h('Actions') ?>" data-bulle="<?= __h("Enregistrez ou annulez vos modifications ici") ?>" data-bulle-cote="droite" data-bulle-cle="vehicule-fiche">
        <button type="submit" class="float-btn is-primary"><?= icon('save') ?> <span><?= __('Enregistrer') ?></span></button>
        <?php if (!empty($vehicule)): ?>
            <?php if ($peutSupprimer): ?>
                <span class="float-bar-sep"></span>
                <button type="button" class="float-btn is-danger" data-open-popover="confirm-delete-vehicule" title="<?= __h('Supprimer ce véhicule') ?>"><?= icon('trash-2') ?> <span><?= __('Supprimer') ?></span></button>
            <?php endif; ?>
        <?php else: ?>
            <span class="float-bar-sep"></span>
            <a href="/" class="float-btn"><?= icon('x-circle') ?> <span><?= __('Annuler') ?></span></a>
        <?php endif; ?>
    </div>
</form>

</div>
</div>

<?php if ($enEdition): ?>
<?php /* Fiche constructeur : lecture seule, remplie par assets/app.js d'après marque / modèle / gabarit du formulaire (même quand il n'est pas affiché). */ ?>
<div class="vf-fiche-panneau" data-tab-panel="fiche">
    <?= $ficheTechniqueHtml ?>
    <div class="card vf-fiche-vide">
        <h3 class="mt-0"><?= __('Fiche technique constructeur') ?></h3>
        <p class="text-muted"><?= __("Aucune fiche technique connue pour ce modèle et ce gabarit. Renseignez la marque, le modèle et le gabarit dans l'onglet Profil.") ?></p>
    </div>
</div>

<?php
    // Suivi kilométrique : repères calculés sur les relevés (le point « achat » en tête, quand il existe), du plus ancien au plus récent.
    $releves = array_values($kilometrages ?? []);
    $dernierReleve = $releves ? $releves[count($releves) - 1] : null;
    // Point de départ des repères : l'achat quand il est renseigné (relevé sans identifiant), sinon le premier relevé.
    $depart = null;
    foreach ($releves as $r) {
        if (($r['id'] ?? null) === null) {
            $depart = $r;
            break;
        }
    }
    $depuisAchat = $depart !== null;
    $depart ??= $releves[0] ?? null;
    $comparable = $depart && $dernierReleve && $depart !== $dernierReleve && $dernierReleve['date_releve'] > $depart['date_releve'];
    $parcouru = $comparable ? (float)$dernierReleve['kilometrage'] - (float)$depart['kilometrage'] : null;
    $jours = $comparable ? (int)(new DateTimeImmutable($depart['date_releve']))->diff(new DateTimeImmutable($dernierReleve['date_releve']))->days : 0;
    $parMois = ($parcouru !== null && $jours >= 30) ? $parcouru / $jours * 30.44 : null;
    $premierReleve = $depart;
    $fmtKm = fn(float $v): string => format_number(unit_val('distance', $v), 0) . ' ' . unit_label('distance');
    // Écart avec le relevé précédent, calculé une fois (ordre chronologique) puis affiché du plus récent au plus ancien.
    $lignes = [];
    foreach ($releves as $i => $k) {
        $lignes[] = $k + ['ecart' => $i > 0 ? (float)$k['kilometrage'] - (float)$releves[$i - 1]['kilometrage'] : null];
    }
    $lignes = array_reverse($lignes);
?>
<div class="vk-panneau" data-tab-panel="kilometrage">
    <?php View::partial('_ajout_flottant', ['id' => 'ajouter-releve', 'label' => __('Ajouter un relevé'), 'bulle' => __("Ajoutez un relevé d'un clic, ici")]); ?>

    <div class="layout vk-corps">
        <section class="card vk-historique">
            <div class="card-head"><h3><?= __h('Historique des relevés') ?> <span class="tab-n"><?= count($releves) ?></span></h3></div>
            <?php if (!$lignes): ?>
                <p class="text-muted"><?= __("Aucun relevé pour l'instant.") ?></p>
            <?php else: ?>
                <div class="table-scroll">
                <table class="vk-table" id="vk-table">
                    <thead><tr><th class="date-col"><?= __h('Date') ?></th><th class="num"><?= h(ucfirst(unit_label('distance'))) ?></th><th class="num"><?= __h('Écart') ?></th><th><?= __h('Notes') ?></th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($lignes as $k): ?>
                        <?php $estAchat = ($k['id'] ?? null) === null; ?>
                        <tr<?= $estAchat ? ' class="text-muted"' : '' ?>>
                            <td><?= french_date($k['date_releve']) ?></td>
                            <td class="num"><strong><?= format_number(unit_val('distance', $k['kilometrage']), 0) ?></strong></td>
                            <td class="num text-muted"><?= $k['ecart'] !== null ? '+' . format_number(unit_val('distance', $k['ecart']), 0) : '—' ?></td>
                            <td class="text-muted"><?= $estAchat ? __h('Achat') : h($k['notes'] ?? '') ?></td>
                            <td class="row-actions">
                                <?php if (!$estAchat): ?>
                                <div class="kebab">
                                    <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
                                    <div class="kebab-menu">
                                        <button type="button" class="kebab-item" data-open-popover="edit-releve-<?= (int)$k['id'] ?>"><?= icon('pencil') ?> <?= __h('Modifier') ?></button>
                                        <form method="post" action="/kilometrage/<?= $k['id'] ?>/delete" data-confirm="<?= __f('Supprimer ce relevé du %s ?', french_date($k['date_releve'])) ?>">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
                                        </form>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <button type="button" class="btn vk-plus" id="vk-plus" hidden><?= __h('Afficher plus') ?></button>
            <?php endif; ?>
        </section>

        <div class="vk-droite">
    <div class="page-top vk-top">
        <section class="card vk-actuel">
            <div class="card-head"><h3><?= __h('Kilométrage actuel') ?></h3></div>
            <div class="stat stat-xl mt-3"><?= $dernierReleve ? h($fmtKm((float)$dernierReleve['kilometrage'])) : '—' ?></div>
            <p class="vk-sous"><?= $dernierReleve ? h(__f('au %s', french_date($dernierReleve['date_releve']))) : h(__("Aucun relevé pour l'instant.")) ?></p>
        </section>
        <section class="card vk-parcouru">
            <div class="card-head"><h3><?= $depuisAchat ? __h("Depuis l'achat") : __h('Depuis le premier relevé') ?></h3></div>
            <div class="stat stat-xl mt-3"><?= $parcouru !== null ? '+' . h($fmtKm($parcouru)) : '—' ?></div>
            <p class="vk-sous"><?= $premierReleve && $parcouru !== null ? h(__f('depuis le %s (%s)', french_date($premierReleve['date_releve']), $fmtKm((float)$premierReleve['kilometrage']))) : '&nbsp;' ?></p>
        </section>
        <section class="card vk-rythme">
            <div class="card-head"><h3><?= __h('Rythme') ?></h3></div>
            <div class="stat stat-xl mt-3"><?= $parMois !== null ? '≈ ' . h(format_number(unit_val('distance', $parMois), 0)) . ' <small>' . h(unit_label('distance')) . '/' . h(__('mois')) . '</small>' : '—' ?></div>
            <p class="vk-sous"><?= $parMois !== null ? h(_nf('sur %d jour', 'sur %d jours', $jours)) : h(__("Disponible dès que deux relevés sont espacés d'un mois.")) ?></p>
        </section>
    </div>

        <section class="card vk-courbe">
            <div class="card-head"><h3><?= __h('Évolution du kilométrage') ?></h3></div>
            <?= str_replace('<svg class="chart-svg"', '<svg preserveAspectRatio="xMidYMin meet" class="chart-svg"', Charts::mileageLine($kilometrages ?? [], $projectionKilometrage ?? null, $vehicule['date_achat'] ?? null, 640, 300)) ?>
            <?php if (!empty($projectionKilometrage)): ?>
                <?php
                    $kmParAn = __f('%s/an', unit_fmt('distance', $projectionKilometrage['km_par_an'], 0));
                    $kmCible = unit_fmt('distance', $projectionKilometrage['cible']['km'], 0);
                    $dateCible = format_date($projectionKilometrage['cible']['date']);
                ?>
                <p class="field-hint">
                    <?= !empty($vehicule['date_achat'])
                        ? __f('Projection à un an (%1$s en moyenne depuis l\'achat) : environ <strong>%2$s</strong> au %3$s.', h($kmParAn), h($kmCible), h($dateCible))
                        : __f('Projection à un an (%1$s en moyenne depuis le premier relevé) : environ <strong>%2$s</strong> au %3$s.', h($kmParAn), h($kmCible), h($dateCible)) ?>
                </p>
            <?php elseif (count($kilometrages ?? []) >= 2): ?>
                <p class="field-hint"><?= __h('Pas assez de relevés après la date d\'achat pour calculer une projection fiable.') ?></p>
            <?php endif; ?>
        </section>
        </div>
    </div>
</div>

<?php foreach ($lignes as $k): if (($k['id'] ?? null) === null) continue; ?>
<dialog id="edit-releve-<?= (int)$k['id'] ?>" class="popover">
    <div class="popover-header">
        <h3><?= __h('Modifier le relevé') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <form method="post" action="/kilometrage/<?= (int)$k['id'] ?>" class="vf-col">
            <?= Csrf::field() ?>
            <div class="vf-inline-2">
                <div class="field">
                    <label for="km-date-<?= (int)$k['id'] ?>"><?= __('Date') ?></label>
                    <input type="date" id="km-date-<?= (int)$k['id'] ?>" name="date_releve" required max="<?= h(date('Y-m-d')) ?>" value="<?= h($k['date_releve']) ?>">
                </div>
                <div class="field">
                    <label for="km-km-<?= (int)$k['id'] ?>"><?= __('Kilométrage') ?><?= Units::imperial() ? ' (' . unit_label('distance') . ')' : '' ?></label>
                    <input type="number" id="km-km-<?= (int)$k['id'] ?>" name="kilometrage" min="0"<?= Units::imperial() ? ' step="any"' : '' ?> required value="<?= h(unit_input('distance', $k['kilometrage'], 1)) ?>">
                </div>
            </div>
            <div class="field">
                <label for="km-notes-<?= (int)$k['id'] ?>"><?= __('Notes') ?> <span class="field-hint"><?= __('(optionnel)') ?></span></label>
                <input type="text" id="km-notes-<?= (int)$k['id'] ?>" name="notes" maxlength="255" value="<?= h($k['notes'] ?? '') ?>">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
                <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
            </div>
        </form>
    </div>
</dialog>
<?php endforeach; ?>

<dialog id="ajouter-releve" class="popover">
    <div class="popover-header">
        <h3><?= __h('Nouveau relevé') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
            <form method="post" action="/vehicule/<?= $vehicule['id'] ?>/kilometrage" class="vf-col">
                <?= Csrf::field() ?>
                <div class="vf-inline-2">
<div class="field">
                    <label for="km-date_releve"><?= __('Date') ?></label>
                    <input type="date" id="km-date_releve" name="date_releve" required
                           max="<?= h(date('Y-m-d')) ?>" value="<?= h(date('Y-m-d')) ?>">
                </div>
                <div class="field">
                    <label for="km-kilometrage"><?= __('Kilométrage') ?><?= Units::imperial() ? ' (' . unit_label('distance') . ')' : '' ?></label>
                    <input type="number" id="km-kilometrage" name="kilometrage" min="0"<?= Units::imperial() ? ' step="any"' : '' ?> required>
                </div>
                </div>
                <div class="field">
                    <label for="km-notes"><?= __('Notes') ?> <span class="field-hint"><?= __('(optionnel)') ?></span></label>
                    <input type="text" id="km-notes" name="notes" maxlength="255">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= __h('Ajouter') ?></button>
                    <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
                </div>
            </form>
    </div>
</dialog>
<script>
(function () {
    var table = document.getElementById('vk-table'), plus = document.getElementById('vk-plus');
    if (!table || !plus) return;
    var rows = Array.prototype.slice.call(table.tBodies[0].rows), shown = 0, lot = 8;
    function afficher(n) {
        shown = Math.min(rows.length, shown + n);
        rows.forEach(function (r, i) { r.hidden = i >= shown; });
        plus.hidden = shown >= rows.length;
    }
    var etendu = false, corps = table.closest('.vk-corps');
    function init() {
        if (!table.offsetParent) return;
        corps.style.minHeight = Math.max(420, window.innerHeight - corps.getBoundingClientRect().top - 24) + 'px';
        if (etendu) return;
        var h = rows[0] ? rows[0].getBoundingClientRect().height || 44 : 44;
        var haut = table.getBoundingClientRect().top;
        var lotCalcule = Math.max(6, Math.floor((window.innerHeight - haut - 90) / h));
        if (haut > window.innerHeight) return;
        lot = lotCalcule; shown = 0; afficher(lot);
    }
    plus.addEventListener('click', function () { etendu = true; afficher(lot); });
    window.addEventListener('hashchange', function () { setTimeout(init, 50); });
    window.addEventListener('load', function () { setTimeout(init, 100); });
    window.addEventListener('resize', init);
    setTimeout(init, 50);
})();
</script><?php endif; ?>

<?php if (!empty($vehicule) && $peutSupprimer): ?>
<form id="delete-vehicule-form" method="post" action="/vehicule/<?= (int)$vehicule['id'] ?>/delete">
    <?= Csrf::field() ?>
</form>

<dialog id="confirm-delete-vehicule" class="popover dlg-suppr">
    <div class="dlg-suppr-corps" data-confirm-word="<?= h(_x('oui', 'mot à saisir pour confirmer')) ?>">
        <button type="button" class="popover-close dlg-fermer" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        <span class="dlg-icone"><?= icon('trash-2') ?></span>
        <h3 class="dlg-titre"><?= __f('Supprimer « %s » ?', h($vehicule['nom_van'] ?: $vehicule['marque'] ?: __('ce véhicule'))) ?></h3>
        <p class="dlg-texte"><?= __h('Le véhicule et tout son chantier seront supprimés définitivement. Cette action est irréversible.') ?></p>
        <?php if (!empty($contenuSuppression)): ?>
            <ul class="dlg-contenu" aria-label="<?= __h('Ce qui sera supprimé') ?>">
                <?php foreach ($contenuSuppression as $c): ?>
                    <li><strong><?= (int)$c['nb'] ?></strong><span><?= h($c['libelle']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if (!empty($estDernierVehicule)): ?>
            <p class="dlg-alerte"><?= icon('alert-triangle') ?> <span><?= __("<strong>C'est votre dernier véhicule</strong> : après la suppression, vous repartirez de l'écran de bienvenue pour en créer un nouveau.") ?></span></p>
        <?php endif; ?>
        <div class="field dlg-saisie">
            <label for="confirm-delete-input"><?= __f('Tape « <strong>%s</strong> » pour confirmer', h(_x('oui', 'mot à saisir pour confirmer'))) ?></label>
            <input type="text" id="confirm-delete-input" data-confirm-input autocomplete="off" autocapitalize="off" spellcheck="false">
        </div>
        <div class="dlg-actions">
            <button type="button" class="btn" data-close-popover><?= __('Annuler') ?></button>
            <button type="submit" form="delete-vehicule-form" class="btn dlg-supprimer" data-confirm-submit disabled><?= icon('trash-2') ?> <?= __('Supprimer définitivement') ?></button>
        </div>
    </div>
</dialog>
<?php endif; ?>

<?php if (!empty($vehicule['photo'])): ?>
<form id="delete-photo-form" method="post" action="/vehicule/<?= (int)$vehicule['id'] ?>/photo/supprimer"
      data-confirm="<?= __('Supprimer la photo actuelle ?') ?>">
    <?= Csrf::field() ?>
</form>
<?php endif; ?>

<?php if ($enEdition && !empty($vehicule['photo'])): ?>
<dialog id="photo-vehicule-zoom" class="popover popover-lightbox lightbox-dark">
    <div class="popover-header">
        <h3><?= __h('Photo du véhicule') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="lightbox-body">
        <div class="lightbox-image-wrap"><img class="lightbox-image" src="<?= h($vehicule['photo']) ?>" alt="<?= __h('Photo du véhicule') ?>"></div>
    </div>
</dialog>
<?php endif; ?>

<?php if ($enEdition && !empty($galeriePhotos)): ?>
<dialog id="photo-vehicule-galerie" class="popover">
    <div class="popover-header">
        <h3><?= __h('Choisir une photo de la galerie') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <div class="pf-galerie-grille">
            <?php foreach ($galeriePhotos as $gp): ?>
                <button type="button" class="pf-galerie-vignette" data-galerie-id="<?= (int)$gp['id'] ?>" data-src="<?= h($gp['chemin']) ?>" title="<?= h($gp['legende'] ?? '') ?>">
                    <img src="<?= h($gp['miniature']) ?>" alt="<?= h($gp['legende'] ?? '') ?>" loading="lazy">
                </button>
            <?php endforeach; ?>
        </div>
        <p class="field-hint"><?= __h('La photo choisie sera copiée ; enregistrez le profil pour la valider.') ?></p>
    </div>
</dialog>
<script>
(function () {
    var dlg = document.getElementById('photo-vehicule-galerie');
    var champ = document.getElementById('photo_galerie');
    var cadre = document.getElementById('pf-photo-cadre');
    var fichier = document.getElementById('photo');
    if (!dlg || !champ || !cadre) return;
    dlg.querySelectorAll('[data-galerie-id]').forEach(function (b) {
        b.addEventListener('click', function () {
            champ.value = b.getAttribute('data-galerie-id');
            if (fichier) fichier.value = '';
            var img = cadre.querySelector('img');
            if (!img) {
                cadre.querySelectorAll('.pf-photo-vide').forEach(function (v) { v.hidden = true; });
                img = document.createElement('img');
                cadre.insertBefore(img, cadre.firstChild);
            }
            img.src = b.getAttribute('data-src');
            dlg.close();
        });
    });
    if (fichier) fichier.addEventListener('change', function () { champ.value = ''; });
})();
</script>
<?php endif; ?>
