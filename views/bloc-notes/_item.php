<?php
/** Un élément de liste du Bloc-notes. @var array{id:int,texte:string,fait:int|string} $item */
$fait = !empty($item['fait']);
?>
<li class="pb-item<?= $fait ? ' is-fait' : '' ?>" data-id="<?= (int)$item['id'] ?>">
    <span class="drag-handle pb-poignee" title="<?= __h('Déplacer') ?>"><?= icon('grip-vertical') ?></span>
    <input type="checkbox" class="pb-check" data-pb-fait aria-label="<?= __h('Fait') ?>"<?= $fait ? ' checked' : '' ?>>
    <input type="text" class="pb-texte" data-pb-texte value="<?= h($item['texte']) ?>" maxlength="500" autocomplete="off" aria-label="<?= __h('Élément') ?>">
    <div class="kebab">
        <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
        <div class="kebab-menu">
            <button type="button" class="kebab-item" data-pb-vers="tache"><?= icon('list-checks') ?> <?= __h('Convertir en tâche') ?></button>
            <button type="button" class="kebab-item" data-pb-vers="piece"><?= icon('shopping-cart') ?> <?= __h('Convertir en pièce') ?></button>
            <button type="button" class="kebab-item kebab-item-danger" data-pb-supprimer><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
        </div>
    </div>
</li>
