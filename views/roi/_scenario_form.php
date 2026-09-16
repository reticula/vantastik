<?php
/** @var array|null $scenario */
/** @var string $action */
/** @var bool $cancelPopover */
$scenario = $scenario ?? [];
$cancelPopover = $cancelPopover ?? false;
$uid = 'scenario-' . ($scenario['id'] ?? 'new');
?>
<form method="post" action="<?= h($action) ?>" class="form-grid cols-2">
    <?= Csrf::field() ?>
    <div class="field span-2">
        <label for="nom-<?= $uid ?>">Nom du scénario</label>
        <input type="text" id="nom-<?= $uid ?>" name="nom" required value="<?= h($scenario['nom'] ?? '') ?>">
    </div>
    <div class="field-pair">
    <div class="field">
        <label for="mult_valeur_revente-<?= $uid ?>">Multiplicateur valeur de revente</label>
        <input type="number" step="0.001" id="mult_valeur_revente-<?= $uid ?>" name="mult_valeur_revente" value="<?= h((string)($scenario['mult_valeur_revente'] ?? 1)) ?>">
        <span class="field-hint">1 = inchangé, 1.1 = +10 %, 0.9 = -10 %</span>
    </div>
    <div class="field">
        <label for="mult_cout_total-<?= $uid ?>">Multiplicateur coût total</label>
        <input type="number" step="0.001" id="mult_cout_total-<?= $uid ?>" name="mult_cout_total" value="<?= h((string)($scenario['mult_cout_total'] ?? 1)) ?>">
    </div>
    </div>
    <div class="field">
        <label for="ordre-<?= $uid ?>">Ordre d'affichage</label>
        <input type="number" min="0" id="ordre-<?= $uid ?>" name="ordre" value="<?= h((string)($scenario['ordre'] ?? 0)) ?>">
    </div>
    <div class="form-actions span-2">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover>Annuler</button>
        <?php else: ?>
            <a href="/roi" class="btn">Annuler</a>
        <?php endif; ?>
    </div>
</form>
