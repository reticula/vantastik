<?php
/** @var array|null $piece */
/** @var array $categories */
/** @var array $statuts */
/** @var string $action */
/** @var bool $cancelPopover */
$piece = $piece ?? [];
$cancelPopover = $cancelPopover ?? false;
$isNew = empty($piece['id']);
// Distingue les formulaires "nouvelle pièce" les uns des autres (popover d'ajout par catégorie,
// une par catégorie affichée) : sans ça, tous partageraient l'id "piece-new" et les attributs
// id/for des champs entreraient en collision dans le DOM (plusieurs popovers restent présents,
// même fermées).
$uid = !empty($piece['id']) ? 'piece-' . $piece['id']
    : (!empty($piece['categorie_id']) ? 'piece-cat-' . $piece['categorie_id'] : 'piece-new');
$selectedZones = array_filter(array_map('trim', explode(',', (string)($piece['zones_masse'] ?? ''))));

// Poids actif par défaut (voir categorie_sans_poids() dans helpers.php) : pour une
// pièce déjà enregistrée, l'état sauvegardé (poids_exclu) prévaut toujours — une catégorie
// "sans poids" changée après coup ne doit pas réinitialiser un poids déjà saisi à l'ouverture du
// formulaire. Pour une nouvelle pièce (y compris pré-catégorisée via "+ Ajouter" depuis une
// catégorie précise), la catégorie sélectionnée suggère l'état de départ ; app.js réajuste ensuite
// ce même défaut si l'utilisateur change de catégorie, et le toggle reste modifiable dans tous les cas.
$categorieNomsById = array_column($categories, 'nom', 'id');
$categorieNomActuelle = $categorieNomsById[(int)($piece['categorie_id'] ?? 0)] ?? null;
// Catégories par défaut reconnues par clé de vocabulaire (Vocab) : un nom français ou anglais convient ;
// une catégorie créée par l'utilisateur (clé null) n'est dans aucune de ces listes.
$categorieSansPoids = $categorieNomActuelle !== null && categorie_sans_poids($categorieNomActuelle);
$poidsActif = $isNew ? !$categorieSansPoids : empty($piece['poids_exclu']);
// Champ "Consommation (W)" : visible seulement pour les catégories électriques/électroniques (voir
// categorie_conso_w() dans helpers.php) — app.js réapplique ce même critère au changement de
// catégorie, sur le nom affiché par chaque <option> (voir data-conso-w ci-dessous).
$categorieAvecConsoW = $categorieNomActuelle !== null && categorie_conso_w($categorieNomActuelle);
?>
<form method="post" action="<?= h($action) ?>" class="piece-form">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
    <div class="piece-form-body">
        <div class="piece-form-main">
            <?php if ($isNew): ?>
            <div class="piece-extraction-box">
                <p class="field-hint"><?= __("Collez l'URL de la fiche produit pour tenter de préremplir les infos ci dessous :") ?></p>
                <div class="piece-extraction-layout">
                    <div class="piece-extraction-main">
                        <div class="piece-extraction-row">
                            <input type="url" class="piece-extraction-url" placeholder="<?= __h('https://exemple.com/produit') ?>">
                            <button type="button" class="btn btn-sm piece-extraction-analyser"><?= __h('Analyser') ?></button>
                        </div>
                        <p class="piece-fournisseur-status field-hint" aria-live="polite"></p>
                    </div>
                    <div class="piece-bookmarklet-box" hidden>
                        <p class="field-hint"><?= __('Certains sites bloquent la récupération automatique (Amazon, Leroy Merlin…). Glissez ce bouton dans votre barre de favoris, puis cliquez dessus <strong>depuis la page du produit</strong> :') ?></p>
                        <a href="<?= h(piece_bookmarklet_href()) ?>" class="btn btn-sm piece-bookmarklet"
                           onclick="alert('<?= h(addslashes(__('Faites glisser ce bouton dans votre barre de favoris plutôt que de cliquer dessus ici.'))) ?>'); return false;">
                            <?= icon('bookmark') ?> <?= __h('+ Ajouter à Pièces') ?>

                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <div class="field">
                <label for="nom-<?= $uid ?>"><?= __h('Pièce / matériau') ?></label>
                <input type="text" id="nom-<?= $uid ?>" name="nom" required value="<?= h($piece['nom'] ?? '') ?>">
            </div>
            <div class="field-trio">
            <div class="field">
                <label for="categorie_id-<?= $uid ?>"><?= __h('Catégorie') ?></label>
                <select id="categorie_id-<?= $uid ?>" name="categorie_id" required>
                    <option value="" disabled <?= empty($piece['categorie_id']) ? 'selected' : '' ?>>— <?= __h('Aucune') ?> —</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" data-sans-poids="<?= categorie_sans_poids($c['nom']) ? '1' : '0' ?>" data-conso-w="<?= categorie_conso_w($c['nom']) ? '1' : '0' ?>" <?= (int)($piece['categorie_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= h(__($c['nom'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="fournisseur-<?= $uid ?>"><?= __h('Fournisseur') ?></label>
                <input type="text" id="fournisseur-<?= $uid ?>" name="fournisseur" placeholder="<?= __h('Nom ou URL de la fiche produit') ?>" value="<?= h($piece['fournisseur'] ?? '') ?>">
                <span class="field-hint"><?= __("Vous pouvez coller directement l'URL de la fiche produit — elle s'affichera en lien cliquable.") ?></span>
            </div>
            <div class="field">
                <label for="statut-<?= $uid ?>"><?= __h('Statut') ?></label>
                <select id="statut-<?= $uid ?>" name="statut">
                    <?php foreach (array_keys($statuts) as $valeur): ?>
                        <option value="<?= h($valeur) ?>" <?= ($piece['statut'] ?? Vocab::stored(db(), 'statut_piece', 'to_plan')) === $valeur ? 'selected' : '' ?>><?= h(__((string)$valeur)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            </div>
            <div class="field-quad">
            <div class="field">
                <label for="quantite-<?= $uid ?>"><?= __h('Quantité') ?></label>
                <input type="number" step="any" min="0" id="quantite-<?= $uid ?>" name="quantite" value="<?= h((string)($piece['quantite'] ?? 1)) ?>">
            </div>
            <div class="field">
                <label for="cout_unit_prevu-<?= $uid ?>"><?= __h('Coût unitaire prévu (€)') ?></label>
                <input type="number" step="0.01" id="cout_unit_prevu-<?= $uid ?>" name="cout_unit_prevu" value="<?= h((string)($piece['cout_unit_prevu'] ?? 0)) ?>">
            </div>
            <div class="field">
                <label for="cout_unit_reel-<?= $uid ?>"><?= __h('Coût unitaire réel (€)') ?></label>
                <input type="number" step="0.01" id="cout_unit_reel-<?= $uid ?>" name="cout_unit_reel" value="<?= h((string)($piece['cout_unit_reel'] ?? '')) ?>">
            </div>
            <div class="field">
                <label for="paye-<?= $uid ?>"><?= __h('Payé ?') ?></label>
                <label class="toggle-switch">
                    <input type="checkbox" id="paye-<?= $uid ?>" name="paye" value="1" <?= !empty($piece['paye']) ? 'checked' : '' ?>>
                    <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                </label>
            </div>
            </div>
            <div class="field" data-conso-w-field <?= $categorieAvecConsoW ? '' : 'hidden' ?>>
                <label for="conso_w-<?= $uid ?>"><?= __h('Consommation (W)') ?></label>
                <div class="input-with-suffix">
                    <input type="number" step="1" min="0" class="input-conso-w" id="conso_w-<?= $uid ?>" name="conso_w" placeholder="<?= __h('Consommation') ?>" value="<?= h((string)($piece['conso_w'] ?? '')) ?>">
                    <span class="input-suffix">W</span>
                </div>
            </div>
        </div>
        <div class="piece-form-van">
            <label class="piece-form-van-title"><?= __h('Poids et emplacement dans le van') ?></label>
            <div class="van-location-layout">
                <div class="van-location-fields">
                    <div class="field">
                        <div class="poids-field-row">
                            <label class="toggle-switch" title="<?= __("Suivre le poids et l'emplacement de cette pièce") ?>">
                                <input type="checkbox" id="poids_actif-<?= $uid ?>" name="poids_actif" value="1" aria-label="<?= __h('Suivre le poids de cette pièce') ?>" <?= $poidsActif ? 'checked' : '' ?>>
                                <span class="toggle-switch-track"><span class="toggle-switch-thumb"><?= icon('weight-off', 'icon-poids-off') ?><?= icon('weight', 'icon-poids-on') ?></span></span>
                            </label>
                            <div class="input-with-suffix">
                                <input type="number" step="0.1" min="0" class="input-poids" id="poids_unitaire_kg-<?= $uid ?>" name="poids_unitaire_kg" placeholder="<?= __h('Poids unitaire') ?>" value="<?= h($poidsActif ? (Units::imperial() ? unit_input('mass', $piece['poids_unitaire_kg'] ?? null) : (string)($piece['poids_unitaire_kg'] ?? '')) : '0') ?>" <?= $poidsActif ? '' : 'disabled' ?>>
                                <span class="input-suffix"><?= h(unit_label('mass')) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="van-location-schema">
                    <?= van_schema_picker($selectedZones, !$poidsActif) ?>
                    <span class="field-hint"><?= __h('Cochez une ou plusieurs zones (vu de dessus) ; si plusieurs sont cochées, le poids est réparti également entre elles.') ?></span>
                </div>
            </div>
        </div>
    </div>
    <div class="field">
        <label for="notes-<?= $uid ?>"><?= __h('Notes') ?></label>
        <textarea id="notes-<?= $uid ?>" name="notes"><?= h($piece['notes'] ?? '') ?></textarea>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <?php else: ?>
            <a href="/pieces" class="btn"><?= __h('Annuler') ?></a>
        <?php endif; ?>
        <?php if (!$isNew): ?>
            <?php /* Formulaire de suppression séparé (pas de <form> imbriqué) : le bouton s'y rattache par l'attribut form. */ ?>
            <button type="submit" form="delete-<?= $uid ?>" class="btn btn-sm btn-danger form-actions-end"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
        <?php endif; ?>
    </div>
</form>
<?php if (!$isNew): ?>
<form id="delete-<?= $uid ?>" method="post" action="/pieces/<?= (int)$piece['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer « %s » ?', $piece['nom'] ?? '')) ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
</form>
<?php endif; ?>
