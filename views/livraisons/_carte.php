<?php
/** @var array $l livraison (ligne de livraison_index(), avec jours_retard) */
/** @var array $pieceLiees pièces liées à cette livraison */
/** @var array $statuts valeur => couleur */
$statutCle = Vocab::key($l['statut']);
$close = in_array($statutCle, ['delivered', 'refunded', 'refund_pending'], true);
$enRetard = !$close && (int)$l['jours_retard'] > 0;

// Barre d'avancement commande → livraison : elle avance avec le temps écoulé entre la date de commande et la date prévue ;
// pleine dès que la livraison est reçue, pleine et rouge si la date prévue est dépassée sans réception. Sans les deux dates, elle reste vide.
$livre = (bool)$l['date_livraison_reelle'];
$pct = 0;
if ($livre || $enRetard) {
    $pct = 100;
} elseif (!$close && $l['date_commande'] && $l['date_livraison_prevue']) {
    $debut = strtotime($l['date_commande']);
    $fin = strtotime($l['date_livraison_prevue']);
    if ($fin > $debut) {
        $pct = (int)max(0, min(100, round((time() - $debut) / ($fin - $debut) * 100)));
    }
}
// À droite : la date de réception une fois livré, sinon la date prévue.
$dateFin = $livre ? $l['date_livraison_reelle'] : $l['date_livraison_prevue'];
// Échéance en toutes lettres (« Dans 4 j », « Demain »…) pour une livraison encore attendue.
$echeance = '';
if (!$close && !$enRetard && $l['date_livraison_prevue']) {
    $j = (int)(new DateTimeImmutable('today'))->diff(new DateTimeImmutable($l['date_livraison_prevue']))->format('%r%a');
    $echeance = $j <= 0 ? __("Aujourd'hui") : ($j === 1 ? __('Demain') : _nf('Dans %d j', 'Dans %d j', $j));
}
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

    <div class="livraison-delai<?= $enRetard ? ' is-late' : '' ?>">
        <div class="livraison-delai-barre" role="img" aria-label="<?= h(pct($pct)) ?>"><span style="width:<?= $pct ?>%"></span></div>
        <div class="livraison-delai-dates">
            <div>
                <small><?= __h('Commandé le') ?></small>
                <b><?= h(format_date($l['date_commande'])) ?></b>
            </div>
            <div class="is-fin">
                <small><?= $livre ? __h('Livré le') : __h('Prévu le') ?></small>
                <b><?= h(format_date($dateFin)) ?></b>
            </div>
        </div>
    </div>

    <?php if ($enRetard): ?>
        <div class="livraison-carte-retard"><?= icon('alert-triangle') ?> <?= h(__f('%d j de retard', (int)$l['jours_retard'])) ?></div>
    <?php elseif ($echeance !== ''): ?>
        <div class="livraison-carte-echeance"><?= icon('calendar') ?> <?= h($echeance) ?></div>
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
