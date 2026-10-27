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
$couts = array_combine(array_column($pieces, 'id'), array_column($pieces, 'cout_unit_reel'));
?>
<form method="post" action="<?= h($action) ?>" class="form-grid cols-2">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
    <div class="field span-2 livraison-pieces-bloc" data-livraison-pieces data-couts="<?= h(json_encode($couts)) ?>">
        <label><?= icon('shopping-cart') ?> <?= __h('Pièces liées') ?></label>
        <?= multi_select_filter('piece_ids', __('Aucune pièce liée'), array_combine(array_column($pieces, 'id'), array_column($pieces, 'nom')), $pieceLieeIds, false, true, __('Rechercher une pièce suivie…')) ?>
        <div class="livraison-pieces-list" data-livraison-pieces-list>
            <?php foreach ($pieceLiees as $p): ?>
                <div class="livraison-piece-row" data-livraison-piece-row data-piece-id="<?= $p['id'] ?>">
                    <span class="livraison-piece-nom"><?= h($p['nom']) ?></span>
                    <label class="livraison-piece-cout"><?= __h('Coût réel') ?>

                        <input type="number" step="0.01" min="0" name="cout_reel[<?= $p['id'] ?>]" placeholder="—" value="<?= $p['cout_unit_reel'] !== null ? h((string)$p['cout_unit_reel']) : '' ?>">€
                    </label>
                    <button type="button" class="livraison-piece-remove" data-remove-piece="<?= $p['id'] ?>" title="<?= __h('Retirer cette pièce de la livraison') ?>" aria-label="<?= __h('Retirer cette pièce de la livraison') ?>"><?= icon('trash-2') ?></button>
                </div>
            <?php endforeach; ?>
        </div>
        <span class="field-hint"><?= __('Cochez une ou plusieurs pièces suivies dans « Pièces & coûts ». Une fois appliquées, précisez leur coût réel ou retirez-les de cette livraison.') ?></span>
    </div>
    <div class="field span-2">
        <label for="article-<?= $uid ?>"><?= __h('Article') ?></label>
        <input type="text" id="article-<?= $uid ?>" name="article" placeholder="<?= __h('Rempli automatiquement depuis les pièces liées, ou saisissez librement') ?>" value="<?= h($livraison['article'] ?? '') ?>">
        <span class="field-hint"><?= __("Laissez vide pour reprendre le nom des pièces liées, ou saisissez librement le nom de l'article.") ?></span>
    </div>
    <div class="field">
        <label for="fournisseur-<?= $uid ?>"><?= __h('Suivi') ?></label>
        <input type="text" id="fournisseur-<?= $uid ?>" name="fournisseur" placeholder="<?= __h('Nom du fournisseur ou lien de suivi') ?>" value="<?= h($livraison['fournisseur'] ?? '') ?>">
        <span class="field-hint"><?= __("Vous pouvez coller directement le lien de suivi de la commande — il s'affichera en lien cliquable.") ?></span>
    </div>
    <div class="field">
        <label for="statut-<?= $uid ?>"><?= __h('Statut') ?></label>
        <select id="statut-<?= $uid ?>" name="statut">
            <?php foreach (array_keys($statuts) as $valeur): ?>
                <option value="<?= h($valeur) ?>" <?= ($livraison['statut'] ?? Vocab::stored(db(), 'statut_livraison', 'ordered')) === $valeur ? 'selected' : '' ?>><?= h(__($valeur)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field-trio">
    <div class="field">
        <label for="date_commande-<?= $uid ?>"><?= __h('Date de commande') ?></label>
        <input type="date" id="date_commande-<?= $uid ?>" name="date_commande" value="<?= h($livraison['date_commande'] ?? ($isNew ? date('Y-m-d') : '')) ?>">
    </div>
    <div class="field">
        <label for="date_livraison_prevue-<?= $uid ?>"><?= __h('Livraison prévue') ?></label>
        <div class="clearable-date">
            <input type="date" id="date_livraison_prevue-<?= $uid ?>" name="date_livraison_prevue" value="<?= h($livraison['date_livraison_prevue'] ?? '') ?>">
            <button type="button" class="clearable-date-clear" title="<?= __h('Effacer la date') ?>" aria-label="<?= __h('Effacer la date') ?>">&times;</button>
        </div>
    </div>
    <div class="field">
        <label for="date_livraison_reelle-<?= $uid ?>"><?= __h('Livré le (si reçu)') ?></label>
        <div class="clearable-date">
            <input type="date" id="date_livraison_reelle-<?= $uid ?>" name="date_livraison_reelle" value="<?= h($livraison['date_livraison_reelle'] ?? '') ?>">
            <button type="button" class="clearable-date-clear" title="<?= __h('Effacer la date') ?>" aria-label="<?= __h('Effacer la date') ?>">&times;</button>
        </div>
    </div>
    </div>
    <div class="field span-2">
        <label for="notes-<?= $uid ?>"><?= __h('Suivi / notes') ?></label>
        <textarea id="notes-<?= $uid ?>" name="notes"><?= h($livraison['notes'] ?? '') ?></textarea>
    </div>
    <div class="form-actions span-2">
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <?php else: ?>
            <a href="/livraisons" class="btn"><?= __h('Annuler') ?></a>
        <?php endif; ?>
        <?php if (!$isNew): ?>
            <?php /* Formulaire de suppression séparé (pas de <form> imbriqué) : le bouton s'y rattache par l'attribut form. */ ?>
            <button type="submit" form="delete-<?= $uid ?>" class="btn btn-sm btn-danger form-actions-end"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
        <?php endif; ?>
    </div>
</form>
<?php if (!$isNew): ?>
<form id="delete-<?= $uid ?>" method="post" action="/livraisons/<?= (int)$livraison['id'] ?>/delete" data-confirm="<?= __h('Supprimer cette livraison ?') ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
</form>
<?php endif; ?>
