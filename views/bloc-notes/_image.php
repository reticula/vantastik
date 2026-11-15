<?php /** Une image d'une liste. @var array $image (id, chemin) */ ?>
<figure class="pb-image" data-pb-image="<?= (int)$image['id'] ?>">
    <a href="<?= h($image['chemin']) ?>"><img src="<?= h(pb_image_vignette($image['chemin'])) ?>" alt="" loading="lazy"></a>
    <button type="button" class="btn btn-sm btn-icon pb-image-suppr" data-pb-image-supprimer title="<?= __h('Retirer l\'image') ?>" aria-label="<?= __h('Retirer l\'image') ?>"><?= icon('x') ?></button>
</figure>
