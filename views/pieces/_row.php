<?php
/** @var array $p Ligne pièce (voir la requête de piece_index() pour les colonnes calculées). */
/** @var bool $showCategorie Affiche la colonne Catégorie (vue liste) ou non (déjà dans l'en-tête du groupe, vue par catégorie). */
$showCategorie = $showCategorie ?? true;
/** @var bool $showFournisseur Affiche la colonne Fournisseur (masquée en vue par fournisseur : déjà dans l'en-tête du groupe). */
$showFournisseur = $showFournisseur ?? true;
/** @var bool $colonnesFixes Largeurs figées (nom/fournisseur/catégorie/actions) pour aligner les tableaux d'une vue à plusieurs groupes ; par défaut seulement en vue par catégorie. */
$colonnesFixes = $colonnesFixes ?? !$showCategorie;
$ecart = $p['total_reel'] !== null ? (float)$p['total_reel'] - (float)($p['total_prevu'] ?? 0) : null;
// Même code couleur que les livraisons "Livré" (voir livraisons/index.php et .row-livree dans
// style.css) : une pièce reçue ne doit plus attirer l'œil comme celles encore à suivre.
$rowClass = Vocab::is($p['statut'], 'delivered') ? 'row-livree' : '';
?>
<tr class="<?= $rowClass ?>">
    <td class="<?= $colonnesFixes ? 'nom-col' : '' ?>">
        <button type="button" class="row-nom-btn<?= $colonnesFixes ? ' truncate' : '' ?>" data-open-popover="edit-piece-<?= $p['id'] ?>" title="<?= h(__f('Modifier « %s »', $p['nom'])) ?>">
            <strong><?= h($p['nom']) ?></strong>
        </button>
    </td>
    <?php if ($showCategorie): ?>
        <td class="<?= $colonnesFixes ? 'categorie-col truncate' : '' ?>"><?= categorie_pastille($p['categorie_couleur'] ?? null) ?> <?= h(__($p['categorie_nom'])) ?></td>
    <?php endif; ?>
    <td class="num qte-col"><?= piece_nombre_fmt((float)$p['quantite']) ?></td>
    <td class="num poids-col">
        <?php if ((float)$p['poids_total'] > 0): ?>
            <?= piece_poids_fmt((float)$p['poids_total']) ?>

        <?php else: ?>
            <span class="text-muted">—</span>
        <?php endif; ?>
    </td>
    <td class="num cout-prevu-col"><?= euros($p['total_prevu']) ?></td>
    <td class="num cout-reel-col">
        <?php if ($p['total_reel'] === null): ?>
            <span class="text-muted" title="<?= __h('Coût réel non renseigné (pièce pas encore achetée)') ?>">—</span>
        <?php else: ?>
            <?= euros($p['total_reel']) ?>
        <?php endif; ?>
    </td>
    <td class="num ecart-col" <?= $ecart !== null ? 'style="color:' . ($ecart > 0 ? 'var(--danger)' : ($ecart < 0 ? 'var(--success)' : 'inherit')) . '"' : '' ?>>
        <?php if ($ecart === null): ?>
            <span class="text-muted">—</span>
        <?php else: ?>
            <?= $ecart > 0 ? '+' : '' ?><?= euros($ecart) ?>
        <?php endif; ?>
    </td>
    <?php if ($showFournisseur): ?>
        <td class="<?= $colonnesFixes ? 'fournisseur-col truncate' : '' ?>"><?= fournisseur_display($p['fournisseur']) ?></td>
    <?php endif; ?>
    <td><?= badge_select('statut_piece', $p['statut'], '/pieces/' . $p['id'] . '/statut') ?></td>
    <td class="paye-col"><?= $p['paye'] ? icon('check-circle', 'icon-success') : icon('x-circle', 'icon-muted') ?></td>
    <td class="notes-cell" title="<?= h($p['notes']) ?>"><?= h($p['notes']) ?></td>
    <td class="row-actions <?= $colonnesFixes ? 'actions-col' : '' ?>">
        <div class="kebab">
            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
            <div class="kebab-menu">
                <button type="button" class="kebab-item" data-open-popover="edit-piece-<?= $p['id'] ?>"><?= icon('pencil') ?> <?= __h('Modifier') ?></button>
                <form method="post" action="/pieces/<?= $p['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer « %s » ?', $p['nom'])) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                    <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
                </form>
            </div>
        </div>
    </td>
</tr>
