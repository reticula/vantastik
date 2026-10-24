<?php
/** @var array|null $phase */
/** @var array $statuts */
/** @var string $action */
/** @var bool $cancelPopover */
$phase = $phase ?? [];
$cancelPopover = $cancelPopover ?? false;
$datesCalculees = $datesCalculees ?? false;
$uid = 'phase-' . ($phase['id'] ?? 'new');
?>
<form method="post" action="<?= h($action) ?>" class="form-grid cols-2">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
    <div class="field span-2">
        <label for="nom-<?= $uid ?>">Nom de la phase</label>
        <input type="text" id="nom-<?= $uid ?>" name="nom" required value="<?= h($phase['nom'] ?? '') ?>">
    </div>
    <div class="field">
        <label for="statut-<?= $uid ?>">Statut</label>
        <select id="statut-<?= $uid ?>" name="statut">
            <?php foreach (array_keys($statuts) as $valeur): ?>
                <option value="<?= h($valeur) ?>" <?= ($phase['statut'] ?? 'Non commencé') === $valeur ? 'selected' : '' ?>><?= h($valeur) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($datesCalculees): ?>
        <div class="field">
            <label>Période (début / fin)</label>
            <p class="text-muted" style="margin:0">
                <?= h(french_date($phase['date_debut'] ?? null)) ?> → <?= h(french_date($phase['date_fin'] ?? null)) ?><br>
                <small>Calculée automatiquement à partir des tâches liées.</small>
            </p>
        </div>
    <?php else: ?>
        <div class="field" data-date-range data-placeholder="Choisir une période">
            <label>Période (début / fin)</label>
            <div class="date-range-fields">
                <input type="date" id="date_debut-<?= $uid ?>" name="date_debut" data-range-start value="<?= h($phase['date_debut'] ?? '') ?>">
                <input type="date" id="date_fin-<?= $uid ?>" name="date_fin" data-range-end value="<?= h($phase['date_fin'] ?? '') ?>">
            </div>
        </div>
    <?php endif; ?>
    <div class="field span-2">
        <label for="notes-<?= $uid ?>">Notes</label>
        <textarea id="notes-<?= $uid ?>" name="notes"><?= h($phase['notes'] ?? '') ?></textarea>
    </div>
    <div class="form-actions span-2">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover>Annuler</button>
        <?php else: ?>
            <a href="/phases" class="btn">Annuler</a>
        <?php endif; ?>
    </div>
</form>
