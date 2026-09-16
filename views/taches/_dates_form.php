<?php
/** @var array $task */
$uid = 'task-dates-' . $task['id'];
?>
<form method="post" action="/taches/<?= $task['id'] ?>/dates" class="form-grid">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
    <div class="field" data-date-range data-placeholder="Choisir une période">
        <label>Période (début / échéance)</label>
        <div class="date-range-fields">
            <input type="date" id="date_debut-<?= $uid ?>" name="date_debut" data-range-start value="<?= h($task['date_debut'] ?? '') ?>">
            <input type="date" id="echeance-<?= $uid ?>" name="echeance" data-range-end value="<?= h($task['echeance'] ?? '') ?>">
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <button type="button" class="btn" data-close-popover>Annuler</button>
    </div>
</form>
