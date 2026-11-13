<?php
/** @var array $s Ligne signets préparée par signet_prepare_row() */
$id = (int)$s['id'];
[$statutLibelle, $statutCouleur] = SIGNET_STATUTS[$s['statut']];
$source = $s['site_nom'] ?: $s['titre'];
$initiale = mb_strtoupper(mb_substr((string)$source, 0, 1));
$prix = signet_prix_display($s['prix']);
?>
<article class="card card-cell signet-card is-statut-<?= h($s['statut']) ?><?= $s['epingle'] ? ' is-epingle' : '' ?>" draggable="true"
         data-signet-id="<?= $id ?>"
         data-signet="<?= h((string)json_encode($s['edit_data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
    <div class="signet-card-media">
        <a href="<?= h($s['url']) ?>" target="_blank" rel="noopener noreferrer" class="signet-card-image" tabindex="-1" aria-hidden="true" draggable="false">
            <?php if ($s['image_miniature']): ?>
                <img class="cover" src="<?= h($s['image_miniature']) ?>" alt="" loading="lazy" draggable="false">
            <?php else: ?>
                <span class="signet-card-fallback" style="--teinte: <?= (int)$s['teinte'] ?>"><span class="signet-card-initial"><?= h($initiale) ?></span></span>
            <?php endif; ?>
        </a>
        <?php if ($s['epingle']): ?><span class="chip chip-warm signet-card-pinned" title="<?= __h('Épinglé') ?>"><?= icon('pin') ?></span><?php endif; ?>
        <?php if ($s['site_nom']): ?><span class="chip chip-overlay signet-card-site"><?= icon('external-link') ?> <span class="truncate"><?= h($s['site_nom']) ?></span></span><?php endif; ?>
        <?php if ($prix !== ''): ?><span class="chip signet-card-prix"><?= h($prix) ?></span><?php endif; ?>

        <div class="signet-card-actions">
            <form method="post" action="/signets/<?= $id ?>/epingle" class="signet-act-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                <button type="submit" class="signet-act<?= $s['epingle'] ? ' is-on' : '' ?>" title="<?= $s['epingle'] ? __h('Désépingler') : __h('Épingler en tête') ?>"><?= icon('pin') ?></button>
            </form>
            <button type="button" class="signet-act" data-copy="<?= h($s['url']) ?>" title="<?= __h('Copier le lien') ?>"><?= icon('copy') ?></button>
            <div class="kebab signet-card-kebab">
                <button type="button" class="kebab-btn signet-act" aria-haspopup="true" aria-expanded="false" title="<?= __h('Plus d\'actions') ?>"><?= icon('more-vertical') ?></button>
                <div class="kebab-menu">
                    <a href="<?= h($s['url']) ?>" target="_blank" rel="noopener noreferrer" class="kebab-item"><?= icon('external-link') ?> <?= __h('Ouvrir le lien') ?></a>
                    <a href="<?= h($s['piece_href']) ?>" class="kebab-item"><?= icon('shopping-cart') ?> <?= __h('Créer une pièce') ?></a>
                    <button type="button" class="kebab-item" data-signet-edit="<?= $id ?>"><?= icon('pencil') ?> <?= __h('Modifier') ?></button>
                    <form method="post" action="/signets/<?= $id ?>/delete" data-confirm="<?= h(__f('Supprimer « %s » ?', $s['titre'])) ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                        <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="signet-card-body">
        <a href="<?= h($s['url']) ?>" target="_blank" rel="noopener noreferrer" class="signet-card-title" draggable="false"><?= h($s['titre']) ?></a>
        <?php if ($s['site_nom']): ?><span class="signet-card-host"><?= h($s['site_nom']) ?></span><?php endif; ?>
        <?php if ($s['description']): ?><p class="signet-card-desc"><?= h($s['description']) ?></p><?php endif; ?>
        <?php if ($s['notes']): ?><p class="signet-card-notes"><?= h($s['notes']) ?></p><?php endif; ?>

        <div class="signet-card-foot">
            <form method="post" action="/signets/<?= $id ?>/statut" class="signet-statut-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
                <span class="badge-select-wrap" style="--badge-color: <?= h($statutCouleur) ?>">
                <select name="statut" class="badge-select" style="--badge-color: <?= h($statutCouleur) ?>" title="<?= __h('Statut') ?>" aria-label="<?= __h('Statut') ?>" onchange="this.form.submit()">
                    <?php foreach (SIGNET_STATUTS as $cle => [$libelle]): ?>
                        <option value="<?= h($cle) ?>" <?= $s['statut'] === $cle ? 'selected' : '' ?>><?= h(__($libelle)) ?></option>
                    <?php endforeach; ?>
                </select>
                </span>
            </form>
            <?php if ($s['task_id']): ?>
                <a href="/taches#tache-<?= (int)$s['task_id'] ?>" class="signet-card-task" title="<?= h(__f('Tâche liée : %s', $s['task_titre'])) ?>"><?= icon('list-checks') ?> <?= h(($s['task_numero'] ? $s['task_numero'] . ' · ' : '') . $s['task_titre']) ?></a>
            <?php endif; ?>
            <?php if ($s['statut'] !== 'ecarte'): ?>
                <a href="<?= h($s['piece_href']) ?>" class="signet-card-piece" title="<?= __h('Préremplir une pièce avec ce signet') ?>"><?= icon('shopping-cart') ?> <?= __h('Créer une pièce') ?></a>
            <?php endif; ?>
        </div>
    </div>
</article>
