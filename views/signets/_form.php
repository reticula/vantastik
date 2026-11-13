<?php
/**
 * Formulaire de modification d'un signet, rendu UNE SEULE fois dans la fenêtre #edit-signet de
 * signets/index.php et rempli par assets/app.js (data-signet de la carte cliquée) plutôt que
 * dupliqué pour chaque signet. Mêmes briques que les autres fenêtres (.form-sheet) : le titre en
 * grand, des panneaux, des pastilles pour le statut et la catégorie (les <select> cachés restent la
 * source de vérité), le bouton Supprimer à gauche (son formulaire est à part, l'action est posée
 * par assets/app.js).
 * @var array $categories
 * @var array $tasks
 */
?>
<form method="post" action="/signets/0" id="signet-edit-form" enctype="multipart/form-data" class="form-sheet signet-form" data-tache-form>
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">

    <div class="form-title">
        <label class="sr-only" for="se-titre"><?= __h('Titre') ?></label>
        <input type="text" id="se-titre" name="titre" class="form-title-input" required maxlength="255" autocomplete="off" placeholder="<?= __h('Titre') ?>">
    </div>

    <section class="form-panel">
        <div class="field">
            <label class="form-label" for="se-url"><?= __h('Adresse (URL)') ?></label>
            <input type="url" id="se-url" name="url" required maxlength="2048">
        </div>
    </section>

    <div class="form-panels">
        <section class="form-panel">
            <div class="field">
                <label class="form-label" for="se-prix"><?= __h('Prix repéré') ?></label>
                <div class="input-with-suffix">
                    <input type="number" id="se-prix" name="prix" step="0.01" min="0" placeholder="—">
                    <span class="input-suffix">€</span>
                </div>
            </div>
        </section>
        <section class="form-panel form-panel-progress">
            <div class="form-label"><?= __h('Statut') ?></div>
            <select id="se-statut" name="statut" hidden>
                <?php foreach (SIGNET_STATUTS as $cle => [$libelle]): ?>
                    <option value="<?= h($cle) ?>"><?= h(__($libelle)) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-chips" role="group" aria-label="<?= __h('Statut') ?>" data-tf-chips="statut">
                <?php foreach (SIGNET_STATUTS as $cle => [$libelle, $couleur]): ?>
                    <button type="button" class="chip chip-pick" data-tf-valeur="<?= h($cle) ?>" data-tf-couleur="<?= h($couleur) ?>" aria-pressed="false" style="--chip-couleur:<?= h($couleur) ?>"><span class="chip-dot"></span><?= h(__($libelle)) ?></button>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <section class="form-panel">
        <div class="form-label"><?= __h('Catégorie') ?></div>
        <select id="se-categorie" name="categorie_id" hidden>
            <option value=""><?= __h('— Aucune —') ?></option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= h(__($c['nom'])) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="form-chips" role="group" aria-label="<?= __h('Catégorie') ?>" data-tf-chips="categorie_id">
            <button type="button" class="chip chip-pick signet-chip-aucune" data-tf-valeur="" aria-pressed="true"><span class="chip-dot"></span><?= __h('Aucune') ?></button>
            <?php foreach ($categories as $c): ?>
                <button type="button" class="chip chip-pick" data-tf-valeur="<?= (int)$c['id'] ?>" aria-pressed="false" style="--chip-couleur:<?= h($c['couleur'] ?: 'var(--primary)') ?>"><span class="chip-dot"></span><?= h(__($c['nom'])) ?></button>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="form-panels">
        <section class="form-panel">
            <div class="field" data-autocomplete-field>
                <label class="form-label" for="se-task"><?= __h('Tâche liée') ?></label>
                <select id="se-task" name="task_id" data-placeholder="<?= __h('Rechercher une tâche…') ?>">
                    <option value="">—</option>
                    <?php foreach ($tasks as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= h(($t['phase_nom'] ? $t['phase_nom'] . ' · ' : '') . $t['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </section>
        <section class="form-panel">
            <label class="form-toggle" for="se-epingle">
                <span class="form-toggle-icon"><?= icon('pin') ?></span>
                <span class="form-toggle-text"><?= __h('Épingler en tête de page') ?></span>
                <span class="toggle-switch">
                    <input type="checkbox" id="se-epingle" name="epingle" value="1">
                    <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                </span>
            </label>
        </section>
    </div>

    <section class="form-panel">
        <div class="field">
            <label class="form-label" for="se-image"><?= __h('Illustration') ?></label>
            <div class="signet-form-image" id="signet-edit-image" hidden>
                <img class="cover" src="" alt="">
                <label class="signet-form-image-remove">
                    <input type="checkbox" name="supprimer_image"> <?= __h('Retirer l\'illustration') ?>

                </label>
            </div>
            <input type="file" id="se-image" name="image_fichier" accept="image/jpeg,image/png,image/webp,image/svg+xml">
            <span class="field-hint"><?= __h('Choisis un fichier pour remplacer l\'illustration actuelle (JPEG, PNG, WebP ou SVG — un SVG est converti en WebP automatiquement, 8 Mo max).') ?></span>
        </div>
    </section>

    <section class="form-panel">
        <div class="field">
            <label class="form-label" for="se-description"><?= __h('Description') ?></label>
            <textarea id="se-description" name="description" rows="2"></textarea>
        </div>
        <div class="field">
            <label class="form-label" for="se-notes"><?= __h('Notes') ?></label>
            <textarea id="se-notes" name="notes" rows="2" placeholder="<?= __h('Pourquoi ce lien est intéressant, prix repéré…') ?>"></textarea>
        </div>
    </section>

    <div class="form-actions form-actions-end">
        <button type="submit" form="signet-delete-form" class="btn btn-sm btn-danger form-actions-lead"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
        <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
    </div>
</form>
<form id="signet-delete-form" method="post" action="/signets/0/delete" data-confirm="<?= __h('Supprimer ce signet ?') ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
</form>
