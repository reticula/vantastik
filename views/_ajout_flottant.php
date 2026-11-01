<?php
/** Bouton rond flottant « Ajouter » (en bas à gauche) : ouvre la fenêtre #$id de la page. @var string $id @var string $label @var string|null $bulle texte de la bulle d'accueil (première visite de la page, voir assets/bulles.js) ; sans bulle si absent */
?>
<button type="button" class="ajout-flottant" data-open-popover="<?= h($id) ?>" aria-label="<?= h($label) ?>"<?= !empty($bulle) ? ' data-bulle="' . h($bulle) . '"' : '' ?>><?= icon('plus') ?><span class="ajout-flottant-libelle"><?= h($label) ?></span></button>
