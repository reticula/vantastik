<?php
/** @var bool $demoDataExists */
/** @var array $demoDataCounts */
/** @var array $carburants */
/** @var array $marques */
/** @var array $vehiculeCatalog */
/** @var array $vehiculeDimensions */
/** @var string $action */

$totalSlides = 8;
?>
<script>
window.VEHICULE_CATALOG = <?= json_encode($vehiculeCatalog) ?>;
window.GABARITS_ALL = <?= json_encode(GABARITS) ?>;
window.VEHICULE_DIMENSIONS = <?= json_encode($vehiculeDimensions) ?>;
</script>
<div class="onboarding-shell">
    <div class="onboarding-card">
        <div class="onboarding-brand">
            <?= app_logo('vertical') ?>
        </div>

        <ol class="onboarding-progress" id="onboarding-progress">
            <?php for ($i = 1; $i <= $totalSlides; $i++): ?>
                <li class="onboarding-dot <?= $i === 1 ? 'is-active' : '' ?>" data-index="<?= $i - 1 ?>"></li>
            <?php endfor; ?>
        </ol>

        <div class="onboarding-slides" id="onboarding-slides">
            <section class="onboarding-slide is-active" data-slide="1">
                <div class="onboarding-icon"><?= icon('sparkles') ?></div>
                <h1><?= __('Bienvenue !') ?></h1>
                <p class="onboarding-lead"><?= __('Avant de plonger dans le chantier, configurons les bases de votre van. Ces infos alimentent le tableau de bord (charge utile disponible, identité du véhicule) et vous seront utiles pour vos démarches (assurance, contrôle technique...). Vous pourrez ajouter d\'autres véhicules plus tard depuis la barre du haut.') ?></p>
            </section>

            <section class="onboarding-slide" data-slide="2">
                <h2><?= __('Par où commencer ?') ?></h2>
                <?php if (!$demoDataExists): ?>
                    <p class="text-muted"><?= __('Vous pouvez découvrir l\'application avec un van d\'exemple déjà rempli (phases, tâches, budget, livraisons) — il restera séparé de vos propres véhicules et pourra être supprimé à tout moment. Ou passez directement à la création de votre van.') ?></p>
                    <form method="post" action="/parametres/demo/charger">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="retour" value="/vehicule/nouveau?onboarding=1#slide-2">
                        <button type="submit" class="btn btn-primary"><?= icon('package') ?> <?= __('Découvrir avec un van d\'exemple') ?></button>
                    </form>
                <?php else: ?>
                    <?php
                    $demoResume = implode(', ', [
                        _nf('%d phase', '%d phases', (int)$demoDataCounts['phases']),
                        _nf('%d tâche', '%d tâches', (int)$demoDataCounts['tasks']),
                        _nf('%d pièce', '%d pièces', (int)$demoDataCounts['pieces']),
                        _nf('%d livraison', '%d livraisons', (int)$demoDataCounts['livraisons']),
                        _nf('%d photo', '%d photos', (int)($demoDataCounts['photos'] ?? 0)),
                        _nf('%d signet', '%d signets', (int)($demoDataCounts['signets'] ?? 0)),
                    ]);
                    ?>
                    <p class="text-muted">
                        <?= __f('Le van d\'exemple « Bertha » est déjà chargé (%s). Vous pouvez l\'explorer, ou l\'effacer si vous ne voulez garder que votre propre van.', $demoResume) ?>
                    </p>
                    <form method="post" action="/parametres/demo/supprimer"
                          data-confirm="<?= __('Supprimer le van d\'exemple et tout son chantier ? Cette action est irréversible.') ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="retour" value="/vehicule/nouveau?onboarding=1#slide-2">
                        <button type="submit" class="btn btn-danger"><?= icon('trash-2') ?> <?= __('Effacer le van d\'exemple') ?></button>
                    </form>
                <?php endif; ?>
            </section>

            <form method="post" action="<?= h($action) ?>" id="vehicule-form" enctype="multipart/form-data">
                <?= Csrf::field() ?>

                <section class="onboarding-slide" data-slide="3">
                    <h2><?= __('Créez votre van : identité') ?></h2>
                    <div class="field">
                        <label for="photo"><?= __('Photo du véhicule') ?></label>
                        <input type="file" id="photo" name="photo" accept="image/png,image/jpeg,image/webp">
                        <span class="field-hint"><?= __('JPEG, PNG ou WebP, 5 Mo maximum.') ?></span>
                    </div>
                    <div class="field">
                        <label for="nom_van"><?= __('Nom du van') ?> <span class="field-hint"><?= __('(le petit nom que vous lui donnez)') ?></span></label>
                        <input type="text" id="nom_van" name="nom_van" placeholder="<?= __h('ex. Bertha, Nomade, Le Combi…') ?>">
                    </div>
                    <div class="form-grid cols-2">
                        <div class="field" data-autocomplete-field>
                            <label for="marque"><?= __('Marque') ?></label>
                            <select id="marque" name="marque" data-placeholder="<?= __h('Rechercher une marque…') ?>" data-logos="<?= h(json_encode(marque_logos(), JSON_UNESCAPED_SLASHES)) ?>">
                                <option value="">—</option>
                                <?php foreach ($marques as $m): ?>
                                    <option value="<?= h($m) ?>"><?= h($m) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field" data-autocomplete-field>
                            <label for="modele"><?= __('Modèle') ?></label>
                            <input type="text" id="modele" name="modele" placeholder="<?= __h('ex. Transporter T6') ?>">
                        </div>
                        <div class="field" data-autocomplete-field>
                            <label for="gabarit"><?= __('Gabarit') ?> <span class="field-hint"><?= __('longueur/hauteur') ?></span></label>
                            <input type="text" id="gabarit" name="gabarit" placeholder="<?= __h('ex. L2H2') ?>">
                            <span class="field-hint" id="gabarit-dimensions"></span>
                        </div>
                        <div class="field" data-autocomplete-field>
                            <label for="motorisation"><?= __('Motorisation') ?></label>
                            <input type="text" id="motorisation" name="motorisation" placeholder="<?= __h('ex. 2.0 TDI 150 ch') ?>">
                        </div>
                        <div class="field">
                            <label for="carburant"><?= __('Carburant') ?></label>
                            <select id="carburant" name="carburant">
                                <option value="">—</option>
                                <?php foreach ($carburants as $c): ?>
                                    <option value="<?= h($c) ?>"><?= h(__($c)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </section>

                <section class="onboarding-slide" data-slide="4">
                    <h2><?= __('Créez votre van : identification') ?></h2>
                    <div class="field">
                        <label for="numero_chassis"><?= __('Numéro de châssis (VIN)') ?></label>
                        <input type="text" id="numero_chassis" name="numero_chassis" maxlength="17" style="text-transform:uppercase"
                               pattern="[A-HJ-NPR-Za-hj-npr-z0-9]{17}" title="<?= __h('17 caractères, lettres et chiffres, sans I, O ni Q') ?>"
                               placeholder="<?= __h('17 caractères') ?>">
                        <span class="field-hint" id="vin-hint"><?= __('Décodage local (pays / constructeur), sans aucun service externe.') ?></span>
                    </div>
                    <div class="vf-inline-2">
                        <div class="field">
                            <label for="plaque_immatriculation"><?= __('Plaque') ?></label>
                            <input type="text" id="plaque_immatriculation" name="plaque_immatriculation" placeholder="AA-123-AA"
                                   pattern="[A-Za-z]{2}[\s\-]?[0-9]{3}[\s\-]?[A-Za-z]{2}" title="<?= __h('Format SIV, ex. AB-123-CD') ?>">
                            <span class="field-hint"><?= __('Format SIV (ex. AB-123-CD) — saisie manuelle, données SIV non publiques.') ?></span>
                        </div>
                        <div class="field">
                            <label for="date_premiere_immatriculation"><?= __('1re mise en circulation') ?></label>
                            <input type="date" id="date_premiere_immatriculation" name="date_premiere_immatriculation" max="<?= h(date('Y-m-d')) ?>">
                        </div>
                    </div>
                </section>

                <section class="onboarding-slide" data-slide="5">
                    <h2><?= __('Créez votre van : achat') ?></h2>
                    <div class="field">
                        <label for="date_achat"><?= __('Date d\'achat') ?></label>
                        <input type="date" id="date_achat" name="date_achat" max="<?= h(date('Y-m-d')) ?>">
                    </div>
                    <div class="vf-inline-2">
                        <div class="field">
                            <label for="prix_achat"><?= __('Prix d\'achat (€)') ?></label>
                            <input type="number" step="0.01" id="prix_achat" name="prix_achat">
                        </div>
                        <div class="field">
                            <label for="kilometrage_achat"><?= __('Kilométrage à l\'achat') ?><?= Units::imperial() ? ' (' . unit_label('distance') . ')' : '' ?></label>
                            <input type="number" id="kilometrage_achat" name="kilometrage_achat"<?= Units::imperial() ? ' step="any"' : '' ?>>
                        </div>
                    </div>
                </section>

                <section class="onboarding-slide" data-slide="6">
                    <h2><?= __('Créez votre van : poids et charge utile') ?></h2>
                    <p class="field-hint mt-0"><?= __('Utile pour ne pas dépasser le PTAC une fois l\'aménagement terminé. Si vous avez saisi le VIN à l\'étape précédente, vous retrouverez ces valeurs sur la carte grise (cases F.2 et G).') ?></p>
                    <div class="vf-inline-2">
                        <div class="field">
                            <label for="ptac_kg"><?= __f('PTAC (%s)', unit_label('mass')) ?> <span class="field-hint"><?= __('poids total autorisé en charge, carte grise case F.2') ?></span></label>
                            <input type="number" id="ptac_kg" name="ptac_kg"<?= Units::imperial() ? ' step="any"' : '' ?> data-charge-input>
                        </div>
                        <div class="field">
                            <label for="poids_vide_kg"><?= __f('Poids à vide (%s)', unit_label('mass')) ?> <span class="field-hint"><?= __('tare, carte grise case G') ?></span></label>
                            <input type="number" id="poids_vide_kg" name="poids_vide_kg"<?= Units::imperial() ? ' step="any"' : '' ?> data-charge-input>
                        </div>
                    </div>
                    <div class="field">
                        <label><?= __('Charge utile disponible') ?></label>
                        <input type="text" id="charge-utile-output" value="—" disabled>
                    </div>
                </section>

                <section class="onboarding-slide" data-slide="7">
                    <div class="onboarding-icon"><?= icon('clipboard-check') ?></div>
                    <h2><?= __('Homologation VASP') ?></h2>
                    <p class="text-muted"><?= __('Si vous transformez ce véhicule en autocaravane (réception à titre isolé auprès de la DREAL), l\'application peut suivre la check-list des points à préparer : dossier, aménagement, gaz, électricité, masses… Ce n\'est utile que si votre van est concerné : vous pourrez l\'activer ou la désactiver à tout moment dans la fiche du véhicule.') ?></p>
                    <div class="field">
                        <label class="toggle-switch">
                            <input type="checkbox" id="homologation_active" name="homologation_active" value="1">
                            <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                            <span class="toggle-switch-label">&nbsp;<?= __('Activer le suivi d\'homologation pour ce van') ?></span>
                        </label>
                    </div>
                </section>

                <section class="onboarding-slide" data-slide="8">
                    <h2><?= __('Notes') ?></h2>
                    <div class="field">
                        <label for="notes"><?= __('Notes') ?> <span class="field-hint"><?= __('(optionnel)') ?></span></label>
                        <textarea id="notes" name="notes" placeholder="<?= __h('Tout ce que vous voulez garder en tête sur ce van…') ?>"></textarea>
                    </div>
                </section>
            </form>
        </div>

        <div class="onboarding-footer">
            <button type="submit" class="onboarding-skip" id="onboarding-skip" form="vehicule-form" formnovalidate>
                <?= __('Passer pour l\'instant, je remplirai plus tard') ?>
            </button>
            <div class="onboarding-footer-nav">
                <button type="button" class="btn" id="onboarding-back"><?= __('Précédent') ?></button>
                <button type="button" class="btn btn-primary" id="onboarding-next"><?= __('Suivant') ?></button>
                <button type="submit" class="btn btn-primary" id="onboarding-submit" form="vehicule-form" style="display:none"><?= __('Enregistrer et continuer') ?></button>
            </div>
        </div>
    </div>
</div>
