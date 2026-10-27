<div class="toolbar">
    <h1><?= icon('shopping-cart') ?> <?= __('Pièces & coûts') ?></h1>
</div>

<div class="tabs">
    <a href="/pieces?vue=categorie" class="<?= $vue === 'categorie' ? 'active' : '' ?>"><?= icon('layout-grid') ?> <?= __h('Vue par catégorie') ?></a>
    <a href="/pieces?vue=fournisseur" class="<?= $vue === 'fournisseur' ? 'active' : '' ?>"><?= icon('truck') ?> <?= __h('Vue fournisseur') ?></a>
    <a href="/pieces?vue=liste" class="<?= $vue === 'liste' ? 'active' : '' ?>"><?= icon('list') ?> <?= __h('Vue liste') ?></a>
</div>

<details class="card ajout-carte" id="ajouter-piece">
    <summary><span class="ajout-carte-plus" aria-hidden="true"><?= icon('plus') ?></span> <?= __h('Ajouter une pièce') ?></summary>
    <div class="ajout-carte-form">
        <?php View::partial('pieces/_form', ['piece' => null, 'categories' => $categories, 'statuts' => $statuts, 'action' => '/pieces']); ?>
    </div>
</details>

<form method="get" action="/pieces" class="filters">
    <input type="hidden" name="vue" value="<?= h($vue) ?>">
    <div class="search-field">
        <input type="search" name="recherche" placeholder="<?= __h('Rechercher une pièce, fournisseur, note…') ?>" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="<?= __h('Rechercher') ?>"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('categorie_id', __('Toutes les catégories'), array_map(fn($nom) => __($nom), array_column($categories, 'nom', 'id')), $filtreCategories) ?>
    <?= multi_select_filter('statut', __('Tous les statuts'), array_combine(array_keys($statuts), array_map(fn($st) => __((string)$st), array_keys($statuts))), $filtreStatuts) ?>
    <?php if ($filtreCategories || $filtreStatuts || $recherche !== ''): ?>
        <a href="/pieces?vue=<?= h($vue) ?>" class="btn btn-sm" data-reset-filters><?= __h('Réinitialiser') ?></a>
    <?php endif; ?>
</form>

<?php if (empty($pieces)): ?>
    <div class="card empty-state"><?= __h('Aucune pièce ne correspond à ces filtres.') ?></div>
<?php elseif ($vue === 'categorie'): ?>

    <?php $sortBase = array_filter(['vue' => 'categorie', 'categorie_id' => $filtreCategories, 'statut' => $filtreStatuts, 'recherche' => $recherche]); ?>
    <?php foreach ($groupes as $categorieNom => $piecesCategorie): ?>
        <?php $categorieId = (int)$piecesCategorie[0]['categorie_id']; ?>
        <?php $couleurCategorie = couleur_hex_valide($piecesCategorie[0]['categorie_couleur'] ?? null) ?? CATEGORIE_COULEUR_NEUTRE; ?>
        <div class="card piece-groupe piece-groupe-colore" style="--cat-couleur:<?= h($couleurCategorie) ?>">
            <?php View::partial('pieces/_groupe_header', ['titre' => __($categorieNom), 'pieces' => $piecesCategorie, 'cle' => 'categorie:' . $categorieId, 'couleur' => $couleurCategorie]); ?>
            <div class="piece-groupe-body">
            <div class="table-scroll">
            <table class="pieces-categorie-table">
                <thead>
                <tr>
                    <?= sort_th(__('Pièce / matériau'), 'nom', $tri, $direction, $sortBase, 'nom-col') ?>
                    <th class="num qte-col"><?= __h('Qté') ?></th>
                    <?= sort_th(__('Poids'), 'poids', $tri, $direction, $sortBase, 'num poids-col') ?>
                    <?= sort_th(__('Coût prévu'), 'total_prevu', $tri, $direction, $sortBase, 'num cout-prevu-col') ?>
                    <?= sort_th(__('Coût réel'), 'total_reel', $tri, $direction, $sortBase, 'num cout-reel-col') ?>
                    <th class="num ecart-col"><?= __h('Écart') ?></th>
                    <th class="fournisseur-col"><?= __h('Fournisseur') ?></th>
                    <?= sort_th(__('Statut'), 'statut', $tri, $direction, $sortBase, 'statut-col') ?>
                    <?= sort_th(__('Payé'), 'paye', $tri, $direction, $sortBase, 'paye-col') ?>
                    <th class="notes-cell"><?= __h('Notes') ?></th><th class="actions-col"></th>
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
                    <th colspan="2"><?= __h('Total') ?></th>
                    <th class="num poids-col"><?= piece_poids_fmt((float)$totalPoidsCat) ?></th>
                    <th class="num cout-prevu-col"><?= euros($totalPrevuCat) ?></th>
                    <th class="num cout-reel-col"><?= euros($totalReelCat) ?></th>
                    <th class="num ecart-col"><?= euros($totalReelCat - $totalPrevuCat) ?></th>
                    <th colspan="5"></th>
                </tr>
                </tfoot>
            </table>
            </div>
            <div class="pieces-categorie-add">
                <button type="button" class="btn btn-sm" data-open-popover="ajouter-piece-cat-<?= $categorieId ?>"><?= __h('+ Ajouter une pièce') ?></button>
            </div>
            </div>
        </div>
    <?php endforeach; ?>

<?php elseif ($vue === 'fournisseur'): ?>

    <?php /* Un « ticket de caisse » par fournisseur : pièces, montant (réel si connu, sinon prévu) et total. */ ?>
    <div class="tickets-grille">
    <?php foreach ($groupesFournisseur as $cleFournisseur => $groupe): ?>
        <?php
            $piecesFournisseur = $groupe['pieces'];
            $totalTicket = 0.0;
            // Nom du fournisseur cliquable : racine du site du premier fournisseur saisi sous forme d'URL.
            $siteUrl = null;
            foreach ($piecesFournisseur as $p) {
                $fournisseurUrl = trim((string)$p['fournisseur']);
                if (filter_var($fournisseurUrl, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $fournisseurUrl) && ($hoteUrl = parse_url($fournisseurUrl, PHP_URL_HOST))) {
                    $siteUrl = strtolower(parse_url($fournisseurUrl, PHP_URL_SCHEME)) . '://' . $hoteUrl;
                    break;
                }
            }
            $libelleTicket = (string)$cleFournisseur === '' ? __('Sans fournisseur') : $groupe['libelle'];
        ?>
        <div class="ticket">
        <article class="card ticket-carte">
            <h3 class="ticket-titre"><?php if ($siteUrl !== null): ?><a href="<?= h($siteUrl) ?>" target="_blank" rel="noopener noreferrer"><?= h($libelleTicket) ?></a><?php else: ?><?= h($libelleTicket) ?><?php endif; ?></h3>
            <ul class="ticket-lignes">
            <?php foreach ($piecesFournisseur as $p): ?>
                <?php
                    $estReel = $p['total_reel'] !== null;
                    $montant = (float)($estReel ? $p['total_reel'] : ($p['total_prevu'] ?? 0));
                    $totalTicket += $montant;
                    $qte = (float)$p['quantite'];
                    // Couleur du statut (celle du badge, réglable dans Paramètres) ; le 1er statut de la liste
                    // (« À prévoir » par défaut) garde la couleur de texte normale.
                    $couleurStatut = $p['statut'] !== array_key_first($statuts) ? couleur_hex_valide($statuts[$p['statut']] ?? null) : null;
                    // Fournisseur saisi sous forme d'URL (page produit) : lien devant le nom de la pièce.
                    $lienPiece = trim((string)$p['fournisseur']);
                    if (!(filter_var($lienPiece, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $lienPiece))) {
                        $lienPiece = null;
                    }
                ?>
                <li class="ticket-ligne<?= $couleurStatut !== null ? ' a-couleur-statut' : '' ?><?= $p['paye'] ? ' is-payee' : '' ?>"<?= $couleurStatut !== null ? ' style="--statut-couleur:' . h($couleurStatut) . '"' : '' ?>>
                    <?php if ($lienPiece !== null): ?>
                        <a href="<?= h($lienPiece) ?>" class="ticket-site" target="_blank" rel="noopener noreferrer" title="<?= __h('Ouvrir la page du fournisseur') ?>"><?= icon('external-link') ?></a>
                    <?php endif; ?>
                    <button type="button" class="ticket-nom" data-open-popover="edit-piece-<?= $p['id'] ?>" title="<?= h(__f('Modifier « %s »', $p['nom'])) ?>">
                        <?= $qte != 1.0 ? '<span class="ticket-qte">' . h(piece_nombre_fmt($qte)) . ' ×</span> ' : '' ?><?= h($p['nom']) ?>
                    </button>
                    <span class="ticket-points" aria-hidden="true"></span>
                    <span class="ticket-prix<?= $estReel ? '' : ' is-prevu' ?>"<?= $estReel ? '' : ' title="' . __h('Coût prévu (pas encore de coût réel)') . '"' ?>><?= $estReel ? '' : '~' ?><?= euros($montant) ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
            <div class="ticket-total">
                <span><?= __h('Total') ?></span>
                <span class="ticket-points" aria-hidden="true"></span>
                <strong><?= euros($totalTicket) ?></strong>
            </div>
        </article>
        </div>
    <?php endforeach; ?>
    </div>

<?php else: ?>
<?php $sortBase = array_filter(['vue' => 'liste', 'categorie_id' => $filtreCategories, 'statut' => $filtreStatuts, 'recherche' => $recherche]); ?>
<div class="card">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <th><?= __h('Pièce / matériau') ?></th>
            <?= sort_th(__('Catégorie'), 'categorie', $tri, $direction, $sortBase) ?>
            <th class="num qte-col"><?= __h('Qté') ?></th>
            <?= sort_th(__('Poids'), 'poids', $tri, $direction, $sortBase, 'num poids-col') ?>
            <?= sort_th(__('Coût prévu'), 'total_prevu', $tri, $direction, $sortBase, 'num cout-prevu-col') ?>
            <?= sort_th(__('Coût réel'), 'total_reel', $tri, $direction, $sortBase, 'num cout-reel-col') ?>
            <th class="num ecart-col"><?= __h('Écart') ?></th>
            <th><?= __h('Fournisseur') ?></th>
            <?= sort_th(__('Statut'), 'statut', $tri, $direction, $sortBase, 'statut-col') ?>
            <?= sort_th(__('Payé'), 'paye', $tri, $direction, $sortBase, 'paye-col') ?>
            <th class="notes-cell"><?= __h('Notes') ?></th><th class="actions-col"></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pieces as $p): ?>
            <?php View::partial('pieces/_row', ['p' => $p, 'showCategorie' => true]); ?>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr>
            <th colspan="3"><?= __h('Total') ?></th>
            <th class="num poids-col"><?= piece_poids_fmt((float)$totaux['poids']) ?></th>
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
        <h3><?= __h('Modifier la pièce') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php if (!empty($p['livraison_id'])): ?>
            <?php /* Fragment lu par assets/app.js : ouvre le popover de cette livraison sur /livraisons. */ ?>
            <a class="piece-livraison-bloc" href="/livraisons#livraison-<?= (int)$p['livraison_id'] ?>">
                <span class="piece-livraison-titre"><?= icon('package') ?> <?= __h('Voir la livraison') ?></span>
                <?= icon('chevron-right', 'piece-livraison-aller') ?>
            </a>
        <?php endif; ?>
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
            <h3><?= __h('Ajouter une pièce') ?></h3>
            <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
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
