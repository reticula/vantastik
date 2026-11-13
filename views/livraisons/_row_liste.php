<?php
/**
 * Ligne de la vue liste des livraisons : filet de la couleur du statut, article avec ses notes, suivi, trois dates (modifiables sur place
 * tant que la livraison est en cours), retard en pastille, délai, statut modifiable sur place. Colonnes dans l'ordre de data-cartes.
 * @var array $l ligne de livraison_index()
 * @var array $statuts statut => couleur
 * @var mixed $fieldError erreur de champ à signaler sur une date (voir pull_field_error())
 */
// Vert « Livré », rouge « En retard », grisée « Remboursé » ; « Remb. en cours » garde la couleur de son badge (personnalisable dans les Paramètres).
// Comparaisons par clé de vocabulaire (Vocab) : valable pour une base française comme anglaise.
$statutCle = Vocab::key($l['statut']);
$rowClass = match ($statutCle) {
    'delivered' => 'row-livree',
    'late' => 'row-en-retard',
    'refunded' => 'row-done',
    default => '',
};
$rowStyle = $statutCle === 'refund_pending' ? 'color:' . h($statuts[$l['statut']] ?? '#64748b') . ';' : '';
// Dates en texte simple pour les livraisons reçues, remboursées ou en cours de remboursement : plus rien à corriger.
$datesFigees = in_array($statutCle, ['delivered', 'refunded', 'refund_pending'], true);
$couleurStatut = couleur_hex_valide($statuts[$l['statut']] ?? null);
?>
<tr class="liste-ligne <?= h($rowClass) ?>" style="<?= $couleurStatut !== null ? '--statut-couleur:' . h($couleurStatut) . ';' : '' ?><?= $rowStyle ?>">
    <td class="liste-nom-col">
        <button type="button" class="row-nom-btn liste-nom" data-open-popover="edit-livraison-<?= $l['id'] ?>" title="<?= h(__f('Modifier « %s »', $l['article'])) ?>">
            <strong><?= h($l['article']) ?></strong>
        </button>
        <?php if (trim((string)$l['notes']) !== ''): ?>
            <p class="liste-notes" title="<?= h($l['notes']) ?>"><?= h($l['notes']) ?></p>
        <?php endif; ?>
    </td>
    <td class="liste-fournisseur truncate"><?= fournisseur_display($l['fournisseur']) ?></td>
    <?php if ($datesFigees): ?>
        <td class="date-static"><?= french_date($l['date_commande']) ?></td>
        <td class="date-static"><?= french_date($l['date_livraison_prevue']) ?></td>
        <td class="date-static"><?= french_date($l['date_livraison_reelle']) ?></td>
    <?php else: ?>
        <td><?= date_inline_input('date_commande', $l['date_commande'], '/livraisons/' . $l['id'] . '/dates', [
            'date_livraison_prevue' => $l['date_livraison_prevue'],
            'date_livraison_reelle' => $l['date_livraison_reelle'],
        ]) ?></td>
        <td><?= date_inline_input('date_livraison_prevue', $l['date_livraison_prevue'], '/livraisons/' . $l['id'] . '/dates', [
            'date_commande' => $l['date_commande'],
            'date_livraison_reelle' => $l['date_livraison_reelle'],
        ], field_error_matches($fieldError, 'livraison', $l['id'], 'date_livraison_prevue')) ?></td>
        <td><?= date_inline_input('date_livraison_reelle', $l['date_livraison_reelle'], '/livraisons/' . $l['id'] . '/dates', [
            'date_commande' => $l['date_commande'],
            'date_livraison_prevue' => $l['date_livraison_prevue'],
        ], field_error_matches($fieldError, 'livraison', $l['id'], 'date_livraison_reelle')) ?></td>
    <?php endif; ?>
    <td class="num retard-col">
        <?php if ((int)$l['jours_retard'] > 0): ?>
            <span class="chip chip-count chip-danger"><?= h(sprintf(_x('%d j', 'livraison'), (int)$l['jours_retard'])) ?></span>
        <?php else: ?>
            <span class="text-muted">—</span>
        <?php endif; ?>
    </td>
    <td class="num delai-col"><?= $l['delai_jours'] !== null ? h(sprintf(_x('%d j', 'livraison'), (int)$l['delai_jours'])) : '<span class="text-muted">—</span>' ?></td>
    <td class="statut-col"><?= badge_select('statut_livraison', $l['statut'], '/livraisons/' . $l['id'] . '/statut') ?></td>
    <td class="row-actions actions-col">
        <div class="kebab">
            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
            <div class="kebab-menu">
                <button type="button" class="kebab-item" data-open-popover="edit-livraison-<?= $l['id'] ?>"><?= icon('pencil') ?> <?= __h('Modifier') ?></button>
                <form method="post" action="/livraisons/<?= $l['id'] ?>/delete" data-confirm="<?= __h('Supprimer cette livraison ?') ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                    <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
                </form>
            </div>
        </div>
    </td>
</tr>
