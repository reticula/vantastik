<?php
/** @var array $l livraison (ligne de livraison_index(), avec jours_retard) */
/** @var array $pieceLiees pièces liées à cette livraison */
/** @var array $statuts valeur => couleur */
$statutCle = Vocab::key($l['statut']);
$close = in_array($statutCle, ['delivered', 'refunded', 'refund_pending'], true);
$enRetard = !$close && (int)$l['jours_retard'] > 0;

// Frise horizontale à deux points (commande → livraison). La barre avance avec le temps écoulé entre la
// date de commande et la date prévue ; pleine dès que la livraison est reçue, pleine et rouge si la date
// prévue est dépassée sans réception. Sans les deux dates, elle reste vide.
$livre = (bool)$l['date_livraison_reelle'];
$pct = 0;
if ($livre) {
    $pct = 100;
} elseif ($enRetard) {
    $pct = 100;
} elseif (!$close && $l['date_commande'] && $l['date_livraison_prevue']) {
    $debut = strtotime($l['date_commande']);
    $fin = strtotime($l['date_livraison_prevue']);
    if ($fin > $debut) {
        $pct = (int)max(0, min(100, round((time() - $debut) / ($fin - $debut) * 100)));
    }
}
// À droite : la date de réception une fois livré, sinon la date prévue (grisée, en italique).
$dateFin = $livre ? $l['date_livraison_reelle'] : $l['date_livraison_prevue'];
$maxPieces = 3;
?>
<article class="livraison-carte<?= $enRetard ? ' is-late' : '' ?><?= $statutCle === 'refunded' ? ' is-closed' : '' ?>" data-livraison-id="<?= (int)$l['id'] ?>" data-date-reelle="<?= h($l['date_livraison_reelle'] ?? '') ?>">
    <div class="livraison-carte-tete">
        <button type="button" class="row-nom-btn" data-open-popover="edit-livraison-<?= $l['id'] ?>" title="<?= h(__f('Modifier « %s »', $l['article'])) ?>">
            <strong><?= h($l['article']) ?></strong>
        </button>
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
    </div>

    <?php if ($l['fournisseur']): ?>
        <div class="livraison-carte-suivi"><?= icon('truck') ?> <?= fournisseur_display($l['fournisseur']) ?></div>
    <?php endif; ?>

    <?php /* Libellés en infobulle seulement (title) : seules les dates sont affichées, sous chaque point. */ ?>
    <div class="livraison-frise<?= $enRetard ? ' is-late' : '' ?>">
        <div class="livraison-frise-piste">
            <span class="livraison-frise-remplissage" style="width:<?= $pct ?>%"></span>
            <span class="livraison-frise-point is-debut is-atteint"></span>
            <span class="livraison-frise-point is-fin<?= $livre || $enRetard ? ' is-atteint' : '' ?>"></span>
        </div>
        <div class="livraison-frise-dates">
            <span class="livraison-frise-date" title="<?= __h('Commandé le') ?>"><?= h(format_date($l['date_commande'])) ?></span>
            <span class="livraison-frise-date is-fin<?= $livre ? '' : ' is-prevue' ?>" title="<?= $livre ? __h('Livré le') : __h('Prévu le') ?>"><?= h(format_date($dateFin)) ?></span>
        </div>
    </div>

    <?php if ($enRetard): ?>
        <div class="livraison-carte-retard"><?= h(__f('%d j de retard', (int)$l['jours_retard'])) ?></div>
    <?php endif; ?>

    <?php /* Pas de pastille quand l'unique pièce liée porte déjà le nom de l'article (cas courant, rempli automatiquement) : elle ne ferait que le répéter. */ ?>
    <?php if ($pieceLiees && !(count($pieceLiees) === 1 && $pieceLiees[0]['nom'] === $l['article'])): ?>
        <div class="livraison-carte-pieces" title="<?= h(implode(', ', array_column($pieceLiees, 'nom'))) ?>">
            <?php foreach (array_slice($pieceLiees, 0, $maxPieces) as $p): ?>
                <span class="livraison-carte-piece"><?= h($p['nom']) ?></span>
            <?php endforeach; ?>
            <?php if (count($pieceLiees) > $maxPieces): ?>
                <span class="livraison-carte-piece is-more">+<?= count($pieceLiees) - $maxPieces ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="livraison-carte-pied">
        <?= badge_select('statut_livraison', $l['statut'], '/livraisons/' . $l['id'] . '/statut') ?>
    </div>
</article>
