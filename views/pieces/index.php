<div class="toolbar">
    <h1><?= icon('shopping-cart') ?> Pièces & coûts</h1>
</div>

<div class="tabs">
    <a href="/pieces?vue=categorie" class="<?= $vue === 'categorie' ? 'active' : '' ?>"><?= icon('layout-grid') ?> Vue par catégorie</a>
    <a href="/pieces?vue=fournisseur" class="<?= $vue === 'fournisseur' ? 'active' : '' ?>"><?= icon('truck') ?> Vue fournisseur</a>
    <a href="/pieces?vue=liste" class="<?= $vue === 'liste' ? 'active' : '' ?>"><?= icon('list') ?> Vue liste</a>
</div>

<details class="card ajout-carte" id="ajouter-piece">
    <summary><span class="ajout-carte-plus" aria-hidden="true"><?= icon('plus') ?></span> Ajouter une pièce</summary>
    <div class="ajout-carte-form">
        <?php View::partial('pieces/_form', ['piece' => null, 'categories' => $categories, 'statuts' => $statuts, 'action' => '/pieces']); ?>
    </div>
</details>

<form method="get" action="/pieces" class="filters">
    <input type="hidden" name="vue" value="<?= h($vue) ?>">
    <div class="search-field">
        <input type="search" name="recherche" placeholder="Rechercher une pièce, fournisseur, note…" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="Rechercher"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('categorie_id', 'Toutes les catégories', array_column($categories, 'nom', 'id'), $filtreCategories) ?>
    <?= multi_select_filter('statut', 'Tous les statuts', array_combine(array_keys($statuts), array_keys($statuts)), $filtreStatuts) ?>
    <?php if ($filtreCategories || $filtreStatuts || $recherche !== ''): ?>
        <a href="/pieces?vue=<?= h($vue) ?>" class="btn btn-sm" data-reset-filters>Réinitialiser</a>
    <?php endif; ?>
</form>

<?php if (empty($pieces)): ?>
    <div class="card empty-state">Aucune pièce ne correspond à ces filtres.</div>
<?php elseif ($vue === 'categorie'): ?>

    <?php $sortBase = array_filter(['vue' => 'categorie', 'categorie_id' => $filtreCategories, 'statut' => $filtreStatuts, 'recherche' => $recherche]); ?>
    <?php foreach ($groupes as $categorieNom => $piecesCategorie): ?>
        <?php $categorieId = (int)$piecesCategorie[0]['categorie_id']; ?>
        <?php $couleurCategorie = couleur_hex_valide($piecesCategorie[0]['categorie_couleur'] ?? null) ?? CATEGORIE_COULEUR_NEUTRE; ?>
        <div class="card piece-groupe piece-groupe-colore" style="--cat-couleur:<?= h($couleurCategorie) ?>">
            <?php View::partial('pieces/_groupe_header', ['titre' => $categorieNom, 'pieces' => $piecesCategorie, 'cle' => 'categorie:' . $categorieId, 'couleur' => $couleurCategorie]); ?>
            <div class="piece-groupe-body">
            <div class="table-scroll">
            <table class="pieces-categorie-table">
                <thead>
                <tr>
                    <?= sort_th('Pièce / matériau', 'nom', $tri, $direction, $sortBase, 'nom-col') ?>
                    <th class="num qte-col">Qté</th>
                    <?= sort_th('Poids', 'poids', $tri, $direction, $sortBase, 'num poids-col') ?>
                    <?= sort_th('Coût prévu', 'total_prevu', $tri, $direction, $sortBase, 'num cout-prevu-col') ?>
                    <?= sort_th('Coût réel', 'total_reel', $tri, $direction, $sortBase, 'num cout-reel-col') ?>
                    <th class="num ecart-col">Écart</th>
                    <th class="fournisseur-col">Fournisseur</th>
                    <?= sort_th('Statut', 'statut', $tri, $direction, $sortBase, 'statut-col') ?>
                    <?= sort_th('Payé', 'paye', $tri, $direction, $sortBase, 'paye-col') ?>
                    <th class="notes-cell">Notes</th><th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($piecesCategorie as $p): ?>
                    <?php View::partial('pieces/_row', ['p' => $p, 'showCategorie' => false]); ?>
                <?php endforeach; ?>
                </tbody>
                <?php
                    $totalPoidsCat = array_sum(array_column($piecesCategorie, 'poids_total'));
                    $totalPrevuCat = array_sum(array_column($piecesCategorie, 'total_prevu'));
                    $totalReelCat = array_sum(array_map(fn($p) => (float)($p['total_reel'] ?? 0), $piecesCategorie));
                ?>
                <tfoot>
                <tr>
                    <th colspan="2">Total</th>
                    <th class="num poids-col"><?= rtrim(rtrim(number_format($totalPoidsCat, 2, ',', ' '), '0'), ',') ?> kg</th>
                    <th class="num cout-prevu-col"><?= euros($totalPrevuCat) ?></th>
                    <th class="num cout-reel-col"><?= euros($totalReelCat) ?></th>
                    <th class="num ecart-col"><?= euros($totalReelCat - $totalPrevuCat) ?></th>
                    <th colspan="5"></th>
                </tr>
                </tfoot>
            </table>
            </div>
            <div class="pieces-categorie-add">
                <button type="button" class="btn btn-sm" data-open-popover="ajouter-piece-cat-<?= $categorieId ?>">+ Ajouter une pièce</button>
            </div>
            </div>
        </div>
    <?php endforeach; ?>

<?php elseif ($vue === 'fournisseur'): ?>

    <?php $sortBase = array_filter(['vue' => 'fournisseur', 'categorie_id' => $filtreCategories, 'statut' => $filtreStatuts, 'recherche' => $recherche]); ?>
    <?php foreach ($groupesFournisseur as $cleFournisseur => $groupe): ?>
        <?php
            $piecesFournisseur = $groupe['pieces'];
            $totalPoidsF = array_sum(array_column($piecesFournisseur, 'poids_total'));
            $totalPrevuF = array_sum(array_column($piecesFournisseur, 'total_prevu'));
            $totalReelF = array_sum(array_map(fn($p) => (float)($p['total_reel'] ?? 0), $piecesFournisseur));
        ?>
        <div class="card piece-groupe">
            <?php View::partial('pieces/_groupe_header', ['titre' => $groupe['libelle'], 'pieces' => $piecesFournisseur, 'cle' => 'fournisseur:' . $cleFournisseur]); ?>
            <div class="piece-groupe-body">
            <div class="table-scroll">
            <table class="pieces-categorie-table pieces-fournisseur-table">
                <thead>
                <tr>
                    <?= sort_th('Pièce / matériau', 'nom', $tri, $direction, $sortBase, 'nom-col') ?>
                    <?= sort_th('Catégorie', 'categorie', $tri, $direction, $sortBase, 'categorie-col') ?>
                    <th class="num qte-col">Qté</th>
                    <?= sort_th('Poids', 'poids', $tri, $direction, $sortBase, 'num poids-col') ?>
                    <?= sort_th('Coût prévu', 'total_prevu', $tri, $direction, $sortBase, 'num cout-prevu-col') ?>
                    <?= sort_th('Coût réel', 'total_reel', $tri, $direction, $sortBase, 'num cout-reel-col') ?>
                    <th class="num ecart-col">Écart</th>
                    <?= sort_th('Statut', 'statut', $tri, $direction, $sortBase, 'statut-col') ?>
                    <?= sort_th('Payé', 'paye', $tri, $direction, $sortBase, 'paye-col') ?>
                    <th class="notes-cell">Notes</th><th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($piecesFournisseur as $p): ?>
                    <?php View::partial('pieces/_row', ['p' => $p, 'showCategorie' => true, 'showFournisseur' => false, 'colonnesFixes' => true]); ?>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr>
                    <th colspan="3">Total</th>
                    <th class="num poids-col"><?= rtrim(rtrim(number_format($totalPoidsF, 2, ',', ' '), '0'), ',') ?> kg</th>
                    <th class="num cout-prevu-col"><?= euros($totalPrevuF) ?></th>
                    <th class="num cout-reel-col"><?= euros($totalReelF) ?></th>
                    <th class="num ecart-col"><?= euros($totalReelF - $totalPrevuF) ?></th>
                    <th colspan="4"></th>
                </tr>
                </tfoot>
            </table>
            </div>
            </div>
        </div>
    <?php endforeach; ?>

<?php else: ?>
<?php $sortBase = array_filter(['vue' => 'liste', 'categorie_id' => $filtreCategories, 'statut' => $filtreStatuts, 'recherche' => $recherche]); ?>
<div class="card">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <th>Pièce / matériau</th>
            <?= sort_th('Catégorie', 'categorie', $tri, $direction, $sortBase) ?>
            <th class="num qte-col">Qté</th>
            <?= sort_th('Poids', 'poids', $tri, $direction, $sortBase, 'num poids-col') ?>
            <?= sort_th('Coût prévu', 'total_prevu', $tri, $direction, $sortBase, 'num cout-prevu-col') ?>
            <?= sort_th('Coût réel', 'total_reel', $tri, $direction, $sortBase, 'num cout-reel-col') ?>
            <th class="num ecart-col">Écart</th>
            <th>Fournisseur</th>
            <?= sort_th('Statut', 'statut', $tri, $direction, $sortBase, 'statut-col') ?>
            <?= sort_th('Payé', 'paye', $tri, $direction, $sortBase, 'paye-col') ?>
            <th class="notes-cell">Notes</th><th class="actions-col"></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pieces as $p): ?>
            <?php View::partial('pieces/_row', ['p' => $p, 'showCategorie' => true]); ?>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr>
            <th colspan="3">Total</th>
            <th class="num poids-col"><?= rtrim(rtrim(number_format((float)$totaux['poids'], 2, ',', ' '), '0'), ',') ?> kg</th>
            <th class="num cout-prevu-col"><?= euros($totaux['prevu']) ?></th>
            <th class="num cout-reel-col"><?= euros($totaux['reel']) ?></th>
            <th class="num ecart-col"><?= euros((float)$totaux['reel'] - (float)$totaux['prevu']) ?></th>
            <th colspan="5"></th>
        </tr>
        </tfoot>
    </table>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($pieces)): ?>
<?php foreach ($pieces as $p): ?>
<dialog id="edit-piece-<?= $p['id'] ?>" class="popover">
    <div class="popover-header">
        <h3>Modifier la pièce</h3>
        <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('pieces/_form', [
            'piece' => $p, 'categories' => $categories, 'statuts' => $statuts,
            'action' => '/pieces/' . $p['id'], 'cancelPopover' => true,
        ]); ?>
    </div>
</dialog>
<?php endforeach; ?>
<?php endif; ?>

<?php if ($vue === 'categorie'): ?>
<?php foreach ($groupes as $piecesCategorie): ?>
    <?php $categorieId = (int)$piecesCategorie[0]['categorie_id']; ?>
    <dialog id="ajouter-piece-cat-<?= $categorieId ?>" class="popover">
        <div class="popover-header">
            <h3>Ajouter une pièce</h3>
            <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <?php View::partial('pieces/_form', [
                'piece' => ['categorie_id' => $categorieId], 'categories' => $categories, 'statuts' => $statuts,
                'action' => '/pieces', 'cancelPopover' => true,
            ]); ?>
        </div>
    </dialog>
<?php endforeach; ?>
<?php endif; ?>
