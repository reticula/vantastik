<?php
/** @var array|null $livraison */
/** @var array $pieces */
/** @var array $pieceLiees */
/** @var array $statuts */
/** @var string $action */
/** @var bool $cancelPopover */
$livraison = $livraison ?? [];
$pieceLiees = $pieceLiees ?? [];
$isNew = empty($livraison['id']);
$cancelPopover = $cancelPopover ?? false;
$uid = 'livraison-' . ($livraison['id'] ?? 'new');
$pieceLieeIds = array_map('strval', array_column($pieceLiees, 'id'));
// Seules les pièces sans livraison sont proposées (plus celles déjà liées à cette livraison, qui doivent rester cochées), rangées par catégorie.
$idLivraison = (string)($livraison['id'] ?? '');
$pieces = array_values(array_filter($pieces, function ($p) use ($idLivraison, $pieceLieeIds) {
    $liees = array_filter(explode(',', (string)($p['livraison_ids'] ?? '')));
    return !$liees || in_array((string)$p['id'], $pieceLieeIds, true) || ($idLivraison !== '' && in_array($idLivraison, $liees, true));
}));
$optionsPieces = array_combine(array_column($pieces, 'id'), array_column($pieces, 'nom'));
$groupesPieces = [];
foreach ($pieces as $p) {
    $groupesPieces[$p['id']] = ['label' => __($p['categorie_nom'] ?? ''), 'couleur' => $p['categorie_couleur'] ?? null];
}
$couts = array_combine(array_column($pieces, 'id'), array_column($pieces, 'cout_unit_reel'));
$statutCourant = $livraison['statut'] ?? Vocab::stored(db(), 'statut_livraison', 'ordered');
?>
<?php /* Formulaire livraison, mêmes briques que les fenêtres de tâche et de pièce (.form-sheet, voir taches/_form.php) : le <select> statut
         reste la source de vérité, piloté par les pastilles .chip-pick (assets/app.js) ; sous le statut, durée et délai avant la livraison
         prévue (data-range-start / data-range-end) ; les pièces liées gardent leur sélecteur propre (data-livraison-pieces). */ ?>
<form method="post" action="<?= h($action) ?>" class="livraison-form form-sheet" data-tache-form style="--statut-couleur:<?= h($statuts[$statutCourant] ?? 'var(--primary)') ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">

    <div class="form-title">
        <label class="sr-only" for="article-<?= $uid ?>"><?= __h('Article') ?></label>
        <input type="text" id="article-<?= $uid ?>" name="article" class="form-title-input" autocomplete="off" <?= $isNew ? 'autofocus ' : '' ?>placeholder="<?= __h('Article') ?>" value="<?= h($livraison['article'] ?? '') ?>">
    </div>
    <p class="field-hint form-lead"><?= __("Laissez vide pour reprendre le nom des pièces liées, ou saisissez librement le nom de l'article.") ?></p>

    <div class="form-panels">
        <section class="form-panel">
            <div class="field">
                <label class="form-label" for="fournisseur-<?= $uid ?>"><?= __h('Suivi') ?></label>
                <input type="text" id="fournisseur-<?= $uid ?>" name="fournisseur" placeholder="<?= __h('Nom du fournisseur ou lien de suivi') ?>" value="<?= h($livraison['fournisseur'] ?? '') ?>">
                <span class="field-hint"><?= __("Vous pouvez coller directement le lien de suivi de la commande — il s'affichera en lien cliquable.") ?></span>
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
            <p class="form-delay" data-tf-delai aria-live="polite"></p>
        </section>
    </div>

    <section class="form-panel form-cols-3">
        <div class="field">
            <label class="form-label" for="date_commande-<?= $uid ?>"><?= __h('Date de commande') ?></label>
            <input type="date" id="date_commande-<?= $uid ?>" name="date_commande" data-range-start value="<?= h($livraison['date_commande'] ?? ($isNew ? date('Y-m-d') : '')) ?>">
        </div>
        <div class="field">
            <label class="form-label" for="date_livraison_prevue-<?= $uid ?>"><?= __h('Livraison prévue') ?></label>
            <div class="clearable-date">
                <input type="date" id="date_livraison_prevue-<?= $uid ?>" name="date_livraison_prevue" data-range-end value="<?= h($livraison['date_livraison_prevue'] ?? '') ?>">
                <button type="button" class="clearable-date-clear" title="<?= __h('Effacer la date') ?>" aria-label="<?= __h('Effacer la date') ?>">&times;</button>
            </div>
        </div>
        <div class="field">
            <label class="form-label" for="date_livraison_reelle-<?= $uid ?>"><?= __h('Livré le (si reçu)') ?></label>
            <div class="clearable-date">
                <input type="date" id="date_livraison_reelle-<?= $uid ?>" name="date_livraison_reelle" value="<?= h($livraison['date_livraison_reelle'] ?? '') ?>">
                <button type="button" class="clearable-date-clear" title="<?= __h('Effacer la date') ?>" aria-label="<?= __h('Effacer la date') ?>">&times;</button>
            </div>
        </div>
    </section>

    <section class="form-panel livraison-pieces-bloc" data-livraison-pieces data-couts="<?= h(json_encode($couts)) ?>">
        <label class="form-label"><?= icon('shopping-cart') ?> <?= __h('Pièces liées') ?></label>
        <?= multi_select_filter('piece_ids', __('Aucune pièce liée'), $optionsPieces, $pieceLieeIds, false, true, __('Rechercher une pièce suivie…'), [], $groupesPieces) ?>
        <div class="stack stack-sm livraison-pieces-list" data-livraison-pieces-list>
            <?php foreach ($pieceLiees as $p): ?>
                <div class="livraison-piece-row" data-livraison-piece-row data-piece-id="<?= $p['id'] ?>">
                    <a class="livraison-piece-nom truncate" href="/pieces#piece-<?= (int)$p['id'] ?>" title="<?= __h('Voir la pièce') ?>"><?= h($p['nom']) ?></a>
                    <label class="livraison-piece-cout"><?= __h('Coût réel') ?>

                        <input type="number" step="0.01" min="0" name="cout_reel[<?= $p['id'] ?>]" placeholder="—" value="<?= $p['cout_unit_reel'] !== null ? h((string)$p['cout_unit_reel']) : '' ?>">€
                    </label>
                    <button type="button" class="livraison-piece-remove" data-remove-piece="<?= $p['id'] ?>" title="<?= __h('Retirer cette pièce de la livraison') ?>" aria-label="<?= __h('Retirer cette pièce de la livraison') ?>"><?= icon('trash-2') ?></button>
                </div>
            <?php endforeach; ?>
        </div>
        <span class="field-hint"><?= __('Cochez une ou plusieurs pièces suivies dans « Pièces & coûts ». Une fois appliquées, précisez leur coût réel ou retirez-les de cette livraison.') ?> <?= $optionsPieces ? __('Seules les pièces qui n\'ont pas encore de livraison sont proposées.') : __('Toutes les pièces suivies sont déjà liées à une livraison.') ?></span>
    </section>

    <div class="field form-notes">
        <label class="form-label" for="notes-<?= $uid ?>"><?= __h('Suivi / notes') ?></label>
        <textarea id="notes-<?= $uid ?>" name="notes" rows="3"><?= h($livraison['notes'] ?? '') ?></textarea>
    </div>

    <div class="form-actions form-actions-end">
        <?php if (!$isNew): ?>
            <?php /* Formulaire de suppression séparé (pas de <form> imbriqué) : le bouton s'y rattache par l'attribut form. */ ?>
            <button type="submit" form="delete-<?= $uid ?>" class="btn btn-sm btn-danger form-actions-lead"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
        <?php endif; ?>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <?php else: ?>
            <a href="/livraisons" class="btn"><?= __h('Annuler') ?></a>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
    </div>
</form>
<?php if (!$isNew): ?>
<form id="delete-<?= $uid ?>" method="post" action="/livraisons/<?= (int)$livraison['id'] ?>/delete" data-confirm="<?= __h('Supprimer cette livraison ?') ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
</form>
<?php endif; ?>
