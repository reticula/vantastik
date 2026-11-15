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
<div class="toolbar">
    <h1><?= icon('bookmark') ?> <?= __h('Signets') ?></h1>
</div>

<?php View::partial('_ajout_flottant', ['id' => 'signet-preview', 'label' => __('Ajouter un lien'), 'bulle' => __("Ajoutez un lien d'un clic, ici")]); ?>

<?php /* Fenêtre d'ajout (bouton rond en bas à gauche, comme les autres pages) : on y colle ou dépose l'adresse, puis la fiche à confirmer apparaît une fois le lien analysé (ou rapporté par le bookmarklet). Mêmes briques que les autres fenêtres (.form-sheet) ; les <select> cachés restent la source de vérité, pilotés par les pastilles (assets/app.js). */ ?>
<dialog id="signet-preview" class="popover">
    <div class="popover-header">
        <h3><?= __h('Ajouter un signet') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <form method="post" action="/signets" id="signet-form" class="form-sheet signet-form" data-tache-form>
            <?= Csrf::field() ?>
            <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
            <input type="hidden" name="url" id="signet-url-hidden" value="">

            <section class="form-panel signet-ajout">
                <div class="field">
                    <label class="form-label" for="signet-url-input"><?= __h('Adresse du lien') ?></label>
                    <div class="signet-add-row">
                        <input type="url" id="signet-url-input" placeholder="<?= __h('Collez le lien d\'un produit, d\'un tuto, d\'une idée…') ?>" autocomplete="off">
                        <button type="button" class="btn btn-primary" id="signet-url-analyser"><?= __h('Analyser') ?></button>
                    </div>
                    <p class="signet-add-hint"><?= __h('Glissez un lien depuis votre navigateur sur la page, ou collez-le (Ctrl+V) n\'importe où.') ?></p>
                    <p class="signet-status" id="signet-status" role="status"></p>
                    <div class="signet-loading" id="signet-loading" hidden><span></span></div>
                </div>
                <div class="signet-bookmarklet-box">
                    <p class="signet-bookmarklet-hint"><?= __('Certains sites bloquent la récupération automatique. Glissez ce bouton dans votre barre de favoris, puis cliquez dessus <strong>depuis la page à ajouter</strong> :') ?></p>
                    <a href="<?= h(signet_bookmarklet_href()) ?>" class="btn btn-sm signet-bookmarklet"
                       onclick="alert('<?= h(addslashes(__('Faites glisser ce bouton dans votre barre de favoris plutôt que de cliquer dessus ici.'))) ?>'); return false;">
                        <?= icon('bookmark') ?> <?= __h('+ Ajouter à Signets') ?>
                    </a>
                </div>
            </section>

            <div class="signet-fiche stack stack-lg" id="signet-fiche" hidden>
            <div class="signet-apercu">
                <div class="signet-preview-hero" id="signet-preview-hero"><img id="signet-preview-img" class="cover" alt="" hidden><span class="signet-preview-hero-vide"><?= __h('Aucune illustration') ?></span></div>
                <div class="signet-images" id="signet-images"></div>
            </div>

            <div class="form-title">
                <label class="sr-only" for="signet-titre"><?= __h('Titre') ?></label>
                <input type="text" id="signet-titre" name="titre" class="form-title-input" required maxlength="255" autocomplete="off" placeholder="<?= __h('Titre') ?>">
            </div>
            <div class="signet-site-row">
                <span id="signet-site" class="text-muted">—</span>
                <a href="#" id="signet-open-link" target="_blank" rel="noopener noreferrer"><?= icon('external-link') ?> <?= __h('Ouvrir la page') ?></a>
            </div>

            <div class="form-panels">
                <section class="form-panel">
                    <div class="field">
                        <label class="form-label" for="signet-prix"><?= __h('Prix repéré') ?></label>
                        <div class="input-with-suffix">
                            <input type="number" id="signet-prix" name="prix" step="0.01" min="0" placeholder="—">
                            <span class="input-suffix">€</span>
                        </div>
                    </div>
                </section>
                <section class="form-panel form-panel-progress">
                    <div class="form-label"><?= __h('Statut') ?></div>
                    <select id="signet-statut" name="statut" hidden>
                        <?php foreach (SIGNET_STATUTS as $cle => [$libelle]): ?>
                            <option value="<?= h($cle) ?>"><?= h(__($libelle)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-chips" role="group" aria-label="<?= __h('Statut') ?>" data-tf-chips="statut">
                        <?php foreach (SIGNET_STATUTS as $cle => [$libelle, $couleur]): ?>
                            <button type="button" class="chip chip-pick" data-tf-valeur="<?= h($cle) ?>" data-tf-couleur="<?= h($couleur) ?>" aria-pressed="<?= $cle === 'a_voir' ? 'true' : 'false' ?>" style="--chip-couleur:<?= h($couleur) ?>"><span class="chip-dot"></span><?= h(__($libelle)) ?></button>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <section class="form-panel">
                <div class="form-label"><?= __h('Catégorie') ?></div>
                <select id="signet-categorie" name="categorie_id" hidden>
                    <option value=""><?= __h('Aucune') ?></option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= h(__($c['nom'])) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-chips" role="group" aria-label="<?= __h('Catégorie') ?>" data-tf-chips="categorie_id">
                    <button type="button" class="chip chip-pick signet-chip-aucune" data-tf-valeur="" aria-pressed="true"><span class="chip-dot"></span><?= __h('Aucune') ?></button>
                    <?php foreach ($categories as $c): ?>
                        <button type="button" class="chip chip-pick" data-tf-valeur="<?= (int)$c['id'] ?>" aria-pressed="false" style="--chip-couleur:<?= h($c['couleur'] ?: 'var(--primary)') ?>"><span class="chip-dot"></span><?= h(__($c['nom'])) ?></button>
                    <?php endforeach; ?>
                </div>
            </section>

            <details class="signet-more form-panel">
                <summary><?= __h('Description et notes') ?></summary>
                <div class="field">
                    <label class="form-label" for="signet-description"><?= __h('Description') ?></label>
                    <textarea id="signet-description" name="description" rows="2"></textarea>
                </div>
                <div class="field">
                    <label class="form-label" for="signet-notes"><?= __h('Notes (optionnel)') ?></label>
                    <textarea id="signet-notes" name="notes" rows="2" placeholder="<?= __h('Pourquoi ce lien est intéressant, prix repéré…') ?>"></textarea>
                </div>
            </details>

            <div class="form-actions form-actions-end">
                <button type="button" class="btn" id="signet-cancel"><?= __h('Annuler') ?></button>
                <button type="submit" class="btn btn-primary"><?= __h('Ajouter le signet') ?></button>
            </div>
            </div>
        </form>
    </div>
</dialog>

<?php if ($totalSignets > 0): ?>
<?php /* Filtres comme sur les autres pages : recherche, listes déroulantes catégorie et statut, puis tri et affichage. */ ?>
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
    <div class="signet-etapes enter-stagger">
        <div class="card card-cell signet-etape">
            <span class="stat stat-xl signet-etape-num">1</span>
            <p><?= __('<strong>Trouvez</strong> un produit, un tuto ou une idée sur le web.') ?></p>
        </div>
        <div class="card card-cell signet-etape">
            <span class="stat stat-xl signet-etape-num">2</span>
            <p><?= __('<strong>Collez</strong> son adresse avec le bouton + en bas à gauche : titre, image et prix sont récupérés tout seuls.') ?></p>
        </div>
        <div class="card card-cell signet-etape">
            <span class="stat stat-xl signet-etape-num">3</span>
            <p><?= __('<strong>Classez</strong> (catégorie, statut) puis, une fois décidé, créez la pièce correspondante en un clic.') ?></p>
        </div>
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
                    <span class="chip chip-count"><?= count($epingles) ?></span>
                </summary>
                <div class="signet-grid enter-stagger is-<?= h($vue) ?>">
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
                    <span class="chip chip-count"><?= count($signets) ?></span>
                </summary>
                <div class="signet-grid enter-stagger is-<?= h($vue) ?>">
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
