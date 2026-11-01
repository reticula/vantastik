<div class="toolbar">
    <h1><?= icon('shopping-cart') ?> <?= __('Pièces & coûts') ?></h1>
</div>

<div class="tabs">
    <a href="/pieces?vue=synthese" class="<?= $vue === 'synthese' ? 'active' : '' ?>"><?= icon('layout-dashboard') ?> <span class="tab-label"><?= __h('Synthèse') ?></span></a>
    <a href="/pieces?vue=categorie" class="<?= $vue === 'categorie' ? 'active' : '' ?>"><?= icon('layout-grid') ?> <span class="tab-label"><?= __h('Par catégorie') ?></span></a>
    <a href="/pieces?vue=fournisseur" class="<?= $vue === 'fournisseur' ? 'active' : '' ?>"><?= icon('truck') ?> <span class="tab-label"><?= __h('Par fournisseur') ?></span></a>
    <a href="/pieces?vue=liste" class="<?= $vue === 'liste' ? 'active' : '' ?>"><?= icon('list') ?> <span class="tab-label"><?= __h('Liste') ?></span></a>
    <a href="/pieces?vue=couts" class="<?= $vue === 'couts' ? 'active' : '' ?>"><?= icon('euro') ?> <span class="tab-label"><?= __h('Coûts par poste') ?></span></a>
</div>

<?php View::partial('_ajout_flottant', ['id' => 'ajouter-piece', 'label' => __('Ajouter une pièce'), 'bulle' => __("Ajoutez une pièce d'un clic, ici")]); ?>
<dialog id="ajouter-piece" class="popover">
    <div class="popover-header">
        <h3><?= __h('Ajouter une pièce') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('pieces/_form', ['piece' => null, 'categories' => $categories, 'statuts' => $statuts, 'action' => '/pieces', 'cancelPopover' => true]); ?>
    </div>
</dialog>

<?php if (!in_array($vue, ['synthese', 'couts'], true)): ?>
<form method="get" action="/pieces" class="filters">
    <input type="hidden" name="vue" value="<?= h($vue) ?>">
    <div class="search-field">
        <input type="search" name="recherche" placeholder="<?= __h('Rechercher une pièce, fournisseur, note…') ?>" value="<?= h($recherche) ?>">
        <button type="submit" class="search-field-btn" title="<?= __h('Rechercher') ?>"><?= icon('search') ?></button>
    </div>
    <?= multi_select_filter('categorie_id', __('Toutes les catégories'), array_map(fn($nom) => __($nom), array_column($categories, 'nom', 'id')), $filtreCategories, true, false, null, array_map(fn($couleur) => couleur_hex_valide($couleur) ?? CATEGORIE_COULEUR_NEUTRE, array_column($categories, 'couleur', 'id'))) ?>
    <?php
            // Pastilles de statut (avec le nombre de pièces) à la place du filtre « Tous les statuts » ; un clic ajoute ou retire un statut.
            $statutsActifs = array_map('strval', $filtreStatuts);
            $baseChips = array_filter(['vue' => $vue, 'categorie_id' => $filtreCategories, 'recherche' => $recherche, 'tri' => $tri !== 'statut' ? $tri : null, 'direction' => $direction !== 'asc' ? $direction : null, 'ordre' => $vue === 'fournisseur' && $ordre !== 'nom' ? $ordre : null]);
            $hrefStatut = function (string $valeur) use ($statutsActifs, $baseChips): string {
                $nouveaux = in_array($valeur, $statutsActifs, true) ? array_values(array_diff($statutsActifs, [$valeur])) : array_merge($statutsActifs, [$valeur]);
                return '?' . http_build_query($baseChips + ($nouveaux ? ['statut' => $nouveaux] : []));
            };
        ?>
        <div class="liste-statuts" role="group" aria-label="<?= __h('Statut') ?>">
            <a class="liste-chip<?= !$statutsActifs ? ' is-actif' : '' ?>" href="?<?= h(http_build_query($baseChips)) ?>"><?= __h('Tous') ?> <b><?= array_sum($comptesStatut) ?></b></a>
            <?php foreach ($statuts as $valeurStatut => $couleurStatutChip): ?>
                <?php $actifChip = in_array((string)$valeurStatut, $statutsActifs, true); ?>
                <a class="liste-chip<?= $actifChip ? ' is-actif' : '' ?><?= empty($comptesStatut[$valeurStatut]) && !$actifChip ? ' is-vide' : '' ?>" style="--chip-couleur:<?= h($couleurStatutChip) ?>" href="<?= h($hrefStatut((string)$valeurStatut)) ?>" aria-pressed="<?= $actifChip ? 'true' : 'false' ?>"><span class="liste-chip-point"></span><?= h(__((string)$valeurStatut)) ?> <b><?= (int)($comptesStatut[$valeurStatut] ?? 0) ?></b></a>
            <?php endforeach; ?>
        </div>
    <?php if ($filtreCategories || $filtreStatuts || $recherche !== ''): ?>
        <a href="/pieces?vue=<?= h($vue) ?>" class="btn btn-sm" data-reset-filters><?= __h('Réinitialiser') ?></a>
    <?php endif; ?>
    <?php if ($vue === 'fournisseur'): ?>
        <?= single_select_filter('ordre', __('Trier'), ['nom' => __('Nom'), 'montant' => __('Montant'), 'apayer' => __('Reste à payer')], $ordre) ?>
    <?php endif; ?>
</form>
<?php endif; ?>

<?php if ($vue === 'synthese'): ?>
    <?php if (empty($pieces)): ?>
        <div class="card empty-state"><?= __h('Aucune pièce pour l\'instant.') ?></div>
    <?php else: ?>
        <?php View::partial('pieces/_synthese', ['pieces' => $pieces, 'totaux' => $totaux, 'statuts' => $statuts, 'coutsRows' => $coutsRows]); ?>
    <?php endif; ?>
<?php elseif ($vue === 'couts'): ?>
    <?php View::partial('pieces/_couts', ['rows' => $coutsRows, 'etat' => $coutsEtat, 'tri' => $coutsTri]); ?>
<?php elseif (empty($pieces)): ?>
    <div class="card empty-state"><?= __h('Aucune pièce ne correspond à ces filtres.') ?></div>
<?php elseif ($vue === 'categorie'): ?>

    <?php $sortBase = array_filter(['vue' => 'categorie', 'categorie_id' => $filtreCategories, 'statut' => $filtreStatuts, 'recherche' => $recherche]); ?>
    <?php foreach ($groupes as $categorieNom => $piecesCategorie): ?>
        <?php $categorieId = (int)$piecesCategorie[0]['categorie_id']; ?>
        <?php $couleurCategorie = couleur_hex_valide($piecesCategorie[0]['categorie_couleur'] ?? null) ?? CATEGORIE_COULEUR_NEUTRE; ?>
        <div class="card piece-groupe piece-groupe-colore" style="--cat-couleur:<?= h($couleurCategorie) ?>;--cat-ink:<?= h(couleur_texte_sur($couleurCategorie)) ?>">
            <?php View::partial('pieces/_groupe_header', ['titre' => __($categorieNom), 'pieces' => $piecesCategorie, 'cle' => 'categorie:' . $categorieId, 'couleur' => $couleurCategorie]); ?>
            <div class="piece-groupe-body">
            <div class="table-scroll">
            <table class="pieces-categorie-table" data-cartes="titre,qte,poids,cprevu,creel,ecart,fournisseur,statut,paye,notes,actions">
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
                <button type="button" class="btn btn-sm btn-primary" data-open-popover="ajouter-piece-cat-<?= $categorieId ?>"><?= __h('+ Ajouter une pièce') ?></button>
            </div>
            </div>
        </div>
    <?php endforeach; ?>

<?php elseif ($vue === 'fournisseur'): ?>

    <?php
        // Vue par fournisseur : une carte par fournisseur (ce qu'on lui doit, ce qui est payé) ; chaque pièce se paie et change
        // de statut sur place. Le montant d'une ligne est le coût réel, sinon le prévu (précédé de « ~ » et atténué).
        $nbFournisseurs = count($groupesFournisseur);
        $totalGlobal = array_sum(array_column($groupesFournisseur, 'montant'));
        $resteGlobal = array_sum(array_column($groupesFournisseur, 'a_payer'));
    ?>
    <div class="four-grille">
        <?php $pctGlobal = $totalGlobal > 0 ? (int)round(($totalGlobal - $resteGlobal) / $totalGlobal * 100) : 0; ?>
        <section class="card four-resume">
            <p class="four-resume-nb"><?= h(_nf('%d fournisseur', '%d fournisseurs', $nbFournisseurs)) ?></p>
            <div class="four-resume-total"><span><?= __h('Total') ?></span><strong><?= euros($totalGlobal) ?></strong></div>
            <div class="four-resume-barre" role="img" aria-label="<?= h(pct($pctGlobal)) ?>"><span style="width:<?= $pctGlobal ?>%"></span></div>
            <p class="four-resume-reste"><span><?= __h('Reste à payer') ?></span><strong><?= euros($resteGlobal) ?></strong></p>
        </section>
    <?php foreach ($groupesFournisseur as $cleFournisseur => $groupe): ?>
        <?php
            $piecesFournisseur = $groupe['pieces'];
            $nbPieces = count($piecesFournisseur);
            $payeMontant = $groupe['montant'] - $groupe['a_payer'];
            $pctPaye = $groupe['montant'] > 0 ? (int)round($payeMontant / $groupe['montant'] * 100) : ($groupe['nb_payees'] === $nbPieces ? 100 : 0);
            // Nom du fournisseur cliquable : racine du site du premier fournisseur saisi sous forme d'URL.
            $siteUrl = null;
            foreach ($piecesFournisseur as $p) {
                $fournisseurUrl = trim((string)$p['fournisseur']);
                if (filter_var($fournisseurUrl, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $fournisseurUrl) && ($hoteUrl = parse_url($fournisseurUrl, PHP_URL_HOST))) {
                    $siteUrl = strtolower(parse_url($fournisseurUrl, PHP_URL_SCHEME)) . '://' . $hoteUrl;
                    break;
                }
            }
            $libelleFournisseur = (string)$cleFournisseur === '' ? __('Sans fournisseur') : $groupe['libelle'];
        ?>
        <?php /* Grosse commande (6 pièces ou plus) : la carte prend toute la largeur et répartit ses lignes en colonnes. */ ?>
        <article class="card four-carte<?= $nbPieces >= 6 ? ' is-grande' : '' ?>">
            <header class="four-tete">
                <div>
                    <h3 class="four-titre"><?php if ($siteUrl !== null): ?><a href="<?= h($siteUrl) ?>" target="_blank" rel="noopener noreferrer" title="<?= __h('Ouvrir la page du fournisseur') ?>"><?= h($libelleFournisseur) ?> <?= icon('external-link') ?></a><?php else: ?><?= h($libelleFournisseur) ?><?php endif; ?></h3>
                    <p class="four-sous"><?= h(_nf('%d pièce', '%d pièces', $nbPieces)) ?> · <?= h(__f('%d/%d payées', $groupe['nb_payees'], $nbPieces)) ?></p>
                </div>
                <div class="four-total"><?= euros($groupe['montant']) ?></div>
            </header>
            <ul class="four-lignes">
            <?php foreach ($piecesFournisseur as $p): ?>
                <?php
                    $estReel = $p['total_reel'] !== null;
                    $montant = (float)($estReel ? $p['total_reel'] : ($p['total_prevu'] ?? 0));
                    $qte = (float)$p['quantite'];
                    // Fournisseur saisi sous forme d'URL (page produit) : lien vers cette page à côté du nom.
                    $lienPiece = trim((string)$p['fournisseur']);
                    if (!(filter_var($lienPiece, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $lienPiece))) {
                        $lienPiece = null;
                    }
                ?>
                <li class="four-ligne<?= $p['paye'] ? ' is-payee' : '' ?>">
                    <form method="post" action="/pieces/<?= (int)$p['id'] ?>/paye" class="four-paye-form">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                        <input type="hidden" name="paye" value="<?= $p['paye'] ? '0' : '1' ?>">
                        <button type="submit" class="four-paye" aria-pressed="<?= $p['paye'] ? 'true' : 'false' ?>" title="<?= $p['paye'] ? __h('Marquer comme non payé') : __h('Marquer comme payé') ?>"><?= icon('check') ?></button>
                    </form>
                    <div class="four-ligne-corps">
                        <div class="four-ligne-haut">
                            <button type="button" class="four-nom" data-open-popover="edit-piece-<?= $p['id'] ?>" title="<?= h(__f('Modifier « %s »', $p['nom'])) ?>"><?= $qte != 1.0 ? '<span class="four-qte">' . h(piece_nombre_fmt($qte)) . ' ×</span> ' : '' ?><?= h($p['nom']) ?></button>
                            <span class="four-prix<?= $estReel ? '' : ' is-prevu' ?>"<?= $estReel ? '' : ' title="' . __h('Coût prévu (pas encore de coût réel)') . '"' ?>><?= $estReel ? '' : '~' ?><?= euros($montant) ?></span>
                        </div>
                        <div class="four-ligne-bas">
                            <span class="four-cat"><?= categorie_pastille($p['categorie_couleur'] ?? null) ?> <?= h(__($p['categorie_nom'])) ?></span>
                            <span class="four-actions">
                                <?php if ($lienPiece !== null): ?>
                                    <a href="<?= h($lienPiece) ?>" class="four-site" target="_blank" rel="noopener noreferrer" title="<?= __h('Ouvrir la page du fournisseur') ?>" aria-label="<?= __h('Ouvrir la page du fournisseur') ?>"><?= icon('external-link') ?></a>
                                <?php endif; ?>
                                <?= badge_select('statut_piece', $p['statut'], '/pieces/' . $p['id'] . '/statut') ?>
                            </span>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
            </ul>
            <footer class="four-pied">
                <div class="progress-track" role="img" aria-label="<?= h(pct($pctPaye)) ?>"><div class="progress-fill" style="width:<?= $pctPaye ?>%"></div></div>
                <?php if ($groupe['a_payer'] > 0): ?>
                    <p class="four-reste"><span><?= __h('Reste à payer') ?></span><strong><?= euros($groupe['a_payer']) ?></strong></p>
                <?php else: ?>
                    <p class="four-reste is-ok"><span><?= icon('check-circle') ?> <?= __h('Tout est payé.') ?></span></p>
                <?php endif; ?>
            </footer>
        </article>
    <?php endforeach; ?>
    </div>

<?php else: ?>
<?php $sortBase = array_filter(['vue' => 'liste', 'categorie_id' => $filtreCategories, 'statut' => $filtreStatuts, 'recherche' => $recherche]); ?>
<div class="card liste-carte">
    <div class="table-scroll">
    <table class="liste-table" data-cartes="paye,titre,cat,fournisseur,poids,cprevu,creel,ecart,statut,actions">
        <thead>
        <tr>
            <?= sort_th(__('Payé'), 'paye', $tri, $direction, $sortBase, 'paye-col') ?>
            <th><?= __h('Pièce / matériau') ?></th>
            <?= sort_th(__('Catégorie'), 'categorie', $tri, $direction, $sortBase) ?>
            <th><?= __h('Fournisseur') ?></th>
            <?= sort_th(__('Poids'), 'poids', $tri, $direction, $sortBase, 'num poids-col') ?>
            <?= sort_th(__('Coût prévu'), 'total_prevu', $tri, $direction, $sortBase, 'num cout-prevu-col') ?>
            <?= sort_th(__('Coût réel'), 'total_reel', $tri, $direction, $sortBase, 'num cout-reel-col') ?>
            <th class="num ecart-col"><?= __h('Écart') ?></th>
            <?= sort_th(__('Statut'), 'statut', $tri, $direction, $sortBase, 'statut-col') ?>
            <th class="actions-col"></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pieces as $p): ?>
            <?php View::partial('pieces/_row_liste', ['p' => $p, 'statuts' => $statuts]); ?>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr>
            <th colspan="4"><?= __h('Total') ?> · <?= h(_nf('%d pièce', '%d pièces', count($pieces))) ?></th>
            <th class="num poids-col"><?= piece_poids_fmt((float)$totaux['poids']) ?></th>
            <th class="num cout-prevu-col"><?= euros($totaux['prevu']) ?></th>
            <th class="num cout-reel-col"><?= euros($totaux['reel']) ?></th>
            <th class="num ecart-col"><?= euros((float)$totaux['reel'] - (float)$totaux['prevu']) ?></th>
            <th colspan="2"></th>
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
        <?php View::partial('pieces/_form', [
            'piece' => $p, 'categories' => $categories, 'statuts' => $statuts,
            'action' => '/pieces/' . $p['id'], 'cancelPopover' => true, 'livraisonId' => $p['livraison_id'] ?? null,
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
