<?php
/** @var array|null $task */
/** @var array $statuts */
/** @var array $priorites */
/** @var array $phases */
/** @var array $categories */
/** @var string $action */
/** @var bool $cancelPopover */
$task = $task ?? [];
$cancelPopover = $cancelPopover ?? false;
$pct = (int)($task['pct_termine'] ?? 0);
$uid = 'task-' . ($task['id'] ?? 'new');
$editing = ctype_digit((string)($task['id'] ?? ''));
?>
<form method="post" action="<?= h($action) ?>" class="form-grid cols-2">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
    <div class="field span-2">
        <label for="titre-<?= $uid ?>"><?= __h('Titre de la tâche') ?></label>
        <input type="text" id="titre-<?= $uid ?>" name="titre" required value="<?= h($task['titre'] ?? '') ?>">
    </div>

    <div class="field-trio cols-4">
    <div class="field">
        <label for="phase_id-<?= $uid ?>"><?= __h('Phase (vue planning)') ?></label>
        <select id="phase_id-<?= $uid ?>" name="phase_id">
            <option value=""><?= __h('— Aucune —') ?></option>
            <?php foreach ($phases as $p): ?>
                <option value="<?= $p['id'] ?>" <?= (int)($task['phase_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= h($p['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="categorie_id-<?= $uid ?>"><?= __h('Poste / catégorie (vue liste)') ?></label>
        <select id="categorie_id-<?= $uid ?>" name="categorie_id">
            <option value=""><?= __h('— Aucun —') ?></option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (int)($task['categorie_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= h(__($c['nom'])) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="priorite-<?= $uid ?>"><?= __h('Priorité') ?></label>
        <select id="priorite-<?= $uid ?>" name="priorite">
            <?php foreach (array_keys($priorites) as $valeur): ?>
                <option value="<?= h($valeur) ?>" <?= ($task['priorite'] ?? Vocab::stored(db(), 'priorite', 'medium')) === $valeur ? 'selected' : '' ?>><?= h(__($valeur)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="statut-<?= $uid ?>"><?= __h('Statut') ?></label>
        <select id="statut-<?= $uid ?>" name="statut">
            <?php foreach (array_keys($statuts) as $valeur): ?>
                <option value="<?= h($valeur) ?>" <?= ($task['statut'] ?? Vocab::stored(db(), 'statut_tache', 'not_started')) === $valeur ? 'selected' : '' ?>><?= h(__($valeur)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    </div>

    <div class="field-trio">
    <div class="field" data-date-range data-placeholder="<?= __h('Choisir une période') ?>">
        <label><?= __h('Période (début / échéance)') ?></label>
        <div class="date-range-fields">
            <input type="date" id="date_debut-<?= $uid ?>" name="date_debut" data-range-start value="<?= h($task['date_debut'] ?? '') ?>">
            <input type="date" id="echeance-<?= $uid ?>" name="echeance" data-range-end value="<?= h($task['echeance'] ?? '') ?>">
        </div>
    </div>
    <div class="field">
        <label><?= __h('Alerte') ?></label>
        <div class="field-alerte-toggle">
            <label class="toggle-switch" title="<?= __("Notification visible entre 48h avant l'échéance et l'échéance") ?>">
                <input type="checkbox" id="alerte-<?= $uid ?>" name="alerte" value="1" <?= !empty($task['alerte_active']) ? 'checked' : '' ?>>
                <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
            </label>
            <label for="alerte-<?= $uid ?>"><?= __h('Alerte avant échéance') ?></label>
        </div>
    </div>
    <div class="field">
        <label for="pct_termine-<?= $uid ?>"><?= __f('%% terminé (%s)', '<span id="pct_output-' . $uid . '">' . pct($pct) . '</span>') ?></label>
        <input type="range" id="pct_termine-<?= $uid ?>" name="pct_termine" min="0" max="100" step="5" value="<?= $pct ?>" data-pct-output="pct_output-<?= $uid ?>">
    </div>
    </div>

    <div class="field span-2">
        <label for="notes-<?= $uid ?>"><?= __h('Notes') ?></label>
        <textarea id="notes-<?= $uid ?>" name="notes"><?= h($task['notes'] ?? '') ?></textarea>
    </div>
    <div class="form-actions span-2">
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <?php else: ?>
            <a href="/taches" class="btn"><?= __h('Annuler') ?></a>
        <?php endif; ?>
        <?php if ($editing): ?>
            <?php /* Formulaire de suppression séparé (pas de <form> imbriqué) : le bouton s'y rattache par l'attribut form. */ ?>
            <button type="submit" form="delete-<?= $uid ?>" class="btn btn-sm btn-danger form-actions-end"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
        <?php endif; ?>
    </div>
</form>
<?php if ($editing): ?>
<form id="delete-<?= $uid ?>" method="post" action="/taches/<?= (int)$task['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer la tâche « %s » ?', $task['titre'] ?? '')) ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
</form>
<?php endif; ?>
