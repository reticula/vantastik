<?php
/** @var array|null $livraison */
/** @var array $pieces */
/** @var array $statuts */
/** @var string $action */
/** @var bool $cancelPopover */
$livraison = $livraison ?? [];
$isNew = empty($livraison['id']);
$cancelPopover = $cancelPopover ?? false;
$uid = 'livraison-' . ($livraison['id'] ?? 'new');
?>
<form method="post" action="<?= h($action) ?>" class="form-grid cols-2">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
    <div class="field span-2" data-piece-or-article>
        <label for="article-<?= $uid ?>">Article ou pièce</label>
        <select name="piece_id" id="piece_id-<?= $uid ?>">
            <option value="">— Aucune —</option>
            <?php foreach ($pieces as $p): ?>
                <option value="<?= $p['id'] ?>" data-fournisseur="<?= h($p['fournisseur'] ?? '') ?>" <?= (int)($livraison['piece_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= h($p['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php /* required piloté par data-required-unless (JS) plutôt qu'un attribut required fixe :
                 sans JS, le <select> reste visible et utilisable seul — un required figé sur
                 l'article bloquerait alors la soumission après avoir choisi une pièce sans texte
                 libre, avant même que la validation serveur (plus permissive) ne s'applique. */ ?>
        <input type="text" id="article-<?= $uid ?>" name="article" data-required-unless="piece_id-<?= $uid ?>" placeholder="Rechercher une pièce suivie ou saisir un article…" value="<?= h($livraison['article'] ?? '') ?>">
        <span class="field-hint">Choisis une pièce déjà suivie dans « Pièces & coûts », sinon saisis librement le nom de l'article.</span>
    </div>
    <div class="field">
        <label for="fournisseur-<?= $uid ?>">Suivi</label>
        <input type="text" id="fournisseur-<?= $uid ?>" name="fournisseur" placeholder="Nom du fournisseur ou lien de suivi" value="<?= h($livraison['fournisseur'] ?? '') ?>">
        <span class="field-hint">Tu peux coller directement le lien de suivi de la commande — il s'affichera en lien cliquable.</span>
    </div>
    <div class="field">
        <label for="statut-<?= $uid ?>">Statut</label>
        <select id="statut-<?= $uid ?>" name="statut">
            <?php foreach (array_keys($statuts) as $valeur): ?>
                <option value="<?= h($valeur) ?>" <?= ($livraison['statut'] ?? 'Commandé') === $valeur ? 'selected' : '' ?>><?= h($valeur) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field-trio">
    <div class="field">
        <label for="date_commande-<?= $uid ?>">Date de commande</label>
        <input type="date" id="date_commande-<?= $uid ?>" name="date_commande" value="<?= h($livraison['date_commande'] ?? ($isNew ? date('Y-m-d') : '')) ?>">
    </div>
    <div class="field">
        <label for="date_livraison_prevue-<?= $uid ?>">Livraison prévue</label>
        <div class="clearable-date">
            <input type="date" id="date_livraison_prevue-<?= $uid ?>" name="date_livraison_prevue" value="<?= h($livraison['date_livraison_prevue'] ?? '') ?>">
            <button type="button" class="clearable-date-clear" title="Effacer la date" aria-label="Effacer la date">&times;</button>
        </div>
    </div>
    <div class="field">
        <label for="date_livraison_reelle-<?= $uid ?>">Livré le (si reçu)</label>
        <div class="clearable-date">
            <input type="date" id="date_livraison_reelle-<?= $uid ?>" name="date_livraison_reelle" value="<?= h($livraison['date_livraison_reelle'] ?? '') ?>">
            <button type="button" class="clearable-date-clear" title="Effacer la date" aria-label="Effacer la date">&times;</button>
        </div>
    </div>
    </div>
    <div class="field span-2">
        <label for="notes-<?= $uid ?>">Suivi / notes</label>
        <textarea id="notes-<?= $uid ?>" name="notes"><?= h($livraison['notes'] ?? '') ?></textarea>
    </div>
    <div class="form-actions span-2">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover>Annuler</button>
        <?php else: ?>
            <a href="/livraisons" class="btn">Annuler</a>
        <?php endif; ?>
    </div>
</form>
