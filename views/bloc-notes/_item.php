<?php
/** Un élément de liste du Bloc-notes. @var array{id:int,texte:string,fait:int|string} $item */
$fait = !empty($item['fait']);
$lien = pb_premier_lien((string)$item['texte']);
?>
<li class="pb-item<?= $fait ? ' is-fait' : '' ?>" data-id="<?= (int)$item['id'] ?>">
    <span class="drag-handle pb-poignee" title="<?= __h('Déplacer') ?>"><?= icon('grip-vertical') ?></span>
    <input type="checkbox" class="pb-check" data-pb-fait aria-label="<?= __h('Fait') ?>"<?= $fait ? ' checked' : '' ?>>
    <input type="text" class="pb-texte" data-pb-texte value="<?= h($item['texte']) ?>" maxlength="500" autocomplete="off" aria-label="<?= __h('Élément') ?>">
    <a class="btn btn-sm btn-icon pb-lien" data-pb-lien href="<?= h($lien ?? '#') ?>" target="_blank" rel="noopener noreferrer" title="<?= __h('Ouvrir le lien') ?>" aria-label="<?= __h('Ouvrir le lien') ?>"<?= $lien ? '' : ' hidden' ?>><?= icon('external-link') ?></a>
    <div class="kebab">
        <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
        <div class="kebab-menu">
            <button type="button" class="kebab-item" data-pb-vers="tache"><?= icon('list-checks') ?> <?= __h('Convertir en tâche') ?></button>
            <button type="button" class="kebab-item" data-pb-vers="piece"><?= icon('shopping-cart') ?> <?= __h('Convertir en pièce') ?></button>
            <button type="button" class="kebab-item kebab-item-danger" data-pb-supprimer><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
        </div>
    </div>
</li>
