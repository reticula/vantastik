<?php
/** @var array $phase */
$uid = 'phase-dates-' . $phase['id'];
?>
<form method="post" action="/phases/<?= $phase['id'] ?>/dates" class="form-grid">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
    <div class="field" data-date-range data-placeholder="Choisir une période">
        <label>Période (début / fin)</label>
        <div class="date-range-fields">
            <input type="date" id="date_debut-<?= $uid ?>" name="date_debut" data-range-start value="<?= h($phase['date_debut'] ?? '') ?>">
            <input type="date" id="date_fin-<?= $uid ?>" name="date_fin" data-range-end value="<?= h($phase['date_fin'] ?? '') ?>">
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <button type="button" class="btn" data-close-popover>Annuler</button>
    </div>
</form>
