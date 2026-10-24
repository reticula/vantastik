<div class="toolbar">
    <h1><?= icon('package') ?> Suivi des livraisons</h1>
</div>

<details class="card ajout-carte">
    <summary><span class="ajout-carte-plus" aria-hidden="true"><?= icon('plus') ?></span> Ajouter une livraison</summary>
    <div class="ajout-carte-form">
        <?php View::partial('livraisons/_form', [
            'livraison' => null, 'pieces' => $pieces, 'pieceLiees' => [], 'statuts' => $statuts, 'action' => '/livraisons',
        ]); ?>
    </div>
</details>

<form method="get" action="/livraisons" class="filters">
    <div class="search-field">
        <input type="search" name="recherche" placeholder="Rechercher un article, un suivi, une note…" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="Rechercher"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('statut', 'Tous les statuts', array_combine(array_keys($statuts), array_keys($statuts)), $filtreStatuts) ?>
    <?php if ($filtreStatuts || $recherche !== ''): ?>
        <a href="/livraisons" class="btn btn-sm" data-reset-filters>Réinitialiser</a>
    <?php endif; ?>
</form>

<?php if (empty($livraisons)): ?>
    <div class="card empty-state">Aucune livraison ne correspond à ces filtres.</div>
<?php else: ?>
<?php $sortBase = array_filter(['statut' => $filtreStatuts, 'recherche' => $recherche]); ?>
<div class="card">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <?= sort_th('Article', 'article', $tri, $direction, $sortBase) ?>
            <?= sort_th('Suivi', 'fournisseur', $tri, $direction, $sortBase) ?>
            <?= sort_th('Commandé le', 'date_commande', $tri, $direction, $sortBase, 'date-col') ?>
            <?= sort_th('Prévu le', 'date_prevue', $tri, $direction, $sortBase, 'date-col') ?>
            <?= sort_th('Livré le', 'date_reelle', $tri, $direction, $sortBase, 'date-col') ?>
            <?= sort_th('Statut', 'statut', $tri, $direction, $sortBase, 'statut-col') ?>
            <?= sort_th('Retard', 'retard', $tri, $direction, $sortBase, 'num retard-col') ?>
            <?= sort_th('Délai', 'delai', $tri, $direction, $sortBase, 'num delai-col') ?>
            <th class="notes-cell">Notes</th><th class="actions-col"></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($livraisons as $l):
            // Vert "Livré", rouge "En retard" (même logique que la colonne Retard ci-dessous),
            // grisée/barrée "Remboursé" comme les tâches terminées (row-done, voir style.css) :
            // remboursement clos, plus suivi activement. "Remb. en cours" reste en revanche encore
            // actif : pas barré, juste coloré dans la couleur de son badge (couleur personnalisable
            // via Paramètres, d'où un style inline plutôt qu'une classe figée dans le CSS).
            $rowClass = match (true) {
                $l['statut'] === 'Livré' => 'row-livree',
                $l['statut'] === 'En retard' => 'row-en-retard',
                $l['statut'] === 'Remboursé' => 'row-done',
                default => '',
            };
            $rowStyle = $l['statut'] === 'Remb. en cours' ? 'color:' . h($statuts[$l['statut']] ?? '#64748b') . ';' : '';
            // Dates figées en texte simple pour ces mêmes lignes (comme taches/index.php pour les
            // tâches "Terminé") : une livraison reçue, remboursée ou en cours de remboursement n'a
            // plus de dates à corriger.
            $datesFigees = in_array($l['statut'], ['Livré', 'Remboursé', 'Remb. en cours'], true);
        ?>
            <tr class="<?= h($rowClass) ?>"<?= $rowStyle !== '' ? ' style="' . $rowStyle . '"' : '' ?>>
                <td class="article-cell">
                    <button type="button" class="row-nom-btn" data-open-popover="edit-livraison-<?= $l['id'] ?>" title="Modifier « <?= h($l['article']) ?> »">
                        <?= h($l['article']) ?>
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
                        <span style="color:var(--danger)"><?= (int)$l['jours_retard'] ?> j</span>
                    <?php else: ?>
                        <span class="text-muted">0 j</span>
                    <?php endif; ?>
                </td>
                <td class="num delai-col"><?= $l['delai_jours'] !== null ? (int)$l['delai_jours'] . ' j' : '—' ?></td>
                <td class="notes-cell" title="<?= h($l['notes']) ?>"><?= h($l['notes']) ?></td>
                <td class="row-actions">
                    <div class="kebab">
                        <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="Actions"><?= icon('more-vertical') ?></button>
                        <div class="kebab-menu">
                            <button type="button" class="kebab-item" data-open-popover="edit-livraison-<?= $l['id'] ?>"><?= icon('pencil') ?> Modifier</button>
                            <form method="post" action="/livraisons/<?= $l['id'] ?>/delete" data-confirm="Supprimer cette livraison ?">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                                <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> Supprimer</button>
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

<?php foreach ($livraisons as $l): ?>
<dialog id="edit-livraison-<?= $l['id'] ?>" class="popover">
    <div class="popover-header">
        <h3>Modifier la livraison</h3>
        <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('livraisons/_form', [
            'livraison' => $l, 'pieces' => $pieces, 'pieceLiees' => $pieceLieesParLivraison[$l['id']] ?? [], 'statuts' => $statuts,
            'action' => '/livraisons/' . $l['id'], 'cancelPopover' => true,
        ]); ?>
    </div>
</dialog>
<?php endforeach; ?>
<?php endif; ?>
