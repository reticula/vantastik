<?php
/**
 * Formulaire de modification d'un signet, rendu UNE SEULE fois dans la fenêtre #edit-signet de
 * signets/index.php et rempli par assets/app.js (data-signet de la carte cliquée) plutôt que
 * dupliqué pour chaque signet.
 * @var array $categories
 * @var array $tasks
 */
?>
<form method="post" action="/signets/0" id="signet-edit-form" enctype="multipart/form-data" class="form-grid cols-2">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
    <div class="field span-2">
        <label>Illustration</label>
        <div class="signet-form-image" id="signet-edit-image" hidden>
            <img src="" alt="">
            <label class="signet-form-image-remove">
                <input type="checkbox" name="supprimer_image"> Retirer l'illustration
            </label>
        </div>
        <input type="file" name="image_fichier" accept="image/jpeg,image/png,image/webp,image/svg+xml">
        <span class="field-hint">Choisis un fichier pour remplacer l'illustration actuelle (JPEG, PNG, WebP ou SVG — un SVG est converti en WebP automatiquement, 8 Mo max).</span>
    </div>
    <div class="field span-2">
        <label>Titre</label>
        <input type="text" name="titre" required maxlength="255">
    </div>
    <div class="field span-2">
        <label>Adresse (URL)</label>
        <input type="url" name="url" required maxlength="2048">
    </div>
    <div class="field">
        <label>Catégorie</label>
        <select name="categorie_id">
            <option value="">— Aucune —</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= h($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Statut</label>
        <select name="statut">
            <?php foreach (SIGNET_STATUTS as $cle => [$libelle]): ?>
                <option value="<?= h($cle) ?>"><?= h($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Prix repéré</label>
        <div class="input-with-suffix">
            <input type="number" name="prix" step="0.01" min="0" placeholder="—">
            <span class="input-suffix">€</span>
        </div>
    </div>
    <div class="field">
        <label>Tâche liée</label>
        <select name="task_id">
            <option value="">— Aucune —</option>
            <?php foreach ($tasks as $t): ?>
                <option value="<?= $t['id'] ?>"><?= h(($t['phase_nom'] ? $t['phase_nom'] . ' · ' : '') . $t['titre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field span-2">
        <label class="signet-form-check"><input type="checkbox" name="epingle" value="1"> Épingler en tête de page</label>
    </div>
    <div class="field span-2">
        <label>Description</label>
        <textarea name="description" rows="2"></textarea>
    </div>
    <div class="field span-2">
        <label>Notes</label>
        <textarea name="notes" rows="2" placeholder="Pourquoi ce lien est intéressant, prix repéré…"></textarea>
    </div>
    <div class="form-actions span-2">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <button type="button" class="btn" data-close-popover>Annuler</button>
    </div>
</form>
