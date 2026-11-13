<?php
/** @var array|null $piece */
/** @var array $categories */
/** @var array $statuts */
/** @var string $action */
/** @var bool $cancelPopover */
/** @var int|null $livraisonId livraison liée à la pièce (lien « Voir la livraison » sous le titre) */
$piece = $piece ?? [];
$livraisonId = $livraisonId ?? null;
$cancelPopover = $cancelPopover ?? false;
$isNew = empty($piece['id']);
// Mode « poids seul » (popover de la page Répartition des masses) : seuls le poids et les zones se
// modifient ; les autres infos s'affichent en texte et repartent en champs cachés, pour que
// piece_update() (qui réécrit toute la ligne) les conserve telles quelles.
$lectureSeule = !empty($lectureSeule) && !$isNew;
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
$statutCourant = $piece['statut'] ?? Vocab::stored(db(), 'statut_piece', 'to_plan');
?>
<?php /* Formulaire pièce, mêmes briques que la fenêtre de tâche (.form-sheet, voir taches/_form.php) : le <select> statut reste la
         source de vérité, piloté par les pastilles .chip-pick (assets/app.js) ; .piece-form garde les comportements propres
         aux pièces (poids actif, consommation, extraction d'URL). */ ?>
<?php /* Tuile poids et emplacement : capturée ici pour s'afficher juste sous le titre en mode « poids seul » ($lectureSeule), à sa place habituelle sinon. */ ob_start(); ?>
<section class="form-panel piece-form-van">
    <div class="form-label"><?= __h('Poids et emplacement dans le van') ?></div>
    <div class="van-location-layout">
        <div class="van-location-fields">
            <div class="form-toggle piece-poids">
                <span class="form-toggle-icon"><?= icon('weight') ?></span>
                <label class="form-toggle-text" for="poids_actif-<?= $uid ?>" title="<?= __("Suivre le poids et l'emplacement de cette pièce") ?>"><?= __h('Suivre le poids de cette pièce') ?></label>
                <div class="input-with-suffix">
                    <input type="number" step="0.1" min="0" class="input-short" id="poids_unitaire_kg-<?= $uid ?>" name="poids_unitaire_kg" placeholder="<?= __h('Poids unitaire') ?>" aria-label="<?= __h('Poids unitaire') ?>" value="<?= h($poidsActif ? (Units::imperial() ? unit_input('mass', $piece['poids_unitaire_kg'] ?? null) : (string)($piece['poids_unitaire_kg'] ?? '')) : '0') ?>" <?= $poidsActif ? '' : 'disabled' ?>>
                    <span class="input-suffix"><?= h(unit_label('mass')) ?></span>
                </div>
                <label class="toggle-switch" title="<?= __("Suivre le poids et l'emplacement de cette pièce") ?>">
                    <input type="checkbox" id="poids_actif-<?= $uid ?>" name="poids_actif" value="1" aria-label="<?= __h('Suivre le poids de cette pièce') ?>" <?= $poidsActif ? 'checked' : '' ?>>
                    <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                </label>
            </div>
            <span class="field-hint"><?= __h('Cochez une ou plusieurs zones (vu de dessus) ; si plusieurs sont cochées, le poids est réparti également entre elles.') ?></span>
        </div>
        <div class="van-location-schema">
            <div class="van-schema-horizontal"><?= van_schema_picker($selectedZones, !$poidsActif) ?></div>
        </div>
    </div>
</section>
<?php $sectionVan = ob_get_clean(); ?>
<form method="post" action="<?= h($action) ?>" class="piece-form form-sheet" data-tache-form style="--statut-couleur:<?= h($statuts[$statutCourant] ?? 'var(--primary)') ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">

    <div class="form-title">
        <?php if ($lectureSeule): ?>
            <div class="form-title-read" data-piece-lecture><?= h($piece['nom'] ?? '') ?></div>
        <?php endif; ?>
        <?= $lectureSeule ? '<div data-piece-edition hidden>' : '' ?>
        <label class="sr-only" for="nom-<?= $uid ?>"><?= __h('Pièce / matériau') ?></label>
        <input type="text" id="nom-<?= $uid ?>" name="nom" class="form-title-input" required <?= $isNew ? 'autofocus ' : '' ?>autocomplete="off" placeholder="<?= __h('Pièce / matériau') ?>" value="<?= h($piece['nom'] ?? '') ?>">
        <?= $lectureSeule ? '</div>' : '' ?>
    </div>
    <?php if (!empty($livraisonId)): ?>
        <?php /* Fragment lu par assets/app.js : ouvre le popover de cette livraison sur /livraisons. */ ?>
        <a class="piece-livraison-lien" href="/livraisons#livraison-<?= (int)$livraisonId ?>"><?= icon('package') ?> <?= __h('Voir la livraison') ?> <?= icon('chevron-right') ?></a>
    <?php endif; ?>
    <?php if ($lectureSeule) { echo $sectionVan; } ?>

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

    <?php if ($lectureSeule): ?>
    <section class="form-panel form-read" data-piece-lecture>
        <dl>
            <div><dt><?= __h('Catégorie') ?></dt><dd><span class="liste-cat-pastille"><?= categorie_pastille($piece['categorie_couleur'] ?? null) ?> <?= h(__((string)($piece['categorie_nom'] ?? ($categorieNomActuelle ?? '')))) ?></span></dd></div>
            <div><dt><?= __h('Statut') ?></dt><dd><?= badge('statut_piece', $statutCourant) ?></dd></div>
            <div><dt><?= __h('Fournisseur') ?></dt><dd><?= fournisseur_display($piece['fournisseur'] ?? null) ?></dd></div>
            <div><dt><?= __h('Payé ?') ?></dt><dd><?= !empty($piece['paye']) ? __h('Oui') : __h('Non') ?></dd></div>
            <div><dt><?= __h('Quantité') ?></dt><dd><?= h(rtrim(rtrim(number_format((float)($piece['quantite'] ?? 1), 2, '.', ''), '0'), '.')) ?></dd></div>
            <div><dt><?= __h('Coût unitaire prévu (€)') ?></dt><dd><?= euros($piece['cout_unit_prevu'] ?? 0) ?></dd></div>
            <div><dt><?= __h('Coût unitaire réel (€)') ?></dt><dd><?= isset($piece['cout_unit_reel']) && $piece['cout_unit_reel'] !== '' ? euros($piece['cout_unit_reel']) : '—' ?></dd></div>
            <?php if ($categorieAvecConsoW && ($piece['conso_w'] ?? '') !== ''): ?>
                <div><dt><?= __h('Consommation (W)') ?></dt><dd><?= h((string)$piece['conso_w']) ?> W</dd></div>
            <?php endif; ?>
            <?php if (trim((string)($piece['notes'] ?? '')) !== ''): ?>
                <div class="form-read-notes"><dt><?= __h('Notes') ?></dt><dd><?= nl2br(h($piece['notes'])) ?></dd></div>
            <?php endif; ?>
        </dl>
    </section>
    <?php endif; ?>
    <?= $lectureSeule ? '<div data-piece-edition hidden>' : '' ?>
    <div class="form-panels">
        <section class="form-panel">
            <div class="field">
                <label class="form-label" for="categorie_id-<?= $uid ?>"><?= __h('Catégorie') ?></label>
                <select id="categorie_id-<?= $uid ?>" name="categorie_id" required>
                    <option value="" disabled <?= empty($piece['categorie_id']) ? 'selected' : '' ?>>— <?= __h('Aucune') ?> —</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" data-sans-poids="<?= categorie_sans_poids($c['nom']) ? '1' : '0' ?>" data-conso-w="<?= categorie_conso_w($c['nom']) ? '1' : '0' ?>" <?= (int)($piece['categorie_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= h(__($c['nom'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label class="form-label" for="fournisseur-<?= $uid ?>"><?= __h('Fournisseur') ?></label>
                <input type="text" id="fournisseur-<?= $uid ?>" name="fournisseur" placeholder="<?= __h('Nom ou URL de la fiche produit') ?>" value="<?= h($piece['fournisseur'] ?? '') ?>">
                <span class="field-hint"><?= __("Vous pouvez coller directement l'URL de la fiche produit — elle s'affichera en lien cliquable.") ?></span>
            </div>
            <div class="field" data-conso-w-field <?= $categorieAvecConsoW ? '' : 'hidden' ?>>
                <label class="form-label" for="conso_w-<?= $uid ?>"><?= __h('Consommation (W)') ?></label>
                <div class="input-with-suffix">
                    <input type="number" step="1" min="0" class="input-short" id="conso_w-<?= $uid ?>" name="conso_w" placeholder="<?= __h('Consommation') ?>" value="<?= h((string)($piece['conso_w'] ?? '')) ?>">
                    <span class="input-suffix">W</span>
                </div>
            </div>
        </section>

        <section class="form-panel form-panel-progress">
            <div class="form-label"><?= __h('Statut') ?></div>
            <select id="statut-<?= $uid ?>" name="statut" hidden>
                <?php foreach (array_keys($statuts) as $valeur): ?>
                    <option value="<?= h($valeur) ?>" <?= $statutCourant === $valeur ? 'selected' : '' ?>><?= h(__((string)$valeur)) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-chips" role="group" aria-label="<?= __h('Statut') ?>" data-tf-chips="statut">
                <?php foreach ($statuts as $valeur => $couleur): ?>
                    <button type="button" class="chip chip-pick" data-tf-valeur="<?= h($valeur) ?>" data-tf-couleur="<?= h($couleur) ?>" aria-pressed="<?= $statutCourant === $valeur ? 'true' : 'false' ?>" style="--chip-couleur:<?= h($couleur) ?>"><span class="chip-dot"></span><?= h(__((string)$valeur)) ?></button>
                <?php endforeach; ?>
            </div>
            <label class="form-toggle piece-paye" for="paye-<?= $uid ?>">
                <span class="form-toggle-icon"><?= icon('check-circle') ?></span>
                <span class="form-toggle-text"><?= __h('Payé ?') ?></span>
                <span class="toggle-switch">
                    <input type="checkbox" id="paye-<?= $uid ?>" name="paye" value="1" <?= !empty($piece['paye']) ? 'checked' : '' ?>>
                    <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                </span>
            </label>
        </section>
    </div>

    <section class="form-panel form-cols-3">
        <div class="field">
            <label class="form-label" for="quantite-<?= $uid ?>"><?= __h('Quantité') ?></label>
            <input type="number" step="any" min="0" id="quantite-<?= $uid ?>" name="quantite" value="<?= h((string)($piece['quantite'] ?? 1)) ?>">
        </div>
        <div class="field">
            <label class="form-label" for="cout_unit_prevu-<?= $uid ?>"><?= __h('Coût unitaire prévu (€)') ?></label>
            <input type="number" step="0.01" id="cout_unit_prevu-<?= $uid ?>" name="cout_unit_prevu" value="<?= h((string)($piece['cout_unit_prevu'] ?? 0)) ?>">
        </div>
        <div class="field">
            <label class="form-label" for="cout_unit_reel-<?= $uid ?>"><?= __h('Coût unitaire réel (€)') ?></label>
            <input type="number" step="0.01" id="cout_unit_reel-<?= $uid ?>" name="cout_unit_reel" value="<?= h((string)($piece['cout_unit_reel'] ?? '')) ?>">
        </div>
    </section>
    <?= $lectureSeule ? '</div>' : '' ?>

    <?php if (!$lectureSeule) { echo $sectionVan; } ?>

    <div class="field form-notes"<?= $lectureSeule ? ' data-piece-edition hidden' : '' ?>>
        <label class="form-label" for="notes-<?= $uid ?>"><?= __h('Notes') ?></label>
        <textarea id="notes-<?= $uid ?>" name="notes" rows="3"><?= h($piece['notes'] ?? '') ?></textarea>
    </div>

    <div class="form-actions form-actions-end">
        <?php if ($lectureSeule): ?>
            <button type="button" class="btn btn-sm form-actions-lead" data-piece-edition-toggle data-piece-lecture><?= icon('pencil') ?> <?= __h('Modifier la pièce') ?></button>
        <?php endif; ?>
        <?php if (!$isNew): ?>
            <?php /* Formulaire de suppression séparé (pas de <form> imbriqué) : le bouton s'y rattache par l'attribut form. */ ?>
            <button type="submit" form="delete-<?= $uid ?>" class="btn btn-sm btn-danger form-actions-lead"<?= $lectureSeule ? ' data-piece-edition hidden' : '' ?>><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
        <?php endif; ?>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <?php else: ?>
            <a href="/pieces" class="btn"><?= __h('Annuler') ?></a>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
    </div>
</form>
<?php if (!$isNew): ?>
<form id="delete-<?= $uid ?>" method="post" action="/pieces/<?= (int)$piece['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer « %s » ?', $piece['nom'] ?? '')) ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
</form>
<?php endif; ?>
