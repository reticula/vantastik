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
        <label for="nom-<?= $uid ?>"><?= __h('Nom de la phase') ?></label>
        <input type="text" id="nom-<?= $uid ?>" name="nom" required value="<?= h($phase['nom'] ?? '') ?>">
    </div>
    <div class="field">
        <label for="statut-<?= $uid ?>"><?= __h('Statut') ?></label>
        <select id="statut-<?= $uid ?>" name="statut">
            <?php foreach (array_keys($statuts) as $valeur): ?>
                <option value="<?= h($valeur) ?>" <?= ($phase['statut'] ?? Vocab::stored(db(), 'statut_tache', 'not_started')) === $valeur ? 'selected' : '' ?>><?= h(__($valeur)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($datesCalculees): ?>
        <div class="field">
            <label><?= __h('Période (début / fin)') ?></label>
            <p class="text-muted" style="margin:0">
                <?= h(french_date($phase['date_debut'] ?? null)) ?> → <?= h(french_date($phase['date_fin'] ?? null)) ?><br>
                <small><?= __h('Calculée automatiquement à partir des tâches liées.') ?></small>
            </p>
        </div>
    <?php else: ?>
        <div class="field" data-date-range data-placeholder="<?= __h('Choisir une période') ?>">
            <label><?= __h('Période (début / fin)') ?></label>
            <div class="date-range-fields">
                <input type="date" id="date_debut-<?= $uid ?>" name="date_debut" data-range-start value="<?= h($phase['date_debut'] ?? '') ?>">
                <input type="date" id="date_fin-<?= $uid ?>" name="date_fin" data-range-end value="<?= h($phase['date_fin'] ?? '') ?>">
            </div>
        </div>
    <?php endif; ?>
    <div class="field span-2">
        <label for="notes-<?= $uid ?>"><?= __h('Notes') ?></label>
        <textarea id="notes-<?= $uid ?>" name="notes"><?= h($phase['notes'] ?? '') ?></textarea>
    </div>
    <div class="form-actions span-2">
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <?php else: ?>
            <a href="/phases" class="btn"><?= __h('Annuler') ?></a>
        <?php endif; ?>
    </div>
</form>
