<?php
/** @var array $epingles */
/** @var array<string, array> $groupes */
/** @var array $categories */
/** @var array $tasks */
/** @var list<int> $filtreCategories */
/** @var list<string> $filtreStatuts */
/** @var string $recherche */
/** @var string $vue */
/** @var string $tri */
/** @var array<int,int> $compteCategories */
/** @var array<string,array{n:int,total:float}> $compteStatuts */

$totalSignets = array_sum($compteCategories);
$budget = ($compteStatuts['retenu']['total'] ?? 0) + ($compteStatuts['commande']['total'] ?? 0);
$filtresActifs = $filtreCategories || $filtreStatuts || $recherche !== '';

// Lien vers la même page avec la vue/le tri modifiés. "vue" est toujours présent : une URL sans
// aucun paramètre serait remplacée par les filtres mémorisés (voir le script de layout.php), ce qui
// rendrait impossible de revenir à "Tous".
$lien = static function (array $changes) use ($filtreCategories, $filtreStatuts, $recherche, $vue, $tri): string {
    $params = array_merge([
        'vue' => $vue,
        'tri' => $tri !== 'recent' ? $tri : '',
        'categorie_id' => $filtreCategories,
        'statut' => $filtreStatuts,
        'recherche' => $recherche,
    ], $changes);
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null && $v !== []);
    return '/signets?' . http_build_query($params);
};
$libellesStatuts = array_map(static fn($s) => __($s[0]), SIGNET_STATUTS);
$reinitialiser = $lien(['categorie_id' => [], 'statut' => [], 'recherche' => '']);
?>
<div class="toolbar signet-toolbar-head">
    <h1><?= icon('bookmark') ?> <?= __h('Signets') ?></h1>
    <?php if ($totalSignets > 0): ?>
        <p class="signet-summary">
            <?= _nf('<strong>%d</strong> signet', '<strong>%d</strong> signets', $totalSignets) ?>
            <?php if ($budget > 0): ?>
                <span class="signet-summary-sep">·</span> <?= __h('Budget retenu ou commandé :') ?>

                <strong><?= h(signet_prix_display((float)$budget)) ?></strong>
            <?php endif; ?>
        </p>
    <?php endif; ?>
</div>

<div class="signet-capture-row">
<section class="card signet-add" id="signet-dropzone">
    <div class="signet-add-row">
        <span class="signet-add-icon"><?= icon('link') ?></span>
        <input type="url" id="signet-url-input" placeholder="<?= __h('Collez le lien d\'un produit, d\'un tuto, d\'une idée…') ?>" autocomplete="off" aria-label="<?= __h('Adresse à ajouter aux signets') ?>">
        <button type="button" class="btn btn-primary" id="signet-url-analyser"><?= __h('Analyser') ?></button>
    </div>
    <p class="signet-add-hint"><?= icon('upload') ?> <?= __h('Astuce : glissez un lien depuis votre navigateur ici, ou collez-le (Ctrl+V) n\'importe où sur la page.') ?></p>
    <p class="signet-status" id="signet-status" role="status"></p>
    <div class="signet-loading" id="signet-loading" hidden><span></span></div>
</section>

<aside class="card signet-bookmarklet-box">
        <p class="signet-bookmarklet-hint field-hint">
            <?= __('Certains sites bloquent la récupération automatique. Glissez ce bouton dans votre barre de favoris, puis cliquez dessus <strong>depuis la page à ajouter</strong> :') ?>

        </p>
        <a href="<?= h(signet_bookmarklet_href()) ?>" class="btn signet-bookmarklet"
           onclick="alert('<?= h(addslashes(__('Faites glisser ce bouton dans votre barre de favoris plutôt que de cliquer dessus ici.'))) ?>'); return false;">
            <?= icon('bookmark') ?> <?= __h('+ Ajouter à Signets') ?>

        </a>
</aside>
</div>

<section class="card signet-preview" id="signet-preview" hidden>
        <form method="post" action="/signets" id="signet-form" class="signet-preview-grid">
            <?= Csrf::field() ?>
            <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
            <input type="hidden" name="url" id="signet-url-hidden" value="">

            <div class="signet-preview-media">
                <div class="signet-preview-hero" id="signet-preview-hero"><img id="signet-preview-img" alt="" hidden></div>
                <div class="signet-images" id="signet-images"></div>
            </div>

            <div class="signet-preview-fields">
                <div class="field">
                    <label for="signet-titre"><?= __h('Titre') ?></label>
                    <input type="text" id="signet-titre" name="titre" required maxlength="255">
                </div>
                <div class="signet-preview-row">
                    <div class="field">
                        <label for="signet-prix"><?= __h('Prix repéré') ?></label>
                        <div class="input-with-suffix">
                            <input type="number" id="signet-prix" name="prix" step="0.01" min="0" placeholder="—">
                            <span class="input-suffix">€</span>
                        </div>
                    </div>
                    <div class="field">
                        <label for="signet-statut"><?= __h('Statut') ?></label>
                        <select id="signet-statut" name="statut">
                            <?php foreach (SIGNET_STATUTS as $cle => [$libelle]): ?>
                                <option value="<?= h($cle) ?>"><?= h(__($libelle)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label><?= __h('Catégorie') ?></label>
                    <div class="signet-chips-pick" id="signet-categories">
                        <label class="signet-chip-pick"><input type="radio" name="categorie_id" value="" checked><span><?= __h('Aucune') ?></span></label>
                        <?php foreach ($categories as $c): ?>
                            <label class="signet-chip-pick"><input type="radio" name="categorie_id" value="<?= (int)$c['id'] ?>"><span><?= h(__($c['nom'])) ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="signet-site-row">
                    <span id="signet-site" class="text-muted">—</span>
                    <a href="#" id="signet-open-link" target="_blank" rel="noopener noreferrer"><?= icon('external-link') ?> <?= __h('Ouvrir la page') ?></a>
                </div>
                <details class="signet-more">
                    <summary><?= __h('Description et notes') ?></summary>
                    <div class="field">
                        <label for="signet-description"><?= __h('Description') ?></label>
                        <textarea id="signet-description" name="description" rows="2"></textarea>
                    </div>
                    <div class="field">
                        <label for="signet-notes"><?= __h('Notes (optionnel)') ?></label>
                        <textarea id="signet-notes" name="notes" rows="2" placeholder="<?= __h('Pourquoi ce lien est intéressant, prix repéré…') ?>"></textarea>
                    </div>
                </details>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= __h('Ajouter le signet') ?></button>
                    <button type="button" class="btn" id="signet-cancel"><?= __h('Annuler') ?></button>
                </div>
            </div>
        </form>
</section>

<?php if ($totalSignets > 0): ?>
<form method="get" action="/signets" class="filters">
    <input type="hidden" name="vue" value="<?= h($vue) ?>">
    <div class="search-field">
        <input type="search" name="recherche" placeholder="<?= __h('Rechercher un signet, un site, une note…') ?>" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="<?= __h('Rechercher') ?>"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('categorie_id', __('Toutes les catégories'), array_map(static fn($n) => __($n), array_column($categories, 'nom', 'id')), $filtreCategories, true, false, null, array_column($categories, 'couleur', 'id')) ?>
    <?= multi_select_filter('statut', __('Tous les statuts'), $libellesStatuts, $filtreStatuts, true, false, null, array_map(static fn($s) => $s[1], SIGNET_STATUTS)) ?>
    <?php if ($filtresActifs): ?>
        <a href="<?= h($reinitialiser) ?>" class="btn btn-sm" data-reset-filters><?= __h('Réinitialiser') ?></a>
    <?php endif; ?>
    <div class="galerie-filter-tools signet-filter-tools">
        <select name="tri" aria-label="<?= __h('Tri des signets') ?>" onchange="this.form.submit()">
            <?php foreach (SIGNET_TRIS as $cle => [$libelle]): ?>
                <option value="<?= h($cle) ?>" <?= $tri === $cle ? 'selected' : '' ?>><?= h(__($libelle)) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="galerie-view-toggle" role="group" aria-label="<?= __h('Mode d\'affichage') ?>">
            <a href="<?= h($lien(['vue' => 'grille'])) ?>" class="btn btn-sm<?= $vue === 'grille' ? ' is-active' : '' ?>"><?= icon('layout-grid') ?> <?= __h('Grille') ?></a>
            <a href="<?= h($lien(['vue' => 'liste'])) ?>" class="btn btn-sm<?= $vue === 'liste' ? ' is-active' : '' ?>"><?= icon('list') ?> <?= __h('Liste') ?></a>
        </div>
    </div>
</form>
<?php endif; ?>

<?php if ($totalSignets === 0): ?>
    <div class="card signet-empty">
        <?= icon('bookmark') ?>
        <h3><?= __h('Votre bibliothèque de liens est vide') ?></h3>
        <ol>
            <li><?= __('<strong>Trouvez</strong> un produit, un tuto ou une idée sur le web.') ?></li>
            <li><?= __('<strong>Collez</strong> son adresse dans la barre ci-dessus : titre, image et prix sont récupérés tout seuls.') ?></li>
            <li><?= __('<strong>Classez</strong> (catégorie, statut) puis, une fois décidé, créez la pièce correspondante en un clic.') ?></li>
        </ol>
    </div>
<?php elseif (empty($epingles) && empty($groupes)): ?>
    <div class="card empty-state"><?= __h('Aucun signet ne correspond à ces filtres.') ?>

        <a href="<?= h($reinitialiser) ?>" data-reset-filters><?= __h('Réinitialiser') ?></a>
    </div>
<?php else: ?>
    <div class="signet-sections">
        <?php if ($epingles): ?>
            <details class="signet-section signet-section-epingles" open data-section="epingles">
                <summary>
                    <span class="signet-section-title"><?= icon('pin') ?> <?= __h('Épinglés') ?></span>
                    <span class="signet-section-count"><?= count($epingles) ?></span>
                </summary>
                <div class="signet-grid is-<?= h($vue) ?>">
                    <?php foreach ($epingles as $s): View::partial('signets/_card', ['s' => $s]); endforeach; ?>
                </div>
            </details>
        <?php endif; ?>

        <?php foreach ($groupes as $categorieNom => $signets): ?>
            <?php
            $catId = 0;
            foreach ($categories as $c) {
                if ($c['nom'] === $categorieNom) {
                    $catId = (int)$c['id'];
                    break;
                }
            }
            ?>
            <details class="signet-section" open data-section="cat-<?= $catId ?>" data-drop-categorie="<?= $catId ?>">
                <summary>
                    <span class="signet-section-title"><?= h(__($categorieNom)) ?></span>
                    <span class="signet-section-count"><?= count($signets) ?></span>
                </summary>
                <div class="signet-grid is-<?= h($vue) ?>">
                    <?php foreach ($signets as $s): View::partial('signets/_card', ['s' => $s]); endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </div>

    <dialog id="edit-signet" class="popover">
        <div class="popover-header">
            <h3><?= __h('Modifier le signet') ?></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <?php View::partial('signets/_form', ['categories' => $categories, 'tasks' => $tasks]); ?>
        </div>
    </dialog>
<?php endif; ?>
