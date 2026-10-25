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

<div class="toolbar<?= !empty($vehicule) ? ' toolbar-split' : '' ?>">
    <h1><?= icon('van') ?> <?= empty($vehicule) ? __('Ajouter un véhicule') : __f('Le profil de %s', h($vehicule['nom_van'] ?: $vehicule['marque'] ?: __('ce véhicule'))) ?></h1>
    <?php if (!empty($vehicule)): ?>
        <h1 class="vf-side-title-desktop"><?= icon('gauge') ?> <?= __('Suivi du kilométrage') ?></h1>
    <?php endif; ?>
</div>

<div class="vf-page-wrap<?= !empty($vehicule) ? ' vf-page-split' : '' ?>">
<div class="<?= !empty($vehicule) ? 'vf-page-main' : '' ?>">
<form method="post" action="<?= h($action) ?>" class="vehicule-form" id="vehicule-form" enctype="multipart/form-data">
    <?= Csrf::field() ?>

    <div class="card">
    <div class="vf-identite-row">
        <div class="field">
            <label for="photo"><?= __('Photo du véhicule') ?></label>
            <?php if (!empty($vehicule['photo'])): ?>
                <div class="vehicule-photo-preview">
                    <img src="<?= h($vehicule['photo']) ?>" alt="<?= __h('Photo du véhicule') ?>">
                </div>
                <button type="submit" form="delete-photo-form" class="text-link-danger" style="margin:.4rem 0"><?= icon('trash-2') ?> <?= __('Supprimer la photo actuelle') ?></button>
            <?php endif; ?>
            <input type="file" id="photo" name="photo" accept="image/png,image/jpeg,image/webp">
            <span class="field-hint"><?= __('JPEG, PNG ou WebP, 5 Mo maximum.') ?></span>
        </div>
        <div class="vf-identite-fields">
        <h3 class="mt-0"><?= __('Caractéristiques') ?></h3>
        <div class="vf-identite-fields-grid">
        <div class="vf-col">
            <div class="field">
                <label for="nom_van"><?= __('Nom du van') ?> <span class="field-hint"><?= __('(le petit nom que vous lui donnez)') ?></span></label>
                <input type="text" id="nom_van" name="nom_van" placeholder="<?= __h('ex. Bertha, Nomade, Le Combi…') ?>" value="<?= h($vehicule['nom_van'] ?? '') ?>">
            </div>
            <div class="field" data-autocomplete-field>
                <label for="marque"><?= __('Marque') ?></label>
                <select id="marque" name="marque" data-placeholder="<?= __h('Rechercher une marque…') ?>">
                    <option value="">—</option>
                    <?php foreach ($marques as $m): ?>
                        <option value="<?= h($m) ?>" <?= ($vehicule['marque'] ?? '') === $m ? 'selected' : '' ?>><?= h($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" data-autocomplete-field>
                <label for="modele"><?= __('Modèle') ?></label>
                <input type="text" id="modele" name="modele" placeholder="<?= __h('ex. Transporter T6') ?>" value="<?= h($vehicule['modele'] ?? '') ?>">
            </div>
        </div>
        <div class="vf-gabarit-notes-pair">
            <div class="vf-col">
                <div class="field" data-autocomplete-field>
                    <label for="gabarit"><?= __('Gabarit') ?> <span class="field-hint"><?= __('longueur/hauteur') ?></span></label>
                    <input type="text" id="gabarit" name="gabarit" placeholder="<?= __h('ex. L2H2') ?>" value="<?= h($vehicule['gabarit'] ?? '') ?>">
                </div>
                <div class="field" data-autocomplete-field>
                    <label for="motorisation"><?= __('Motorisation') ?></label>
                    <input type="text" id="motorisation" name="motorisation" placeholder="<?= __h('ex. 2.0 TDI 150 ch') ?>" value="<?= h($vehicule['motorisation'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="carburant"><?= __('Carburant') ?></label>
                    <select id="carburant" name="carburant">
                        <option value="">—</option>
                        <?php $carburantActuel = (string)($vehicule['carburant'] ?? ''); // reconnu par clé : « Essence » comme « Gasoline » ?>
                        <?php foreach ($carburants as $c): ?>
                            <option value="<?= h($c) ?>" <?= $c === $carburantActuel || (Vocab::key($c) !== null && Vocab::is($carburantActuel, Vocab::key($c))) ? 'selected' : '' ?>><?= h(__($c)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="vf-col">
                <div class="field vf-notes-field">
                    <label for="notes"><?= __('Notes') ?></label>
                    <textarea id="notes" name="notes"><?= h($vehicule['notes'] ?? '') ?></textarea>
                </div>
                <div class="field vf-homologation-field">
                    <label for="homologation_active"><?= __('Homologation VASP') ?></label>
                    <label class="toggle-switch">
                        <input type="checkbox" id="homologation_active" name="homologation_active" value="1" <?= !empty($vehicule['homologation_active']) ? 'checked' : '' ?>>
                        <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                    </label>
                    <span class="field-hint"><?= __('Active la check-list de réception (VASP « autocaravane ») pour ce véhicule : page Homologation, menu et tableau de bord.') ?></span>
                </div>
            </div>
        </div>
        </div>
        </div>
    </div>
    </div>

    <div class="card" id="fiche-technique-card" hidden>
        <h3 class="mt-0"><?= __('Fiche technique constructeur') ?></h3>
        <p class="field-hint"><?= __('Valeurs officielles connues pour ce modèle et ce gabarit — à titre indicatif.') ?></p>
        <div class="kpi-grid" id="fiche-technique-grid"></div>
    </div>

    <div class="card vf-three-col">
        <div class="vf-col">
            <h3 class="mt-0"><?= __('Identification') ?></h3>
            <div class="field">
                <label for="numero_chassis"><?= __('Numéro de châssis (VIN)') ?></label>
                <input type="text" id="numero_chassis" name="numero_chassis" maxlength="17" class="input-mono" style="text-transform:uppercase"
                       pattern="[A-HJ-NPR-Za-hj-npr-z0-9]{17}" title="<?= __h('17 caractères, lettres et chiffres, sans I, O ni Q') ?>"
                       placeholder="<?= __h('17 caractères') ?>" value="<?= h($vehicule['numero_chassis'] ?? '') ?>">
                <span class="field-hint" id="vin-hint"></span>
            </div>
            <div class="vf-plaque-date-row">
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
            </div>
        </div>
        <div class="vf-col">
            <h3 class="mt-0"><?= __('Achat') ?></h3>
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
        </div>
        <div class="vf-col">
            <h3 class="mt-0"><?= __('Poids & charge utile') ?></h3>
            <div class="field">
                <label for="ptac_kg"><?= __f('PTAC (%s)', unit_label('mass')) ?> <span class="field-hint"><?= __('poids total autorisé en charge, carte grise case F.2') ?></span></label>
                <input type="number" id="ptac_kg" name="ptac_kg"<?= Units::imperial() ? ' step="any"' : '' ?> data-charge-input value="<?= h(isset($vehicule['ptac_kg']) ? (string)round(unit_val('mass', $vehicule['ptac_kg'])) : '') ?>">
            </div>
            <div class="field">
                <label for="poids_vide_kg"><?= __f('Poids à vide (%s)', unit_label('mass')) ?> <span class="field-hint"><?= __('tare, carte grise case G') ?></span></label>
                <input type="number" id="poids_vide_kg" name="poids_vide_kg"<?= Units::imperial() ? ' step="any"' : '' ?> data-charge-input value="<?= h(isset($vehicule['poids_vide_kg']) ? (string)round(unit_val('mass', $vehicule['poids_vide_kg'])) : '') ?>">
            </div>
            <div class="field">
                <label><?= __('Charge utile disponible') ?></label>
                <input type="text" id="charge-utile-output" value="—" disabled>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-lg"><?= __('Enregistrer') ?></button>
        <?php if (!empty($vehicule)): ?>
            <?php if ($peutSupprimer): ?>
                <button type="button" class="btn btn-danger btn-lg" style="margin-left:auto" data-open-popover="confirm-delete-vehicule"><?= __('Supprimer ce véhicule') ?></button>
            <?php endif; ?>
        <?php else: ?>
            <a href="/" class="btn btn-lg"><?= __('Annuler') ?></a>
        <?php endif; ?>
    </div>
</form>

</div>
<?php if (!empty($vehicule)): ?>
<div class="vf-page-side">
    <h1 class="vf-side-title-mobile"><?= icon('gauge') ?> <?= __('Suivi du kilométrage') ?></h1>
    <form method="post" action="/vehicule/<?= $vehicule['id'] ?>/kilometrage" class="card vf-col">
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
            <button type="submit" class="btn btn-primary btn-sm"><?= __('Ajouter le relevé') ?></button>
        </div>
    </form>

    <?php if (empty($kilometrages)): ?>
        <p class="text-muted"><?= __('Aucun relevé pour l\'instant.') ?></p>
    <?php else: ?>
        <div class="card">
        <div class="table-scroll">
        <table>
            <thead><tr><th class="date-col"><?= __('Date') ?></th><th><?= ucfirst(unit_label('distance')) ?></th><th><?= __('Notes') ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach (array_reverse($kilometrages) as $k): ?>
                <?php $estAchat = ($k['id'] ?? null) === null; ?>
                <tr<?= $estAchat ? ' class="text-muted"' : '' ?>>
                    <td><?= french_date($k['date_releve']) ?></td>
                    <td><?= format_number(unit_val('distance', $k['kilometrage']), 0) ?></td>
                    <td class="text-muted"><?= h($k['notes'] ?? '') ?></td>
                    <td class="row-actions">
                        <?php if (!$estAchat): ?>
                        <form method="post" action="/kilometrage/<?= $k['id'] ?>/delete" data-confirm="<?= __f('Supprimer ce relevé du %s ?', french_date($k['date_releve'])) ?>">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-sm btn-icon" title="<?= __h('Supprimer ce relevé') ?>" aria-label="<?= __h('Supprimer ce relevé') ?>"><?= icon('trash-2') ?></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>
</div>

<?php if (!empty($vehicule) && $peutSupprimer): ?>
<form id="delete-vehicule-form" method="post" action="/vehicule/<?= (int)$vehicule['id'] ?>/delete">
    <?= Csrf::field() ?>
</form>

<dialog id="confirm-delete-vehicule" class="popover">
    <div class="popover-header">
        <h3><?= __('Supprimer ce véhicule ?') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body" data-confirm-word="<?= h(_x('supprimer', 'mot à saisir pour confirmer')) ?>">
        <p>
            <?= __f('Le véhicule « %s » et tout son chantier (phases, tâches, pièces & coûts, livraisons, galerie photo) seront supprimés définitivement.', h($vehicule['nom_van'] ?: $vehicule['marque'] ?: __('ce véhicule'))) ?>
            <?php if (empty($estDernierVehicule)): ?>
                <?= __('Cette action est irréversible.') ?>
            <?php else: ?>
                <?= __('<strong>C\'est votre dernier véhicule</strong> : après la suppression, vous repartirez de l\'écran de bienvenue pour en créer un nouveau. Cette action est irréversible.') ?>
            <?php endif; ?>
        </p>
        <div class="field">
            <label for="confirm-delete-input"><?= __f('Tape « <strong>%s</strong> » pour confirmer', h(_x('supprimer', 'mot à saisir pour confirmer'))) ?></label>
            <input type="text" id="confirm-delete-input" data-confirm-input autocomplete="off">
        </div>
        <div class="form-actions">
            <button type="submit" form="delete-vehicule-form" class="btn btn-danger" data-confirm-submit disabled><?= __('Supprimer définitivement') ?></button>
            <button type="button" class="btn" data-close-popover><?= __('Annuler') ?></button>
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
