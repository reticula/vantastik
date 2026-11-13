<?php
/**
 * Ligne de la vue liste de Pièces & coûts : case « payé » (un clic), nom avec ses notes, catégorie, fournisseur, montants, écart en pastille,
 * statut modifiable sur place. Colonnes dans l'ordre de data-cartes (voir pieces/index.php).
 * @var array $p Ligne pièce (voir la requête de piece_index() pour les colonnes calculées).
 * @var array $statuts statut => couleur
 */
$ecart = $p['total_reel'] !== null ? (float)$p['total_reel'] - (float)($p['total_prevu'] ?? 0) : null;
$livree = Vocab::is($p['statut'], 'delivered');
// Filet de la couleur du statut au bord gauche de la ligne (gris pour « À prévoir »).
$couleurStatut = couleur_hex_valide($statuts[$p['statut']] ?? null);
$qte = (float)$p['quantite'];
?>
<tr class="liste-ligne<?= $livree ? ' row-livree' : '' ?><?= $p['paye'] ? ' is-payee' : '' ?>"<?= $couleurStatut !== null ? ' style="--statut-couleur:' . h($couleurStatut) . '"' : '' ?>>
    <td class="paye-col">
        <form method="post" action="/pieces/<?= (int)$p['id'] ?>/paye" class="four-paye-form">
            <?= Csrf::field() ?>
            <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
            <input type="hidden" name="paye" value="<?= $p['paye'] ? '0' : '1' ?>">
            <button type="submit" class="four-paye" aria-pressed="<?= $p['paye'] ? 'true' : 'false' ?>" title="<?= $p['paye'] ? __h('Marquer comme non payé') : __h('Marquer comme payé') ?>"><?= icon('check') ?></button>
        </form>
    </td>
    <td class="liste-nom-col">
        <button type="button" class="row-nom-btn liste-nom" data-open-popover="edit-piece-<?= $p['id'] ?>" title="<?= h(__f('Modifier « %s »', $p['nom'])) ?>">
            <?= $qte != 1.0 ? '<span class="liste-qte">' . h(piece_nombre_fmt($qte)) . ' ×</span> ' : '' ?><strong><?= h($p['nom']) ?></strong>
        </button>
        <?php if (trim((string)$p['notes']) !== ''): ?>
            <p class="liste-notes" title="<?= h($p['notes']) ?>"><?= h($p['notes']) ?></p>
        <?php endif; ?>
    </td>
    <td class="liste-cat"><span class="liste-cat-pastille"><?= categorie_pastille($p['categorie_couleur'] ?? null) ?> <?= h(__($p['categorie_nom'])) ?></span></td>
    <td class="liste-fournisseur truncate"><?= fournisseur_display($p['fournisseur']) ?></td>
    <td class="num poids-col"><?= (float)$p['poids_total'] > 0 ? piece_poids_fmt((float)$p['poids_total']) : '<span class="text-muted">—</span>' ?></td>
    <td class="num cout-prevu-col"><?= euros($p['total_prevu']) ?></td>
    <td class="num cout-reel-col">
        <?php if ($p['total_reel'] === null): ?>
            <span class="text-muted" title="<?= __h('Coût réel non renseigné (pièce pas encore achetée)') ?>">—</span>
        <?php else: ?>
            <strong><?= euros($p['total_reel']) ?></strong>
        <?php endif; ?>
    </td>
    <td class="num ecart-col">
        <?php if ($ecart === null || abs($ecart) < 0.005): ?>
            <span class="text-muted">—</span>
        <?php else: ?>
            <span class="chip chip-count <?= $ecart > 0 ? 'chip-danger' : 'chip-success' ?>"><?= $ecart > 0 ? '+' : '' ?><?= euros($ecart) ?></span>
        <?php endif; ?>
    </td>
    <td class="statut-col"><?= badge_select('statut_piece', $p['statut'], '/pieces/' . $p['id'] . '/statut') ?></td>
    <td class="row-actions actions-col">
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
