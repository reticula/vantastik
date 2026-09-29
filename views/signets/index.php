<?php
/** @var array<string, array> $groupes */
/** @var array $categories */
/** @var list<int> $filtreCategories */
/** @var string $recherche */
?>
<div class="toolbar">
    <h1><?= icon('bookmark') ?> Signets</h1>
</div>

<div class="card">
    <h3 class="mt-0">Ajouter un signet</h3>
    <div class="signet-capture-row">
        <div class="signet-dropzone" id="signet-dropzone">
            <div class="signet-dropzone-hint"><?= icon('upload') ?> Glissez un lien depuis votre navigateur ici…</div>
            <div class="signet-url-row">
                <input type="url" id="signet-url-input" placeholder="…ou colle une adresse (https://…)">
                <button type="button" class="btn" id="signet-url-analyser">Analyser</button>
            </div>
            <p class="signet-status" id="signet-status"></p>
        </div>

        <div class="signet-bookmarklet-box">
            <p class="signet-bookmarklet-hint field-hint">
                Certains sites (Leroy Merlin, Dispano…) bloquent la récupération automatique. Glissez ce
                bouton dans votre barre de favoris, puis cliquez dessus <strong>depuis la page à ajouter</strong> :
            </p>
            <a href="<?= h(signet_bookmarklet_href()) ?>" class="btn signet-bookmarklet"
               onclick="alert('Faites glisser ce bouton dans votre barre de favoris plutôt que de cliquer dessus ici.'); return false;">
                <?= icon('bookmark') ?> + Ajouter à Signets
            </a>
        </div>
    </div>

    <div class="signet-preview" id="signet-preview" hidden>
        <form method="post" action="/signets" id="signet-form" class="form-grid cols-2">
            <?= Csrf::field() ?>
            <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
            <input type="hidden" name="url" id="signet-url-hidden" value="">
            <div class="field span-2">
                <label>Illustration</label>
                <div class="signet-images" id="signet-images"></div>
            </div>
            <div class="field span-2">
                <label for="signet-titre">Titre</label>
                <input type="text" id="signet-titre" name="titre" required maxlength="255">
            </div>
            <div class="field">
                <label for="signet-categorie">Catégorie</label>
                <select id="signet-categorie" name="categorie_id">
                    <option value="">— Aucune —</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= h($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Site</label>
                <div class="signet-site-row">
                    <span id="signet-site" class="text-muted">—</span>
                    <a href="#" id="signet-open-link" target="_blank" rel="noopener noreferrer"><?= icon('external-link') ?> Ouvrir</a>
                </div>
            </div>
            <div class="field span-2">
                <label for="signet-description">Description</label>
                <textarea id="signet-description" name="description" rows="2"></textarea>
            </div>
            <div class="field span-2">
                <label for="signet-notes">Notes (optionnel)</label>
                <textarea id="signet-notes" name="notes" rows="2" placeholder="Pourquoi ce lien est intéressant, prix repéré…"></textarea>
            </div>
            <div class="form-actions span-2">
                <button type="submit" class="btn btn-primary">Ajouter le signet</button>
                <button type="button" class="btn" id="signet-cancel">Annuler</button>
            </div>
        </form>
    </div>
</div>

<form method="get" action="/signets" class="filters">
    <div class="search-field">
        <input type="search" name="recherche" placeholder="Rechercher un signet, un site, une note…" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="Rechercher"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('categorie_id', 'Toutes les catégories', array_column($categories, 'nom', 'id'), $filtreCategories) ?>
    <?php if ($filtreCategories || $recherche !== ''): ?>
        <a href="/signets" class="btn btn-sm" data-reset-filters>Réinitialiser</a>
    <?php endif; ?>
</form>

<?php if (empty($groupes)): ?>
    <div class="card empty-state">Aucun signet ne correspond à ces filtres. Glissez un lien ci-dessus pour commencer.</div>
<?php else: ?>
    <?php foreach ($groupes as $categorieNom => $signets): ?>
        <div class="card">
            <h3 class="mt-0"><?= h($categorieNom) ?></h3>
            <div class="signet-grid">
                <?php foreach ($signets as $s): ?>
                    <div class="signet-card">
                        <div class="kebab signet-card-kebab">
                            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="Actions"><?= icon('more-vertical') ?></button>
                            <div class="kebab-menu">
                                <button type="button" class="kebab-item" data-open-popover="edit-signet-<?= $s['id'] ?>"><?= icon('pencil') ?> Modifier</button>
                                <form method="post" action="/signets/<?= $s['id'] ?>/delete" data-confirm="Supprimer « <?= h($s['titre']) ?> » ?">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                                    <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> Supprimer</button>
                                </form>
                            </div>
                        </div>
                        <a href="<?= h($s['url']) ?>" target="_blank" rel="noopener noreferrer" class="signet-card-image">
                            <?php if ($s['image_miniature']): ?>
                                <img src="<?= h($s['image_miniature']) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="signet-card-noimage"><?= icon('bookmark') ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="signet-card-body">
                            <a href="<?= h($s['url']) ?>" target="_blank" rel="noopener noreferrer" class="signet-card-title"><?= h($s['titre']) ?></a>
                            <?php if ($s['site_nom']): ?>
                                <span class="signet-card-site"><?= icon('external-link') ?> <?= h($s['site_nom']) ?></span>
                            <?php endif; ?>
                            <?php if ($s['description']): ?><p class="signet-card-desc"><?= h($s['description']) ?></p><?php endif; ?>
                            <?php if ($s['notes']): ?><p class="signet-card-notes"><?= h($s['notes']) ?></p><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php foreach ($groupes as $signets): ?>
        <?php foreach ($signets as $s): ?>
            <dialog id="edit-signet-<?= $s['id'] ?>" class="popover">
                <div class="popover-header">
                    <h3>Modifier le signet</h3>
                    <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
                </div>
                <div class="popover-body">
                    <?php View::partial('signets/_form', ['signet' => $s, 'categories' => $categories, 'action' => '/signets/' . $s['id']]); ?>
                </div>
            </dialog>
        <?php endforeach; ?>
    <?php endforeach; ?>
<?php endif; ?>
