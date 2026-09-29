<?php
/** @var array|null $signet */
/** @var array $categories */
/** @var string $action */
?>
<form method="post" action="<?= h($action) ?>" enctype="multipart/form-data" class="form-grid cols-2">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
    <div class="field span-2">
        <label>Illustration</label>
        <?php if (!empty($signet['image'])): ?>
            <div class="signet-form-image">
                <img src="<?= h($signet['image']) ?>" alt="">
                <label class="signet-form-image-remove">
                    <input type="checkbox" name="supprimer_image"> Retirer l'illustration
                </label>
            </div>
        <?php endif; ?>
        <input type="file" name="image_fichier" accept="image/jpeg,image/png,image/webp,image/svg+xml">
        <span class="field-hint">Choisissez un fichier pour remplacer l'illustration actuelle (JPEG, PNG, WebP ou SVG — un SVG est converti en WebP automatiquement, 8 Mo max).</span>
    </div>
    <div class="field span-2">
        <label>Titre</label>
        <input type="text" name="titre" value="<?= h($signet['titre'] ?? '') ?>" required maxlength="255">
    </div>
    <div class="field span-2">
        <label>Adresse (URL)</label>
        <input type="url" name="url" value="<?= h($signet['url'] ?? '') ?>" required maxlength="2048">
    </div>
    <div class="field">
        <label>Catégorie</label>
        <select name="categorie_id">
            <option value="">— Aucune —</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (int)($signet['categorie_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field span-2">
        <label>Description</label>
        <textarea name="description" rows="2"><?= h($signet['description'] ?? '') ?></textarea>
    </div>
    <div class="field span-2">
        <label>Notes</label>
        <textarea name="notes" rows="2" placeholder="Pourquoi ce lien est intéressant, prix repéré…"><?= h($signet['notes'] ?? '') ?></textarea>
    </div>
    <div class="form-actions span-2">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <button type="button" class="btn" data-close-popover>Annuler</button>
    </div>
</form>
