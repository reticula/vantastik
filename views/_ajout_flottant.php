<?php
/** Bouton rond flottant « Ajouter » (en bas à gauche) : ouvre la fenêtre #$id de la page. @var string $id @var string $label */
?>
<button type="button" class="ajout-flottant" data-open-popover="<?= h($id) ?>" aria-label="<?= h($label) ?>"><?= icon('plus') ?><span class="ajout-flottant-libelle"><?= h($label) ?></span></button>
