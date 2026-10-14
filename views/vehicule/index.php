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
    <h1><?= icon('van') ?> <?= empty($vehicule) ? 'Ajouter un véhicule' : 'Le profil de ' . h($vehicule['nom_van'] ?: $vehicule['marque'] ?: 'ce véhicule') ?></h1>
    <?php if (!empty($vehicule)): ?>
        <h1 class="vf-side-title-desktop"><?= icon('gauge') ?> Suivi du kilométrage</h1>
    <?php endif; ?>
</div>

<div class="vf-page-wrap<?= !empty($vehicule) ? ' vf-page-split' : '' ?>">
<div class="<?= !empty($vehicule) ? 'vf-page-main' : '' ?>">
<form method="post" action="<?= h($action) ?>" class="vehicule-form" id="vehicule-form" enctype="multipart/form-data">
    <?= Csrf::field() ?>

    <div class="card">
    <div class="vf-identite-row">
        <div class="field">
            <label for="photo">Photo du véhicule</label>
            <?php if (!empty($vehicule['photo'])): ?>
                <div class="vehicule-photo-preview">
                    <img src="<?= h($vehicule['photo']) ?>" alt="Photo du véhicule">
                </div>
                <button type="submit" form="delete-photo-form" class="text-link-danger" style="margin:.4rem 0"><?= icon('trash-2') ?> Supprimer la photo actuelle</button>
            <?php endif; ?>
            <input type="file" id="photo" name="photo" accept="image/png,image/jpeg,image/webp">
            <span class="field-hint">JPEG, PNG ou WebP, 5 Mo maximum.</span>
        </div>
        <div class="vf-identite-fields">
        <h3 class="mt-0">Caractéristiques</h3>
        <div class="vf-identite-fields-grid">
        <div class="vf-col">
            <div class="field">
                <label for="nom_van">Nom du van <span class="field-hint">(le petit nom que vous lui donnez)</span></label>
                <input type="text" id="nom_van" name="nom_van" placeholder="ex. Bertha, Nomade, Le Combi…" value="<?= h($vehicule['nom_van'] ?? '') ?>">
            </div>
            <div class="field" data-autocomplete-field>
                <label for="marque">Marque</label>
                <select id="marque" name="marque" data-placeholder="Rechercher une marque…">
                    <option value="">—</option>
                    <?php foreach ($marques as $m): ?>
                        <option value="<?= h($m) ?>" <?= ($vehicule['marque'] ?? '') === $m ? 'selected' : '' ?>><?= h($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" data-autocomplete-field>
                <label for="modele">Modèle</label>
                <input type="text" id="modele" name="modele" placeholder="ex. Transporter T6" value="<?= h($vehicule['modele'] ?? '') ?>">
            </div>
        </div>
        <div class="vf-gabarit-notes-pair">
            <div class="vf-col">
                <div class="field" data-autocomplete-field>
                    <label for="gabarit">Gabarit <span class="field-hint">longueur/hauteur</span></label>
                    <input type="text" id="gabarit" name="gabarit" placeholder="ex. L2H2" value="<?= h($vehicule['gabarit'] ?? '') ?>">
                </div>
                <div class="field" data-autocomplete-field>
                    <label for="motorisation">Motorisation</label>
                    <input type="text" id="motorisation" name="motorisation" placeholder="ex. 2.0 TDI 150 ch" value="<?= h($vehicule['motorisation'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="carburant">Carburant</label>
                    <select id="carburant" name="carburant">
                        <option value="">—</option>
                        <?php foreach ($carburants as $c): ?>
                            <option value="<?= h($c) ?>" <?= ($vehicule['carburant'] ?? '') === $c ? 'selected' : '' ?>><?= h($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="vf-col">
                <div class="field vf-notes-field">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes"><?= h($vehicule['notes'] ?? '') ?></textarea>
                </div>
                <div class="field vf-homologation-field">
                    <label for="homologation_active">Homologation VASP</label>
                    <label class="toggle-switch">
                        <input type="checkbox" id="homologation_active" name="homologation_active" value="1" <?= !empty($vehicule['homologation_active']) ? 'checked' : '' ?>>
                        <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                    </label>
                    <span class="field-hint">Active la check-list de réception (VASP « autocaravane ») pour ce véhicule : page Homologation, menu et tableau de bord.</span>
                </div>
            </div>
        </div>
        </div>
        </div>
    </div>
    </div>

    <div class="card" id="fiche-technique-card" hidden>
        <h3 class="mt-0">Fiche technique constructeur</h3>
        <p class="field-hint">Valeurs officielles connues pour ce modèle et ce gabarit — à titre indicatif.</p>
        <div class="kpi-grid" id="fiche-technique-grid"></div>
    </div>

    <div class="card vf-three-col">
        <div class="vf-col">
            <h3 class="mt-0">Identification</h3>
            <div class="field">
                <label for="numero_chassis">Numéro de châssis (VIN)</label>
                <input type="text" id="numero_chassis" name="numero_chassis" maxlength="17" class="input-mono" style="text-transform:uppercase"
                       pattern="[A-HJ-NPR-Za-hj-npr-z0-9]{17}" title="17 caractères, lettres et chiffres, sans I, O ni Q"
                       placeholder="17 caractères" value="<?= h($vehicule['numero_chassis'] ?? '') ?>">
                <span class="field-hint" id="vin-hint"></span>
            </div>
            <div class="vf-plaque-date-row">
            <div class="field">
                <label for="plaque_immatriculation">Plaque</label>
                <div class="plaque-wrap">
                    <span class="plaque-band plaque-band-left" aria-hidden="true"><?= plaque_band_svg() ?></span>
                    <input type="text" id="plaque_immatriculation" name="plaque_immatriculation" class="plaque-input" placeholder="AA-123-BB"
                           pattern="[A-Za-z]{2}[\s\-]?[0-9]{3}[\s\-]?[A-Za-z]{2}" title="Format SIV, ex. AB-123-CD"
                           value="<?= h($vehicule['plaque_immatriculation'] ?? '') ?>">
                    <span class="plaque-band plaque-band-right" aria-hidden="true"></span>
                </div>
            </div>
            <div class="field">
                <label for="date_premiere_immatriculation">1re mise en circulation</label>
                <input type="date" id="date_premiere_immatriculation" name="date_premiere_immatriculation"
                       max="<?= h(date('Y-m-d')) ?>" value="<?= h($vehicule['date_premiere_immatriculation'] ?? '') ?>">
            </div>
            </div>
        </div>
        <div class="vf-col">
            <h3 class="mt-0">Achat</h3>
            <div class="field">
                <label for="date_achat">Date d'achat</label>
                <input type="date" id="date_achat" name="date_achat"
                       max="<?= h(date('Y-m-d')) ?>" value="<?= h($vehicule['date_achat'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="prix_achat">Prix d'achat (€)</label>
                <input type="number" step="0.01" id="prix_achat" name="prix_achat" value="<?= h((string)($vehicule['prix_achat'] ?? '')) ?>">
            </div>
            <div class="field">
                <label for="kilometrage_achat">Kilométrage à l'achat</label>
                <input type="number" id="kilometrage_achat" name="kilometrage_achat" value="<?= h((string)($vehicule['kilometrage_achat'] ?? '')) ?>">
            </div>
        </div>
        <div class="vf-col">
            <h3 class="mt-0">Poids & charge utile</h3>
            <div class="field">
                <label for="ptac_kg">PTAC (kg) <span class="field-hint">poids total autorisé en charge, carte grise case F.2</span></label>
                <input type="number" id="ptac_kg" name="ptac_kg" data-charge-input value="<?= h((string)($vehicule['ptac_kg'] ?? '')) ?>">
            </div>
            <div class="field">
                <label for="poids_vide_kg">Poids à vide (kg) <span class="field-hint">tare, carte grise case G</span></label>
                <input type="number" id="poids_vide_kg" name="poids_vide_kg" data-charge-input value="<?= h((string)($vehicule['poids_vide_kg'] ?? '')) ?>">
            </div>
            <div class="field">
                <label>Charge utile disponible</label>
                <input type="text" id="charge-utile-output" value="—" disabled>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-lg">Enregistrer</button>
        <?php if (!empty($vehicule)): ?>
            <?php if ($peutSupprimer): ?>
                <button type="button" class="btn btn-danger btn-lg" style="margin-left:auto" data-open-popover="confirm-delete-vehicule">Supprimer ce véhicule</button>
            <?php endif; ?>
        <?php else: ?>
            <a href="/" class="btn btn-lg">Annuler</a>
        <?php endif; ?>
    </div>
</form>

</div>
<?php if (!empty($vehicule)): ?>
<div class="vf-page-side">
    <h1 class="vf-side-title-mobile"><?= icon('gauge') ?> Suivi du kilométrage</h1>
    <form method="post" action="/vehicule/<?= $vehicule['id'] ?>/kilometrage" class="card vf-col">
        <?= Csrf::field() ?>
        <div class="vf-inline-2">
            <div class="field">
                <label for="km-date_releve">Date</label>
                <input type="date" id="km-date_releve" name="date_releve" required
                       max="<?= h(date('Y-m-d')) ?>" value="<?= h(date('Y-m-d')) ?>">
            </div>
            <div class="field">
                <label for="km-kilometrage">Kilométrage</label>
                <input type="number" id="km-kilometrage" name="kilometrage" min="0" required>
            </div>
        </div>
        <div class="field">
            <label for="km-notes">Notes <span class="field-hint">(optionnel)</span></label>
            <input type="text" id="km-notes" name="notes" maxlength="255">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-sm">Ajouter le relevé</button>
        </div>
    </form>

    <?php if (empty($kilometrages)): ?>
        <p class="text-muted">Aucun relevé pour l'instant.</p>
    <?php else: ?>
        <div class="card">
        <div class="table-scroll">
        <table>
            <thead><tr><th class="date-col">Date</th><th>Km</th><th>Notes</th><th></th></tr></thead>
            <tbody>
            <?php foreach (array_reverse($kilometrages) as $k): ?>
                <?php $estAchat = ($k['id'] ?? null) === null; ?>
                <tr<?= $estAchat ? ' class="text-muted"' : '' ?>>
                    <td><?= french_date($k['date_releve']) ?></td>
                    <td><?= number_format((float)$k['kilometrage'], 0, ',', ' ') ?></td>
                    <td class="text-muted"><?= h($k['notes'] ?? '') ?></td>
                    <td class="row-actions">
                        <?php if (!$estAchat): ?>
                        <form method="post" action="/kilometrage/<?= $k['id'] ?>/delete" data-confirm="Supprimer ce relevé du <?= french_date($k['date_releve']) ?> ?">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-sm btn-icon" title="Supprimer ce relevé" aria-label="Supprimer ce relevé"><?= icon('trash-2') ?></button>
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
        <h3>Supprimer ce véhicule ?</h3>
        <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body" data-confirm-word="supprimer">
        <p>
            Le véhicule « <?= h($vehicule['nom_van'] ?: $vehicule['marque'] ?: 'ce véhicule') ?> » et tout son chantier
            (phases, tâches, pièces & coûts, livraisons, galerie photo) seront supprimés définitivement.
            <?php if (empty($estDernierVehicule)): ?>
                Cette action est irréversible.
            <?php else: ?>
                <strong>C'est votre dernier véhicule</strong> : après la suppression, vous repartirez de l'écran de
                bienvenue pour en créer un nouveau. Cette action est irréversible.
            <?php endif; ?>
        </p>
        <div class="field">
            <label for="confirm-delete-input">Tape « <strong>supprimer</strong> » pour confirmer</label>
            <input type="text" id="confirm-delete-input" data-confirm-input autocomplete="off">
        </div>
        <div class="form-actions">
            <button type="submit" form="delete-vehicule-form" class="btn btn-danger" data-confirm-submit disabled>Supprimer définitivement</button>
            <button type="button" class="btn" data-close-popover>Annuler</button>
        </div>
    </div>
</dialog>
<?php endif; ?>

<?php if (!empty($vehicule['photo'])): ?>
<form id="delete-photo-form" method="post" action="/vehicule/<?= (int)$vehicule['id'] ?>/photo/supprimer"
      data-confirm="Supprimer la photo actuelle ?">
    <?= Csrf::field() ?>
</form>
<?php endif; ?>
