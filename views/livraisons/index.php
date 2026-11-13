<div class="toolbar">
    <h1><?= icon('package') ?> <?= __h('Suivi des livraisons') ?></h1>
</div>

<div class="tabs">
    <a href="/livraisons?vue=synthese" class="<?= $vue === 'synthese' ? 'active' : '' ?>"><?= icon('layout-dashboard') ?> <span class="tab-label"><?= __h('Synthèse') ?></span></a>
    <a href="/livraisons?vue=statuts" class="<?= $vue === 'statuts' ? 'active' : '' ?>"><?= icon('layout-grid') ?> <span class="tab-label"><?= __h('Par statut') ?></span></a>
    <a href="/livraisons?vue=liste" class="<?= $vue === 'liste' ? 'active' : '' ?>"><?= icon('list') ?> <span class="tab-label"><?= __h('Liste') ?></span></a>
</div>

<?php View::partial('_ajout_flottant', ['id' => 'ajouter-livraison', 'label' => __('Ajouter une livraison'), 'bulle' => __("Ajoutez une livraison d'un clic, ici")]); ?>
<dialog id="ajouter-livraison" class="popover">
    <div class="popover-header">
        <h3><?= __h('Ajouter une livraison') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('livraisons/_form', [
            'livraison' => null, 'pieces' => $pieces, 'pieceLiees' => [], 'statuts' => $statuts, 'action' => '/livraisons', 'cancelPopover' => true,
        ]); ?>
    </div>
</dialog>

<?php if ($vue !== 'synthese'): ?>
<form method="get" action="/livraisons" class="filters">
    <input type="hidden" name="vue" value="<?= h($vue) ?>">
    <div class="search-field">
        <input type="search" name="recherche" placeholder="<?= __h('Rechercher un article, un suivi, une note…') ?>" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="<?= __h('Rechercher') ?>"><?= icon('search') ?></button>
    </div>
    <?php
        // Pastilles de statut (avec le nombre de livraisons) à la place du filtre « Tous les statuts » ; un clic ajoute ou retire un statut.
        $statutsActifs = array_map('strval', $filtreStatuts);
        $baseChips = array_filter(['vue' => $vue, 'recherche' => $recherche, 'tri' => $tri !== 'statut' ? $tri : null, 'direction' => $direction !== 'asc' ? $direction : null]);
        $hrefStatut = function (string $valeur) use ($statutsActifs, $baseChips): string {
            $nouveaux = in_array($valeur, $statutsActifs, true) ? array_values(array_diff($statutsActifs, [$valeur])) : array_merge($statutsActifs, [$valeur]);
            return '?' . http_build_query($baseChips + ($nouveaux ? ['statut' => $nouveaux] : []));
        };
    ?>
    <div class="liste-statuts" role="group" aria-label="<?= __h('Statut') ?>">
        <a class="liste-chip<?= !$statutsActifs ? ' is-actif' : '' ?>" href="?<?= h(http_build_query($baseChips)) ?>"><?= __h('Tous') ?> <b class="chip chip-count"><?= array_sum($comptesStatut) ?></b></a>
        <?php foreach ($statuts as $valeurStatut => $couleurStatutChip): ?>
            <?php $actifChip = in_array((string)$valeurStatut, $statutsActifs, true); ?>
            <a class="liste-chip<?= $actifChip ? ' is-actif' : '' ?><?= empty($comptesStatut[$valeurStatut]) && !$actifChip ? ' is-vide' : '' ?>" style="--chip-couleur:<?= h($couleurStatutChip) ?>" href="<?= h($hrefStatut((string)$valeurStatut)) ?>" aria-pressed="<?= $actifChip ? 'true' : 'false' ?>"><span class="liste-chip-point"></span><?= h(__((string)$valeurStatut)) ?> <b class="chip chip-count"><?= (int)($comptesStatut[$valeurStatut] ?? 0) ?></b></a>
        <?php endforeach; ?>
    </div>
    <?php if ($filtreStatuts || $recherche !== ''): ?>
        <a href="/livraisons?vue=<?= h($vue) ?>" class="btn btn-sm" data-reset-filters><?= __h('Réinitialiser') ?></a>
    <?php endif; ?>
</form>
<?php endif; ?>

<?php if ($vue === 'synthese'): ?>
    <?php if (empty($livraisons)): ?>
        <div class="card empty-state"><?= __h('Aucune livraison pour l\'instant.') ?></div>
    <?php else: ?>
        <?php View::partial('livraisons/_synthese', ['livraisons' => $livraisons, 'statuts' => $statuts]); ?>
    <?php endif; ?>
<?php elseif (empty($livraisons)): ?>
    <div class="card empty-state"><?= __h('Aucune livraison ne correspond à ces filtres.') ?></div>
<?php elseif ($vue === 'statuts'): ?>
    <?php /* Une colonne par statut, couleur du statut en repère : on voit d'un coup d'œil où en est chaque commande. */ ?>
    <div class="statuts-board">
    <?php foreach ($colonnes as $statut => $colonne): ?>
        <?php $couleur = couleur_hex_valide($colonne['couleur']) ?? '#64748b'; ?>
        <?php /* data-statut seulement pour un statut de la liste : un statut renommé depuis n'existe plus dans le <select>, on ne peut donc pas y déposer. */ ?>
        <?php /* Toutes les colonnes restent visibles, même vides (« En attente » comprise), pour pouvoir y déposer une carte. */ ?>
        <section class="statut-colonne"<?= $colonne['couleur'] !== null ? ' data-statut="' . h($statut) . '"' : '' ?> style="--statut-couleur:<?= h($couleur) ?>">
            <?php
                // Sous le titre d'une colonne « en cours » : la prochaine date d'arrivée prévue (les cartes sont déjà triées par date prévue).
                $prochaineDate = null;
                $retardMax = 0;
                if (Vocab::is($statut, 'late')) {
                    foreach ($colonne['livraisons'] as $lc) {
                        $retardMax = max($retardMax, (int)$lc['jours_retard']);
                    }
                } elseif (Vocab::isAny($statut, LIVRAISON_STATUTS_EN_COURS)) {
                    foreach ($colonne['livraisons'] as $lc) {
                        if ($lc['date_livraison_prevue']) {
                            $prochaineDate = $lc['date_livraison_prevue'];
                            break;
                        }
                    }
                }
            ?>
            <header class="statut-colonne-tete">
                <span class="statut-colonne-point" aria-hidden="true"></span>
                <span class="statut-colonne-titre"><?= h(__($statut)) ?></span>
                <span class="chip chip-count statut-colonne-nb"><?= count($colonne['livraisons']) ?></span>
            </header>
            <?php if ($retardMax > 0): ?>
                <p class="statut-colonne-resume"><?= h(__f('%d j de retard', $retardMax)) ?> · max</p>
            <?php elseif ($prochaineDate !== null): ?>
                <p class="statut-colonne-resume"><?= __h('Prochaine arrivée') ?> · <?= h(format_date($prochaineDate)) ?></p>
            <?php endif; ?>
            <div class="statut-colonne-cartes stack stack-sm">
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
    <table class="liste-table liv-table" data-cartes="titre,suivi,dcmd,dprevu,dlivre,retard,delai,statut,actions">
        <thead>
        <tr>
            <?= sort_th(__('Article'), 'article', $tri, $direction, $sortBase) ?>
            <?= sort_th(__('Suivi'), 'fournisseur', $tri, $direction, $sortBase) ?>
            <?= sort_th(__('Commandé le'), 'date_commande', $tri, $direction, $sortBase, 'date-col') ?>
            <?= sort_th(__('Prévu le'), 'date_prevue', $tri, $direction, $sortBase, 'date-col') ?>
            <?= sort_th(__('Livré le'), 'date_reelle', $tri, $direction, $sortBase, 'date-col') ?>
            <?= sort_th(__('Retard'), 'retard', $tri, $direction, $sortBase, 'num retard-col') ?>
            <?= sort_th(__('Délai'), 'delai', $tri, $direction, $sortBase, 'num delai-col') ?>
            <?= sort_th(__('Statut'), 'statut', $tri, $direction, $sortBase, 'statut-col') ?>
            <th class="actions-col"></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($livraisons as $l): ?>
            <?php View::partial('livraisons/_row_liste', ['l' => $l, 'statuts' => $statuts, 'fieldError' => $fieldError]); ?>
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
