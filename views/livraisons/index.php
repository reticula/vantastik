<div class="toolbar">
    <h1><?= icon('package') ?> <?= __h('Suivi des livraisons') ?></h1>
</div>

<div class="tabs">
    <a href="/livraisons?vue=statuts" class="<?= $vue === 'statuts' ? 'active' : '' ?>"><?= icon('layout-grid') ?> <?= __h('Vue statuts') ?></a>
    <a href="/livraisons?vue=liste" class="<?= $vue === 'liste' ? 'active' : '' ?>"><?= icon('list') ?> <?= __h('Vue liste') ?></a>
</div>

<details class="card ajout-carte">
    <summary><span class="ajout-carte-plus" aria-hidden="true"><?= icon('plus') ?></span> <?= __h('Ajouter une livraison') ?></summary>
    <div class="ajout-carte-form">
        <?php View::partial('livraisons/_form', [
            'livraison' => null, 'pieces' => $pieces, 'pieceLiees' => [], 'statuts' => $statuts, 'action' => '/livraisons',
        ]); ?>
    </div>
</details>

<form method="get" action="/livraisons" class="filters">
    <input type="hidden" name="vue" value="<?= h($vue) ?>">
    <div class="search-field">
        <input type="search" name="recherche" placeholder="<?= __h('Rechercher un article, un suivi, une note…') ?>" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="<?= __h('Rechercher') ?>"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('statut', __('Tous les statuts'), array_combine(array_keys($statuts), array_map('__', array_keys($statuts))), $filtreStatuts) ?>
    <?php if ($filtreStatuts || $recherche !== ''): ?>
        <a href="/livraisons?vue=<?= h($vue) ?>" class="btn btn-sm" data-reset-filters><?= __h('Réinitialiser') ?></a>
    <?php endif; ?>
</form>

<?php if (empty($livraisons)): ?>
    <div class="card empty-state"><?= __h('Aucune livraison ne correspond à ces filtres.') ?></div>
<?php elseif ($vue === 'statuts'): ?>
    <?php /* Une colonne par statut, couleur du statut en repère : on voit d'un coup d'œil où en est chaque commande. */ ?>
    <div class="statuts-board">
    <?php foreach ($colonnes as $statut => $colonne): ?>
        <?php $couleur = couleur_hex_valide($colonne['couleur']) ?? '#64748b'; ?>
        <?php /* data-statut seulement pour un statut de la liste : un statut renommé depuis n'existe plus dans le <select>, on ne peut donc pas y déposer. */ ?>
        <?php /* Seule « En attente » se masque quand elle est vide (statut rare) ; les autres colonnes restent visibles même vides. */ ?>
        <section class="statut-colonne<?= !$colonne['livraisons'] && Vocab::key($statut) === 'on_hold' ? ' is-vide' : '' ?>"<?= $colonne['couleur'] !== null ? ' data-statut="' . h($statut) . '"' : '' ?> style="--statut-couleur:<?= h($couleur) ?>">
            <header class="statut-colonne-tete">
                <span class="statut-colonne-titre"><?= h(__($statut)) ?></span>
                <span class="statut-colonne-nb"><?= count($colonne['livraisons']) ?></span>
            </header>
            <div class="statut-colonne-cartes">
                <?php foreach ($colonne['livraisons'] as $l): ?>
                    <?php View::partial('livraisons/_carte', ['l' => $l, 'pieceLiees' => $pieceLieesParLivraison[$l['id']] ?? [], 'statuts' => $statuts]); ?>
                <?php endforeach; ?>
                <?php if (!$colonne['livraisons']): ?>
                    <div class="statut-colonne-vide"><?= __h('Aucune livraison') ?></div>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
    </div>
<?php else: ?>
<?php $sortBase = array_filter(['vue' => 'liste', 'statut' => $filtreStatuts, 'recherche' => $recherche]); ?>
<div class="card">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <?= sort_th(__('Article'), 'article', $tri, $direction, $sortBase) ?>
            <?= sort_th(__('Suivi'), 'fournisseur', $tri, $direction, $sortBase) ?>
            <?= sort_th(__('Commandé le'), 'date_commande', $tri, $direction, $sortBase, 'date-col') ?>
            <?= sort_th(__('Prévu le'), 'date_prevue', $tri, $direction, $sortBase, 'date-col') ?>
            <?= sort_th(__('Livré le'), 'date_reelle', $tri, $direction, $sortBase, 'date-col') ?>
            <?= sort_th(__('Statut'), 'statut', $tri, $direction, $sortBase, 'statut-col') ?>
            <?= sort_th(__('Retard'), 'retard', $tri, $direction, $sortBase, 'num retard-col') ?>
            <?= sort_th(__('Délai'), 'delai', $tri, $direction, $sortBase, 'num delai-col') ?>
            <th class="notes-cell"><?= __h('Notes') ?></th><th class="actions-col"></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($livraisons as $l):
            // Vert "Livré", rouge "En retard" (même logique que la colonne Retard ci-dessous),
            // grisée/barrée "Remboursé" comme les tâches terminées (row-done, voir style.css) :
            // remboursement clos, plus suivi activement. "Remb. en cours" reste en revanche encore
            // actif : pas barré, juste coloré dans la couleur de son badge (couleur personnalisable
            // via Paramètres, d'où un style inline plutôt qu'une classe figée dans le CSS).
            // Comparaisons par clé de vocabulaire (Vocab) : valable pour une base française comme anglaise.
            $statutCle = Vocab::key($l['statut']);
            $rowClass = match ($statutCle) {
                'delivered' => 'row-livree',
                'late' => 'row-en-retard',
                'refunded' => 'row-done',
                default => '',
            };
            $rowStyle = $statutCle === 'refund_pending' ? 'color:' . h($statuts[$l['statut']] ?? '#64748b') . ';' : '';
            // Dates figées en texte simple pour ces mêmes lignes (comme taches/index.php pour les
            // tâches "Terminé") : une livraison reçue, remboursée ou en cours de remboursement n'a
            // plus de dates à corriger.
            $datesFigees = in_array($statutCle, ['delivered', 'refunded', 'refund_pending'], true);
        ?>
            <tr class="<?= h($rowClass) ?>"<?= $rowStyle !== '' ? ' style="' . $rowStyle . '"' : '' ?>>
                <td class="article-cell">
                    <button type="button" class="row-nom-btn" data-open-popover="edit-livraison-<?= $l['id'] ?>" title="<?= h(__f('Modifier « %s »', $l['article'])) ?>">
                        <strong><?= h($l['article']) ?></strong>
                    </button>
                </td>
                <td><?= fournisseur_display($l['fournisseur']) ?></td>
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
                <td><?= badge_select('statut_livraison', $l['statut'], '/livraisons/' . $l['id'] . '/statut') ?></td>
                <td class="num retard-col">
                    <?php if ((int)$l['jours_retard'] > 0): ?>
                        <span style="color:var(--danger)"><?= h(sprintf(_x('%d j', 'livraison'), (int)$l['jours_retard'])) ?></span>
                    <?php else: ?>
                        <span class="text-muted"><?= h(sprintf(_x('%d j', 'livraison'), 0)) ?></span>
                    <?php endif; ?>
                </td>
                <td class="num delai-col"><?= $l['delai_jours'] !== null ? h(sprintf(_x('%d j', 'livraison'), (int)$l['delai_jours'])) : '—' ?></td>
                <td class="notes-cell" title="<?= h($l['notes']) ?>"><?= h($l['notes']) ?></td>
                <td class="row-actions">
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
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<?php /* Popovers de modification, partagés par la vue liste et la vue statuts. */ ?>
<?php foreach ($livraisons as $l): ?>
<dialog id="edit-livraison-<?= $l['id'] ?>" class="popover">
    <div class="popover-header">
        <h3><?= __h('Modifier la livraison') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('livraisons/_form', [
            'livraison' => $l, 'pieces' => $pieces, 'pieceLiees' => $pieceLieesParLivraison[$l['id']] ?? [], 'statuts' => $statuts,
            'action' => '/livraisons/' . $l['id'], 'cancelPopover' => true,
        ]); ?>
    </div>
</dialog>
<?php endforeach; ?>
